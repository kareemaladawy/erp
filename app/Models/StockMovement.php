<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StockMovementType;
use App\Models\Concerns\AuditableTrait;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\SelectsExplicitColumns;
use Database\Factories\StockMovementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Immutable: a movement is never updated once created (data-model.md §
 * StockMovement). Only created_at is tracked.
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $stock_item_id
 * @property StockMovementType $type
 * @property int $quantity
 * @property int|null $from_warehouse_id
 * @property int|null $to_warehouse_id
 * @property string|null $source_reference
 */
class StockMovement extends Model
{
    /** @use HasFactory<StockMovementFactory> */
    use AuditableTrait, BelongsToTenant, HasFactory, SelectsExplicitColumns;

    public const UPDATED_AT = null;

    public const array COLUMNS = [
        'id', 'tenant_id', 'stock_item_id', 'type', 'quantity', 'from_warehouse_id', 'to_warehouse_id',
        'source_reference', 'performed_by_user_id', 'created_at',
    ];

    protected $fillable = [
        'tenant_id',
        'stock_item_id',
        'type',
        'quantity',
        'from_warehouse_id',
        'to_warehouse_id',
        'source_reference',
        'performed_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'quantity' => 'integer',
        ];
    }

    protected function auditUserColumn(): ?string
    {
        return 'performed_by_user_id';
    }

    /**
     * @return BelongsTo<StockItem, $this>
     */
    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class);
    }
}
