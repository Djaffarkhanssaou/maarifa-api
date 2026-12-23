<?php

namespace App\Http\Middleware;

use App\Services\GameSettings;
use Closure;
use Illuminate\Http\Request;

class ApplySettings
{
    public function handle(Request $request, Closure $next)
    {
        GameSettings::load();

        return $next($request);
    }
}
