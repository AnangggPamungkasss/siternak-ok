<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \Illuminate\Session\Middleware\AuthenticateSession::class,
            \App\Http\Middleware\EnsureUserIsActive::class,
            \App\Http\Middleware\OperatorSessionTimeout::class,
        ]);

        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'operator.timeout' => \App\Http\Middleware\OperatorSessionTimeout::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response, \Throwable $e, \Illuminate\Http\Request $request) {
            if ($response->getStatusCode() === 419 && !$request->expectsJson()) {
                if ($request->is('login')) {
                    if (\Illuminate\Support\Facades\Auth::check() && !\Illuminate\Support\Facades\Auth::user()->isGuest()) {
                        return redirect()->route('dashboard');
                    }

                    return redirect()->route('login')
                        ->withInput($request->except(['password', '_token']))
                        ->with('error', 'Sesi halaman login sempat kedaluwarsa. Token keamanan telah diperbarui otomatis, silakan klik masuk kembali.');
                }

                if ($request->is('logout')) {
                    return redirect()->route('home');
                }

                return redirect()->back()
                    ->withInput($request->except(['password', '_token']))
                    ->with('error', 'Sesi formulir kedaluwarsa. Halaman telah diperbarui, silakan coba kirim ulang.');
            }

            return $response;
        });
    })->create();
