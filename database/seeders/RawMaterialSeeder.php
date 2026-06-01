<?php

namespace Database\Seeders;

use App\Models\RawMaterial;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class RawMaterialSeeder extends Seeder
{
    public function run(): void
    {
        $g    = Unit::where('abbreviation', 'g')->first();
        $ml   = Unit::where('abbreviation', 'ml')->first();
        $pcs  = Unit::where('abbreviation', 'pcs')->first();
        $lbr  = Unit::where('abbreviation', 'lbr')->first();

        $materials = [
            ['name' => 'Kopi Bubuk',   'unit_id' => $g->id,   'stock_qty' => 5000,  'min_stock_qty' => 500,  'cost_per_unit' => 0.20],
            ['name' => 'Susu UHT',     'unit_id' => $ml->id,  'stock_qty' => 10000, 'min_stock_qty' => 1000, 'cost_per_unit' => 0.01],
            ['name' => 'Gula Pasir',   'unit_id' => $g->id,   'stock_qty' => 3000,  'min_stock_qty' => 300,  'cost_per_unit' => 0.01],
            ['name' => 'Es Batu',      'unit_id' => $g->id,   'stock_qty' => 20000, 'min_stock_qty' => 2000, 'cost_per_unit' => 0.001],
            ['name' => 'Roti Tawar',   'unit_id' => $lbr->id, 'stock_qty' => 200,   'min_stock_qty' => 20,   'cost_per_unit' => 1000],
            // Egg can be Pcs
            ['name' => 'Telur Ayam',   'unit_id' => $pcs->id, 'stock_qty' => 100,   'min_stock_qty' => 10,   'cost_per_unit' => 2000],
            ['name' => 'Keripik',      'unit_id' => $g->id,   'stock_qty' => 2000,  'min_stock_qty' => 200,  'cost_per_unit' => 0.05],
            ['name' => 'Cokelat Bubuk','unit_id' => $g->id,   'stock_qty' => 2000,  'min_stock_qty' => 200,  'cost_per_unit' => 0.15],
        ];

        foreach ($materials as $mat) {
            RawMaterial::firstOrCreate(['name' => $mat['name']], $mat);
        }
    }
}
