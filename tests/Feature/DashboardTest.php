<?php

namespace Tests\Feature;

use App\Enums\DesignApprovalStatus;
use App\Enums\OrderStatus;
use App\Enums\ProductionStatus;
use App\Enums\Role;
use App\Enums\StockCondition;
use App\Enums\StockMovementType;
use App\Models\Customer;
use App\Models\DesignRevision;
use App\Models\Material;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\OrderMaterialManagement;
use App\Services\ProductionManagement;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private ?User $inventory = null;

    private ?User $operator = null;

    public function test_all_active_roles_can_render_an_empty_dashboard_with_zero_metrics(): void
    {
        foreach (Role::cases() as $role) {
            $actor = $this->user($role);
            $response = $this->actingAs($actor)->get(route('dashboard'))
                ->assertOk()->assertSee('Dashboard Operasional')->assertSee($actor->name)
                ->assertSee('Tidak ada pesanan prioritas.');

            $this->assertNotEmpty($response->viewData('cards'));
            foreach ($response->viewData('cards') as $card) {
                $this->assertSame(0, (int) $card['total']);
            }
        }
    }

    public function test_guest_and_inactive_accounts_are_redirected(): void
    {
        $this->get(route('dashboard'))->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->create(['role' => Role::Owner->value, 'is_active' => false]))
            ->get(route('dashboard'))->assertRedirectToRoute('login');
        $this->assertGuest();
    }

    public function test_owner_counts_active_and_historical_statuses_and_jakarta_deadline_boundaries(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-02 17:30:00', 'UTC'));
        config(['dashboard.deadline_days' => 3]);
        $overdue = $this->order(OrderStatus::Pending, '2026-12-01');
        $today = $this->order(OrderStatus::InDesign, '2026-12-03');
        $lastIncluded = $this->order(OrderStatus::WaitingApproval, '2026-12-06');
        $this->order(OrderStatus::WaitingMaterial, '2026-12-07');
        $this->order(OrderStatus::ReadyProduction, '2026-12-08');
        $this->order(OrderStatus::InProduction, '2026-12-09');
        $this->order(OrderStatus::Completed, '2026-12-01');
        $this->order(OrderStatus::Completed, '2026-12-01')->delete();
        $this->order(OrderStatus::Cancelled, '2026-12-01');
        $this->order(OrderStatus::Cancelled, '2026-12-06')->delete();
        $this->order(OrderStatus::Pending, '2026-12-01')->delete();

        $response = $this->actingAs($this->user(Role::Owner))->get(route('dashboard'))
            ->assertOk()->assertSee('Hari ini')->assertSee('3 hari lagi')->assertSee('Terlambat 2 hari');
        $this->assertSame('2026-12-03', $response->viewData('today')->toDateString());
        $this->assertSame('Asia/Jakarta', $response->viewData('today')->timezoneName);
        $this->assertSame('2026-12-06', $response->viewData('deadlineEnd')->toDateString());
        $this->assertSame([
            'pending' => 1, 'in_design' => 1, 'waiting_approval' => 1, 'waiting_material' => 1,
            'ready_production' => 1, 'in_production' => 1, 'completed' => 2, 'cancelled' => 2,
        ], $response->viewData('distribution'));
        $this->assertSame(10, $response->viewData('distributionTotal'));
        $this->assertSame([$overdue->order_code, $today->order_code, $lastIncluded->order_code], $response->viewData('priorityOrders')->pluck('code')->all());
        $cards = $response->viewData('cards');
        $this->assertSame([6, 2, 1, 2], [(int) $cards['active']['total'], (int) $cards['due_soon']['total'], (int) $cards['overdue']['total'], $cards['completed']['total']]);

        config(['dashboard.deadline_days' => 4]);
        $response = $this->get(route('dashboard'))->assertOk();
        $this->assertSame(3, (int) $response->viewData('cards')['due_soon']['total']);
    }

    public function test_stock_alerts_include_equal_minimum_and_zero_exclude_archive_and_limit_the_preview(): void
    {
        $depleted = Material::factory()->create(['name' => 'Stok nol sintetis', 'current_stock' => '0.000', 'minimum_stock' => '0.000']);
        $equal = Material::factory()->create(['name' => 'Ambang stok sintetis', 'current_stock' => '2.000', 'minimum_stock' => '2.000', 'unit' => 'lembar']);
        Material::factory()->count(5)->create(['current_stock' => '1.100', 'minimum_stock' => '2.000']);
        Material::factory()->create(['name' => 'Stok aman sintetis', 'current_stock' => '2.001', 'minimum_stock' => '2.000']);
        Material::factory()->create(['name' => 'Bahan arsip sintetis', 'current_stock' => '0.000', 'minimum_stock' => '2.000'])->delete();

        $response = $this->actingAs($this->user(Role::Inventory))->get(route('dashboard'))->assertOk()
            ->assertSee('Ambang stok sintetis')->assertSee('2.000 lembar')->assertSee('Stok habis')
            ->assertDontSee('Stok aman sintetis')->assertDontSee('Bahan arsip sintetis');

        $stock = $response->viewData('stock');
        $this->assertSame(7, $stock['count']);
        $this->assertSame(1, $stock['empty']);
        $this->assertCount(5, $stock['materials']);
        $this->assertTrue($stock['materials']->first()->is($depleted));
        $this->assertSame(StockCondition::Empty, $stock['materials']->first()->stock_condition);
        $this->assertSame(StockCondition::Low, $stock['materials']->find($equal->id)->stock_condition);
    }

    public function test_production_summary_counts_each_eligible_order_once_at_its_latest_stage(): void
    {
        $ready = $this->releasedOrder(ProductionStatus::WaitingQueue);
        $printing = $this->releasedOrder(ProductionStatus::Printing);
        $finishing = $this->releasedOrder(ProductionStatus::Finishing);
        $this->releasedOrder(ProductionStatus::Completed);
        $this->releasedOrder(ProductionStatus::Completed)->delete();
        $invalid = $this->releasedOrder(ProductionStatus::WaitingQueue);
        DB::table('stock_movements')->where('order_id', $invalid->id)->update(['quantity' => '0.200']);
        $unreleased = $this->order(OrderStatus::ReadyProduction);
        $notFinal = $this->releasedOrder(ProductionStatus::Printing);
        DesignRevision::factory()->for($notFinal)->create(['version' => 2, 'approval_status' => DesignApprovalStatus::Pending]);
        $early = $this->order(OrderStatus::Pending, title: 'Pesanan di luar cakupan produksi');

        $response = $this->actingAs($this->user(Role::Production))->get(route('dashboard'))
            ->assertOk()->assertSee(route('production.show', $ready))
            ->assertDontSee($early->title)->assertDontSee($invalid->order_code)
            ->assertDontSee($unreleased->order_code)->assertDontSee($notFinal->order_code);
        $summary = ['waiting_queue' => 1, 'printing' => 1, 'finishing' => 1, 'completed' => 1];
        $this->assertSame($summary, $response->viewData('production'));
        $this->assertSame([$ready->order_code, $printing->order_code, $finishing->order_code], $response->viewData('priorityOrders')->pluck('code')->all());
        $this->assertSame(3, (int) $response->viewData('cards')['active']['total']);
        $this->assertNull($response->viewData('distribution'));
        $this->assertNull($response->viewData('stock'));
        $this->get(route('production.index'))->assertOk()->assertViewHas('summary', $summary);
        $this->actingAs($this->user(Role::Owner))->get(route('dashboard'))->assertViewHas('production', $summary);
    }

    public function test_designer_scope_uses_design_work_and_only_the_latest_revision_decision(): void
    {
        $queued = $this->order(OrderStatus::Pending);
        $needsChange = $this->order(OrderStatus::InDesign);
        DesignRevision::factory()->for($needsChange)->create(['approval_status' => DesignApprovalStatus::RevisionNeeded]);
        $oldDecision = $this->order(OrderStatus::InDesign);
        DesignRevision::factory()->for($oldDecision)->create(['approval_status' => DesignApprovalStatus::RevisionNeeded]);
        DesignRevision::factory()->for($oldDecision)->create(['version' => 2, 'approval_status' => DesignApprovalStatus::Pending]);
        $this->order(OrderStatus::WaitingApproval);
        $outOfScope = $this->order(OrderStatus::WaitingMaterial);
        DesignRevision::factory()->for($outOfScope)->create(['approval_status' => DesignApprovalStatus::Approved]);
        Material::factory()->create(['name' => 'Bahan tidak boleh tampil']);

        DB::enableQueryLog();
        $response = $this->actingAs($this->user(Role::Designer))->get(route('dashboard'))->assertOk()
            ->assertSee($queued->order_code)->assertSee($needsChange->order_code)
            ->assertDontSee($outOfScope->order_code)->assertDontSee('Bahan tidak boleh tampil')
            ->assertDontSee(route('production.index'))->assertDontSee(route('stock-movements.index'));
        $queries = collect(DB::getQueryLog())->pluck('query')->implode("\n");
        DB::disableQueryLog();
        $this->assertDoesNotMatchRegularExpression('/\b(materials|stock_movements|production_histories)\b/i', $queries);

        $cards = $response->viewData('cards');
        $this->assertSame([1, 2, 1, 1], [
            $cards['design_queue']['total'], $cards['in_design']['total'],
            $cards['waiting_approval']['total'], $cards['revision_needed']['total'],
        ]);
        $this->assertSame(4, (int) $cards['due_soon']['total']);
        $this->assertNull($response->viewData('distribution'));
        $this->assertNull($response->viewData('production'));
        $this->assertNull($response->viewData('activity'));

        $admin = $this->actingAs($this->user(Role::Admin))->get(route('dashboard'))->assertOk();
        $this->assertSame(1, $admin->viewData('cards')['waiting_approval']['total']);
        $this->assertSame(1, $admin->viewData('distribution')['waiting_material']);
    }

    public function test_inventory_sees_approved_material_queue_and_recent_movements_without_private_notes(): void
    {
        $eligible = $this->order(OrderStatus::WaitingMaterial);
        DesignRevision::factory()->for($eligible)->create(['approval_status' => DesignApprovalStatus::Approved]);
        $unapproved = $this->order(OrderStatus::WaitingMaterial);
        DesignRevision::factory()->for($unapproved)->create();
        $design = $this->order(OrderStatus::InDesign);
        $material = Material::factory()->create(['name' => 'Jurnal stok sintetis', 'current_stock' => '3.000']);
        StockMovement::factory()->for($material)->create(['type' => StockMovementType::In, 'notes' => 'Catatan internal sintetis']);
        StockMovement::factory()->for($material)->create(['type' => StockMovementType::Out]);

        $response = $this->actingAs($this->user(Role::Inventory))->get(route('dashboard'))
            ->assertOk()->assertSee($eligible->order_code)->assertSee('Jurnal stok sintetis')
            ->assertSee('Stok masuk')->assertSee('Stok keluar')->assertDontSee('Catatan internal sintetis')
            ->assertDontSee($unapproved->order_code)->assertDontSee($design->order_code);
        $this->assertSame(1, (int) $response->viewData('cards')['active']['total']);
        $this->assertCount(2, $response->viewData('movements'));
        $this->assertNull($response->viewData('distribution'));
        $this->assertNull($response->viewData('production'));
    }

    public function test_recent_activity_is_limited_and_dashboard_only_reads_business_data(): void
    {
        $actor = $this->user(Role::Owner);
        $order = $this->releasedOrder(ProductionStatus::Printing);
        $order->approvedDesign()->firstOrFail()->forceFill(['reviewed_at' => now(), 'reviewed_by' => $actor->id])->save();
        $material = $order->orderMaterials()->firstOrFail()->material;
        $balances = DB::table('materials')->orderBy('id')->get()->toArray();
        $orders = DB::table('orders')->orderBy('id')->get()->toArray();
        $stock = DB::table('stock_movements')->orderBy('id')->get()->toArray();
        $history = DB::table('production_histories')->orderBy('id')->get()->toArray();

        DB::enableQueryLog();
        $response = $this->actingAs($actor)->get(route('dashboard'))->assertOk()->assertSee('Aktivitas terbaru')
            ->assertSee('Produksi · Proses cetak')->assertSee('Desain · Disetujui')->assertSee('Stok keluar')->assertSee($material->name);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertNotEmpty($queries);
        foreach ($queries as $query) {
            $this->assertMatchesRegularExpression('/^\s*select\b/i', $query['query']);
        }

        $this->assertCount(5, $response->viewData('activity'));
        $this->assertEquals($balances, DB::table('materials')->orderBy('id')->get()->toArray());
        $this->assertEquals($orders, DB::table('orders')->orderBy('id')->get()->toArray());
        $this->assertEquals($stock, DB::table('stock_movements')->orderBy('id')->get()->toArray());
        $this->assertEquals($history, DB::table('production_histories')->orderBy('id')->get()->toArray());

        StockMovement::factory()->count(6)->for($material)->create(['created_at' => now()->addMinute()]);
        $this->get(route('dashboard'))->assertOk()
            ->assertViewHas('activity', fn ($items) => $items->count() === 5 && $items->every(fn ($item) => $item['label'] === 'Stok masuk'));
    }

    private function user(Role $role): User
    {
        return User::factory()->create(['role' => $role->value]);
    }

    private function order(OrderStatus $status, ?string $deadline = null, string $title = 'Pesanan sintetis dashboard'): Order
    {
        $order = new Order;
        $order->forceFill([
            'title' => $title, 'description' => 'Spesifikasi uji', 'quantity' => 1,
            'deadline' => $deadline ?? today()->toDateString(), 'order_code' => 'ORD-'.Str::ulid(),
            'customer_id' => Customer::factory()->create()->id,
            'user_id' => $this->user(Role::Admin)->id,
            'status' => $status,
        ])->save();

        return $order;
    }

    private function releasedOrder(ProductionStatus $stage): Order
    {
        $this->inventory ??= $this->user(Role::Inventory);
        $this->operator ??= $this->user(Role::Production);
        $order = $this->order(OrderStatus::WaitingMaterial);
        $design = DesignRevision::factory()->for($order)->create(['approval_status' => DesignApprovalStatus::Approved]);
        $material = Material::factory()->create(['current_stock' => '3.000']);
        $requirements = app(OrderMaterialManagement::class);
        $requirements->add($order, $this->inventory, $material->id, '1.000');
        $requirements->confirm($order, $this->inventory, OrderMaterialManagement::snapshot($order->orderMaterials()->get(), $design->id));

        foreach (array_slice($stage->history(), 1) as $target) {
            app(ProductionManagement::class)->advance($order, $this->operator, $target, $order->latestProductionHistory()->firstOrFail()->id, null);
        }

        return $order->refresh();
    }
}
