<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GameResult;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeaderboardController extends Controller
{
    /** Classement général (XP totale) ou filtré par semaine et par espace. */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'period' => ['sometimes', Rule::in(['all', 'week'])],
            'space' => ['sometimes', Rule::in(config('maarifa.spaces'))],
        ]);
        $week = ($data['period'] ?? 'all') === 'week';
        $space = $data['space'] ?? null;
        $visible = fn ($q) => $q->where('suspended', false)->where('online_play', true)->whereNotIn('id', $request->user()->hiddenPlayers());

        if (! $week && ! $space) {
            $rows = User::where($visible)->orderByDesc('xp')->orderBy('id')->take(50)->get()
                ->map(fn (User $u) => ['user' => $u, 'xp' => $u->xp]);
        } else {
            $rows = GameResult::query()
                ->selectRaw('user_id, SUM(xp_gained) as total_xp')
                ->whereHas('user', $visible)
                ->when($week, fn ($q) => $q->where('created_at', '>=', now()->startOfWeek()))
                ->when($space, fn ($q) => $q->where('space', $space))
                ->groupBy('user_id')->orderByDesc('total_xp')->orderBy('user_id')->take(50)->with('user')->get()
                ->map(fn ($r) => ['user' => $r->user, 'xp' => (int) $r->total_xp]);
        }

        return response()->json(['leaderboard' => $rows->values()->map(fn (array $r, int $i) => [
            'rank' => $i + 1, 'username' => $r['user']->username, 'avatar' => $r['user']->avatar_url ?? 'paw',
            'level' => $r['user']->level, 'xp' => $r['xp'], 'me' => $r['user']->id === $request->user()->id,
        ])]);
    }
}
