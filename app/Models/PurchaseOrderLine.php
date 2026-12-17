<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\AuditableTrait;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\SelectsExplicitColumns;
use Database\Factories\PurchaseOrderLineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $purchase_order_id
 * @property int $stock_item_id
 * @property int $ordered_quantity
 * @property int $received_quantity
 * @property int $destination_warehouse_id
 * @property int $unit_price_minor_units
 */
class PurchaseOrderLine extends Model
{
    /** @use HasFactory<PurchaseOrderLineFactory> */
    use AuditableTrait, BelongsToTenant, HasFactory, SelectsExplicitColumns;

    public const array COLUMNS = [
        'id', 'tenant_id', 'purchase_order_id', 'stock_item_id', 'ordered_quantity', 'received_quantity',
        'destination_warehouse_id', 'unit_price_minor_units', 'updated_by_user_id', 'created_at', 'updated_at',
    ];

    protected $fillable = [
        'tenant_id',
        'purchase_order_id',
        'stock_item_id',
        'ordered_quantity',
        'received_quantity',
        'destination_warehouse_id',
        'unit_price_minor_units',
    ];

    protected function auditUserColumn(): ?string
    {
        return null;
    }

    protected function auditUpdatedByColumn(): ?string
    {
        return 'updated_by_user_id';
    }

    protected function casts(): array
    {
        return [
            'ordered_quantity' => 'integer',
            'received_quantity' => 'integer',
            'unit_price_minor_units' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<PurchaseOrder, $this>
     */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function remainingQuantity(): int
    {
        return $this->ordered_quantity - $this->received_quantity;
    }
}
