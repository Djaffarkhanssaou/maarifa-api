<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DailyReward;
use App\Models\GameResult;
use App\Models\User;
use App\Services\ProgressionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function __construct(private ProgressionService $progression) {}

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        $avatars = [...config('maarifa.free_avatars'), ...($user->inventory ?? [])];
        $data = $request->validate([
            'avatar' => ['sometimes', Rule::in($avatars)],
            'online_play' => 'sometimes|boolean',
        ]);
        if (isset($data['avatar'])) {
            $data['avatar_url'] = $data['avatar'];
        }
        $user->update($data);

        return response()->json(['user' => $user->toProfile()]);
    }

    public function saveResult(Request $request): JsonResponse
    {
        // Les épreuves classées (duel, défi, tournoi) sont enregistrées par le serveur lui-même.
        $solo = array_diff(config('maarifa.games'), ['duel', 'brain_duel', 'daily', 'tournament']);
        $data = $request->validate([
            'game' => ['required', Rule::in($solo)],
            'space' => ['required', Rule::in(config('maarifa.spaces'))],
            'total' => 'required|integer|min:1|max:60',
            'score' => 'required|integer|min:0|lte:total',
            'serie' => 'integer|min:0|lte:score',
            'duration_seconds' => 'integer|min:0|max:7200',
        ]);

        return DB::transaction(function () use ($request, $data) {
            $user = User::lockForUpdate()->find($request->user()->id);
            $gain = $this->progression->recordGame($user, $data['game'], $data['space'], $data['score'], $data['total'], $data['serie'] ?? 0, $data['duration_seconds'] ?? 0);

            return response()->json([...$gain, 'user' => $user->toProfile()]);
        });
    }

    public function history(Request $request): JsonResponse
    {
        return response()->json(['history' => GameResult::where('user_id', $request->user()->id)
            ->latest('id')->take(30)->get(['mode as game', 'space', 'score', 'total', 'xp_gained', 'created_at'])]);
    }

    public function claimReward(Request $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $user = User::lockForUpdate()->find($request->user()->id);
            $last = DailyReward::where('user_id', $user->id)->latest('claimed_on')->first();
            abort_if($last?->claimed_on === today()->toDateString(), 409, 'Récompense déjà récupérée aujourd\'hui.');

            $day = $last?->claimed_on === today()->subDay()->toDateString() ? $last->day % 7 + 1 : 1;
            $reward = config('maarifa.daily_rewards')[$day - 1];
            DailyReward::create(['user_id' => $user->id, 'day' => $day, 'claimed_on' => today()->toDateString()]);
            $this->progression->credit($user, $reward['xp'], $reward['coins']);

            return response()->json(['day' => $day, ...$reward, 'user' => $user->toProfile()]);
        });
    }

    public function buyAvatar(Request $request): JsonResponse
    {
        $data = $request->validate(['avatar' => ['required', Rule::in(array_keys(config('maarifa.shop')))]]);

        return DB::transaction(function () use ($request, $data) {
            $user = User::lockForUpdate()->find($request->user()->id);
            $price = config('maarifa.shop')[$data['avatar']];
            abort_if(in_array($data['avatar'], $user->inventory ?? [], true), 409, 'Tu possèdes déjà cet avatar.');
            abort_if($user->coins < $price, 422, 'Pas assez de pièces.');
            $user->coins -= $price;
            $user->inventory = [...($user->inventory ?? []), $data['avatar']];
            $user->avatar_url = $data['avatar'];
            $user->save();

            return response()->json(['user' => $user->toProfile()]);
        });
    }
}
