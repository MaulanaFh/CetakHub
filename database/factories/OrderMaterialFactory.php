<?php

namespace Database\Factories;

use App\Models\DesignRevision;
use App\Models\Material;
use App\Models\OrderMaterial;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OrderMaterial> */
class OrderMaterialFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => fn () => DesignRevision::factory()->create()->order_id,
            'material_id' => Material::factory(),
            'quantity' => '1.000',
        ];
    }
}
