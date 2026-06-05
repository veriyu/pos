<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $suppliers = [
            [
                'name' => 'PT Maju Bersama',
                'email' => 'sales@majubersama.com',
                'phone' => '081234567890',
                'address' => 'Jl. Merdeka No. 10, Jakarta',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'CV Sumber Makmur',
                'email' => 'info@sumbermakmur.id',
                'phone' => '081987654321',
                'address' => 'Jl. Pahlawan No. 25, Bandung',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Toko Agen Gula Nasional',
                'email' => 'agen@gula-nasional.co.id',
                'phone' => '0219876543',
                'address' => 'Pasar Induk Kramat Jati, Jakarta',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Distributor Kopi Nusantara',
                'email' => 'order@kopinusantara.com',
                'phone' => '085211223344',
                'address' => 'Jl. Kebon Sirih No. 50, Jakarta',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Supplier Plastik & Packaging',
                'email' => 'sales@plastikpack.com',
                'phone' => '087811223344',
                'address' => 'Kawasan Industri Pulogadung, Jakarta',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        \Illuminate\Support\Facades\DB::table('suppliers')->insert($suppliers);
    }
}
