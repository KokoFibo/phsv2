<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\NoIndex;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['role' => EnsureRole::class]);
        $middleware->append(NoIndex::class); // every response, including downloads and error pages
        $middleware->web(append: [SetLocale::class, HandleInertiaRequests::class]);
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/dashboard');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Friendly, translated error pages rendered with Inertia (not in debug mode, so developers still see traces).
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();

            if ($e instanceof \Illuminate\Http\Exceptions\PostTooLargeException) {
                return back()->with('toast', ['severity' => 'error', 'detail' => __('The upload is larger than the server allows (post_max_size). Raise the limit in php.ini or run the artisan command instead.')]);
            }

            if ($status === 419) {
                return back()->with('toast', ['severity' => 'warn', 'detail' => __('Your session expired. Please try again.')]);
            }

            if (in_array($status, [403, 404, 429, 500, 503], true) && ! app()->hasDebugModeEnabled() && ! $request->expectsJson()) {
                return Inertia::render('Error', ['status' => $status])->toResponse($request)->setStatusCode($status);
            }

            return $response;
        });
    })->create();
