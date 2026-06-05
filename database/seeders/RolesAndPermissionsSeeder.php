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

        // ─────────────────────────────────────────────────────
        // Define all permissions
        // ─────────────────────────────────────────────────────
        $permissions = [
            // Master Data
            'master.view', 'master.create', 'master.update', 'master.delete',

            // Finance Module
            'finance.view', 'finance.create', 'finance.update', 'finance.delete',

            // Purchasing Module
            'purchasing.view', 'purchasing.create', 'purchasing.update', 'purchasing.delete',

            // Sales Module (Kasir)
            'sales.view', 'sales.create', 'sales.update', 'sales.delete',

            // Reports
            'reports.view',

            // Settings & Users
            'settings.manage',
            'users.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // ─────────────────────────────────────────────────────
        // Define Roles & Assign Permissions
        // ─────────────────────────────────────────────────────

        $super_admin = Role::firstOrCreate(['name' => 'super_admin']);
        $super_admin->syncPermissions(Permission::all());

        $owner = Role::firstOrCreate(['name' => 'owner']);
        $owner->syncPermissions(Permission::all()); // Assuming Owner has full access like Admin

        $finance = Role::firstOrCreate(['name' => 'finance']);
        $finance->syncPermissions([
            'finance.view', 'finance.create', 'finance.update', 'finance.delete',
            'reports.view',
            'master.view', // Can view master data (e.g. accounts, products)
        ]);

        $purchasing = Role::firstOrCreate(['name' => 'purchasing']);
        $purchasing->syncPermissions([
            'purchasing.view', 'purchasing.create', 'purchasing.update', 'purchasing.delete',
            'master.view', // View products/materials
        ]);

        $cashier = Role::firstOrCreate(['name' => 'cashier']);
        $cashier->syncPermissions([
            'sales.view', 'sales.create', 'sales.update', 'sales.delete',
            'master.view', // View products
        ]);
    }
}
