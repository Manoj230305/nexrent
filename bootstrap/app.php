<?php

use App\Http\Middleware\EnsureOwnerApproved;
use App\Http\Middleware\EnsureUserRole;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);

        $middleware->alias([
            'role' => EnsureUserRole::class,
            'owner.approved' => EnsureOwnerApproved::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('super-admin') || $request->is('super-admin/*')) {
                return route('super-admin.login');
            }

            if ($request->is('admin') || $request->is('admin/*')) {
                return route('admin.login');
            }

            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (Response $response, \Throwable $e, Request $request) {
            if ($response->getStatusCode() === 419 && ! $request->expectsJson()) {
                $fallback = match (true) {
                    $request->is('super-admin', 'super-admin/*') => route('super-admin.login'),
                    $request->is('admin', 'admin/*') => route('admin.login'),
                    default => route('home'),
                };

                return redirect()
                    ->back(302, [], $fallback)
                    ->withInput($request->except(['password', 'password_confirmation', 'current_password']))
                    ->withErrors(['email' => 'Your session expired. Please try signing in again.'])
                    ->with('error', 'Your session expired. Please try again.');
            }

            return $response;
        });
    })->create();
