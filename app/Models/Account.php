<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AccountType;
use App\Models\Concerns\AuditableTrait;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\SelectsExplicitColumns;
use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The balance is not stored: it is the sum of the account's posted ledger
 * entries (data-model.md § Account), computed by LedgerEntryRepository.
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $name
 * @property AccountType $type
 * @property bool $is_active
 */
class Account extends Model
{
    /** @use HasFactory<AccountFactory> */
    use AuditableTrait, BelongsToTenant, HasFactory, SelectsExplicitColumns;

    public const array COLUMNS = [
        'id', 'tenant_id', 'name', 'type', 'is_active', 'performed_by_user_id', 'updated_by_user_id', 'created_at', 'updated_at',
    ];

    protected $fillable = [
        'tenant_id',
        'name',
        'type',
        'is_active',
    ];

    protected function auditUpdatedByColumn(): ?string
    {
        return 'updated_by_user_id';
    }

    protected function casts(): array
    {
        return [
            'type' => AccountType::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<LedgerEntry, $this>
     */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }
}
