<?php

declare(strict_types=1);

namespace App\Enums;

use Symfony\Component\HttpFoundation\Response;

/**
 * The single catalogue of error codes returned by every endpoint as
 * `error.code`. The value is stable and is the reference clients use to
 * look up a localized message; `message` in the response body is an
 * English fallback only.
 */
enum ErrorCode: string
{
    case ValidationFailed = 'VALIDATION_FAILED';
    case Unauthenticated = 'UNAUTHENTICATED';
    case InvalidCredentials = 'INVALID_CREDENTIALS';
    case Forbidden = 'FORBIDDEN';
    case NoActiveMembership = 'NO_ACTIVE_MEMBERSHIP';
    case ResourceNotFound = 'RESOURCE_NOT_FOUND';
    case MethodNotAllowed = 'METHOD_NOT_ALLOWED';
    case RequestInProgress = 'REQUEST_IN_PROGRESS';
    case IdempotencyKeyMismatch = 'IDEMPOTENCY_KEY_MISMATCH';
    case InsufficientStock = 'INSUFFICIENT_STOCK';
    case Overpayment = 'OVERPAYMENT';
    case OverReceipt = 'OVER_RECEIPT';
    case TooManyRequests = 'TOO_MANY_REQUESTS';
    case ServiceUnavailable = 'SERVICE_UNAVAILABLE';
    case InternalError = 'INTERNAL_ERROR';

    public function httpStatus(): int
    {
        return match ($this) {
            self::ValidationFailed,
            self::IdempotencyKeyMismatch,
            self::InsufficientStock,
            self::Overpayment,
            self::OverReceipt => Response::HTTP_UNPROCESSABLE_ENTITY,
            self::Unauthenticated, self::InvalidCredentials => Response::HTTP_UNAUTHORIZED,
            self::Forbidden, self::NoActiveMembership => Response::HTTP_FORBIDDEN,
            self::ResourceNotFound => Response::HTTP_NOT_FOUND,
            self::MethodNotAllowed => Response::HTTP_METHOD_NOT_ALLOWED,
            self::RequestInProgress => Response::HTTP_CONFLICT,
            self::TooManyRequests => Response::HTTP_TOO_MANY_REQUESTS,
            self::ServiceUnavailable => Response::HTTP_SERVICE_UNAVAILABLE,
            self::InternalError => Response::HTTP_INTERNAL_SERVER_ERROR,
        };
    }

    public function defaultMessage(): string
    {
        return match ($this) {
            self::ValidationFailed => 'The given data was invalid.',
            self::Unauthenticated => 'Authentication is required.',
            self::InvalidCredentials => 'The provided credentials are incorrect.',
            self::Forbidden => 'You are not allowed to perform this action.',
            self::NoActiveMembership => 'No active tenant membership found for this user.',
            self::ResourceNotFound => 'The requested resource was not found.',
            self::MethodNotAllowed => 'The HTTP method is not allowed for this endpoint.',
            self::RequestInProgress => 'An identical request is already being processed. Please wait before retrying.',
            self::IdempotencyKeyMismatch => 'This idempotency key was already used with a different request.',
            self::InsufficientStock => 'Insufficient stock at the source warehouse.',
            self::Overpayment => 'The payment exceeds the outstanding balance.',
            self::OverReceipt => 'The receipt exceeds the remaining ordered quantity.',
            self::TooManyRequests => 'Too many requests. Please slow down.',
            self::ServiceUnavailable => 'The service is temporarily unavailable.',
            self::InternalError => 'An unexpected error occurred.',
        };
    }

    public static function fromHttpStatus(int $status): self
    {
        return match ($status) {
            Response::HTTP_UNAUTHORIZED => self::Unauthenticated,
            Response::HTTP_FORBIDDEN => self::Forbidden,
            Response::HTTP_NOT_FOUND => self::ResourceNotFound,
            Response::HTTP_METHOD_NOT_ALLOWED => self::MethodNotAllowed,
            Response::HTTP_CONFLICT => self::RequestInProgress,
            Response::HTTP_UNPROCESSABLE_ENTITY => self::ValidationFailed,
            Response::HTTP_TOO_MANY_REQUESTS => self::TooManyRequests,
            Response::HTTP_SERVICE_UNAVAILABLE => self::ServiceUnavailable,
            default => self::InternalError,
        };
    }
}
