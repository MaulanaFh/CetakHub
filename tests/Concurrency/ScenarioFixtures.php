<?php

namespace Tests\Concurrency;

use App\Enums\DesignApprovalStatus;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Customer;
use App\Models\Material;
use App\Models\Order;
use App\Models\OrderMaterial;
use App\Models\User;
use App\Services\CustomerOrderLifecycle;
use App\Services\DesignManagement;
use App\Services\OrderManagement;
use App\Services\OrderMaterialManagement;
use App\Services\StockLedger;
use Illuminate\Support\Str;

final class ScenarioFixtures
{
    public User $admin;

    public User $designer;

    public User $inventory;

    private int $sequence = 0;

    public function __construct(private string $tag)
    {
        $this->admin = $this->user(Role::Admin);
        $this->designer = $this->user(Role::Designer);
        $this->inventory = $this->user(Role::Inventory);
    }

    public function user(Role $role): User
    {
        $name = $this->label($role->value);

        return User::factory()->create(['name' => $name, 'email' => $name.'@example.test', 'role' => $role->value, 'is_active' => true]);
    }

    public function customer(): Customer
    {
        return Customer::factory()->create(['name' => $this->label('pelanggan'), 'phone' => '08000000000', 'email' => null, 'address' => null]);
    }

    public function material(string $stock = '0', string $unit = 'lembar'): Material
    {
        $material = Material::factory()->create(['name' => $this->label('bahan'), 'unit' => $unit]);
        if ($stock !== '0') {
            app(StockLedger::class)->record($this->inventory, $material->id, self::stockFields($stock));
        }

        return $material->refresh();
    }

    public function order(OrderStatus $status = OrderStatus::Pending, ?Customer $customer = null): Order
    {
        $order = app(CustomerOrderLifecycle::class)->createOrder(($customer ?? $this->customer())->id, $this->admin, $this->orderFields());
        if ($status === OrderStatus::Pending) {
            return $order;
        }

        app(OrderManagement::class)->startDesign($order);
        if ($status === OrderStatus::InDesign) {
            return $order->refresh();
        }

        $designs = app(DesignManagement::class);
        $designs->upload($order, $this->designer, ServiceActions::file($this->tag), null);
        if ($status === OrderStatus::WaitingMaterial) {
            $designs->review($order, $order->latestDesignRevision()->firstOrFail(), $this->admin, DesignApprovalStatus::Approved, null);
        }

        return $order->refresh();
    }

    public function require(Order $order, Material $material, string $quantity): OrderMaterial
    {
        app(OrderMaterialManagement::class)->add($order, $this->inventory, $material->id, $quantity);

        return $order->orderMaterials()->where('material_id', $material->id)->firstOrFail();
    }

    public function confirmation(Order $order): array
    {
        return [
            'action' => 'confirm', 'order' => $order->id, 'actor' => $this->inventory->id,
            'snapshot' => OrderMaterialManagement::snapshot($order->orderMaterials()->get(), $order->latestDesignRevision()->firstOrFail()->id),
        ];
    }

    public function orderFields(): array
    {
        return ['title' => $this->label('pesanan'), 'description' => 'Spesifikasi sintetis', 'quantity' => 1, 'deadline' => today()->toDateString()];
    }

    public static function stockFields(string $quantity, string $type = 'in'): array
    {
        return ['type' => $type, 'quantity' => $quantity, 'notes' => 'Jurnal sintetis', 'idempotency_key' => (string) Str::uuid()];
    }

    private function label(string $label): string
    {
        return $this->tag.'-'.$label.'-'.++$this->sequence;
    }
}
