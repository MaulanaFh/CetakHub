<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\Material;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<StockMovement> */
class StockMovementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'material_id' => Material::factory(),
            'user_id' => User::factory()->state(['role' => Role::Inventory->value]),
            'type' => StockMovementType::In,
            'quantity' => '1.000',
            'stock_before' => '0.000',
            'stock_after' => '1.000',
            'notes' => 'Penerimaan bahan uji',
            'idempotency_key' => (string) Str::uuid(),
        ];
    }
}
