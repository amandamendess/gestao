<?php

namespace Database\Seeders;

use App\Models\MeasurementUnit;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $userId = User::query()->inRandomOrder()->value('usu_cod');

        $products = [
            [
                'name' => 'Café torrado 500 g',
                'sku' => 'CAF-500G',
                'barcode' => '7891234567890',
                'category' => 'Alimentos',
                'unit' => 'UN',
                'cost_price' => 12.50,
                'sale_price' => 18.90,
                'minimum_stock' => 10,
            ],
            [
                'name' => 'Água mineral 500 ml',
                'sku' => 'AGUA-500ML',
                'barcode' => '7891234567001',
                'category' => 'Bebidas',
                'unit' => 'UN',
                'cost_price' => 1.40,
                'sale_price' => 2.80,
                'minimum_stock' => 24,
            ],
            [
                'name' => 'Papel sulfite A4',
                'sku' => 'PAP-A4-500',
                'barcode' => null,
                'category' => 'Outros',
                'unit' => 'CX',
                'cost_price' => 17.30,
                'sale_price' => 26.00,
                'minimum_stock' => 5,
            ],
            [
                'name' => 'Detergente neutro',
                'sku' => 'DET-500ML',
                'barcode' => '7891234500009',
                'category' => 'Limpeza',
                'unit' => 'UN',
                'cost_price' => 1.90,
                'sale_price' => 3.60,
                'minimum_stock' => 12,
            ],
            [
                'name' => 'Cabo USB-C',
                'sku' => 'CAB-USBC-1M',
                'barcode' => null,
                'category' => 'Eletronicos',
                'unit' => 'UN',
                'cost_price' => 8.90,
                'sale_price' => 19.90,
                'minimum_stock' => 8,
            ],
        ];

        foreach ($products as $entry) {
            $category = ProductCategory::query()->where('name', $entry['category'])->first();
            $unit = MeasurementUnit::query()->where('abbreviation', $entry['unit'])->first();

            if (! $category || ! $unit) {
                continue;
            }

            Product::updateOrCreate(
                ['sku' => $entry['sku']],
                [
                    'name' => $entry['name'],
                    'description' => null,
                    'barcode' => $entry['barcode'],
                    'product_category_id' => $category->id,
                    'measurement_unit_id' => $unit->id,
                    'cost_price' => $entry['cost_price'],
                    'sale_price' => $entry['sale_price'],
                    'minimum_stock' => $entry['minimum_stock'],
                    'status' => true,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                    'usu_cod' => $userId,
                    'prod_name' => $entry['name'],
                    'prod_description' => null,
                    'prod_price' => $entry['sale_price'],
                    'prod_status' => 1,
                    'prod_quantity' => 0,
                    'prod_date_created' => now(),
                ]
            );
        }
    }
}
