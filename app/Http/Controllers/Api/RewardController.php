<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DailyReward;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class RewardController extends Controller
{
    private static array $weeklyRewards = [
        ['day' => 1, 'reward' => '50 XP',  'xp' => 50,  'coins' => 0],
        ['day' => 2, 'reward' => '100 XP', 'xp' => 100, 'coins' => 0],
        ['day' => 3, 'reward' => '150 XP', 'xp' => 150, 'coins' => 50],
        ['day' => 4, 'reward' => '1 Badge','xp' => 0,   'coins' => 0, 'badge' => 'assidu'],
        ['day' => 5, 'reward' => '200 XP', 'xp' => 200, 'coins' => 0],
        ['day' => 6, 'reward' => '250 XP', 'xp' => 250, 'coins' => 100],
        ['day' => 7, 'reward' => '500 XP', 'xp' => 500, 'coins' => 200, 'badge' => 'assidu_max'],
    ];

    public function daily(Request $request)
    {
        $user = $request->user();
        $dayIndex = ($user->current_streak % 7) ?: 1;
        $claimedToday = DailyReward::where('user_id', $user->id)
            ->whereDate('claimed_at', Carbon::today())
            ->exists();
        return response()->json(['rewards' => self::$weeklyRewards, 'current_day' => $dayIndex, 'claimed_today' => $claimedToday]);
    }

    public function claimDaily(Request $request)
    {
        $user = $request->user();

        $alreadyClaimed = DailyReward::where('user_id', $user->id)
            ->whereDate('claimed_at', Carbon::today())
            ->exists();
        if ($alreadyClaimed) {
            return response()->json(['message' => 'Récompense déjà récupérée aujourd\'hui.'], 422);
        }

        $dayIndex = ($user->current_streak % 7) ?: 1;
        $reward = self::$weeklyRewards[$dayIndex - 1];

        $user->xp    += $reward['xp'];
        $user->coins += $reward['coins'];
        $user->save();

        DailyReward::create(['user_id' => $user->id, 'day' => $dayIndex, 'claimed_at' => now()]);

        return response()->json(['claimed' => true, 'xp_gained' => $reward['xp'], 'coins_gained' => $reward['coins']]);
    }

    public function spinWheel(Request $request)
    {
        $user = $request->user();

        // Table de prix avec probabilités pondérées
        $prizes = [
            ['label' => '100 XP',    'xp' => 100,  'coins' => 0,   'weight' => 30],
            ['label' => '200 XP',    'xp' => 200,  'coins' => 0,   'weight' => 25],
            ['label' => '50 pièces', 'xp' => 0,    'coins' => 50,  'weight' => 20],
            ['label' => '500 XP',    'xp' => 500,  'coins' => 0,   'weight' => 10],
            ['label' => '100 pièces','xp' => 0,    'coins' => 100, 'weight' => 8],
            ['label' => '800 XP',    'xp' => 800,  'coins' => 0,   'weight' => 5],
            ['label' => '250 pièces','xp' => 0,    'coins' => 250, 'weight' => 2],
        ];

        // Tirage pondéré
        $total = array_sum(array_column($prizes, 'weight'));
        $rand = rand(1, $total);
        $cumul = 0;
        $chosen = $prizes[0];
        foreach ($prizes as $p) {
            $cumul += $p['weight'];
            if ($rand <= $cumul) { $chosen = $p; break; }
        }

        // Applique réellement le gain
        $user->xp    += $chosen['xp'];
        $user->coins += $chosen['coins'];
        $user->save();

        return response()->json([
            'prize'        => $chosen['label'],
            'xp_gained'    => $chosen['xp'],
            'coins_gained' => $chosen['coins'],
        ]);
    }

    public function seasonal(Request $request)
    {
        $user = $request->user();
        // XP saisonnier = XP total de ce mois (simplifié : XP courant du joueur)
        $seasonXp    = $user->xp;
        $seasonXpMax = max($user->xp_max, 5000);
        $level = match(true) {
            $seasonXp >= 4000 => 'Diamant',
            $seasonXp >= 2500 => 'Or',
            $seasonXp >= 1500 => 'Argent',
            $seasonXp >= 500  => 'Bronze',
            default           => 'Débutant',
        };
        return response()->json(['season' => [
            'name'    => 'Saison ' . now()->format('M Y'),
            'ends_at' => now()->endOfMonth()->toIso8601String(),
            'level'   => $level,
            'xp'      => $seasonXp,
            'xp_max'  => $seasonXpMax,
        ]]);
    }
}
