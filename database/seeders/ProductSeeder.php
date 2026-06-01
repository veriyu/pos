<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\RawMaterial;
use App\Models\RecipeItem;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $minuman = ProductCategory::where('name', 'Minuman')->first();
        $makanan = ProductCategory::where('name', 'Makanan')->first();
        $snack   = ProductCategory::where('name', 'Snack')->first();

        $kopi      = RawMaterial::where('name', 'Kopi Bubuk')->first();
        $susu      = RawMaterial::where('name', 'Susu UHT')->first();
        $gula      = RawMaterial::where('name', 'Gula Pasir')->first();
        $es        = RawMaterial::where('name', 'Es Batu')->first();
        $roti      = RawMaterial::where('name', 'Roti Tawar')->first();
        $telur     = RawMaterial::where('name', 'Telur Ayam')->first();
        $keripik   = RawMaterial::where('name', 'Keripik')->first();
        $cokelat   = RawMaterial::where('name', 'Cokelat Bubuk')->first();

        $products = [
            [
                'category_id' => $minuman->id,
                'sku'         => 'MNM-001',
                'name'        => 'Kopi Susu',
                'cost_price'  => 6000,
                'sell_price'  => 15000,
                'recipe'      => [
                    ['material' => $kopi,  'qty' => 10],
                    ['material' => $susu,  'qty' => 100],
                    ['material' => $gula,  'qty' => 15],
                    ['material' => $es,    'qty' => 150],
                ],
            ],
            [
                'category_id' => $minuman->id,
                'sku'         => 'MNM-002',
                'name'        => 'Cokelat Panas',
                'cost_price'  => 8000,
                'sell_price'  => 18000,
                'recipe'      => [
                    ['material' => $cokelat, 'qty' => 20],
                    ['material' => $susu,    'qty' => 150],
                    ['material' => $gula,    'qty' => 20],
                ],
            ],
            [
                'category_id' => $makanan->id,
                'sku'         => 'MKN-001',
                'name'        => 'Roti Bakar Telur',
                'cost_price'  => 9000,
                'sell_price'  => 20000,
                'recipe'      => [
                    ['material' => $roti,  'qty' => 2],
                    ['material' => $telur, 'qty' => 2],
                    ['material' => $gula,  'qty' => 5],
                ],
            ],
            [
                'category_id' => $snack->id,
                'sku'         => 'SNK-001',
                'name'        => 'Keripik Crispy',
                'cost_price'  => 5000,
                'sell_price'  => 12000,
                'recipe'      => [
                    ['material' => $keripik, 'qty' => 80],
                ],
            ],
            [
                'category_id' => $minuman->id,
                'sku'         => 'MNM-003',
                'name'        => 'Es Kopi',
                'cost_price'  => 5000,
                'sell_price'  => 13000,
                'recipe'      => [
                    ['material' => $kopi, 'qty' => 15],
                    ['material' => $es,   'qty' => 200],
                    ['material' => $gula, 'qty' => 10],
                ],
            ],
        ];

        foreach ($products as $productData) {
            $recipe = $productData['recipe'];
            unset($productData['recipe']);

            $product = Product::firstOrCreate(['sku' => $productData['sku']], $productData);

            // Update cost_price and sell_price if they already exist
            $product->update([
                'cost_price' => $productData['cost_price'],
                'sell_price' => $productData['sell_price'],
            ]);

            foreach ($recipe as $item) {
                if ($item['material']) {
                    RecipeItem::firstOrCreate(
                        [
                            'product_id'      => $product->id,
                            'raw_material_id' => $item['material']->id,
                        ],
                        ['qty_used' => $item['qty']]
                    );
                }
            }
        }
    }
}
