<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Un compte reste dans l'espace choisi à l'inscription : Kids, Junior ou Expert. */
class SpaceMiddleware
{
    public function handle(Request $request, Closure $next, ?string $only = null)
    {
        if ($only) {
            $request->user()->ensureSpace($only);
        }
        if ($request->has('space')) {
            $request->user()->ensureSpace((string) $request->input('space'));
        }
        foreach ($request->route()->parameters() as $parameter) {
            if ($parameter instanceof Model && $parameter->space) { // duel, défi ou tournoi visé par son code
                $request->user()->ensureSpace($parameter->space);
            }
        }

        return $next($request);
    }
}
