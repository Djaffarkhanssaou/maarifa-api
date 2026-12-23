<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Duels, tournois et classements se coupent dans les réglages des parents. */
class OnlinePlayMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()->online_play, 403, 'Le jeu avec les autres est coupé dans les réglages du profil.');

        return $next($request);
    }
}
