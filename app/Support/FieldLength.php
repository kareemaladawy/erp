<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Realistic maximum lengths for string columns. Shared by migrations and
 * Form Request validation so the two can never drift apart.
 */
final class FieldLength
{
    public const int PERSON_NAME = 100;

    /** RFC 5321 maximum forward-path length. */
    public const int EMAIL = 254;

    public const int COMPANY_NAME = 150;

    public const int ACCOUNT_NAME = 100;

    public const int COUNTERPARTY_NAME = 150;

    public const int SUPPLIER_NAME = 150;

    public const int WAREHOUSE_NAME = 100;

    public const int STOCK_ITEM_CODE = 50;

    public const int STOCK_ITEM_DESCRIPTION = 500;

    public const int UNIT_OF_MEASURE = 20;

    public const int SOURCE_REFERENCE = 100;

    public const int MORPH_TYPE = 100;

    /** bcrypt/argon hashes are at most ~100 chars. */
    public const int PASSWORD_HASH = 255;

    public const int PASSWORD_MIN = 8;

    public const int PASSWORD_MAX = 72;

    public const int TOKEN_NAME = 100;

    /** Sanctum stores the SHA-256 hex digest of the token. */
    public const int TOKEN_HASH = 64;

    public const int IDEMPOTENCY_KEY = 100;

    public const int CORRELATION_ID = 64;
}
