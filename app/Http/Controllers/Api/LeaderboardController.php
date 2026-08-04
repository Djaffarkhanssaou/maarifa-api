<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Friendship;
use Illuminate\Http\Request;

class LeaderboardController extends Controller
{
    public function global(Request $request)
    {
        $userId = $request->user()->id;
        $users = User::orderByDesc('xp')->take(50)->get();
        return response()->json(['leaderboard' => $users->map(fn($u, $i) => [
            'rank' => $i + 1, 'username' => $u->username, 'xp' => $u->xp,
            'level' => $u->level, 'avatar_index' => $u->avatar_url ?? '0',
            'country' => $u->country ?? 'KM', 'is_current_user' => $u->id === $userId,
        ])]);
    }

    public function friends(Request $request)
    {
        $userId = $request->user()->id;
        $friendIds = Friendship::where('user_id', $userId)->where('status', 'accepted')->pluck('friend_id');
        $ids = $friendIds->push($userId);
        $users = User::whereIn('id', $ids)->orderByDesc('xp')->get();
        return response()->json(['leaderboard' => $users->values()->map(fn($u, $i) => [
            'rank' => $i + 1, 'username' => $u->username, 'xp' => $u->xp,
            'level' => $u->level, 'avatar_index' => $u->avatar_url ?? '0',
            'country' => $u->country ?? 'KM', 'is_current_user' => $u->id === $userId,
        ])]);
    }

    public function country(Request $request)
    {
        $userId = $request->user()->id;
        $myCountry = $request->user()->country ?? 'KM';
        $users = User::where('country', $myCountry)->orderByDesc('xp')->take(50)->get();
        return response()->json(['leaderboard' => $users->values()->map(fn($u, $i) => [
            'rank' => $i + 1, 'username' => $u->username, 'xp' => $u->xp,
            'level' => $u->level, 'avatar_index' => $u->avatar_url ?? '0',
            'country' => $u->country ?? 'KM', 'is_current_user' => $u->id === $userId,
        ])]);
    }

    public function seasonal(Request $request)
    {
        return $this->global($request);
    }
}
