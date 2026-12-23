<?php

declare(strict_types=1);

use App\Http\Middleware\AttachRequestId;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/');

        $middleware->appendToGroup('api', [
            AttachRequestId::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e): bool {
            return $request->is('api/*') || $request->expectsJson();
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $requestId = (string) ($request->attributes->get('request_id') ?? Str::uuid()->toString());

            if ($e instanceof ValidationException) {
                return response()->json([
                    'error' => [
                        'code' => 'VALIDATION_ERROR',
                        'message' => $e->getMessage(),
                        'details' => $e->errors(),
                    ],
                    'request_id' => $requestId,
                ], $e->status)->header('X-Request-Id', $requestId);
            }

            if ($e instanceof AuthenticationException) {
                return response()->json([
                    'error' => [
                        'code' => 'UNAUTHENTICATED',
                        'message' => $e->getMessage() ?: 'Phiên đăng nhập không hợp lệ.',
                    ],
                    'request_id' => $requestId,
                ], 401)->header('X-Request-Id', $requestId);
            }

            if ($e instanceof AuthorizationException) {
                return response()->json([
                    'error' => [
                        'code' => 'FORBIDDEN',
                        'message' => $e->getMessage() ?: 'Bạn không có quyền thực hiện thao tác này.',
                    ],
                    'request_id' => $requestId,
                ], 403)->header('X-Request-Id', $requestId);
            }

            if ($e instanceof ModelNotFoundException) {
                return response()->json([
                    'error' => [
                        'code' => 'NOT_FOUND',
                        'message' => 'Không tìm thấy tài nguyên yêu cầu.',
                    ],
                    'request_id' => $requestId,
                ], 404)->header('X-Request-Id', $requestId);
            }

            if ($e instanceof HttpExceptionInterface) {
                return response()->json([
                    'error' => [
                        'code' => 'HTTP_'.$e->getStatusCode(),
                        'message' => $e->getMessage() ?: 'Yêu cầu không hợp lệ.',
                    ],
                    'request_id' => $requestId,
                ], $e->getStatusCode(), $e->getHeaders())->header('X-Request-Id', $requestId);
            }

            return null;
        });
    })->create();
