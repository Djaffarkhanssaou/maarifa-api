<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Challenge;
use App\Models\Entry;
use App\Models\User;
use App\Services\AnswerService;
use App\Services\GameSettings;
use App\Services\NameFilter;
use App\Services\ProgressionService;
use App\Services\QuestionPicker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Défi quotidien et tournois. */
class ChallengeController extends Controller
{
    public function __construct(private QuestionPicker $picker, private AnswerService $answers, private ProgressionService $progression) {}

    public function daily(Request $request): JsonResponse
    {
        $space = $request->validate(['space' => ['required', Rule::in(config('maarifa.spaces'))]])['space'];
        GameSettings::ensureEnabled('daily');
        $day = today()->format('Ymd');
        $challenge = Challenge::firstOrCreate(['code' => "daily-$day-$space"], [
            'type' => 'daily', 'name' => 'Défi du jour', 'space' => $space, 'ends_at' => today()->endOfDay(),
            'question_ids' => $this->picker->pick($space, config('maarifa.daily_questions'), "$day-$space"),
        ]);

        return $this->present($challenge, $request->user());
    }

    public function tournaments(Request $request): JsonResponse
    {
        $list = Challenge::where('type', 'tournament')
            ->whereHas('entries', fn ($q) => $q->where('user_id', $request->user()->id))
            ->withCount('entries')->latest('id')->take(30)->get();

        return response()->json(['tournaments' => $list->map(fn (Challenge $c) => $this->summary($c))]);
    }

    public function createTournament(Request $request): JsonResponse
    {
        GameSettings::ensureEnabled('tournament');
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:40', NameFilter::rule()],
            'space' => ['required', Rule::in(config('maarifa.spaces'))],
            'days' => 'required|integer|min:1|max:14',
        ]);
        $challenge = DB::transaction(function () use ($data, $request) {
            $challenge = Challenge::create([
                'code' => strtoupper(Str::random(8)), 'type' => 'tournament', 'name' => $data['name'], 'space' => $data['space'],
                'creator_id' => $request->user()->id, 'ends_at' => now()->addDays((int) $data['days']),
                'question_ids' => $this->picker->pick($data['space'], config('maarifa.tournament_questions')),
            ]);
            $challenge->entries()->create(['user_id' => $request->user()->id]);

            return $challenge;
        });

        return $this->present($challenge, $request->user())->setStatusCode(201);
    }

    public function joinTournament(Request $request): JsonResponse
    {
        $code = strtoupper(trim($request->validate(['code' => 'required|string|max:30'])['code']));
        $challenge = Challenge::where('type', 'tournament')->where('code', $code)->first();
        abort_if(! $challenge, 404, 'Aucun tournoi ne correspond à ce code.');
        $request->user()->ensureSpace($challenge->space);
        abort_if(! $challenge->isOpen(), 409, 'Ce tournoi est terminé.');
        $challenge->entries()->firstOrCreate(['user_id' => $request->user()->id]);

        return $this->present($challenge, $request->user());
    }

    public function show(Request $request, Challenge $challenge): JsonResponse
    {
        return $this->present($challenge, $request->user());
    }

    /** Lance le chronomètre et renvoie les questions restantes. */
    public function start(Request $request, Challenge $challenge): JsonResponse
    {
        abort_if(! $challenge->isOpen(), 409, 'Cette épreuve est terminée.');
        $entry = $challenge->type === 'daily'
            ? $challenge->entries()->firstOrCreate(['user_id' => $request->user()->id])
            : $this->entryOrFail($challenge, $request->user());
        abort_if($entry->done, 409, 'Tu as déjà terminé cette épreuve.');
        if ($entry->last_ms === null) {
            $entry->update(['last_ms' => AnswerService::nowMs()]);
        }
        $remaining = array_slice($challenge->question_ids, $entry->answered);

        return response()->json(['questions' => $this->picker->publicList($remaining), 'answered' => $entry->answered, 'points' => $entry->points, 'seconds' => config('maarifa.seconds_per_question')]);
    }

    public function answer(Request $request, Challenge $challenge): JsonResponse
    {
        $data = $request->validate(['question_id' => 'required|integer', 'answer' => 'nullable|string']);

        return DB::transaction(function () use ($request, $challenge, $data) {
            $entry = $this->entryOrFail($challenge, $request->user(), lock: true);
            abort_if($entry->last_ms === null, 409, "L'épreuve n'a pas commencé.");
            $result = $this->answers->answer($entry, $challenge->question_ids, (int) $data['question_id'], $data['answer'] ?? null, $entry->last_ms);
            if ($entry->done) {
                $user = User::lockForUpdate()->find($request->user()->id);
                $gain = $this->progression->recordGame($user, $challenge->type, $challenge->space, $entry->correct, count($challenge->question_ids), duration: intdiv($entry->time_ms, 1000));
                $result = [...$result, ...$gain, 'user' => $user->toProfile()];
            }

            return response()->json($result);
        });
    }

    private function entryOrFail(Challenge $challenge, User $user, bool $lock = false): Entry
    {
        return $challenge->entries()->where('user_id', $user->id)->when($lock, fn ($q) => $q->lockForUpdate())->first()
            ?? abort(403, 'Tu ne participes pas à cette épreuve.');
    }

    private function present(Challenge $challenge, User $user): JsonResponse
    {
        if ($challenge->type === 'tournament') {
            $this->entryOrFail($challenge, $user);
        }
        $ranking = $challenge->entries()->with('user')->where('done', true)
            ->whereHas('user', fn ($q) => $q->where('id', $user->id)->orWhere('online_play', true))
            ->when(! $user->online_play, fn ($q) => $q->where('user_id', $user->id)) // jeu en ligne coupé : son seul score
            ->whereNotIn('user_id', $user->hiddenPlayers())
            ->orderByDesc('points')->orderBy('time_ms')->take(50)->get();
        $mine = $challenge->entries()->with('user')->where('user_id', $user->id)->first();

        return response()->json([
            'challenge' => $this->summary($challenge) + ['creator' => $this->creator($challenge, $user)],
            'entry' => $mine?->toPublic($user->id),
            'leaderboard' => $ranking->map(fn (Entry $e) => $e->toPublic($user->id)),
        ]);
    }

    /** Pseudo à signaler si le nom du tournoi est choquant. Un tournoi officiel n'en a pas. */
    private function creator(Challenge $challenge, User $viewer): ?string
    {
        $creator = User::find($challenge->creator_id);

        return $creator && ! $creator->isStaff() && ! $creator->is($viewer) ? $creator->username : null;
    }

    private function summary(Challenge $c): array
    {
        return [
            'code' => $c->code, 'type' => $c->type, 'name' => $c->name, 'space' => $c->space, 'open' => $c->isOpen(),
            'ends_at' => $c->ends_at?->toIso8601String(), 'total' => count($c->question_ids), 'players' => $c->entries_count ?? $c->entries()->count(),
        ];
    }
}
