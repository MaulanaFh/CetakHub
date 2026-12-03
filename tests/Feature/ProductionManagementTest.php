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
use App\Models\ProductionHistory;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\OrderMaterialManagement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ProductionManagementTest extends TestCase
{
    use RefreshDatabase;

    private ?User $inventory = null;

    public function test_operator_advances_from_real_material_issue_to_completion_without_moving_stock_again(): void
    {
        $this->travelTo(now()->setTime(9, 0, 0));
        Storage::fake('designs');
        $order = $this->releasedOrder('Poster produksi', today()->addDays(2)->toDateString());
        $queue = $order->productionHistories()->sole();
        $design = $order->approvedDesign()->firstOrFail();
        Storage::disk('designs')->put($design->file_path, 'Konten uji produksi');
        $material = $order->orderMaterials()->sole()->material;
        $before = $order->stockMovements()->get()->toArray();
        $operator = $this->user(Role::Production);
        $this->actingAs($operator);

        $this->assertSame(ProductionStatus::WaitingQueue, $queue->status);
        $this->assertSame($this->inventory->id, $queue->user_id);
        $this->assertSame(OrderStatus::ReadyProduction, $order->refresh()->status);
        $this->get(route('production.index'))->assertOk()->assertSee('Poster produksi');
        $this->get(route('production.show', $order))->assertOk()->assertSee('Mulai cetak')
            ->assertSee('Bahan yang dikeluarkan')->assertSee($material->name)->assertSee($design->original_filename)
            ->assertSee('Unduh desain final')->assertSee($order->description);
        $this->get(route('orders.designs.download', [$order, $design]))->assertOk();

        $this->travel(5)->minutes();
        $printing = $this->advance('start-printing', $order, $queue, 'Cetak sisi depan');
        $this->assertSame(ProductionStatus::Printing, $printing->status);
        $this->assertSame(OrderStatus::InProduction, $order->refresh()->status);
        $this->assertSame($operator->id, $printing->user_id);
        $this->assertSame('Cetak sisi depan', $printing->notes);
        $this->assertSame(now()->toDateTimeString(), $printing->created_at->toDateTimeString());
        $this->get(route('production.show', $order))->assertOk()->assertSee('Mulai finishing')->assertDontSee('Mulai cetak');

        $finishing = $this->advance('start-finishing', $order, $printing);
        $this->assertSame(ProductionStatus::Finishing, $finishing->status);
        $this->assertNull($finishing->notes);
        $this->assertSame(OrderStatus::InProduction, $order->refresh()->status);
        $this->get(route('production.show', $order))->assertOk()->assertSee('Selesaikan produksi');

        $completed = $this->advance('complete', $order, $finishing, 'Lolos pemeriksaan akhir');
        $this->assertSame(ProductionStatus::Completed, $completed->status);
        $this->assertSame(OrderStatus::Completed, $order->refresh()->status);
        $this->assertSame($queue->getAttributes(), $queue->fresh()->getAttributes());
        $this->assertSame($before, $order->stockMovements()->get()->toArray());
        $this->assertSame('2.750', $material->refresh()->current_stock);
        $this->get(route('production.show', $order))->assertOk()->assertSee('Lolos pemeriksaan akhir')
            ->assertSee($operator->name)->assertSee('09:05')->assertDontSee('Selesaikan produksi');
    }

    public function test_transitions_reject_skips_backtracking_double_clicks_and_old_forms(): void
    {
        $this->actingAs($this->user(Role::Production));
        $order = $this->releasedOrder();
        $queue = $order->latestProductionHistory()->firstOrFail();

        foreach (['start-finishing', 'complete'] as $action) {
            $this->postJson(route('production.'.$action, $order), ['history_id' => $queue->id])
                ->assertUnprocessable()->assertJsonValidationErrors('production');
        }
        $this->assertSame(1, $order->productionHistories()->count());
        $printing = $this->advance('start-printing', $order, $queue);
        $oldForm = $this->postJson(route('production.start-printing', $order), ['history_id' => $queue->id]);
        $oldForm->assertUnprocessable()->assertJsonPath('errors.production.0', 'Tahap produksi telah berubah. Muat ulang halaman sebelum melanjutkan.');
        $this->postJson(route('production.start-finishing', $order), ['history_id' => $queue->id])
            ->assertUnprocessable()->assertJsonValidationErrors('production');
        $this->postJson(route('production.complete', $order), ['history_id' => $printing->id])
            ->assertUnprocessable()->assertJsonValidationErrors('production');
        $finishing = $this->advance('start-finishing', $order, $printing);
        $this->postJson(route('production.start-printing', $order), ['history_id' => $finishing->id])
            ->assertUnprocessable()->assertJsonPath('errors.production.0', 'Produksi hanya dapat maju satu tahap sesuai urutan.');
        $this->assertSame(3, $order->productionHistories()->count());
        $this->assertSame(OrderStatus::InProduction, $order->refresh()->status);
    }

    public function test_queue_detail_and_actions_require_approved_latest_design_exact_issue_and_consistent_history(): void
    {
        $this->actingAs($this->user(Role::Production));
        $valid = $this->releasedOrder('Tampil di antrean');
        $unapproved = $this->releasedOrder('Revisi terakhir masih pending');
        DesignRevision::factory()->for($unapproved)->create(['version' => 2]);

        $missing = $this->releasedOrder('Pengeluaran hilang');
        DB::table('stock_movements')->where('order_id', $missing->id)->delete();

        $inexact = $this->releasedOrder('Jumlah pengeluaran berbeda');
        DB::table('stock_movements')->where('order_id', $inexact->id)->update(['quantity' => '0.100']);

        $extra = $this->releasedOrder('Ada pengeluaran tanpa kebutuhan');
        StockMovement::factory()->for($extra)->for($this->inventory)->create(['type' => StockMovementType::Out]);

        $outOfSequence = $this->releasedOrder('Urutan tahap tidak sah');
        $outOfSequence->forceFill(['status' => OrderStatus::InProduction])->save();
        foreach ([ProductionStatus::Finishing, ProductionStatus::Printing] as $stage) {
            $outOfSequence->productionHistories()->create(['status' => $stage, 'user_id' => $this->inventory->id]);
        }

        $wrongOrderStatus = $this->releasedOrder('Status pesanan bertentangan');
        $wrongOrderStatus->forceFill(['status' => OrderStatus::InProduction])->save();

        $noHistory = $this->releasedOrder('Riwayat belum tercatat');
        DB::table('production_histories')->where('order_id', $noHistory->id)->delete();

        $unknownStage = $this->releasedOrder('Tahap tidak dikenal');
        DB::table('production_histories')->where('order_id', $unknownStage->id)->update(['status' => 'unknown']);

        $this->get(route('production.index'))->assertOk()->assertSee($valid->title)
            ->assertViewHas('summary', ['waiting_queue' => 1, 'printing' => 0, 'finishing' => 0, 'completed' => 0]);

        foreach ([$unapproved, $missing, $inexact, $extra, $outOfSequence, $wrongOrderStatus, $noHistory, $unknownStage] as $bad) {
            $this->get(route('production.show', $bad))->assertNotFound();
            $id = $bad->latestProductionHistory()->first()?->id ?? 1;
            $this->postJson(route('production.start-printing', $bad), ['history_id' => $id])
                ->assertUnprocessable()->assertJsonValidationErrors('production');
        }

        $this->assertSame(1, $valid->productionHistories()->count());
    }

    public function test_completed_archived_and_cancelled_orders_cannot_advance_and_archive_keeps_history(): void
    {
        $operator = $this->user(Role::Production);
        $this->actingAs($operator);
        $order = $this->releasedOrder('Arsip hasil cetak');
        $printing = $this->advance('start-printing', $order, $order->latestProductionHistory()->firstOrFail());
        $finishing = $this->advance('start-finishing', $order, $printing);
        $completed = $this->advance('complete', $order, $finishing, 'Riwayat tetap tersedia');
        $this->postJson(route('production.complete', $order), ['history_id' => $completed->id])
            ->assertUnprocessable()->assertJsonValidationErrors('production');
        $this->actingAs($this->user(Role::Admin))->patch(route('orders.archive', $order))->assertSessionHasNoErrors();
        $this->actingAs($operator)->get(route('production.index'))->assertOk()->assertDontSee($order->title);
        $this->get(route('production.show', $order))->assertOk()->assertSee('Pesanan diarsipkan')->assertSee('Riwayat tetap tersedia')
            ->assertDontSee('Selesaikan produksi');
        $this->postJson(route('production.start-printing', $order), ['history_id' => $completed->id])
            ->assertUnprocessable()->assertJsonValidationErrors('production');
        $this->assertTrue($completed->fresh()->order->trashed());
        $this->assertSame(4, $order->productionHistories()->count());

        $cancelled = $this->releasedOrder();
        $cancelled->forceFill(['status' => OrderStatus::Cancelled])->save();
        $this->get(route('production.show', $cancelled))->assertForbidden();
        $this->postJson(route('production.start-printing', $cancelled), ['history_id' => 1])->assertForbidden();
    }

    public function test_transaction_failure_after_status_update_rolls_back_history_and_status(): void
    {
        $this->actingAs($this->user(Role::Production));
        $order = $this->releasedOrder();
        $queue = $order->latestProductionHistory()->firstOrFail();
        Order::updated(static function (Order $saved) use ($order): void {
            if ($saved->is($order) && $saved->status === OrderStatus::InProduction) {
                throw new RuntimeException('Kegagalan produksi sintetis.');
            }
        });

        $this->withoutExceptionHandling();
        try {
            $this->post(route('production.start-printing', $order), ['history_id' => $queue->id]);
            $this->fail('Transaksi harus dibatalkan.');
        } catch (RuntimeException $error) {
            $this->assertSame('Kegagalan produksi sintetis.', $error->getMessage());
        }

        $this->assertSame(OrderStatus::ReadyProduction, $order->refresh()->status);
        $this->assertTrue($order->productionHistories()->sole()->is($queue));
        $this->assertSame(1, $order->stockMovements()->count());
    }

    public function test_permissions_enforce_role_scope_guest_status_and_history_id_matching(): void
    {
        $order = $this->releasedOrder();
        $other = $this->releasedOrder();
        $order->customer->update(['email' => 'kontak-rahasia@example.test', 'phone' => '081111222333']);
        $data = ['history_id' => $order->latestProductionHistory()->firstOrFail()->id];
        $index = route('production.index');
        $detail = route('production.show', $order);
        $action = route('production.start-printing', $order);

        $this->get($index)->assertRedirectToRoute('login');
        $this->get($detail)->assertRedirectToRoute('login');
        $this->post($action, $data)->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->create(['role' => Role::Production->value, 'is_active' => false]));
        $this->post($action, $data)->assertRedirectToRoute('login');

        foreach ([Role::Owner, Role::Admin, Role::Designer, Role::Inventory] as $role) {
            $this->actingAs($this->user($role));
            if (in_array($role, [Role::Owner, Role::Admin], true)) {
                $this->get($index)->assertOk();
                $this->get($detail)->assertOk()->assertSee('Riwayat produksi')->assertDontSee('Mulai cetak');
            } else {
                $this->get($index)->assertForbidden();
                $this->get($detail)->assertForbidden();
                $this->get(route('orders.show', $order))->assertOk()->assertSee('Menunggu antrean')->assertDontSee('Lihat riwayat produksi');
            }
            foreach (['start-printing', 'start-finishing', 'complete'] as $mutation) {
                $this->post(route('production.'.$mutation, $order), $data)->assertForbidden();
            }
        }

        $this->actingAs($this->user(Role::Production));
        $this->get($detail)->assertOk()->assertDontSee('kontak-rahasia@example.test')->assertDontSee('081111222333');
        $this->postJson($action, ['history_id' => $other->latestProductionHistory()->firstOrFail()->id])
            ->assertUnprocessable()->assertJsonValidationErrors('production');
        $this->postJson($action, $data + ['status' => 'completed', 'user_id' => $this->inventory->id, 'notes' => str_repeat('x', 5001)])
            ->assertUnprocessable()->assertJsonValidationErrors(['status', 'user_id', 'notes']);
        $this->patch($detail, ['status' => 'completed'])->assertMethodNotAllowed();
        $this->delete($detail.'/history/'.$data['history_id'])->assertNotFound();
        $this->assertSame(1, $order->productionHistories()->count());
        $this->assertSame(1, $other->productionHistories()->count());
    }

    public function test_search_stage_deadlines_sort_pagination_and_summary_share_queue_scope(): void
    {
        $this->actingAs($this->user(Role::Production));
        $first = $this->releasedOrder('Label batch awal', '2026-12-04');
        $last = $this->releasedOrder('Label batch akhir', '2026-12-06');
        foreach (range(1, 14) as $index) {
            $this->releasedOrder('Label batch '.$index, '2026-12-05');
        }
        $printing = $this->releasedOrder('Label batch sedang dicetak', '2026-12-05');
        $this->advance('start-printing', $printing, $printing->latestProductionHistory()->firstOrFail());
        $this->releasedOrder('Label batch di luar tenggat', '2026-12-07');
        $this->releasedOrder('Kartu nama', '2026-12-05');

        $filters = ['q' => 'Label batch', 'deadline_from' => '2026-12-04', 'deadline_to' => '2026-12-06', 'stage' => 'waiting_queue'];
        $this->get(route('production.index', $filters))->assertOk()
            ->assertViewHas('orders', fn ($page) => $page->total() === 16 && $page->first()->is($first))
            ->assertViewHas('summary', ['waiting_queue' => 16, 'printing' => 1, 'finishing' => 0, 'completed' => 0])
            ->assertSee('stage=waiting_queue')->assertSee('page=2')->assertDontSee($printing->title);
        $this->get(route('production.index', $filters + ['page' => 2]))->assertOk()
            ->assertViewHas('orders', fn ($page) => $page->count() === 1 && $page->first()->is($last));
        $this->get(route('production.index', $filters + ['sort' => 'deadline_desc']))->assertOk()
            ->assertViewHas('orders', fn ($page) => $page->first()->is($last));
        $this->get(route('production.index', ['q' => $printing->order_code]))->assertOk()
            ->assertSee($printing->title)->assertDontSee($first->title);
        $this->get(route('production.index', ['q' => '%']))->assertOk()->assertSee('Tidak ada pesanan produksi yang sesuai.');
        $this->get(route('production.index', ['stage' => 'invalid']))->assertRedirectToRoute('production.index')->assertSessionHasErrors('stage');
    }

    private function releasedOrder(string $title = 'Pesanan sintetis produksi', ?string $deadline = null): Order
    {
        $this->inventory ??= $this->user(Role::Inventory);
        $design = DesignRevision::factory()->create(['approval_status' => DesignApprovalStatus::Approved]);
        $order = $design->order;
        $order->forceFill(['title' => $title, 'deadline' => $deadline ?? today()->toDateString(), 'status' => OrderStatus::WaitingMaterial])->save();
        $material = Material::factory()->create(['current_stock' => '4.000']);
        $requirements = app(OrderMaterialManagement::class);
        $requirements->add($order, $this->inventory, $material->id, '1.250');
        $snapshot = OrderMaterialManagement::snapshot($order->orderMaterials()->get(), $design->id);
        $requirements->confirm($order, $this->inventory, $snapshot);

        return $order->refresh();
    }

    private function advance(string $action, Order $order, ProductionHistory $current, ?string $notes = null): ProductionHistory
    {
        $this->post(route('production.'.$action, $order), ['history_id' => $current->id, 'notes' => $notes])
            ->assertRedirectToRoute('production.show', $order)->assertSessionHasNoErrors();

        return $order->latestProductionHistory()->firstOrFail();
    }

    private function user(Role $role): User
    {
        return User::factory()->create(['role' => $role->value]);
    }
}
