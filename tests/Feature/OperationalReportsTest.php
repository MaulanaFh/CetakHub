<?php

namespace Tests\Feature;

use App\Enums\DesignApprovalStatus;
use App\Enums\OrderStatus;
use App\Enums\ProductionStatus;
use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\Customer;
use App\Models\DesignRevision;
use App\Models\Material;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class OperationalReportsTest extends TestCase
{
    use RefreshDatabase;

    private const PERIOD = ['from' => '2026-12-01', 'to' => '2026-12-03'];

    public function test_order_report_uses_inclusive_creation_dates_and_keeps_terminal_archives(): void
    {
        $first = $this->order('Pesanan awal', OrderStatus::Pending, '2026-12-01 00:00:00');
        $last = $this->order('Pesanan akhir', OrderStatus::Completed, '2026-12-03 23:59:59');
        $last->delete();
        $last->customer->delete();
        DB::table('orders')->where('id', $last->id)->update(['created_at' => '2026-12-03 23:59:59.999']);
        $this->order('Pesanan batal', OrderStatus::Cancelled)->delete();
        $this->order('Arsip nonterminal sintetis', OrderStatus::Pending)->delete();
        $this->order('Di luar tanggal awal', OrderStatus::Pending, '2026-11-30 23:59:59');
        $this->order('Di luar tanggal akhir', OrderStatus::Completed, '2026-12-04 00:00:00');
        DesignRevision::factory()->for($first)->create();
        DesignRevision::factory()->for($first)->create(['version' => 2]);

        $this->actingAs($this->user(Role::Owner))->get(route('reports.orders', self::PERIOD))
            ->assertOk()->assertSee($first->customer->name)->assertSee($last->customer->name)
            ->assertSee($last->order_code)->assertSee('Arsip')->assertDontSee($first->customer->email)
            ->assertDontSee('Di luar tanggal awal')->assertDontSee('Di luar tanggal akhir')->assertDontSee('Arsip nonterminal sintetis')
            ->assertViewHas('total', 3)->assertViewHas('active', 1)->assertViewHas('completed', 1)->assertViewHas('cancelled', 1);
    }

    public function test_order_search_status_and_pagination_share_the_full_result_aggregate(): void
    {
        $actor = $this->user(Role::Admin);
        for ($index = 1; $index <= 17; $index++) {
            $tracked = $this->order('Poster target '.$index, OrderStatus::Pending);
        }
        $this->order('Poster target selesai', OrderStatus::Completed);
        $this->order('Spanduk berbeda', OrderStatus::Pending);
        $filter = self::PERIOD + ['q' => 'Poster target', 'status' => 'pending'];

        $this->actingAs($actor)->get(route('reports.orders', $filter))->assertOk()
            ->assertViewHas('total', 17)->assertViewHas('active', 17)
            ->assertViewHas('rows', fn ($rows) => $rows->count() === 15 && $rows->first()->is($tracked))
            ->assertSee('status=pending')->assertSee('from=2026-12-01')->assertSee('page=2')
            ->assertDontSee('Poster target selesai')->assertDontSee('Spanduk berbeda');
        $this->get(route('reports.orders', $filter + ['page' => 2]))->assertOk()->assertViewHas('total', 17)
            ->assertViewHas('rows', fn ($rows) => $rows->count() === 2);
        $this->get(route('reports.orders', self::PERIOD + ['q' => $tracked->order_code]))
            ->assertOk()->assertViewHas('total', 1)->assertSee($tracked->title);
        $this->get(route('reports.orders', self::PERIOD + ['q' => '%']))->assertOk()
            ->assertViewHas('total', 0)->assertSee('Tidak ada pesanan dalam hasil filter.');
    }

    public function test_default_period_is_thirty_calendar_days_in_jakarta_with_an_optional_open_end(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-02 17:30:00', 'UTC'));
        $this->order('Batas bawah', OrderStatus::Pending, '2026-11-04 00:00:00');
        $this->order('Batas atas', OrderStatus::Pending, '2026-12-03 23:59:59');
        $this->order('Lebih lama', OrderStatus::Pending, '2026-11-03 23:59:59');
        $this->order('Hari berikutnya', OrderStatus::Pending, '2026-12-04 00:00:00');
        $this->actingAs($this->user(Role::Owner))->get(route('reports.orders'))->assertOk()
            ->assertViewHas('total', 2)->assertViewHas('filters', ['from' => '2026-11-04', 'to' => '2026-12-03'])
            ->assertSee('Periode bawaan 30 hari kalender');
        $this->get(route('reports.orders', ['from' => '2026-12-03']))->assertOk()
            ->assertViewHas('total', 2)->assertViewHas('filters', ['from' => '2026-12-03'])->assertSee('Hari berikutnya');
        $this->get(route('reports.orders', ['to' => '9999-12-31']))->assertOk()->assertViewHas('total', 4);
    }

    public function test_stock_report_uses_historical_balances_and_keeps_archived_material_and_correction_link(): void
    {
        $inventory = $this->user(Role::Inventory);
        $material = Material::factory()->create(['name' => 'Bahan sintetis arsip', 'unit' => 'meter', 'current_stock' => '0.000']);
        $original = StockMovement::factory()->for($material)->for($inventory)->create([
            'quantity' => '8.125', 'stock_before' => '4.000', 'stock_after' => '12.125',
            'created_at' => '2026-12-01 00:00:00', 'notes' => 'Penerimaan sintetis',
        ]);
        $correction = StockMovement::factory()->for($material)->for($inventory)->create([
            'type' => StockMovementType::Out, 'quantity' => '8.125', 'stock_before' => '12.125', 'stock_after' => '4.000',
            'created_at' => '2026-12-03 23:59:59', 'reverses_id' => $original->id, 'notes' => 'Koreksi sintetis',
        ]);
        $material->delete();
        StockMovement::factory()->for($material)->create(['created_at' => '2026-12-04 00:00:00']);
        StockMovement::factory()->for($material)->create(['created_at' => '2026-11-30 23:59:59']);

        $link = route('reports.stock', ['movement_id' => $original->id, 'from' => '2026-12-01', 'to' => '2026-12-01']);
        $response = $this->actingAs($inventory)->get(route('reports.stock', self::PERIOD + ['material_id' => $material->id]))
            ->assertOk()->assertSee('Bahan sintetis arsip')->assertSee('(Arsip)')->assertSee('Koreksi #'.$original->id)
            ->assertSee('12.125')->assertSee('4.000')->assertSee('Saldo sebelum')->assertSee('Koreksi sintetis')
            ->assertSee($inventory->name)->assertSee($link)->assertViewHas('counts', ['in' => 1, 'out' => 1]);
        $this->assertSame('0.000', $material->fresh()->current_stock);
        $this->assertTrue($response->viewData('rows')->first()->is($correction));
        $this->get($link)->assertOk()->assertSee('Penerimaan sintetis')->assertDontSee('Koreksi sintetis')
            ->assertViewHas('rows', fn ($rows) => $rows->total() === 1);
    }

    public function test_stock_totals_use_exact_quantities_for_each_material_and_unit_across_detail_pages(): void
    {
        $this->actingAs($this->user(Role::Inventory));
        $roll = Material::factory()->create(['name' => 'Bahan meter', 'unit' => 'meter']);
        $sheet = Material::factory()->create(['name' => 'Bahan lembar', 'unit' => 'lembar']);
        StockMovement::factory()->count(2)->for($roll)->create(['quantity' => '99999999999.999', 'created_at' => '2026-12-02 09:00:00']);
        StockMovement::factory()->count(15)->for($roll)->create(['quantity' => '0.001', 'type' => StockMovementType::Out, 'created_at' => '2026-12-02 10:00:00']);
        StockMovement::factory()->for($sheet)->create(['quantity' => '5.000', 'created_at' => '2026-12-02 09:00:00']);

        $response = $this->get(route('reports.stock', self::PERIOD + ['page' => 2]))->assertOk()
            ->assertViewHas('counts', ['in' => 3, 'out' => 15])
            ->assertViewHas('rows', fn ($rows) => $rows->count() === 3 && $rows->total() === 18);
        $groups = $response->viewData('materialTotals')->getCollection()->keyBy('id');
        $this->assertSame(['199999999999.998', '0.015', 'meter'], [$groups[$roll->id]->in_total, $groups[$roll->id]->out_total, $groups[$roll->id]->unit]);
        $this->assertSame(['5.000', '0.000', 'lembar'], [$groups[$sheet->id]->in_total, $groups[$sheet->id]->out_total, $groups[$sheet->id]->unit]);

        $this->get(route('reports.stock', self::PERIOD + ['material_id' => $roll->id, 'type' => 'out']))
            ->assertOk()->assertViewHas('counts', ['in' => 0, 'out' => 15])
            ->assertViewHas('materialTotals', fn ($totals) => $totals->total() === 1 && $totals->first()->out_total === '0.015');
    }

    public function test_stock_report_does_not_expose_an_order_outside_inventory_scope(): void
    {
        $pending = $this->order('Pesanan privat sintetis', OrderStatus::Pending);
        StockMovement::factory()->for($pending)->create([
            'type' => StockMovementType::Out, 'notes' => 'Kode tersembunyi '.$pending->order_code, 'created_at' => '2026-12-02 09:00:00',
        ]);
        $this->actingAs($this->user(Role::Inventory))->get(route('reports.stock', self::PERIOD))->assertOk()
            ->assertViewHas('counts', ['in' => 0, 'out' => 1])
            ->assertDontSee($pending->order_code)->assertDontSee(route('orders.show', $pending));
    }

    public function test_production_report_counts_activities_and_unique_orders_with_archives_and_stage_filter(): void
    {
        $order = $this->completeProductionOrder();
        $order->delete();
        $otherOrder = $this->completeProductionOrder('2026-12-04 00:00:00');
        $this->actingAs($this->user(Role::Production))->get(route('reports.production', self::PERIOD))
            ->assertOk()->assertSee($order->order_code)->assertSee('Arsip')->assertSee('Catatan tahap sintetis')
            ->assertSee($order->productionHistories()->firstOrFail()->user->name)
            ->assertSee('03/12/2026 23:59:59')->assertDontSee($otherOrder->order_code)
            ->assertViewHas('activities', 4)->assertViewHas('uniqueOrders', 1)
            ->assertViewHas('summary', ['waiting_queue' => 1, 'printing' => 1, 'finishing' => 1, 'completed' => 1]);
        $this->get(route('reports.production', self::PERIOD + ['q' => $order->order_code, 'stage' => 'printing']))->assertOk()
            ->assertViewHas('activities', 1)->assertViewHas('uniqueOrders', 1)
            ->assertViewHas('summary', ['waiting_queue' => 0, 'printing' => 1, 'finishing' => 0, 'completed' => 0]);
    }

    public function test_production_role_filter_and_aggregates_cannot_include_out_of_scope_orders(): void
    {
        $valid = $this->completeProductionOrder();
        $invalid = $this->order('Judul terlarang sintetis', OrderStatus::ReadyProduction);
        $invalid->productionHistories()->make([
            'status' => ProductionStatus::WaitingQueue, 'user_id' => $this->user(Role::Inventory)->id, 'notes' => 'Catatan privat sintetis',
        ])->forceFill(['created_at' => '2026-12-02 10:00:00'])->save();

        $this->actingAs($this->user(Role::Production))->get(route('reports.production', self::PERIOD))->assertOk()
            ->assertSee($valid->order_code)->assertDontSee($invalid->order_code)->assertDontSee('Catatan privat sintetis')
            ->assertViewHas('activities', 4)->assertViewHas('uniqueOrders', 1);
        $this->get(route('reports.production', self::PERIOD + ['q' => $invalid->order_code]))->assertOk()
            ->assertViewHas('activities', 0)->assertViewHas('uniqueOrders', 0)
            ->assertSee('Tidak ada aktivitas produksi dalam hasil filter.');
        $this->actingAs($this->user(Role::Owner))->get(route('reports.production', self::PERIOD))->assertOk()
            ->assertViewHas('activities', 5)->assertViewHas('uniqueOrders', 2);
    }

    public function test_report_policies_allow_only_the_matrix_and_hide_disallowed_navigation(): void
    {
        $types = ['orders', 'stock', 'production'];
        foreach (Role::cases() as $role) {
            $this->actingAs($this->user($role));
            $allowed = match ($role) {
                Role::Owner, Role::Admin => $types,
                Role::Inventory => ['stock'],
                Role::Production => ['production'],
                Role::Designer => [],
            };
            foreach ($types as $type) {
                $url = route('reports.'.$type);
                if (in_array($type, $allowed, true)) {
                    $response = $this->get($url)->assertOk()->assertSee('Reset Filter');
                    foreach (array_diff($types, $allowed) as $denied) {
                        $response->assertDontSee(route('reports.'.$denied));
                    }
                } else {
                    $this->get($url.'?material_id=99999&from=invalid')->assertForbidden();
                }
            }
            if ($allowed === []) {
                $this->get(route('dashboard'))->assertOk()->assertDontSee('>Laporan</a>', false);
            }
        }
    }

    public function test_guest_inactive_and_invalid_filter_requests_are_rejected(): void
    {
        foreach (['orders', 'stock', 'production'] as $type) {
            $this->get(route('reports.'.$type))->assertRedirectToRoute('login');
        }
        $inactive = User::factory()->create(['role' => Role::Owner->value, 'is_active' => false]);
        $this->actingAs($inactive)->get(route('reports.orders'))->assertRedirectToRoute('login');
        $this->actingAs($this->user(Role::Owner));
        $this->getJson(route('reports.orders', ['from' => '2026-02-30', 'status' => 'invalid', 'q' => str_repeat('a', 256)]))
            ->assertUnprocessable()->assertJsonValidationErrors(['from', 'status', 'q']);
        $this->getJson(route('reports.production', ['from' => '2026-12-04', 'to' => '2026-12-03', 'stage' => 'invalid']))
            ->assertUnprocessable()->assertJsonValidationErrors(['to', 'stage']);
        $this->getJson(route('reports.stock', ['material_id' => 99999, 'type' => 'invalid', 'movement_id' => 'bad']))
            ->assertUnprocessable()->assertJsonValidationErrors(['material_id', 'type', 'movement_id']);
        $this->get(route('reports.orders', ['from' => 'tidak-valid']))->assertRedirectToRoute('reports.orders')->assertSessionHasErrors('from');
    }

    public function test_reports_use_only_read_queries_and_stock_empty_state_is_available(): void
    {
        $this->actingAs($this->user(Role::Owner));
        $this->completeProductionOrder();

        DB::enableQueryLog();
        foreach (['orders', 'stock', 'production'] as $type) {
            $this->get(route('reports.'.$type, self::PERIOD))->assertOk();
        }
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertNotEmpty($queries);
        foreach ($queries as $query) {
            $this->assertMatchesRegularExpression('/^\s*select\b/i', $query['query']);
        }

        $this->get(route('reports.stock', ['from' => '2026-01-01', 'to' => '2026-01-01']))->assertOk()
            ->assertSee('Tidak ada transaksi stok dalam hasil filter.')->assertViewHas('counts', ['in' => 0, 'out' => 0]);
    }

    private function user(Role $role): User
    {
        return User::factory()->create(['role' => $role->value]);
    }

    private function order(string $title, OrderStatus $status, string $created = '2026-12-02 09:00:00'): Order
    {
        $order = new Order;
        $order->forceFill([
            'title' => $title, 'description' => 'Spesifikasi sintetis', 'quantity' => 1,
            'deadline' => '2026-12-31', 'order_code' => 'ORD-'.Str::ulid(), 'created_at' => $created,
            'customer_id' => Customer::factory()->create(['email' => 'customer-test@example.test'])->id,
            'user_id' => $this->user(Role::Admin)->id, 'status' => $status,
        ])->save();

        return $order;
    }

    private function completeProductionOrder(string $start = '2026-12-01 00:00:00'): Order
    {
        $order = $this->order('Pesanan sintetis produksi', OrderStatus::Completed);
        DesignRevision::factory()->for($order)->create(['approval_status' => DesignApprovalStatus::Approved]);
        $material = Material::factory()->create();
        $order->orderMaterials()->create(['material_id' => $material->id, 'quantity' => '1.000']);
        $inventory = $this->user(Role::Inventory);
        $operator = $this->user(Role::Production);
        StockMovement::factory()->for($order)->for($material)->for($inventory)->create([
            'type' => StockMovementType::Out, 'created_at' => $start,
        ]);

        $times = $start === '2026-12-01 00:00:00'
            ? [$start, '2026-12-02 09:00:00', '2026-12-03 09:00:00', '2026-12-03 23:59:59']
            : array_fill(0, 4, $start);
        foreach (ProductionStatus::cases() as $index => $status) {
            $entry = $order->productionHistories()->make([
                'status' => $status, 'notes' => 'Catatan tahap sintetis',
                'user_id' => ($status === ProductionStatus::WaitingQueue ? $inventory : $operator)->id,
            ]);
            $entry->forceFill(['created_at' => $times[$index]])->save();
        }

        return $order;
    }
}
