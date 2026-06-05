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
                'name'     => 'Finance Manager',
                'email'    => 'finance@pos.test',
                'password' => Hash::make('password'),
                'role'     => 'finance',
            ],
            [
                'name'     => 'Purchasing Staff',
                'email'    => 'purchasing@pos.test',
                'password' => Hash::make('password'),
                'role'     => 'purchasing',
            ],
            [
                'name'     => 'Kasir Ali',
                'email'    => 'ali@pos.test',
                'password' => Hash::make('password'),
                'role'     => 'cashier',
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
