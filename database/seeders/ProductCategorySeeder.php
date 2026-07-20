<?php

namespace Database\Seeders;

use App\Models\ProductCategory;
use Illuminate\Database\Seeder;

class ProductCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Alimentos', 'description' => 'Categoria para itens alimenticios'],
            ['name' => 'Bebidas', 'description' => 'Categoria para bebidas em geral'],
            ['name' => 'Higiene', 'description' => 'Categoria para produtos de higiene'],
            ['name' => 'Limpeza', 'description' => 'Categoria para produtos de limpeza'],
            ['name' => 'Eletronicos', 'description' => 'Categoria para itens eletronicos'],
            ['name' => 'Outros', 'description' => 'Categoria para itens diversos'],
        ];

        foreach ($categories as $entry) {
            $existing = ProductCategory::withTrashed()->where('name', $entry['name'])->first();

            if ($existing) {
                if ($existing->trashed()) {
                    $existing->restore();
                }

                $existing->update([
                    'description' => $entry['description'],
                    'status' => true,
                ]);

                continue;
            }

            ProductCategory::create([
                'name' => $entry['name'],
                'description' => $entry['description'],
                'status' => true,
            ]);
        }
    }
}
