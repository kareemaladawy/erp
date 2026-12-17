<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\AuditableTrait;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\SelectsExplicitColumns;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Immutable: a payment is never updated once recorded (data-model.md §
 * Payment).
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $invoice_id
 * @property int $amount_minor_units
 */
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use AuditableTrait, BelongsToTenant, HasFactory, SelectsExplicitColumns;

    public const UPDATED_AT = null;

    public const array COLUMNS = ['id', 'tenant_id', 'invoice_id', 'amount_minor_units', 'recorded_by_user_id', 'created_at'];

    protected $fillable = [
        'tenant_id',
        'invoice_id',
        'amount_minor_units',
        'recorded_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'amount_minor_units' => 'integer',
        ];
    }

    protected function auditUserColumn(): ?string
    {
        return 'recorded_by_user_id';
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
