<?php

declare(strict_types=1);

namespace App\Repositories\Finance;

use App\Models\Payment;

class PaymentRepository
{
    public function create(int $tenantId, int $invoiceId, int $amountMinorUnits, int $recordedByUserId): Payment
    {
        return Payment::query()->create([
            'tenant_id' => $tenantId,
            'invoice_id' => $invoiceId,
            'amount_minor_units' => $amountMinorUnits,
            'recorded_by_user_id' => $recordedByUserId,
        ]);
    }
}
