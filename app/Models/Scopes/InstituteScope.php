<?php

namespace App\Models\Scopes;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class InstituteScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $context = app(TenantContext::class);
        if ($context->bypass() || !$context->id()) {
            return;
        }

        $column = $model->qualifyColumn('institute_id');
        if ($model->getTable() === 'roles') {
            // System roles are global templates; custom roles belong to one institute.
            $builder->where(fn (Builder $query) => $query->where($column, $context->id())->orWhereNull($column));
            return;
        }

        $builder->where($column, $context->id());
    }
}
