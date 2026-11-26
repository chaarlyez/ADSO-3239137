<?php

use App\Infrastructure\Http\Middleware\AuthenticateToken;
use App\Infrastructure\Http\Middleware\EnsureRole;
use App\Infrastructure\Http\Support\ErrorResponder;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Alias de los middleware de seguridad (architecture §7, CA-01.3).
        $middleware->alias([
            'auth.token' => AuthenticateToken::class,
            'role' => EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Las excepciones de negocio son resultados esperados (409, 422, 404…), no fallos del
        // sistema: no se registran en el log, solo se traducen al cuerpo de error (RNF-4).
        $exceptions->dontReport([
            \App\Application\Exception\ApplicationException::class,
            \App\Domain\Shared\DomainException::class,
        ]);

        // Manejador global: toda excepción sale con el cuerpo de error único del contrato
        // (RNF-4, §2). Es el único sitio que decide el código HTTP (tarea T-19).
        $exceptions->render(function (\Throwable $e, $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return ErrorResponder::render($e);
            }

            return null;
        });
    })->create();
