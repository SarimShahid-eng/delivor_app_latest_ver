<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Same behaviour as the legacy App\Http\Kernel.

        // Legacy web group also ran CheckIfUserIsActive on every request.
        $middleware->web(append: [
            \App\Http\Middleware\CheckIfUserIsActive::class,
        ]);

        // Legacy api group: throttle:60,1 + bindings.
        $middleware->api(prepend: [
            'throttle:60,1',
        ]);

        $middleware->alias([
            'is_admin' => \App\Http\Middleware\IsAdmin::class,
            'is_manager_or_admin' => \App\Http\Middleware\IsBranchManagerOrAdmin::class,
            'basicAuth' => \App\Http\Middleware\BasicAuth::class,
            'customerActive' => \App\Http\Middleware\CheckCustomerActive::class,
        ]);

        // Legacy Authenticate middleware redirected guests to the login route.
        $middleware->redirectGuestsTo(fn() => route('login'));
        // Logged-in admins that open /login are sent to the dashboard.
        $middleware->redirectUsersTo(fn() => route('admin.home'));

        // Legacy TrimStrings exceptions.
        $middleware->trimStrings(except: [
            'password',
            'password_confirmation',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash([
            'password',
            'password_confirmation',
            'current_password',
        ]);

        // Legacy App\Exceptions\Handler::render(): every exception on a request
        // that wants JSON was answered with {"error": message} and HTTP 404.
        // The admin JS (custom.js -> ajaxErrorHandling) and the mobile app rely
        // on this shape, so it is kept exactly.
        $exceptions->render(function (\Throwable $e, Request $request) {
            // GRK AFRIDI — 2026-12-07 — maintenance mode, Rule 1: the old app
            // (Laravel 6) threw MaintenanceModeException whose message was the
            // `message` of the down file (empty by default). Laravel 13 uses the
            // text "Service Unavailable" instead, so the mobile app would have
            // received a different body. Keep the old answers exactly:
            //   JSON request  -> {"error": ""} with HTTP 404 (old Handler::render)
            //   other /api/*  -> the old 503 HTML page with HTTP 503
            if (
                $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface
                && $e->getStatusCode() === 503 && app()->isDownForMaintenance()
            ) {
                try {
                    $message = (string) (app()->maintenanceMode()->data()['message'] ?? '');
                } catch (\Throwable) {
                    $message = '';
                }
                if ($request->wantsJson()) {
                    return response(['error' => $message], 404);
                }
                if ($request->is('api/*')) {
                    return response()->view('errors.legacy.503', ['message' => $message], 503, $e->getHeaders());
                }

                return null;
            }

            if ($request->wantsJson()) {
                return response([
                    'error' => $e->getMessage(),
                ], 404);
            }

            return null;
        });
    })->create()
    // The web root folder is "system" (renamed from "public"). Falls back to "public" if it was not renamed.
    // public_path(), asset paths, uploads and artisan commands all follow this.
    ->usePublicPath(is_dir(dirname(__DIR__) . '/system') ? dirname(__DIR__) . '/system' : dirname(__DIR__) . '/public');
