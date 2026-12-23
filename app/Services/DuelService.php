<?php

namespace App\Services;

use App\Models\Duel;
use App\Models\Entry;
use App\Models\PlayerReport;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DuelService
{
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const COUNTDOWN_MS = 3000;

    public function __construct(private QuestionPicker $picker, private AnswerService $answers, private ProgressionService $progression) {}

    public function create(User $user, string $space, string $variant, bool $public): Duel
    {
        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while (Duel::where('code', $code)->exists());

        return DB::transaction(function () use ($user, $space, $variant, $public, $code) {
            $duel = Duel::create([
                'code' => $code, 'variant' => $variant, 'space' => $space, 'is_public' => $public, 'status' => 'waiting',
                'question_ids' => $this->picker->pick($space, config('maarifa.duel_questions')),
            ]);
            $duel->entries()->create(['user_id' => $user->id]);

            return $duel;
        });
    }

    /** Rejoint un joueur en attente ou ouvre une salle publique. */
    public function find(User $user, string $space, string $variant): Duel
    {
        $waiting = Duel::where(['status' => 'waiting', 'is_public' => true, 'space' => $space, 'variant' => $variant])
            ->where('updated_at', '>', now()->subSeconds(15)) // l'hôte interroge l'API en continu : au-delà, il est parti
            ->whereDoesntHave('entries', fn ($q) => $q->whereIn('user_id', [$user->id, ...$this->avoided($user)]))
            ->oldest()->first();

        return $waiting ? $this->join($user, $waiting) : $this->create($user, $space, $variant, true);
    }

    /** Deux joueurs dont l'un a signalé l'autre ne sont plus réunis au hasard. */
    private function avoided(User $user): array
    {
        return [...$user->hiddenPlayers(), ...PlayerReport::where('player_id', $user->id)->pluck('reporter_id')];
    }

    public function join(User $user, Duel $duel): Duel
    {
        return DB::transaction(function () use ($user, $duel) {
            $duel = Duel::lockForUpdate()->findOrFail($duel->id);
            if ($duel->entries()->where('user_id', $user->id)->exists()) {
                return $duel;
            }
            abort_if($duel->status !== 'waiting', 409, 'Ce duel a déjà commencé.');
            $duel->entries()->create(['user_id' => $user->id]);
            $duel->update(['status' => 'playing', 'started_ms' => AnswerService::nowMs() + self::COUNTDOWN_MS]);

            return $duel;
        });
    }

    public function answer(User $user, Duel $duel, int $questionId, ?string $answer): array
    {
        return DB::transaction(function () use ($user, $duel, $questionId, $answer) {
            $duel = Duel::lockForUpdate()->findOrFail($duel->id);
            abort_if($duel->status !== 'playing', 409, "Ce duel n'est pas en cours.");
            $entry = $this->entryOf($user, $duel);
            $result = $this->answers->answer($entry, $duel->question_ids, $questionId, $answer, $duel->started_ms, $duel->variant === 'brains');
            $this->finishIfReady($duel);

            return $result;
        });
    }

    public function leave(User $user, Duel $duel): void
    {
        DB::transaction(function () use ($user, $duel) {
            $duel = Duel::lockForUpdate()->findOrFail($duel->id);
            $entry = $this->entryOf($user, $duel);
            if ($duel->status === 'waiting') {
                $duel->entries()->delete();
                $duel->delete();
            } elseif ($duel->status === 'playing') {
                $entry->update(['done' => true, 'points' => 0]); // abandon : victoire à l'adversaire
                $duel->entries()->update(['done' => true]);
                $this->finishIfReady($duel, forfeitBy: $user->id);
            }
        });
    }

    /** Termine la partie d'un joueur parti sans prévenir (application fermée, réseau coupé). */
    public function refresh(User $user, Duel $duel): Duel
    {
        return DB::transaction(function () use ($user, $duel) {
            $duel = Duel::lockForUpdate()->findOrFail($duel->id);
            $this->entryOf($user, $duel);
            if ($duel->status === 'waiting') {
                $duel->touch();
            }
            if ($duel->status === 'playing') {
                // L'absence ne se constate jamais avant la fin du temps accordé pour répondre.
                $idle = max(config('maarifa.duel_idle_seconds'), config('maarifa.seconds_per_question') + 2 * config('maarifa.network_grace_seconds'));
                $limit = AnswerService::nowMs() - $idle * 1000;
                foreach ($duel->entries()->where('done', false)->get() as $entry) {
                    if (max($duel->started_ms, $entry->last_ms ?? 0) < $limit) {
                        $entry->update(['done' => true]);
                    }
                }
                $this->finishIfReady($duel);
            }

            return $duel;
        });
    }

    public function entryOf(User $user, Duel $duel): Entry
    {
        return $duel->entries()->where('user_id', $user->id)->first() ?? abort(403, 'Tu ne participes pas à ce duel.');
    }

    private function finishIfReady(Duel $duel, ?int $forfeitBy = null): void
    {
        $entries = $duel->entries()->with('user')->get();
        if ($entries->count() < 2 || $entries->contains('done', false)) {
            return;
        }

        [$a, $b] = $entries->all();
        $winner = match (true) {
            $forfeitBy !== null => $entries->firstWhere('user_id', '!=', $forfeitBy),
            $a->points === $b->points => null,
            default => $a->points > $b->points ? $a : $b,
        };
        $duel->update(['status' => 'finished', 'winner_id' => $winner?->user_id]);

        foreach ($entries as $entry) {
            $won = $winner?->is($entry) ?? false;
            $entry->user->duels_played++;
            if ($won) {
                $entry->user->victories++;
            }
            $this->progression->recordGame(
                $entry->user, $duel->variant === 'brains' ? 'brain_duel' : 'duel', $duel->space,
                $entry->correct, count($duel->question_ids), duration: intdiv($entry->time_ms, 1000),
                bonusXp: $won ? config('maarifa.duel_win_xp') : 0, bonusCoins: $won ? config('maarifa.duel_win_coins') : 0,
            );
        }
    }
}
