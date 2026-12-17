<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ErrorCode;

final class OverReceiptException extends ApiException
{
    public function __construct(public readonly int $remainingQuantity)
    {
        parent::__construct(ErrorCode::OverReceipt, ['remaining_quantity' => $remainingQuantity]);
    }
}
