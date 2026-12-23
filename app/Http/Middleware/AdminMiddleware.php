<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

/** Sans droit précisé, toute l'équipe d'administration passe. */
class AdminMiddleware
{
    public function handle(Request $request, Closure $next, string ...$permissions)
    {
        $user = $request->user();
        if (! $user || $user->suspended || ! $user->isStaff()) {
            return response()->json(['message' => 'Accès réservé aux administrateurs.'], 403);
        }
        // La session d'un téléphone ne donne jamais accès à l'administration.
        $token = $user->currentAccessToken();
        if ($token instanceof PersonalAccessToken && $token->name !== User::ADMIN_SESSION) {
            return response()->json(['message' => "Connecte-toi depuis le site d'administration."], 403);
        }
        if ($permissions && ! array_filter($permissions, $user->may(...))) {
            return response()->json(['message' => 'Ton rôle ne permet pas cette action.'], 403);
        }

        return $next($request);
    }
}
