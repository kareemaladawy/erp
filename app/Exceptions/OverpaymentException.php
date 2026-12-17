<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ErrorCode;

final class OverpaymentException extends ApiException
{
    public function __construct(public readonly int $outstandingAmountMinorUnits)
    {
        parent::__construct(ErrorCode::Overpayment, ['outstanding_amount_minor_units' => $outstandingAmountMinorUnits]);
    }
}
