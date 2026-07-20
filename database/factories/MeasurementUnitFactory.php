<?php

namespace Database\Factories;

use App\Models\MeasurementUnit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MeasurementUnit>
 */
class MeasurementUnitFactory extends Factory
{
    protected $model = MeasurementUnit::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $base = strtoupper(fake()->unique()->lexify('??'));

        return [
            'name' => fake()->unique()->words(2, true),
            'abbreviation' => $base,
            'description' => fake()->boolean(60) ? fake()->sentence() : null,
            'allows_decimal' => fake()->boolean(50),
            'status' => fake()->boolean(80),
            'created_by' => User::query()->inRandomOrder()->value('usu_cod'),
            'updated_by' => User::query()->inRandomOrder()->value('usu_cod'),
        ];
    }
}
