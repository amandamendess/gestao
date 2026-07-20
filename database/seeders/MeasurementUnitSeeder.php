<?php

namespace Database\Seeders;

use App\Models\MeasurementUnit;
use Illuminate\Database\Seeder;

class MeasurementUnitSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $units = [
            ['name' => 'Unidade', 'abbreviation' => 'UN', 'allows_decimal' => false],
            ['name' => 'Quilograma', 'abbreviation' => 'KG', 'allows_decimal' => true],
            ['name' => 'Grama', 'abbreviation' => 'G', 'allows_decimal' => true],
            ['name' => 'Litro', 'abbreviation' => 'L', 'allows_decimal' => true],
            ['name' => 'Mililitro', 'abbreviation' => 'ML', 'allows_decimal' => true],
            ['name' => 'Caixa', 'abbreviation' => 'CX', 'allows_decimal' => false],
            ['name' => 'Pacote', 'abbreviation' => 'PCT', 'allows_decimal' => false],
        ];

        foreach ($units as $entry) {
            $existing = MeasurementUnit::withTrashed()
                ->where('abbreviation', $entry['abbreviation'])
                ->first();

            if ($existing) {
                if ($existing->trashed()) {
                    $existing->restore();
                }

                $existing->update([
                    'name' => $entry['name'],
                    'description' => null,
                    'allows_decimal' => $entry['allows_decimal'],
                    'status' => true,
                ]);

                continue;
            }

            MeasurementUnit::create([
                'name' => $entry['name'],
                'abbreviation' => $entry['abbreviation'],
                'description' => null,
                'allows_decimal' => $entry['allows_decimal'],
                'status' => true,
            ]);
        }
    }
}
