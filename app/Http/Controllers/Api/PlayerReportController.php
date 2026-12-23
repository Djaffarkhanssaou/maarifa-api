<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PlayerReport;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PlayerReportController extends Controller
{
    /** Prévient l'équipe et masque aussitôt ce joueur pour la personne qui signale. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['username' => 'required|string|max:255', 'reason' => ['required', Rule::in(PlayerReport::REASONS)]]);
        $player = User::where('username', $data['username'])->first();
        abort_if(! $player, 404, 'Joueur introuvable.');
        abort_if($player->is($request->user()), 422, 'Tu ne peux pas te signaler toi-même.');
        PlayerReport::updateOrCreate(
            ['reporter_id' => $request->user()->id, 'player_id' => $player->id],
            ['reason' => $data['reason'], 'resolved' => false],
        );

        return response()->json(['message' => 'Merci. Nous allons vérifier, et tu ne verras plus ce joueur.'], 201);
    }
}
