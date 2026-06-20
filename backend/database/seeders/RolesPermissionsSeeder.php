<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = config('humanflow.permissions', []);

        foreach ($permissions as $name => $description) {
            Permission::firstOrCreate(
                ['name' => $name, 'guard_name' => 'web'],
                ['description' => $description]
            );
        }

        // ── Admin: all permissions ────────────────────────────────────────
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->syncPermissions(Permission::all());

        // ── RH ───────────────────────────────────────────────────────────
        $hr = Role::firstOrCreate(['name' => 'hr', 'guard_name' => 'web']);
        $hr->syncPermissions([
            'employees.view', 'employees.create', 'employees.update', 'employees.view_salary',
            'departments.view', 'departments.create', 'departments.update',
            'positions.view', 'positions.create', 'positions.update',
            'vacations.view', 'vacations.create', 'vacations.approve', 'vacations.reject',
            'evaluations.view', 'evaluations.create', 'evaluations.update',
            'documents.view', 'documents.upload', 'documents.delete',
            'reports.view', 'reports.export',
            'audit.view',
        ]);

        // ── Manager ──────────────────────────────────────────────────────
        $manager = Role::firstOrCreate(['name' => 'manager', 'guard_name' => 'web']);
        $manager->syncPermissions([
            'employees.view', 'employees.manage_team',
            'departments.view',
            'positions.view',
            'vacations.view', 'vacations.approve', 'vacations.reject',
            'evaluations.view', 'evaluations.create',
            'documents.view',
            'reports.view',
        ]);

        // ── Employee ─────────────────────────────────────────────────────
        $employee = Role::firstOrCreate(['name' => 'employee', 'guard_name' => 'web']);
        $employee->syncPermissions([
            'employees.view_own',
            'departments.view',
            'positions.view',
            'vacations.view_own', 'vacations.create',
            'evaluations.view',
            'documents.view',
        ]);

        $this->command->info('Roles and permissions seeded.');
    }
}
