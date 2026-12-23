<?php

namespace App\Providers;

use App\Models\Challenge;
use App\Models\Duel;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Relation::morphMap(['duel' => Duel::class, 'challenge' => Challenge::class]);

        // Chez Render, tous les joueurs arrivent par les mêmes relais : Cloudflare donne leur vraie adresse.
        $ip = fn (Request $r) => (config('app.on_render') ? $r->header('CF-Connecting-IP') : null) ?? $r->ip();
        $key = fn (Request $r) => $r->user()?->id ?: $ip($r);
        RateLimiter::for('auth', fn (Request $r) => Limit::perMinute(10)->by($ip($r)));
        RateLimiter::for('results', fn (Request $r) => Limit::perMinute(20)->by($key($r)));
        RateLimiter::for('reports', fn (Request $r) => Limit::perMinute(10)->by($ip($r)));
        // Un duel interroge l'API chaque seconde.
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(180)->by($key($r)));
    }
}
