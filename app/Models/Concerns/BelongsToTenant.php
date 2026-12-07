<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Scopes every query to the signed-in user's bakery and stamps tenant_id on create.
 * Public pages (no user) and the platform admin (no tenant) are not scoped: filter explicitly there.
 */
trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $query) {
            if ($id = static::currentTenantId()) {
                $query->where($query->getModel()->getTable().'.tenant_id', $id);
            }
        });

        static::creating(function ($model) {
            if (! $model->tenant_id && ($id = static::currentTenantId())) {
                $model->tenant_id = $id;
            }
        });
    }

    public static function currentTenantId(): ?int
    {
        return auth()->hasUser() ? auth()->user()->tenant_id : null;
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
