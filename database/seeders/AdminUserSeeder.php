<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@inventory.com'],
            [
                'name'      => 'مدير النظام',
                'phone'     => '01019500621',
                'password'  => Hash::make('admin'),
                'is_active' => true,
            ]
        );
        $admin->assignRole('admin');

        $cashier = User::firstOrCreate(
            ['email' => 'cashier@inventory.com'],
            [
                'name'      => 'الكاشير',
                'phone'     => '01000000001',
                'password'  => Hash::make('admin'),
                'is_active' => true,
            ]
        );
        $cashier->assignRole('cashier');
    }
}
