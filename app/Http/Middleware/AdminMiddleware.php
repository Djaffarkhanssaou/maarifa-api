<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Sans droit précisé, toute l'équipe d'administration passe. */
class AdminMiddleware
{
    public function handle(Request $request, Closure $next, string ...$permissions)
    {
        $user = $request->user();
        if (! $user || $user->suspended || ! $user->isStaff()) {
            return response()->json(['message' => 'Accès réservé aux administrateurs.'], 403);
        }
        if ($permissions && ! array_filter($permissions, $user->may(...))) {
            return response()->json(['message' => 'Ton rôle ne permet pas cette action.'], 403);
        }

        return $next($request);
    }
}
