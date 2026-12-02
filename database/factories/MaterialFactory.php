<?php

namespace Database\Factories;

use App\Models\Material;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Material> */
class MaterialFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Bahan uji '.fake()->unique()->numberBetween(1000, 999999),
            'unit' => 'meter',
            'minimum_stock' => Material::ZERO_STOCK,
        ];
    }
}
