<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\DesignRevision;
use App\Models\Material;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StockMovementTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipt_and_general_issue_keep_exact_balances_and_record_the_session_actor(): void
    {
        $material = Material::factory()->create();
        $inventory = $this->inventory();
        $this->get(route('stock-movements.create', 'in'))->assertOk()->assertSee('Stok masuk');
        $this->get(route('stock-movements.create', 'out'))->assertOk()->assertSee('Stok keluar');

        $this->post(route('stock-movements.store'), $this->payload($material, ['quantity' => '10.125']))
            ->assertRedirectToRoute('stock-movements.index')->assertSessionHasNoErrors();
        $this->post(route('stock-movements.store'), $this->payload($material, ['type' => 'out', 'quantity' => '0.126']))
            ->assertRedirectToRoute('stock-movements.index')->assertSessionHasNoErrors();

        [$receipt, $issue] = StockMovement::orderBy('id')->get()->all();
        $this->assertSame('9.999', $material->refresh()->current_stock);
        $this->assertSame(['0.000', '10.125', '10.125', '9.999'], [
            $receipt->stock_before, $receipt->stock_after, $issue->stock_before, $issue->stock_after,
        ]);
        $this->assertSame(StockMovementType::Out, $issue->type);
        $this->assertSame('0.126', $issue->quantity);
        $this->assertSame($inventory->id, $issue->user_id);
        $this->assertNull($issue->order_id);
        $this->assertSame('Jurnal sintetis', $issue->notes);
        $this->get(route('materials.show', $material))->assertOk()->assertSee('Pergerakan stok terbaru')->assertSee('Jurnal sintetis');
    }

    public function test_invalid_quantities_manual_metadata_and_insufficient_stock_are_rejected(): void
    {
        $this->inventory();
        $material = Material::factory()->create();
        foreach (['0', '-1', '1.0001', '100000000000', '1e1', '1,5', ['1']] as $quantity) {
            $this->postJson(route('stock-movements.store'), $this->payload($material, ['quantity' => $quantity]))
                ->assertUnprocessable()->assertJsonValidationErrors('quantity');
        }

        foreach (['lembar', 'Buah'] as $unit) {
            $whole = Material::factory()->create(['unit' => $unit]);
            $this->postJson(route('stock-movements.store'), $this->payload($whole, ['quantity' => '1.001']))
                ->assertUnprocessable()->assertJsonValidationErrors('quantity');
        }

        $this->postJson(route('stock-movements.store'), $this->payload($material, ['type' => 'out']))
            ->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->postJson(route('stock-movements.store'), $this->payload($material, [
            'notes' => ' ', 'idempotency_key' => 'invalid', 'type' => 'transfer',
            'order_id' => 42, 'user_id' => 42, 'stock_after' => '8.000',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['notes', 'idempotency_key', 'type', 'order_id', 'user_id', 'stock_after']);
        $material->delete();
        $this->postJson(route('stock-movements.store'), $this->payload($material))
            ->assertUnprocessable()->assertJsonValidationErrors('material_id');

        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertSame('0.000', $material->fresh()->current_stock);
    }

    public function test_maximum_balance_is_exact_and_additional_receipt_is_rejected(): void
    {
        $this->inventory();
        $material = Material::factory()->create();
        $this->post(route('stock-movements.store'), $this->payload($material, ['quantity' => '99999999999.999']))
            ->assertSessionHasNoErrors();
        $this->postJson(route('stock-movements.store'), $this->payload($material, ['quantity' => '0.001']))
            ->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->assertSame('99999999999.999', $material->refresh()->current_stock);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_ledger_schema_rejects_zero_quantity(): void
    {
        $this->expectException(QueryException::class);
        StockMovement::factory()->create(['quantity' => '0.000']);
    }

    public function test_manual_replay_is_idempotent_and_token_reuse_with_changed_payload_is_rejected(): void
    {
        $this->inventory();
        $material = Material::factory()->create();
        $payload = $this->payload($material);
        $this->post(route('stock-movements.store'), $payload)->assertSessionHasNoErrors();
        $this->post(route('stock-movements.store'), array_replace($payload, ['quantity' => '2.000']))
            ->assertSessionHas('success', 'Pergerakan stok ini sudah tercatat.');

        $this->postJson(route('stock-movements.store'), array_replace($payload, ['quantity' => '4.000']))
            ->assertUnprocessable()->assertJsonValidationErrors('idempotency_key');
        $this->postJson(route('stock-movements.store'), array_replace($payload, ['material_id' => Material::factory()->create()->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('idempotency_key');
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertSame('2.000', $material->refresh()->current_stock);
    }

    public function test_reversal_keeps_the_original_and_blocks_duplicates_and_reverse_of_reverse(): void
    {
        $actor = $this->inventory();
        $material = Material::factory()->create();
        $this->post(route('stock-movements.store'), $this->payload($material))->assertSessionHasNoErrors();
        $original = StockMovement::sole();
        $url = route('stock-movements.reverse', $original);
        $input = ['notes' => 'Salah penerimaan', 'idempotency_key' => (string) Str::uuid()];
        $this->get(route('stock-movements.correction', $original))->assertOk()->assertSee('Transaksi asal');
        $this->post($url, $input)->assertSessionHasNoErrors();
        $this->post($url, $input)->assertSessionHas('success', 'Koreksi ini sudah tercatat.');
        $this->postJson($url, array_replace($input, ['idempotency_key' => (string) Str::uuid()]))
            ->assertUnprocessable()->assertJsonValidationErrors('movement');

        $reverse = $original->reversal()->sole();
        $this->assertTrue($reverse->original->is($original));
        $this->assertSame($actor->id, $reverse->user_id);
        $this->assertSame(StockMovementType::Out, $reverse->type);
        $this->assertSame(['2.000', '0.000'], [$reverse->stock_before, $reverse->stock_after]);
        $this->assertSame('2.000', $original->fresh()->stock_after);
        $this->assertSame('0.000', $material->fresh()->current_stock);
        $this->postJson(route('stock-movements.reverse', $reverse), $input)->assertUnprocessable()->assertJsonValidationErrors('movement');
        $this->patch('/stock-movements/'.$original->id)->assertNotFound();
        $this->delete('/stock-movements/'.$original->id)->assertNotFound();
        $this->assertDatabaseCount('stock_movements', 2);

        $this->patch(route('materials.archive', $material))->assertSessionHasNoErrors();
        $this->assertTrue($original->fresh()->material->trashed());
        $this->get(route('stock-movements.index'))->assertOk()->assertSee('Salah penerimaan');
    }

    public function test_reversal_validates_the_latest_balance_and_rejects_order_issues(): void
    {
        $actor = $this->inventory();
        $material = Material::factory()->create();
        $this->post(route('stock-movements.store'), $this->payload($material))->assertSessionHasNoErrors();
        $original = StockMovement::sole();
        $this->post(route('stock-movements.store'), $this->payload($material, ['type' => 'out', 'quantity' => '1']))
            ->assertSessionHasNoErrors();
        $manualIssue = StockMovement::latest('id')->firstOrFail();
        $reversal = ['notes' => 'Koreksi sintetis', 'idempotency_key' => (string) Str::uuid()];
        $this->postJson(route('stock-movements.reverse', $original), $reversal)
            ->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->post(route('stock-movements.reverse', $manualIssue), $reversal)->assertSessionHasNoErrors();
        $this->assertSame(StockMovementType::In, $manualIssue->reversal()->sole()->type);
        $this->assertSame('2.000', $material->refresh()->current_stock);

        $orderIssue = StockMovement::factory()->for($material)->for($actor)->create([
            'order_id' => DesignRevision::factory()->create()->order_id, 'type' => StockMovementType::Out,
        ]);
        $this->postJson(route('stock-movements.reverse', $orderIssue), $reversal)
            ->assertUnprocessable()->assertJsonValidationErrors('movement');
        $this->assertDatabaseCount('stock_movements', 4);
    }

    public function test_history_search_filters_and_pagination_preserve_the_role_scope(): void
    {
        $actor = $this->inventory();
        $material = Material::factory()->create(['name' => 'Vinil uji']);
        $other = Material::factory()->create(['name' => 'Kertas uji']);
        $order = DesignRevision::factory()->create()->order;
        $order->forceFill(['status' => OrderStatus::ReadyProduction])->save();
        StockMovement::factory()->count(16)->for($material)->for($actor)->create([
            'created_at' => '2026-12-01 23:59:59', 'notes' => 'Penerimaan lot uji',
        ]);
        StockMovement::factory()->for($material)->for($actor)->create(['created_at' => '2026-12-02 00:00:00', 'notes' => 'Besok']);
        StockMovement::factory()->for($other)->for($actor)->for($order)->create([
            'created_at' => '2026-12-01 00:00:00', 'type' => StockMovementType::Out, 'notes' => 'Pengeluaran uji',
        ]);
        $filters = ['q' => 'lot uji', 'material_id' => $material->id, 'type' => 'in', 'from' => '2026-12-01', 'to' => '2026-12-01'];
        $this->get(route('stock-movements.index', $filters))->assertOk()
            ->assertViewHas('movements', fn ($page) => $page->total() === 16 && $page->count() === 15)
            ->assertSee('type=in')->assertSee('page=2')->assertDontSee('Besok');
        $this->get(route('stock-movements.index', $filters + ['page' => 2]))->assertOk()
            ->assertViewHas('movements', fn ($page) => $page->count() === 1);
        $this->get(route('stock-movements.index', ['order_code' => $order->order_code, 'to' => '2026-12-01']))
            ->assertOk()->assertSee('Pengeluaran uji')->assertDontSee('Penerimaan lot uji');
        $this->get(route('stock-movements.index', ['q' => '%']))->assertOk()->assertSee('Belum ada pergerakan stok');

        foreach ([Role::Owner, Role::Admin, Role::Designer, Role::Production] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role->value]));
            $response = $this->get(route('stock-movements.index'));
            match ($role) {
                Role::Designer => $response->assertForbidden(),
                Role::Production => $response->assertOk()->assertSee('Pengeluaran uji')->assertDontSee('Vinil uji')->assertDontSee('Penerimaan lot uji'),
                default => $response->assertOk()->assertSee('Penerimaan lot uji'),
            };
            $this->post(route('stock-movements.store'), $this->payload($material))->assertForbidden();
            $this->post(route('stock-movements.reverse', StockMovement::firstOrFail()))->assertForbidden();
        }
    }

    public function test_guest_and_inactive_accounts_cannot_access_stock_endpoints(): void
    {
        $material = Material::factory()->create();
        $this->get(route('stock-movements.index'))->assertRedirectToRoute('login');
        $this->post(route('stock-movements.store'), $this->payload($material))->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->create(['role' => Role::Inventory->value, 'is_active' => false]));
        $this->post(route('stock-movements.store'), $this->payload($material))->assertRedirectToRoute('login');
        $this->assertDatabaseCount('stock_movements', 0);
    }

    private function inventory(): User
    {
        $actor = User::factory()->create(['role' => Role::Inventory->value]);
        $this->actingAs($actor);

        return $actor;
    }

    private function payload(Material $material, array $overrides = []): array
    {
        return $overrides + [
            'material_id' => $material->id, 'type' => 'in', 'quantity' => '2.0',
            'notes' => 'Jurnal sintetis', 'idempotency_key' => (string) Str::uuid(),
        ];
    }
}
