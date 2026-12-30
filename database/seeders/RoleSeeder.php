<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * Seed the application roles and permissions.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'permit.create',
            'permit.approve.division',
            'permit.approve.hrd',
            'permit.record-time',
            'report.view',
            'master.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::query()->firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $roles = [
            'karyawan' => [
                'permit.create',
                'report.view',
            ],
            'kepala_divisi' => [
                'permit.approve.division',
                'report.view',
            ],
            'hrd' => [
                'permit.approve.hrd',
                'report.view',
            ],
            'admin' => [
                'permit.record-time',
                'report.view',
                'master.manage',
            ],
        ];

        foreach ($roles as $roleName => $rolePermissions) {
            $role = Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            $role->syncPermissions($rolePermissions);
        }
    }
}
