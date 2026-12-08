<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
        ]);
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Excesso de tentativas (login, cadastro, vínculo): volta para a própria tela com
        // um aviso, em vez de mostrar a página de erro 429 dentro do Inertia.
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if (! $request->header('X-Inertia')) {
                return null;
            }

            $campo = match (true) {
                $request->is('register') => 'register',
                $request->is('vinculos*') => 'vinculo',
                default => 'auth',
            };

            return back()->withErrors([
                $campo => 'Muitas tentativas seguidas. Aguarde um minuto e tente novamente.',
            ]);
        });
    })->create();
