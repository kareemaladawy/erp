<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\AuditableTrait;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\SelectsExplicitColumns;
use Database\Factories\SupplierFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $tenant_id
 * @property string $name
 * @property bool $is_active
 */
class Supplier extends Model
{
    /** @use HasFactory<SupplierFactory> */
    use AuditableTrait, BelongsToTenant, HasFactory, SelectsExplicitColumns;

    public const array COLUMNS = ['id', 'tenant_id', 'name', 'is_active', 'performed_by_user_id', 'updated_by_user_id', 'created_at', 'updated_at'];

    protected $fillable = [
        'tenant_id',
        'name',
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
        ];
    }
}
