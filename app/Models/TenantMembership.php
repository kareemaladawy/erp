<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MembershipRole;
use App\Models\Concerns\AuditableTrait;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\SelectsExplicitColumns;
use Database\Factories\TenantMembershipFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $user_id
 * @property MembershipRole $role
 * @property bool $is_active
 * @property-read Tenant $tenant
 * @property-read User $user
 */
class TenantMembership extends Model
{
    /** @use HasFactory<TenantMembershipFactory> */
    use AuditableTrait, BelongsToTenant, HasFactory, SelectsExplicitColumns;

    public const array COLUMNS = [
        'id', 'tenant_id', 'user_id', 'role', 'is_active',
        'performed_by_user_id', 'updated_by_user_id', 'created_at', 'updated_at',
    ];

    protected $fillable = [
        'tenant_id',
        'user_id',
        'role',
        'is_active',
    ];

    protected function auditUpdatedByColumn(): ?string
    {
        return 'updated_by_user_id';
    }

    protected function casts(): array
    {
        return [
            'role' => MembershipRole::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
