<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\DTOs\Shared\ErrorData;
use App\Enums\ErrorCode;
use App\Support\ContextKey;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Context;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Converts any exception thrown while serving an API request into the
 * uniform ErrorData envelope with a consistent ErrorCode. Internal error
 * details are never leaked: 5xx responses carry a generic message and the
 * correlation id, and the full stack trace is in the structured logs.
 */
class ApiExceptionRenderer
{
    public function render(Throwable $exception): JsonResponse
    {
        [$code, $details, $message, $headers] = $this->classify($exception);

        Context::add(ContextKey::ERROR_CODE, $code->value);

        $error = new ErrorData(
            code: $code,
            message: $message ?? $code->defaultMessage(),
            details: $details,
            correlationId: Context::get(ContextKey::CORRELATION_ID),
        );

        return new JsonResponse($error, $code->httpStatus(), $headers);
    }

    /**
     * @return array{0: ErrorCode, 1: array<string, mixed>, 2: string|null, 3: array<string, string>}
     */
    private function classify(Throwable $exception): array
    {
        return match (true) {
            $exception instanceof ApiException => [$exception->errorCode, $exception->details, $exception->getMessage(), []],
            $exception instanceof ValidationException => [ErrorCode::ValidationFailed, ['fields' => $exception->errors()], null, []],
            $exception instanceof AuthenticationException => [ErrorCode::Unauthenticated, [], null, []],
            $exception instanceof AuthorizationException => [ErrorCode::Forbidden, [], null, []],
            $exception instanceof ModelNotFoundException => [ErrorCode::ResourceNotFound, [], null, []],
            $exception instanceof HttpExceptionInterface => [
                ErrorCode::fromHttpStatus($exception->getStatusCode()),
                [],
                null,
                $this->stringHeaders($exception->getHeaders()),
            ],
            default => [ErrorCode::InternalError, [], null, []],
        };
    }

    /**
     * @param  array<string, mixed>  $headers
     * @return array<string, string>
     */
    private function stringHeaders(array $headers): array
    {
        return array_map(static fn (mixed $value): string => is_scalar($value) ? (string) $value : '', $headers);
    }
}
