<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Auth;

/**
 * Stamps the authenticated user on creation and update, for the audit
 * trail required by FR-006: every create, update, and delete is
 * attributable to a user.
 */
trait AuditableTrait
{
    public static function bootAuditableTrait(): void
    {
        static::creating(function ($model): void {
            $column = $model->auditUserColumn();

            if ($column !== null && $model->{$column} === null && Auth::check()) {
                $model->{$column} = Auth::id();
            }
        });

        static::updating(function ($model): void {
            $column = $model->auditUpdatedByColumn();

            if ($column !== null && Auth::check()) {
                $model->{$column} = Auth::id();
            }
        });
    }

    /**
     * The column that records which user performed the create action.
     * Override on the model if it differs from "performed_by_user_id".
     */
    protected function auditUserColumn(): ?string
    {
        return 'performed_by_user_id';
    }

    /**
     * The column that records which user performed the most recent
     * update. Override on the model to enable update-stamping; returns
     * null (disabled) by default since not every model is ever updated.
     */
    protected function auditUpdatedByColumn(): ?string
    {
        return null;
    }
}
