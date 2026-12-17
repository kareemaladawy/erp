<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InvoiceDirection;
use App\Enums\InvoiceStatus;
use App\Models\Concerns\AuditableTrait;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\SelectsExplicitColumns;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $tenant_id
 * @property InvoiceDirection $direction
 * @property string $counterparty_name
 * @property int $total_amount_minor_units
 * @property int $outstanding_amount_minor_units
 * @property InvoiceStatus $status
 */
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use AuditableTrait, BelongsToTenant, HasFactory, SelectsExplicitColumns;

    public const array COLUMNS = [
        'id', 'tenant_id', 'direction', 'counterparty_name', 'total_amount_minor_units', 'outstanding_amount_minor_units',
        'status', 'performed_by_user_id', 'updated_by_user_id', 'created_at', 'updated_at',
    ];

    protected $fillable = [
        'tenant_id',
        'direction',
        'counterparty_name',
        'total_amount_minor_units',
        'outstanding_amount_minor_units',
        'status',
    ];

    protected function auditUpdatedByColumn(): ?string
    {
        return 'updated_by_user_id';
    }

    protected function casts(): array
    {
        return [
            'direction' => InvoiceDirection::class,
            'status' => InvoiceStatus::class,
            'total_amount_minor_units' => 'integer',
            'outstanding_amount_minor_units' => 'integer',
        ];
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
