<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vacation;

class VacationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['vacations.view', 'vacations.view_own']);
    }

    public function view(User $user, Vacation $vacation): bool
    {
        if ($user->employee?->id === $vacation->employee_id) return true;
        if ($user->hasPermissionTo('vacations.view')) return true;

        // Manager sees team vacations
        return $vacation->employee->manager_id === $user->employee?->id;
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('vacations.create');
    }

    public function approve(User $user, Vacation $vacation): bool
    {
        return $user->hasPermissionTo('vacations.approve');
    }

    public function reject(User $user, Vacation $vacation): bool
    {
        return $user->hasPermissionTo('vacations.reject');
    }
}
