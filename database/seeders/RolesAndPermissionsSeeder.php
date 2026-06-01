<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Raw Materials
            'raw_materials.view',
            'raw_materials.create',
            'raw_materials.update',
            'raw_materials.delete',
            'raw_materials.adjust',

            // Products
            'products.view',
            'products.create',
            'products.update',
            'products.delete',

            // Cash Registers
            'cash_registers.view_own',
            'cash_registers.view_all',
            'cash_registers.open',
            'cash_registers.close',

            // Transactions
            'transactions.view_own',
            'transactions.view_all',
            'transactions.create',
            'transactions.void',

            // Reports
            'reports.daily_sales',
            'reports.daily_register',
            'reports.daily_sold_products',

            // Users
            'users.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // ─────────────────────────────────────────────────────
        // Roles
        // ─────────────────────────────────────────────────────

        $superAdmin = Role::firstOrCreate(['name' => 'super_admin']);
        $superAdmin->syncPermissions(Permission::all());

        $owner = Role::firstOrCreate(['name' => 'owner']);
        $owner->syncPermissions([
            'raw_materials.view', 'raw_materials.create', 'raw_materials.update',
            'raw_materials.delete', 'raw_materials.adjust',
            'products.view', 'products.create', 'products.update', 'products.delete',
            'cash_registers.view_own', 'cash_registers.view_all',
            'cash_registers.open', 'cash_registers.close',
            'transactions.view_own', 'transactions.view_all',
            'transactions.create', 'transactions.void',
            'reports.daily_sales', 'reports.daily_register', 'reports.daily_sold_products',
        ]);

        $cashier = Role::firstOrCreate(['name' => 'cashier']);
        $cashier->syncPermissions([
            'products.view',
            'cash_registers.view_own', 'cash_registers.open', 'cash_registers.close',
            'transactions.view_own', 'transactions.create',
        ]);

        $supervisor = Role::firstOrCreate(['name' => 'supervisor']);
        $supervisor->syncPermissions([
            'products.view',
            'cash_registers.view_own', 'cash_registers.open', 'cash_registers.close',
            'transactions.view_own', 'transactions.create', 'transactions.void',
        ]);

        $stockManager = Role::firstOrCreate(['name' => 'stock_manager']);
        $stockManager->syncPermissions([
            'raw_materials.view', 'raw_materials.create',
            'raw_materials.update', 'raw_materials.delete', 'raw_materials.adjust',
            'products.view',
        ]);
    }
}
