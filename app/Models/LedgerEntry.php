<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\SelectsExplicitColumns;
use Database\Factories\LedgerEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Immutable: created only in balanced sets by FinanceService
 * (data-model.md § LedgerEntry validation rule).
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $account_id
 * @property int $amount_minor_units
 */
class LedgerEntry extends Model
{
    /** @use HasFactory<LedgerEntryFactory> */
    use BelongsToTenant, HasFactory, SelectsExplicitColumns;

    public const UPDATED_AT = null;

    public const array COLUMNS = ['id', 'tenant_id', 'account_id', 'amount_minor_units', 'reference_type', 'reference_id', 'created_at'];

    protected $fillable = [
        'tenant_id',
        'account_id',
        'amount_minor_units',
        'reference_type',
        'reference_id',
    ];

    protected function casts(): array
    {
        return [
            'amount_minor_units' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
