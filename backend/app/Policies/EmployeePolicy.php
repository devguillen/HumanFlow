<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;

class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['employees.view', 'employees.manage_team', 'employees.view_own']);
    }

    public function view(User $user, Employee $employee): bool
    {
        // Own profile
        if ($user->employee?->id === $employee->id) return true;

        // Manager sees their team
        if ($user->hasPermissionTo('employees.manage_team')) {
            return $employee->manager_id === $user->employee?->id;
        }

        return $user->hasPermissionTo('employees.view');
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hr']);
    }

    public function update(User $user, Employee $employee): bool
    {
        if ($user->hasAnyRole(['admin', 'hr'])) return true;

        // Manager can update team members
        if ($user->hasPermissionTo('employees.manage_team')) {
            return $employee->manager_id === $user->employee?->id;
        }

        return false;
    }

    public function delete(User $user, Employee $employee): bool
    {
        return $user->hasRole('admin');
    }

    public function terminate(User $user, Employee $employee): bool
    {
        return $user->hasAnyRole(['admin', 'hr']);
    }
}
