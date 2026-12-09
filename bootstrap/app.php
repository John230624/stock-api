<?php

use App\Exceptions\ApiExceptionRenderer;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Pas de page de connexion à laquelle rediriger : un appel non authentifié à l'API
        // reçoit simplement une erreur 401 au format JSON commun.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Toutes les erreurs de l'API sont rendues au même format JSON,
        // quel que soit l'en-tête Accept envoyé par le client.
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*')) {
                return app(ApiExceptionRenderer::class)->render($e);
            }

            return null;
        });
    })->create();
