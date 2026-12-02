<?php

namespace Database\Factories;

use App\Enums\DesignApprovalStatus;
use App\Enums\Role;
use App\Models\Customer;
use App\Models\DesignRevision;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<DesignRevision> */
class DesignRevisionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => function (): int {
                $customer = Customer::factory()->create();
                $admin = User::factory()->create();
                $order = new Order([
                    'title' => 'Pesanan desain uji',
                    'description' => 'Spesifikasi uji',
                    'quantity' => 1,
                    'deadline' => today()->toDateString(),
                ]);
                $order->order_code = 'ORD-'.Str::ulid();
                $order->creator()->associate($admin);
                $customer->orders()->save($order);

                return $order->id;
            },
            'user_id' => User::factory()->state(['role' => Role::Designer->value]),
            'version' => 1,
            'file_path' => Str::uuid().'.pdf',
            'original_filename' => 'desain-uji.pdf',
            'notes' => null,
            'approval_status' => DesignApprovalStatus::Pending,
        ];
    }
}
