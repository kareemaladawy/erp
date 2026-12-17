<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\AuditableTrait;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\SelectsExplicitColumns;
use Database\Factories\StockItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * On-hand quantities are derived from stock movements (data-model.md §
 * StockItem) and computed by StockMovementRepository with SQL aggregates.
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $code
 * @property string $description
 * @property string $unit_of_measure
 * @property int|null $low_stock_threshold
 * @property bool $is_active
 */
class StockItem extends Model
{
    /** @use HasFactory<StockItemFactory> */
    use AuditableTrait, BelongsToTenant, HasFactory, SelectsExplicitColumns;

    public const array COLUMNS = [
        'id', 'tenant_id', 'code', 'description', 'unit_of_measure', 'low_stock_threshold', 'is_active',
        'performed_by_user_id', 'updated_by_user_id', 'created_at', 'updated_at',
    ];

    protected $fillable = [
        'tenant_id',
        'code',
        'description',
        'unit_of_measure',
        'low_stock_threshold',
        'is_active',
    ];

    protected function auditUpdatedByColumn(): ?string
    {
        return 'updated_by_user_id';
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'low_stock_threshold' => 'integer',
        ];
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
