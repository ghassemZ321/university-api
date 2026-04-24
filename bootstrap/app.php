<?php

use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\VerifierCompteActif;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__ . '/../routes/api.php',
        apiPrefix: 'api',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role'  => RoleMiddleware::class,
            'actif' => VerifierCompteActif::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Throwable $e, $request) {

            if ($e instanceof ValidationException) {
                return response()->json([
                    'message' => 'Données invalides.',
                    'erreurs' => $e->errors(),
                ], 422);
            }

            if ($e instanceof AuthenticationException) {
                return response()->json(['message' => 'Non authentifié.'], 401);
            }

            if ($e instanceof ModelNotFoundException) {
                return response()->json(['message' => 'Ressource introuvable.'], 404);
            }

            if ($e instanceof NotFoundHttpException) {
                return response()->json(['message' => 'Route introuvable.'], 404);
            }

            if ($e instanceof AccessDeniedHttpException) {
                return response()->json(['message' => 'Accès refusé.'], 403);
            }

            if ($request->is('api/*') || $request->wantsJson()) {
                return response()->json([
                    'message' => config('app.debug') ? $e->getMessage() : 'Erreur serveur.',
                ], 500);
            }
        });
    })->create();