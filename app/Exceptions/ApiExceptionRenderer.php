<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Turns any exception on /api/* into the shape the rider app expects:
 *   {"message": "...", "reason": "machine_code", "errors": {...}}
 * Messages follow Accept-Language (SetApiLocale).
 */
class ApiExceptionRenderer
{
    public static function render(Throwable $e, Request $request): ?JsonResponse
    {
        return match (true) {
            $e instanceof ApiException => self::json($e->status, $e->reason, $e->getMessage(), $e->errors),
            $e instanceof ValidationException => self::json(422, 'validation', __('api.errors.validation'), $e->errors()),
            $e instanceof AuthenticationException => self::json(401, 'unauthenticated', __('api.errors.unauthenticated')),
            $e instanceof AuthorizationException => self::json(403, 'forbidden', __('api.errors.forbidden')),
            $e instanceof ModelNotFoundException => self::json(404, 'not_found', __('api.errors.not_found')),
            $e instanceof ThrottleRequestsException => self::json(429, 'too_many_requests', __('api.errors.too_many_requests'), [], $e->getHeaders()),
            $e instanceof PostTooLargeException => self::json(413, 'too_large', __('api.errors.too_large')),
            $e instanceof HttpExceptionInterface => self::http($e),
            // Unexpected errors: keep Laravel's debug page locally, a plain message otherwise.
            default => config('app.debug') ? null : self::json(500, 'server_error', __('api.errors.server_error')),
        };
    }

    private static function http(HttpExceptionInterface $e): JsonResponse
    {
        $status = $e->getStatusCode();
        [$reason, $key] = match ($status) {
            403 => ['forbidden', 'forbidden'],
            404 => ['not_found', 'not_found'],
            405 => ['method_not_allowed', 'not_found'],
            429 => ['too_many_requests', 'too_many_requests'],
            default => [$status >= 500 ? 'server_error' : 'http_error', $status >= 500 ? 'server_error' : 'bad_request'],
        };

        return self::json($status, $reason, __('api.errors.' . $key), [], $e->getHeaders());
    }

    private static function json(int $status, string $reason, string $message, array $errors = [], array $headers = []): JsonResponse
    {
        $body = ['message' => $message, 'reason' => $reason];
        if ($errors) {
            $body['errors'] = $errors;
        }

        return response()->json($body, $status, $headers, JSON_UNESCAPED_UNICODE);
    }
}
