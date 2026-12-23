<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\ApplySettings;
use App\Http\Middleware\AuditMiddleware;
use App\Http\Middleware\OnlinePlayMiddleware;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SpaceMiddleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Render reçoit le HTTPS et transmet la vraie adresse du joueur. Le nom du site, lui, n'est pas repris.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
        $middleware->append(SecurityHeaders::class);
        $middleware->redirectGuestsTo(fn () => null); // API seule : pas de page de connexion
        $middleware->api(prepend: [ApplySettings::class]);
        // Le rôle est vérifié avant de chercher la question ou le joueur visé.
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: AdminMiddleware::class,
        );
        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'audit' => AuditMiddleware::class,
            'online' => OnlinePlayMiddleware::class,
            'space' => SpaceMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(fn ($request) => $request->is('api/*'));
        $exceptions->render(fn (AuthenticationException $e, $request) => $request->is('api/*')
            ? response()->json(['message' => 'Connecte-toi pour continuer.'], 401) : null);
    })->create();
