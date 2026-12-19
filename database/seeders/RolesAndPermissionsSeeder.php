<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'view products',   'create products', 'edit products',   'delete products',
            'view sales',      'create sales',    'cancel sales',
            'view stock',      'manage stock',
            'view attendance', 'manage attendance',
            'view reports',
            'view suppliers',  'manage suppliers',
            'view purchases',  'create purchases',
            'view categories', 'manage categories',
            'view warehouses', 'manage warehouses',
            'view distributors', 'manage distributors',
            'view transfers', 'manage transfers',
            'manage users',
            'view dashboard',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $roles = [
            'admin' => [
                'display_name' => 'مدير النظام',
                'permissions'  => Permission::all()->pluck('name')->toArray(),
            ],
            'manager' => [
                'display_name' => 'مدير',
                'permissions'  => [
                    'view products', 'edit products',
                    'view sales',    'create sales',
                    'view stock',    'manage stock',
                    'view attendance', 'manage attendance',
                    'view reports',  'view suppliers', 'manage suppliers',
                    'view purchases', 'create purchases', 'view dashboard',
                    'view categories', 'manage categories',
                    'view warehouses', 'manage warehouses',
                    'view distributors', 'manage distributors',
                    'view transfers', 'manage transfers',
                ],
            ],
            'cashier' => [
                'display_name' => 'كاشير',
                'permissions'  => [
                    'view products', 'view sales', 'create sales', 'view distributors', 'view dashboard',
                ],
            ],
            'warehouse' => [
                'display_name' => 'أمين مخزن',
                'permissions'  => [
                    'view products', 'view stock', 'manage stock',
                    'view suppliers', 'view purchases', 'create purchases', 'view dashboard',
                    'view categories', 'manage categories',
                    'view warehouses', 'manage warehouses',
                    'view transfers', 'manage transfers',
                ],
            ],
            'employee' => [
                'display_name' => 'موظف',
                'permissions'  => ['view dashboard'],
            ],
        ];

        foreach ($roles as $name => $data) {
            $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            $role->update(['display_name' => $data['display_name']]);
            $role->syncPermissions($data['permissions']);
        }
    }
}
