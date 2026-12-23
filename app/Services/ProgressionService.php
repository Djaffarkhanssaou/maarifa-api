<?php

namespace App\Services;

use App\Models\GameResult;
use App\Models\User;

/** Seul endroit où l'XP, les pièces, la série de jours et les badges évoluent. */
class ProgressionService
{
    public function recordGame(User $user, string $game, string $space, int $score, int $total, int $serie = 0, int $duration = 0, int $bonusXp = 0, int $bonusCoins = 0): array
    {
        $xp = $score * config('maarifa.xp_per_correct') + $bonusXp;
        if ($total >= 5 && $score === $total) {
            $xp += config('maarifa.xp_perfect_bonus');
        }
        $coins = $score * config('maarifa.coins_per_correct') + $bonusCoins;

        $user->questions_answered += $total;
        $user->correct_answers += $score;
        $user->max_serie = max($user->max_serie, $serie);
        if ($game === 'millionaire' && $total === 15 && $score === 15) {
            $user->millions++;
        }
        $this->touchStreak($user);
        $this->credit($user, $xp, $coins);

        GameResult::create([
            'user_id' => $user->id, 'mode' => $game, 'space' => $space, 'score' => $score, 'total' => $total,
            'serie' => $serie, 'duration' => $duration, 'xp_gained' => $xp,
        ]);

        return ['xp_gained' => $xp, 'coins_gained' => $coins];
    }

    /** @return string[] identifiants des nouveaux badges */
    public function credit(User $user, int $xp, int $coins): array
    {
        $user->xp += $xp;
        $user->coins += $coins;
        $user->level = User::levelForXp($user->xp);

        $owned = $user->badges ?? [];
        $new = [];
        foreach (config('maarifa.badges') as $id => $badge) {
            if (! in_array($id, $owned, true) && $user->{$badge['stat']} >= $badge['goal']) {
                $new[] = $id;
            }
        }
        $user->badges = [...$owned, ...$new];
        $user->save();

        return $new;
    }

    public function touchStreak(User $user): void
    {
        $last = $user->last_streak_date;
        if ($last?->isToday()) {
            return;
        }
        $user->current_streak = $last?->isYesterday() ? $user->current_streak + 1 : 1;
        $user->max_streak = max($user->max_streak, $user->current_streak);
        $user->last_streak_date = today();
    }
}
