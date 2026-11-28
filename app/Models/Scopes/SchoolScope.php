<?php

declare(strict_types=1);

namespace App\Models\Scopes;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * @implements Scope<Model>
 */
class SchoolScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     *
     * @param  Builder<covariant Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (! auth()->check()) {
            return;
        }

        /** @var User $user */
        $user = auth()->user();

        // Super Admin and Committee can view all data
        if ($user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value])) {
            return;
        }

        // Registrant can only view data scoped to their school
        $schoolId = $user->getAttributes()['school_id'] ?? null;
        if ($user->hasRole(UserRole::REGISTRANT->value) && $schoolId !== null) {
            $column = $model->getTable() === 'schools' ? 'id' : 'school_id';
            $builder->where($model->qualifyColumn($column), $schoolId);
        }
    }
}
