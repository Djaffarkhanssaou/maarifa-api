<?php

use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Laravel\Sanctum\Sanctum;

return [

    /*
    |--------------------------------------------------------------------
    | Stateful Domains
    |--------------------------------------------------------------------
    | Domaines qui recevront des cookies stateful (utile pour SPA web).
    | Pour Flutter mobile via Bearer Token, ce n'est pas requis mais
    | reste utile si tu ajoutes un frontend web plus tard.
    */
    'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS', 'localhost,localhost:3000,127.0.0.1,127.0.0.1:8000,::1')),

    'guard' => ['web'],

    /*
    |--------------------------------------------------------------------
    | Durée de vie des tokens (en minutes)
    |--------------------------------------------------------------------
    | null = les tokens n'expirent jamais (à ajuster en production)
    */
    'expiration' => null,

    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', ''),

    'middleware' => [
        'verify_csrf_token' => VerifyCsrfToken::class,
        'encrypt_cookies' => Illuminate\Cookie\Middleware\EncryptCookies::class,
    ],

];
