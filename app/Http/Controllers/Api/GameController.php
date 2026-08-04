<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GameResult;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class GameController extends Controller
{
    public function saveResult(Request $request)
    {
        $data = $request->validate([
            'score'            => 'required|integer|min:0',
            'total'            => 'required|integer|min:1',
            'mode'             => 'required|string',
            'serie'            => 'integer|min:0',
            'duration_seconds' => 'integer|min:0',
        ]);

        $user = $request->user();
        $xpGain = $data['score'] * 25 + (($data['serie'] ?? 0) >= 3 ? 30 : 0);
        $coinsGain = $data['score'] * 10;

        $user->questions_answered += $data['total'];
        $user->correct_answers    += $data['score'];
        $user->xp                 += $xpGain;
        $user->coins              += $coinsGain;
        if (($data['serie'] ?? 0) > $user->max_serie) $user->max_serie = $data['serie'];

        // Level up
        while ($user->xp >= $user->xp_max) {
            $user->xp    -= $user->xp_max;
            $user->level += 1;
            $user->xp_max = (int) ($user->xp_max * 1.15);
        }

        $user->save();

        GameResult::create([
            'user_id'  => $user->id,
            'score'    => $data['score'],
            'total'    => $data['total'],
            'mode'     => $data['mode'],
            'serie'    => $data['serie'] ?? 0,
            'duration' => $data['duration_seconds'] ?? 0,
            'xp_gained' => $xpGain,
        ]);

        return response()->json([
            'xp_gained'    => $xpGain,
            'coins_gained' => $coinsGain,
            'level'        => $user->level,
            'level_up'     => $levelUp ?? false,
            'user' => [
                'id' => $user->id, 'username' => $user->username, 'level' => $user->level,
                'xp' => $user->xp, 'xp_max' => $user->xp_max, 'coins' => $user->coins,
                'questions_answered' => $user->questions_answered, 'correct_answers' => $user->correct_answers,
                'max_serie' => $user->max_serie,
            ],
        ]);
    }

    public function dailyProgress(Request $request)
    {
        $today   = Carbon::today();
        $results = GameResult::where('user_id', $request->user()->id)->whereDate('created_at', $today)->get();
        return response()->json(['answered' => $results->sum('total'), 'correct' => $results->sum('score'), 'target' => 10]);
    }

    public function completeDailyChallenge(Request $request)
    {
        $user = $request->user();
        $today = now()->toDateString();
        if ($user->last_streak_date !== $today) {
            $yesterday = now()->subDay()->toDateString();
            $user->current_streak = ($user->last_streak_date === $yesterday) ? $user->current_streak + 1 : 1;
            if ($user->current_streak > $user->max_streak) $user->max_streak = $user->current_streak;
            $user->last_streak_date = $today;
            $user->save();
        }
        return response()->json(['streak' => $user->current_streak, 'max_streak' => $user->max_streak]);
    }
}
