<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name'     => 'Super Admin',
                'email'    => 'admin@pos.test',
                'password' => Hash::make('password'),
                'role'     => 'super_admin',
            ],
            [
                'name'     => 'Owner',
                'email'    => 'owner@pos.test',
                'password' => Hash::make('password'),
                'role'     => 'owner',
            ],
            [
                'name'     => 'Kasir Ali',
                'email'    => 'ali@pos.test',
                'password' => Hash::make('password'),
                'role'     => 'cashier',
            ],
            [
                'name'     => 'Kasir Budi',
                'email'    => 'budi@pos.test',
                'password' => Hash::make('password'),
                'role'     => 'cashier',
            ],
            [
                'name'     => 'Supervisor SPV',
                'email'    => 'spv@pos.test',
                'password' => Hash::make('password'),
                'role'     => 'supervisor',
            ],
            [
                'name'     => 'Stock Manager',
                'email'    => 'stock@pos.test',
                'password' => Hash::make('password'),
                'role'     => 'stock_manager',
            ],
        ];

        foreach ($users as $data) {
            $role = $data['role'];
            unset($data['role']);

            $user = User::firstOrCreate(['email' => $data['email']], $data);
            $user->assignRole($role);
        }
    }
}
