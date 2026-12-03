<?php

namespace Tests\Feature;

use App\Enums\DesignApprovalStatus;
use App\Enums\OrderStatus;
use App\Enums\ProductionStatus;
use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\DesignRevision;
use App\Models\Material;
use App\Models\Order;
use App\Models\OrderMaterial;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class OrderMaterialManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_can_add_edit_and_remove_needs_without_reserving_or_deducting_stock(): void
    {
        $this->signIn(Role::Inventory);
        $order = $this->order();
        $first = $this->material('6.111');
        $second = $this->material('1.000');
        $this->add($order, $first, '3.111');
        $this->add($order, $second, '2.000');
        $this->assertDatabaseCount('order_materials', 2);
        $this->get(route('orders.show', $order))->assertOk()->assertSee('Stok tersedia')->assertSee('Kekurangan')
            ->assertSee('Stok saat ini belum cukup untuk semua kebutuhan.');
        $row = $order->orderMaterials()->where('material_id', $first->id)->sole();
        $this->patch(route('orders.materials.update', [$order, $row]), ['quantity' => '4.123'])->assertSessionHasNoErrors();
        $this->assertSame('4.123', $row->refresh()->quantity);
        $other = $order->orderMaterials()->where('material_id', $second->id)->sole();
        $this->delete(route('orders.materials.destroy', [$order, $other]))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('order_materials', ['id' => $other->id]);
        $this->get(route('orders.show', $order))->assertOk()->assertSee('Stok saat ini cukup untuk semua kebutuhan.');
        $this->assertSame('6.111', $first->refresh()->current_stock);
        $this->assertSame('1.000', $second->refresh()->current_stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_invalid_duplicate_and_archived_material_needs_are_rejected(): void
    {
        $this->signIn(Role::Inventory);
        $order = $this->order();
        $whole = Material::factory()->create(['unit' => 'lembar']);
        $archived = Material::factory()->create();
        $archived->delete();
        $url = route('orders.materials.store', $order);
        $this->add($order, $whole, '2');

        foreach ([$whole->id, $archived->id, 99999] as $materialId) {
            $this->postJson($url, ['material_id' => $materialId, 'quantity' => '2'])
                ->assertUnprocessable()->assertJsonValidationErrors('material_id');
        }
        $row = $order->orderMaterials()->sole();
        foreach (['0', '-1', '1.001', '1.0001', '100000000000.000'] as $quantity) {
            $this->patchJson(route('orders.materials.update', [$order, $row]), ['quantity' => $quantity])
                ->assertUnprocessable()->assertJsonValidationErrors('quantity');
        }
        $this->patchJson(route('orders.materials.update', [$order, $row]), ['quantity' => '2', 'material_id' => $archived->id])
            ->assertUnprocessable()->assertJsonValidationErrors('material_id');
        $this->assertDatabaseCount('order_materials', 1);
        $this->assertSame('2.000', $row->refresh()->quantity);
    }

    public function test_requirements_schema_rejects_duplicate_material_ids(): void
    {
        $row = OrderMaterial::factory()->create();
        $this->expectException(QueryException::class);
        OrderMaterial::factory()->for($row->order)->for($row->material)->create();
    }

    public function test_latest_balance_is_checked_and_one_shortage_blocks_the_entire_issue(): void
    {
        $this->signIn(Role::Inventory);
        $order = $this->order();
        $first = $this->material('3.000');
        $second = $this->material('3.000');
        $this->add($order, $first, '2');
        $this->add($order, $second, '2');
        $snapshot = $this->snapshot($order);
        $this->post(route('stock-movements.store'), [
            'material_id' => $second->id, 'type' => 'out', 'quantity' => '2',
            'notes' => 'Pemakaian umum uji', 'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHasNoErrors();

        $this->postJson(route('orders.materials.confirm', $order), ['snapshot' => $snapshot])
            ->assertUnprocessable()->assertJsonValidationErrors('requirements')
            ->assertJsonPath('errors.requirements.0', "Stok {$second->name} tidak mencukupi. Pengeluaran bahan dibatalkan.");
        $this->assertSame(OrderStatus::WaitingMaterial, $order->fresh()->status);
        $this->assertSame('3.000', $first->refresh()->current_stock);
        $this->assertSame('1.000', $second->refresh()->current_stock);
        $this->assertFalse($order->stockMovements()->exists());
        $this->assertDatabaseCount('production_histories', 0);
    }

    public function test_confirmation_records_each_issue_and_initial_queue_once_and_freezes_needs_and_cancellation(): void
    {
        $inventory = $this->signIn(Role::Inventory);
        $order = $this->order();
        $first = $this->material('12.000');
        $second = $this->material('1.333');
        $this->add($order, $second, '1.333');
        $this->add($order, $first, '4.101');
        $confirmation = ['snapshot' => $this->snapshot($order)];
        $url = route('orders.materials.confirm', $order);
        $this->post($url, $confirmation)->assertRedirectToRoute('orders.show', $order)->assertSessionHasNoErrors();

        $this->assertSame(OrderStatus::ReadyProduction, $order->fresh()->status);
        $this->assertSame('7.899', $first->refresh()->current_stock);
        $this->assertSame('0.000', $second->refresh()->current_stock);
        $movements = $order->stockMovements()->orderBy('id')->get();
        $this->assertSame([$first->id, $second->id], $movements->pluck('material_id')->all());
        $this->assertSame(['4.101', '1.333'], $movements->pluck('quantity')->all());
        $this->assertSame(['12.000', '1.333'], $movements->pluck('stock_before')->all());
        $this->assertSame(['7.899', '0.000'], $movements->pluck('stock_after')->all());
        $this->assertSame([$inventory->id, $inventory->id], $movements->pluck('user_id')->all());
        $this->assertSame([StockMovementType::Out, StockMovementType::Out], $movements->pluck('type')->all());
        $history = $order->productionHistories()->sole();
        $this->assertSame(ProductionStatus::WaitingQueue, $history->status);
        $this->assertTrue($history->user->is($inventory));
        $this->assertTrue($history->order->is($order));

        $this->post($url, $confirmation)->assertSessionHas('success', 'Pengeluaran bahan untuk pesanan ini sudah tercatat.');
        $this->assertSame('7.899', $first->refresh()->current_stock);
        $this->assertSame('0.000', $second->refresh()->current_stock);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertDatabaseCount('production_histories', 1);
        $this->get(route('orders.show', $order))->assertOk()->assertDontSee('Konfirmasi pengeluaran bahan');

        $row = $order->orderMaterials()->firstOrFail();
        $this->patchJson(route('orders.materials.update', [$order, $row]), ['quantity' => '9'])
            ->assertUnprocessable()->assertJsonValidationErrors('order');
        $this->deleteJson(route('orders.materials.destroy', [$order, $row]))->assertUnprocessable()->assertJsonValidationErrors('order');
        $this->postJson(route('orders.materials.store', $order), ['material_id' => Material::factory()->create()->id, 'quantity' => '2'])
            ->assertUnprocessable()->assertJsonValidationErrors('order');
        $this->signIn(Role::Admin);
        $this->patchJson(route('orders.cancel', $order), ['cancellation_reason' => 'Pembatalan uji'])
            ->assertUnprocessable()->assertJsonValidationErrors('order');
        $this->assertSame(OrderStatus::ReadyProduction, $order->fresh()->status);
        $this->assertDatabaseCount('order_materials', 2);
    }

    public function test_database_failure_after_a_movement_rolls_back_stock_ledger_history_and_status(): void
    {
        $this->signIn(Role::Inventory);
        $order = $this->order();
        $first = $this->material('9.000');
        $second = $this->material('8.000');
        $this->add($order, $first, '1');
        $this->add($order, $second, '2');
        $snapshot = $this->snapshot($order);
        Order::updated(static function (Order $persisted) use ($order): void {
            if ($persisted->is($order) && $persisted->status === OrderStatus::ReadyProduction) {
                throw new RuntimeException('Kegagalan sintetis sebelum commit.');
            }
        });

        $this->withoutExceptionHandling();
        try {
            $this->post(route('orders.materials.confirm', $order), ['snapshot' => $snapshot]);
            $this->fail('Pengeluaran harus gagal sebelum commit.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Kegagalan sintetis sebelum commit.', $exception->getMessage());
        }

        $this->assertSame('9.000', $first->refresh()->current_stock);
        $this->assertSame('8.000', $second->refresh()->current_stock);
        $this->assertSame(OrderStatus::WaitingMaterial, $order->fresh()->status);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('production_histories', 0);
        $this->assertDatabaseCount('order_materials', 2);
    }

    public function test_empty_stale_cancelled_and_unapproved_orders_cannot_issue_stock(): void
    {
        $inventory = $this->signIn(Role::Inventory);
        $order = $this->order();
        $material = $this->material('4.000');
        $url = route('orders.materials.confirm', $order);
        $this->postJson($url, ['snapshot' => str_repeat('0', 64)])->assertUnprocessable()->assertJsonValidationErrors('requirements');
        $this->postJson($url, ['snapshot' => 'malformed'])->assertUnprocessable()->assertJsonValidationErrors('snapshot');
        $this->add($order, $material, '2');
        $old = $this->snapshot($order);
        $row = $order->orderMaterials()->sole();
        $this->patch(route('orders.materials.update', [$order, $row]), ['quantity' => '3'])->assertSessionHasNoErrors();
        $this->postJson($url, ['snapshot' => $old])->assertUnprocessable()
            ->assertJsonPath('errors.requirements.0', 'Kebutuhan atau desain berubah. Muat ulang halaman sebelum mengonfirmasi pengeluaran.');
        $new = $this->snapshot($order);
        $pending = DesignRevision::factory()->for($order)->create(['version' => 2, 'approval_status' => DesignApprovalStatus::Pending]);
        $this->postJson($url, ['snapshot' => $new])->assertUnprocessable()
            ->assertJsonPath('errors.requirements.0', 'Desain versi terbaru harus disetujui terlebih dahulu.');
        $this->get(route('orders.show', $order))->assertOk()->assertDontSee('Konfirmasi pengeluaran bahan');
        $this->patchJson(route('orders.materials.update', [$order, $row]), ['quantity' => '1'])
            ->assertUnprocessable()->assertJsonValidationErrors('requirements');
        $pending->forceFill(['approval_status' => DesignApprovalStatus::Approved])->save();

        $this->signIn(Role::Admin);
        $this->patch(route('orders.cancel', $order), ['cancellation_reason' => 'Pembatalan sebelum pengeluaran'])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->actingAs($inventory)->postJson($url, ['snapshot' => $new])->assertUnprocessable()->assertJsonValidationErrors('order');
        $this->assertSame('4.000', $material->refresh()->current_stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_master_guards_unit_and_archival_while_historical_relations_remain_available(): void
    {
        $this->signIn(Role::Inventory);
        $order = $this->order();
        $material = Material::factory()->create();
        $this->add($order, $material, '1');
        $row = $order->orderMaterials()->sole();
        $update = ['name' => $material->name, 'unit' => 'kg', 'minimum_stock' => '0'];
        $this->get(route('materials.show', $material))->assertOk()
            ->assertSee('Bahan masih dibutuhkan oleh pesanan aktif.')->assertDontSee('Arsipkan Bahan');
        $this->patchJson(route('materials.archive', $material))->assertUnprocessable()->assertJsonValidationErrors('material');
        $this->putJson(route('materials.update', $material), $update)->assertUnprocessable()->assertJsonValidationErrors('unit');

        $order->forceFill(['status' => OrderStatus::Cancelled])->save();
        $this->patch(route('materials.archive', $material))->assertSessionHasNoErrors();
        $this->assertTrue($row->fresh()->material->trashed());
        $this->patch(route('materials.restore', $material))->assertSessionHasNoErrors();
        $this->putJson(route('materials.update', $material), $update)->assertUnprocessable()->assertJsonValidationErrors('unit');

        $historyOnly = Material::factory()->create();
        StockMovement::factory()->for($historyOnly)->create();
        $this->putJson(route('materials.update', $historyOnly), array_replace($update, ['name' => $historyOnly->name]))
            ->assertUnprocessable()->assertJsonValidationErrors('unit');
        $this->assertSame('meter', $material->fresh()->unit);
    }

    public function test_only_inventory_manages_needs_and_production_sees_only_confirmed_rows(): void
    {
        $waiting = $this->order();
        $confirmed = $this->order();
        $material = $this->material('3.000');
        $addUrl = route('orders.materials.store', $waiting);
        $payload = ['material_id' => $material->id, 'quantity' => '1'];
        $this->post($addUrl, $payload)->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->create(['role' => Role::Inventory->value, 'is_active' => false]));
        $this->post($addUrl, $payload)->assertRedirectToRoute('login');
        $this->signIn(Role::Inventory);
        $this->add($waiting, $material, '1');
        $this->add($confirmed, $material, '1');
        $row = $confirmed->orderMaterials()->sole();
        $this->patch(route('orders.materials.update', [$waiting, $row]), ['quantity' => '1'])->assertNotFound();
        $this->delete(route('orders.materials.destroy', [$waiting, $row]))->assertNotFound();
        $this->post(route('orders.materials.confirm', $confirmed), ['snapshot' => $this->snapshot($confirmed)])->assertSessionHasNoErrors();

        foreach ([Role::Owner, Role::Admin, Role::Designer, Role::Production] as $role) {
            $this->signIn($role);
            $this->post($addUrl, $payload)->assertForbidden();
            $this->post(route('orders.materials.confirm', $confirmed), ['snapshot' => str_repeat('0', 64)])->assertForbidden();
            $this->patch(route('orders.materials.update', [$confirmed, $row]), ['quantity' => '2'])->assertForbidden();
            $this->delete(route('orders.materials.destroy', [$confirmed, $row]))->assertForbidden();
            $response = $this->get(route('orders.show', $waiting));
            match ($role) {
                Role::Designer => $response->assertOk()->assertDontSee('Kebutuhan bahan'),
                Role::Production => $response->assertForbidden(),
                default => $response->assertOk()->assertSee('Kebutuhan bahan')->assertDontSee('Konfirmasi pengeluaran bahan'),
            };
        }
        $this->get(route('orders.show', $confirmed))->assertOk()->assertSee($material->name)->assertSee('Kebutuhan bahan')
            ->assertDontSee('Stok tersedia');
    }

    private function order(): Order
    {
        $order = DesignRevision::factory()->create(['approval_status' => DesignApprovalStatus::Approved])->order;
        $order->forceFill(['status' => OrderStatus::WaitingMaterial])->save();

        return $order;
    }

    private function material(string $balance): Material
    {
        return Material::factory()->create(['current_stock' => $balance]);
    }

    private function add(Order $order, Material $material, string $quantity): void
    {
        $this->post(route('orders.materials.store', $order), ['material_id' => $material->id, 'quantity' => $quantity])
            ->assertRedirectToRoute('orders.show', $order)->assertSessionHasNoErrors();
    }

    private function snapshot(Order $order): string
    {
        $snapshot = $this->get(route('orders.show', $order))->assertOk()->viewData('snapshot');
        $this->assertIsString($snapshot);

        return $snapshot;
    }

    private function signIn(Role $role): User
    {
        $actor = User::factory()->create(['role' => $role->value]);
        $this->actingAs($actor);

        return $actor;
    }
}
