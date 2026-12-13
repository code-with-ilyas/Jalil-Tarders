<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder) {
            if (!Auth::hasUser()) {
                return;
            }

            $user = Auth::user();
            if (!$user || $user->isSuperAdmin() || $user->tenant_id === null) {
                return;
            }

            $table = $builder->getModel()->getTable();
            $builder->where($table . '.tenant_id', $user->tenant_id);
        });

        static::creating(function (Model $model) {
            if (!Auth::hasUser()) {
                return;
            }

            $user = Auth::user();
            if (!$user || $user->tenant_id === null) {
                return;
            }

            if (empty($model->tenant_id)) {
                $model->tenant_id = $user->tenant_id;
            }

            if (empty($model->branch_id) && $user->branch_id !== null) {
                $model->branch_id = $user->branch_id;
            }
        });
    }

    public function scopeWithoutTenantScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope('tenant');
    }
}
