<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            UserSeeder::class,
            ProductCategorySeeder::class,
            UnitSeeder::class,
            RawMaterialSeeder::class,
            ProductSeeder::class,
            AccountSeeder::class,
            SupplierSeeder::class,
        ]);
    }
}
