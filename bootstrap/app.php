<?php

use App\Http\Middleware\IsAdmin;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withProviders([App\Providers\AppServiceProvider::class])
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->redirectGuestsTo(fn ($request) => $request->is('api/*') ? null : '/');
        $middleware->alias([
            'checkUser' => RoleMiddleware::class,
            'checkAdmin' => IsAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(fn ($request) => $request->is('api/*') || $request->expectsJson());
        $exceptions->respond(function ($response, $exception, $request) {
            if (! $request->is('api/*') || $response->getStatusCode() < 400) {
                return $response;
            }
            $code = $response->getStatusCode();
            $body = $response instanceof Illuminate\Http\JsonResponse ? $response->getData(true) : [];
            $message = match ($code) {
                401 => 'Unauthenticated.',
                404 => 'Resource not found.',
                429 => 'Too many requests.',
                default => $code >= 500 ? 'Server error.' : ($body['message'] ?? 'Request failed.'),
            };
            $payload = ['status' => 'error', 'code' => $code, 'message' => $message];
            if ($code === 422) {
                $payload['errors'] = $body['errors'] ?? [];
            }
            if (isset($body['available_stock'])) {
                $payload['available_stock'] = $body['available_stock'];
            }
            if ($response instanceof Illuminate\Http\JsonResponse) {
                return $response->setData($payload);
            }

            return response()->json($payload, $code);
        });
    })->create();
