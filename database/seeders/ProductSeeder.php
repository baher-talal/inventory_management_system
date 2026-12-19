<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Category;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $cat = Category::first();
        $catId = $cat ? $cat->id : null;

        $products = [
            ['name' => 'لاب توب ديل',    'sku' => 'LAP-001', 'quantity' => 15, 'min_quantity' => 3,  'price' => 15000, 'cost' => 12000, 'unit' => 'جهاز'],
            ['name' => 'طابعة HP',        'sku' => 'PRT-001', 'quantity' => 8,  'min_quantity' => 2,  'price' => 3500,  'cost' => 2800,  'unit' => 'جهاز'],
            ['name' => 'كرتونة ورق A4',  'sku' => 'PAP-001', 'quantity' => 4,  'min_quantity' => 10, 'price' => 120,   'cost' => 90,    'unit' => 'كرتونة'],
            ['name' => 'قلم حبر أزرق',   'sku' => 'PEN-001', 'quantity' => 200,'min_quantity' => 50, 'price' => 3,     'cost' => 1.5,   'unit' => 'قلم'],
            ['name' => 'ماوس لاسلكي',    'sku' => 'MOU-001', 'quantity' => 20, 'min_quantity' => 5,  'price' => 250,   'cost' => 180,   'unit' => 'قطعة'],
            ['name' => 'فلاشة USB 32GB', 'sku' => 'USB-001', 'quantity' => 50, 'min_quantity' => 10, 'price' => 85,    'cost' => 55,    'unit' => 'قطعة'],
        ];

        foreach ($products as $p) {
            Product::firstOrCreate(
                ['sku' => $p['sku']],
                array_merge($p, ['category_id' => $catId])
            );
        }
    }
}
