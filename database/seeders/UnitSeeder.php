<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            ['name' => 'Gram', 'abbreviation' => 'g'],
            ['name' => 'Mililiter', 'abbreviation' => 'ml'],
            ['name' => 'Pcs', 'abbreviation' => 'pcs'],
            ['name' => 'Lembar', 'abbreviation' => 'lbr'],
            ['name' => 'Pack', 'abbreviation' => 'pack'],
            ['name' => 'Kilogram', 'abbreviation' => 'kg'],
            ['name' => 'Liter', 'abbreviation' => 'L'],
        ];

        foreach ($units as $unit) {
            Unit::updateOrCreate(['abbreviation' => $unit['abbreviation']], $unit);
        }
    }
}
