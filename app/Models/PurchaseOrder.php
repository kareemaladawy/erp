<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PurchaseOrderStatus;
use App\Models\Concerns\AuditableTrait;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\SelectsExplicitColumns;
use Database\Factories\PurchaseOrderFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $supplier_id
 * @property PurchaseOrderStatus $status
 * @property int $total_amount_minor_units
 * @property-read Collection<int, PurchaseOrderLine> $lines
 */
class PurchaseOrder extends Model
{
    /** @use HasFactory<PurchaseOrderFactory> */
    use AuditableTrait, BelongsToTenant, HasFactory, SelectsExplicitColumns;

    public const array COLUMNS = [
        'id', 'tenant_id', 'supplier_id', 'status', 'total_amount_minor_units', 'created_by_user_id',
        'updated_by_user_id', 'created_at', 'updated_at',
    ];

    protected $fillable = [
        'tenant_id',
        'supplier_id',
        'status',
        'total_amount_minor_units',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => PurchaseOrderStatus::class,
            'total_amount_minor_units' => 'integer',
        ];
    }

    protected function auditUserColumn(): ?string
    {
        return 'created_by_user_id';
    }

    protected function auditUpdatedByColumn(): ?string
    {
        return 'updated_by_user_id';
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return HasMany<PurchaseOrderLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseOrderLine::class);
    }
}
