<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ErrorCode;

final class InsufficientStockException extends ApiException
{
    public function __construct(public readonly int $availableQuantity)
    {
        parent::__construct(ErrorCode::InsufficientStock, ['available_quantity' => $availableQuantity]);
    }
}
