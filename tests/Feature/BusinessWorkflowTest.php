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
use App\Models\ProductionHistory;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\StockQuantity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BusinessWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'synthetic-workflow-test';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 3)->setTime(10, 0));
        config(['dashboard.deadline_days' => 3]);
        Storage::fake(DesignRevision::DISK);
        Storage::fake('public');
    }

    public function test_five_roles_take_a_customer_order_from_login_to_archived_operational_reports(): void
    {
        $owner = $this->initialOwner();
        $this->login($owner);
        $admin = $this->provision(Role::Admin);
        $designer = $this->provision(Role::Designer);
        $inventory = $this->provision(Role::Inventory);
        $operator = $this->provision(Role::Production);
        $this->dashboard()->assertViewHas('cards.active.total', 0);

        $this->switchUser($admin);
        $customer = $this->createCustomer();
        $this->travel(-1)->days();
        $overdue = $this->createOrder($customer, 'Poster uji tenggat lewat', '2026-12-02');
        $this->travel(1)->days();
        $order = $this->createOrder($customer, 'Banner uji lintas divisi', '2026-12-06');
        $this->assertNotSame($overdue->order_code, $order->order_code);
        $this->assertTrue($order->creator->is($admin));
        $this->dashboard()->assertViewHasAll(['cards.active.total' => 2, 'cards.due_soon.total' => 1, 'cards.overdue.total' => 1]);
        $this->patchJson(route('customers.archive', $customer))->assertUnprocessable()->assertJsonValidationErrors('customer');
        $this->assertNotSoftDeleted($customer);

        $this->switchUser($designer);
        $this->startDesign($order);
        $v1 = $this->uploadDesign($order, 'v1.pdf');
        $this->patchJson(route('orders.designs.approve', [$order, $v1]))->assertForbidden();
        $this->postJson(route('stock-movements.store'))->assertForbidden();
        $this->assertSame(DesignApprovalStatus::Pending, $v1->fresh()->approval_status);

        $this->switchUser($admin);
        $this->patch(route('orders.designs.request-revision', [$order, $v1]), ['review_notes' => 'Perbesar judul.'])
            ->assertRedirectToRoute('orders.show', $order)->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::InDesign, $order->fresh()->status);

        $this->switchUser($designer);
        $this->dashboard()->assertViewHas('cards.revision_needed.total', 1);
        foreach (['reports.orders', 'reports.stock', 'reports.production'] as $name) {
            $this->get(route($name))->assertForbidden();
        }
        $v2 = $this->uploadDesign($order, 'v2.pdf');
        $this->assertSame(2, $v2->version);
        $this->assertTrue($v2->uploader->is($designer));
        $v1->refresh();
        $this->assertSame(1, $v1->version);
        $this->assertSame(DesignApprovalStatus::RevisionNeeded, $v1->approval_status);
        $this->assertSame('Perbesar judul.', $v1->review_notes);
        $this->assertTrue($v1->reviewer->is($admin));
        $this->assertNotSame($v1->file_path, $v2->file_path);
        $this->assertDownloadBytes($order, $v1);
        $this->get(route('orders.designs.download', [$overdue, $v1]))->assertNotFound();

        $this->switchUser($inventory);
        $this->postJson(route('orders.materials.confirm', $order), ['snapshot' => str_repeat('0', 64)])->assertForbidden();
        $this->dashboard()->assertViewHas('cards.active.total', 0)->assertDontSee($order->order_code);

        $this->switchUser($admin);
        $this->patchJson(route('orders.designs.approve', [$order, $v1]))->assertUnprocessable()->assertJsonValidationErrors('design_review');
        $this->approveDesign($order, $v2);
        $this->assertTrue($v2->fresh()->reviewer->is($admin));

        $this->switchUser($operator);
        $this->get(route('production.show', $order))->assertForbidden();
        $this->get(route('orders.designs.download', [$order, $v2]))->assertForbidden();
        $this->postJson(route('production.start-printing', $order), ['history_id' => 1])->assertForbidden();
        $this->dashboard()->assertViewHas('cards.active.total', 0)->assertDontSee($order->order_code);

        $this->switchUser($inventory);
        $paper = $this->createMaterial('Media banner uji', 'meter', '6');
        $ink = $this->createMaterial('Tinta uji', 'kg', '0.500');
        $this->dashboard()->assertViewHasAll(['cards.active.total' => 1, 'cards.low_stock.total' => 2, 'cards.empty_stock.total' => 2]);
        $this->receive($paper, '10.125');
        $firstInkReceipt = $this->receive($ink, '1');
        $this->dashboard()->assertViewHasAll(['cards.low_stock.total' => 0, 'cards.empty_stock.total' => 0]);
        $this->addRequirement($order, $paper, '4.125');
        $this->addRequirement($order, $ink, '2.500');
        $confirmation = $this->confirmation($order, enough: false);
        $this->postJson(route('orders.materials.confirm', $order), $confirmation)
            ->assertUnprocessable()->assertJsonPath('errors.requirements.0', "Stok {$ink->name} tidak mencukupi. Pengeluaran bahan dibatalkan.");
        $this->assertStockUnchangedBeforeIssue($order, [$paper, $ink], ['10.125', '1.000'], 2);
        $this->receive($ink, '1.500');
        $this->assertSame($confirmation, $this->confirmation($order, enough: true));
        $this->assertStockUnchangedBeforeIssue($order, [$paper, $ink], ['10.125', '2.500'], 3);

        $this->post(route('orders.materials.confirm', $order), $confirmation)
            ->assertRedirectToRoute('orders.show', $order)->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::ReadyProduction, $order->fresh()->status);
        $this->assertSame('6.000', $paper->fresh()->current_stock);
        $this->assertSame('0.000', $ink->fresh()->current_stock);
        $issues = $order->stockMovements()->orderBy('material_id')->get();
        $this->assertSame(['10.125', '2.500'], $issues->pluck('stock_before')->all());
        $this->assertSame(['6.000', '0.000'], $issues->pluck('stock_after')->all());
        $this->assertSame([$inventory->id, $inventory->id], $issues->pluck('user_id')->all());
        $queue = $order->productionHistories()->sole();
        $this->assertSame(ProductionStatus::WaitingQueue, $queue->status);
        $this->assertTrue($queue->user->is($inventory));
        $this->post(route('orders.materials.confirm', $order), $confirmation)
            ->assertSessionHas('success', 'Pengeluaran bahan untuk pesanan ini sudah tercatat.');
        $this->postJson(route('production.start-printing', $order), ['history_id' => $queue->id])->assertForbidden();
        $this->get(route('orders.designs.download', [$order, $v2]))->assertForbidden();
        $this->dashboard()->assertViewHasAll(['cards.active.total' => 0, 'cards.low_stock.total' => 2, 'cards.empty_stock.total' => 1]);
        $this->patchJson(route('materials.archive', $ink))->assertUnprocessable()->assertJsonValidationErrors('material');
        $this->assertNotSoftDeleted($ink);

        $this->switchUser($admin);
        $this->patchJson(route('orders.cancel', $order), ['cancellation_reason' => 'Sudah mengeluarkan stok.'])
            ->assertUnprocessable()->assertJsonValidationErrors('order');
        $this->assertSame(OrderStatus::ReadyProduction, $order->fresh()->status);

        $this->switchUser($operator);
        $this->get(route('production.index'))->assertOk()->assertSee($order->order_code)->assertDontSee($overdue->order_code);
        $this->get(route('production.show', $order))->assertOk()->assertSee(route('orders.designs.download', [$order, $v2]));
        $this->assertDownloadBytes($order, $v2);
        $this->get(route('orders.designs.download', [$order, $v1]))->assertForbidden();
        $this->patchJson(route('orders.designs.approve', [$order, $v2]))->assertForbidden();
        $this->postJson(route('stock-movements.store'))->assertForbidden();
        $this->dashboard()->assertViewHasAll(['cards.active.total' => 1, 'cards.due_soon.total' => 1, 'cards.overdue.total' => 0])
            ->assertDontSee($overdue->order_code);

        $printing = $this->advanceProduction($order, 'start-printing', ProductionStatus::Printing);
        $this->postJson(route('production.start-finishing', $order), ['history_id' => $queue->id])
            ->assertUnprocessable()->assertJsonPath('errors.production.0', 'Tahap produksi telah berubah. Muat ulang halaman sebelum melanjutkan.');
        $this->assertTrue($order->latestProductionHistory()->firstOrFail()->is($printing));
        $this->advanceProduction($order, 'start-finishing', ProductionStatus::Finishing);
        $this->dashboard()->assertViewHas('production', ['waiting_queue' => 0, 'printing' => 0, 'finishing' => 1, 'completed' => 0]);
        $this->advanceProduction($order, 'complete', ProductionStatus::Completed);
        $this->dashboard()->assertViewHas('cards.active.total', 0)
            ->assertViewHas('production', ['waiting_queue' => 0, 'printing' => 0, 'finishing' => 0, 'completed' => 1]);
        $history = $order->productionHistories()->orderBy('id')->get();
        $this->assertSame(ProductionStatus::cases(), $history->pluck('status')->all());
        $this->assertSame([$inventory->id, $operator->id, $operator->id, $operator->id], $history->pluck('user_id')->all());
        $this->assertSame($issues->modelKeys(), $order->stockMovements()->orderBy('material_id')->get()->modelKeys());
        $this->assertSame('6.000', $paper->fresh()->current_stock);
        $this->assertSame('0.000', $ink->fresh()->current_stock);

        $this->switchUser($inventory);
        $mistake = $this->receive($ink, '0.250');
        $payload = ['notes' => 'Koreksi penerimaan uji.', 'idempotency_key' => (string) Str::uuid()];
        $this->post(route('stock-movements.reverse', $mistake), $payload)->assertSessionHasNoErrors();
        $correction = $mistake->reversal()->sole();
        $this->assertSame('0.250', $correction->stock_before);
        $this->assertSame('0.000', $correction->stock_after);
        $this->patch(route('materials.archive', $ink))->assertSessionHasNoErrors();
        $this->assertSoftDeleted($ink);
        $this->assertTrue($correction->fresh()->material->trashed());

        $this->switchUser($admin);
        $this->dashboard()->assertViewHasAll(['cards.active.total' => 1, 'cards.completed.total' => 1]);
        $this->patch(route('orders.archive', $order))->assertSessionHasNoErrors();
        $this->assertSoftDeleted($order);
        $this->get(route('reports.orders'))->assertOk()->assertViewHas('completed', 1);
        $this->get(route('reports.stock'))->assertOk()->assertViewHas('counts', ['in' => 4, 'out' => 3]);
        $this->get(route('reports.production'))->assertOk()->assertViewHas('activities', 4);

        $this->switchUser($inventory);
        $this->get(route('reports.orders'))->assertForbidden();
        $this->get(route('reports.production'))->assertForbidden();
        $this->get(route('reports.stock', ['material_id' => $ink->id]))->assertOk()->assertViewHas('counts', ['in' => 3, 'out' => 2])
            ->assertSee(route('orders.show', $order))->assertDontSee(route('orders.show', $overdue))
            ->assertDontSee('private-workflow@example.test');

        $this->switchUser($operator);
        $this->get(route('reports.orders'))->assertForbidden();
        $this->get(route('reports.stock'))->assertForbidden();
        $this->get(route('reports.production'))->assertOk()->assertViewHasAll(['activities' => 4, 'uniqueOrders' => 1])
            ->assertSee(route('orders.show', $order))->assertDontSee($overdue->order_code)
            ->assertDontSee('private-workflow@example.test');
        $this->get(route('reports.production', ['stage' => ProductionStatus::Finishing->value]))->assertOk()
            ->assertViewHasAll(['activities' => 1, 'uniqueOrders' => 1]);
        $this->get(route('production.show', $order))->assertOk()->assertSee('Selesai uji.');

        $this->switchUser($owner);
        $this->assertOperationalReports($order, $overdue, $paper, $ink, $firstInkReceipt, $correction);
        $this->assertBusinessInvariants($owner);
        $this->post(route('logout'))->assertRedirectToRoute('login');
        $this->get(route('orders.designs.download', [$order, $v2]))->assertRedirectToRoute('login');
    }

    public function test_cancelling_before_and_after_design_approval_keeps_audit_history_without_releasing_stock(): void
    {
        $admin = User::factory()->create();
        $designer = User::factory()->create(['role' => Role::Designer->value]);
        $inventory = User::factory()->create(['role' => Role::Inventory->value]);
        $this->actingAs($admin);
        $customer = $this->createCustomer();
        $early = $this->createOrder($customer, 'Pembatalan uji sebelum desain');
        $waiting = $this->createOrder($customer, 'Pembatalan uji sebelum pengeluaran');
        $this->cancelOrder($early, $admin);
        $this->actingAs($designer)->patchJson(route('orders.start-design', $early))->assertForbidden();
        $this->assertFalse($early->designRevisions()->exists());

        $this->startDesign($waiting);
        $design = $this->uploadDesign($waiting, 'cancelled.pdf');
        $this->actingAs($admin);
        $this->approveDesign($waiting, $design);
        $this->actingAs($inventory);
        $material = $this->createMaterial('Media uji pembatalan', 'meter');
        $this->receive($material, '4');
        $this->addRequirement($waiting, $material, '2');
        $form = $this->confirmation($waiting, enough: true);
        $this->actingAs($admin);
        $this->cancelOrder($waiting, $admin);
        $this->assertDownloadBytes($waiting, $design);
        $this->patch(route('customers.archive', $customer))->assertSessionHasNoErrors();
        $this->assertSoftDeleted($customer);
        $this->assertTrue($waiting->fresh()->customer->trashed());

        $this->actingAs($inventory)->postJson(route('orders.materials.confirm', $waiting), $form)
            ->assertUnprocessable()->assertJsonValidationErrors('order');
        $this->assertSame(OrderStatus::Cancelled, $waiting->fresh()->status);
        $this->assertSame(DesignApprovalStatus::Approved, $design->fresh()->approval_status);
        $this->assertSame('2.000', $waiting->orderMaterials()->sole()->quantity);
        $this->assertSame('4.000', $material->fresh()->current_stock);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseCount('production_histories', 0);
    }

    public function test_guest_and_revoked_sessions_cannot_reach_modules_and_account_policies_keep_the_owner_active(): void
    {
        foreach (['dashboard', 'customers.index', 'orders.index', 'materials.index', 'stock-movements.index', 'production.index', 'users.index',
            'reports.orders', 'reports.stock', 'reports.production'] as $name) {
            $this->get(route($name))->assertRedirectToRoute('login');
        }

        $owner = $this->initialOwner();
        $this->login($owner);
        $admin = $this->provision(Role::Admin);
        $designer = $this->provision(Role::Designer);
        $this->patchJson(route('users.status', $owner), ['is_active' => false])
            ->assertUnprocessable()->assertJsonPath('errors.is_active.0', 'Owner aktif terakhir harus dipertahankan.');
        $this->postJson(route('customers.store'))->assertForbidden();
        $this->postJson(route('orders.store'))->assertForbidden();
        $this->postJson(route('stock-movements.store'))->assertForbidden();

        $this->switchUser($admin);
        $this->get(route('users.show', $owner))->assertForbidden();
        $this->putJson(route('users.update', $admin), $this->accountPayload(Role::Owner))->assertForbidden();
        $this->putJson(route('users.update', $designer), ['role' => Role::Admin->value, 'name' => $designer->name, 'email' => $designer->email])
            ->assertForbidden();
        $this->postJson(route('users.store'), $this->accountPayload(Role::Owner))->assertForbidden();
        $this->assertSame(Role::Admin, $admin->fresh()->assignedRole());
        $this->assertSame(Role::Designer, $designer->fresh()->assignedRole());
        $this->assertTrue($owner->fresh()->is_active);
        $this->assertDatabaseCount('users', 3);

        $login = $this->switchUser($designer);
        session()->flush();
        Auth::forgetGuards();
        $sessionCookie = config('session.cookie');
        $adminLogin = $this->login($admin);
        $this->withCookie($sessionCookie, $adminLogin->getCookie($sessionCookie)->getValue())
            ->patch(route('users.status', $designer), ['is_active' => false])
            ->assertRedirectToRoute('users.show', $designer)->assertSessionHasNoErrors();
        $this->assertFalse($designer->fresh()->is_active);
        session()->flush();
        Auth::forgetGuards();
        $this->withCookie($sessionCookie, $login->getCookie($sessionCookie)->getValue())
            ->get(route('reports.orders'))->assertRedirectToRoute('login')
            ->assertSessionHasErrors(['email' => 'Sesi akun sudah tidak berlaku.']);
        $this->assertGuest('web');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    #[DataProvider('cancelledWrites')]
    public function test_issue_rolls_back_when_a_write_is_cancelled_and_a_fresh_confirmation_can_retry(string $event): void
    {
        $admin = User::factory()->create();
        $designer = User::factory()->create(['role' => Role::Designer->value]);
        $inventory = User::factory()->create(['role' => Role::Inventory->value]);
        $this->actingAs($admin);
        $order = $this->createOrder($this->createCustomer(), 'Pengeluaran uji kegagalan tulis');
        $this->actingAs($designer);
        $this->startDesign($order);
        $design = $this->uploadDesign($order, 'rollback.pdf');
        $this->actingAs($admin);
        $this->approveDesign($order, $design);
        $this->actingAs($inventory);
        $first = $this->createMaterial('Media uji rollback', 'meter');
        $second = $this->createMaterial('Tinta uji rollback', 'kg');
        $this->receive($first, '6');
        $this->receive($second, '8');
        $this->addRequirement($order, $first, '2');
        $this->addRequirement($order, $second, '3');
        $stale = $this->confirmation($order, enough: true);
        $row = $order->orderMaterials()->whereBelongsTo($second, 'material')->sole();
        $this->patch(route('orders.materials.update', [$order, $row]), ['quantity' => '4'])->assertSessionHasNoErrors();
        $url = route('orders.materials.confirm', $order);
        $this->postJson($url, $stale)->assertUnprocessable()
            ->assertJsonPath('errors.requirements.0', 'Kebutuhan atau desain berubah. Muat ulang halaman sebelum mengonfirmasi pengeluaran.');
        $this->assertStockUnchangedBeforeIssue($order, [$first, $second], ['6.000', '8.000'], 2);
        $current = $this->confirmation($order, enough: true);
        $this->assertNotSame($stale, $current);

        $cancelWrite = true;
        Event::listen($event, static function ($model) use ($second, &$cancelWrite): ?bool {
            if ($cancelWrite && match (true) {
                $model instanceof Material => $model->is($second),
                $model instanceof StockMovement => $model->material_id === $second->id,
                default => true,
            }) {
                return false;
            }

            return null;
        });

        $failure = $this->postJson($url, $current);
        $this->assertStockUnchangedBeforeIssue($order, [$first, $second], ['6.000', '8.000'], 2);
        $failure->assertInternalServerError();
        $this->assertSame('4.000', $row->fresh()->quantity);

        $cancelWrite = false;
        $this->post($url, $current)->assertRedirectToRoute('orders.show', $order)->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::ReadyProduction, $order->fresh()->status);
        $this->assertSame('4.000', $first->fresh()->current_stock);
        $this->assertSame('4.000', $second->fresh()->current_stock);
        $this->assertSame(['2.000', '4.000'], $order->stockMovements()->orderBy('material_id')->pluck('quantity')->all());
        $this->assertSame(ProductionStatus::WaitingQueue, $order->productionHistories()->sole()->status);
    }

    public static function cancelledWrites(): array
    {
        return [
            'second balance' => ['eloquent.updating: '.Material::class],
            'second movement' => ['eloquent.creating: '.StockMovement::class],
            'queue entry' => ['eloquent.creating: '.ProductionHistory::class],
            'order status' => ['eloquent.updating: '.Order::class],
        ];
    }

    private function initialOwner(): User
    {
        return User::factory()->create(['role' => Role::Owner->value, 'password' => self::PASSWORD]);
    }

    private function accountPayload(Role $role): array
    {
        return [
            'name' => 'Akun uji '.$role->label(),
            'email' => $role->value.'-workflow@example.test',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'role' => $role->value,
            'is_active' => true,
        ];
    }

    private function provision(Role $role): User
    {
        $payload = $this->accountPayload($role);
        $response = $this->post(route('users.store'), $payload);
        $user = User::where('email', $payload['email'])->sole();
        $response->assertRedirectToRoute('users.show', $user)->assertSessionHasNoErrors();
        $this->assertSame($role, $user->assignedRole());

        return $user;
    }

    private function login(User $user): TestResponse
    {
        $response = $this->post(route('login.store'), ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertRedirectToRoute('dashboard')->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user, 'web');

        return $response;
    }

    private function switchUser(User $user): TestResponse
    {
        $this->post(route('logout'))->assertRedirectToRoute('login');
        Auth::forgetGuards();

        return $this->login($user);
    }

    private function createCustomer(): Customer
    {
        $this->post(route('customers.store'), [
            'name' => 'Pelanggan uji integrasi', 'phone' => '000 000 000', 'email' => 'private-workflow@example.test',
        ])->assertRedirectToRoute('customers.index')->assertSessionHasNoErrors();

        return Customer::query()->sole();
    }

    private function createOrder(Customer $customer, string $title, string $deadline = '2026-12-06'): Order
    {
        $response = $this->post(route('orders.store'), [
            'customer_id' => $customer->id, 'title' => $title, 'description' => 'Spesifikasi sintetis.',
            'quantity' => 3, 'deadline' => $deadline,
        ])->assertSessionHasNoErrors();
        $order = $customer->orders()->where('title', $title)->sole();
        $response->assertRedirectToRoute('orders.show', $order)->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertMatchesRegularExpression('/^ORD-/', $order->order_code);

        return $order;
    }

    private function startDesign(Order $order): void
    {
        $this->patch(route('orders.start-design', $order))->assertRedirectToRoute('orders.show', $order)->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::InDesign, $order->fresh()->status);
    }

    private function uploadDesign(Order $order, string $name): DesignRevision
    {
        $this->post(route('orders.designs.store', $order), ['design_file' => UploadedFile::fake()->createWithContent($name, $this->pdf($name))])
            ->assertRedirectToRoute('orders.show', $order)->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::WaitingApproval, $order->fresh()->status);
        $design = $order->designRevisions()->where('original_filename', $name)->sole();
        Storage::disk(DesignRevision::DISK)->assertExists($design->file_path);
        Storage::disk('public')->assertMissing($design->file_path);

        return $design;
    }

    private function pdf(string $name): string
    {
        return "%PDF-1.4\n% $name\n1 0 obj\n<<>>\nendobj\n%%EOF\n";
    }

    private function assertDownloadBytes(Order $order, DesignRevision $revision): void
    {
        $response = $this->get(route('orders.designs.download', [$order, $revision]))->assertDownload($revision->original_filename);
        $this->assertSame($this->pdf($revision->original_filename), $response->streamedContent());
    }

    private function approveDesign(Order $order, DesignRevision $revision): void
    {
        $this->patch(route('orders.designs.approve', [$order, $revision]))->assertRedirectToRoute('orders.show', $order)->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::WaitingMaterial, $order->fresh()->status);
        $this->assertSame(DesignApprovalStatus::Approved, $revision->fresh()->approval_status);
    }

    private function cancelOrder(Order $order, User $actor): void
    {
        $this->patch(route('orders.cancel', $order), ['cancellation_reason' => 'Pembatalan sintetis.'])
            ->assertRedirectToRoute('orders.show', $order)->assertSessionHasNoErrors();
        $order->refresh();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertTrue($order->canceller->is($actor));
        $this->assertSame('Pembatalan sintetis.', $order->cancellation_reason);
    }

    private function createMaterial(string $name, string $unit, string $minimum = '0'): Material
    {
        $response = $this->post(route('materials.store'), ['name' => $name, 'unit' => $unit, 'minimum_stock' => $minimum])
            ->assertSessionHasNoErrors();
        $material = Material::where('name', $name)->sole();
        $response->assertRedirectToRoute('materials.show', $material)->assertSessionHasNoErrors();
        $this->assertSame('0.000', $material->current_stock);

        return $material;
    }

    private function receive(Material $material, string $quantity): StockMovement
    {
        $key = (string) Str::uuid();
        $this->post(route('stock-movements.store'), [
            'material_id' => $material->id, 'type' => StockMovementType::In->value, 'quantity' => $quantity,
            'notes' => 'Penerimaan stok sintetis.', 'idempotency_key' => $key,
        ])->assertRedirectToRoute('stock-movements.index')->assertSessionHasNoErrors();

        return $material->stockMovements()->where('idempotency_key', $key)->sole();
    }

    private function addRequirement(Order $order, Material $material, string $quantity): void
    {
        $this->post(route('orders.materials.store', $order), ['material_id' => $material->id, 'quantity' => $quantity])
            ->assertRedirectToRoute('orders.show', $order)->assertSessionHasNoErrors();
    }

    private function confirmation(Order $order, bool $enough): array
    {
        $page = $this->get(route('orders.show', $order))->assertOk()
            ->assertSee($enough ? 'Stok saat ini cukup untuk semua kebutuhan.' : 'Stok saat ini belum cukup untuk semua kebutuhan.');
        $matched = preg_match('/name="snapshot" value="([a-f0-9]{64})"/', $page->getContent(), $fields);
        $this->assertSame(1, $matched);

        return ['snapshot' => $fields[1]];
    }

    private function assertStockUnchangedBeforeIssue(Order $order, array $materials, array $balances, int $journalCount): void
    {
        $this->assertSame(OrderStatus::WaitingMaterial, $order->fresh()->status);
        $this->assertSame($balances, array_map(fn (Material $material) => $material->fresh()->current_stock, $materials));
        $this->assertDatabaseCount('stock_movements', $journalCount);
        $this->assertFalse($order->stockMovements()->exists());
        $this->assertFalse($order->productionHistories()->exists());
    }

    private function advanceProduction(Order $order, string $action, ProductionStatus $target): ProductionHistory
    {
        $page = $this->get(route('production.show', $order))->assertOk()->assertSee(route('production.'.$action, $order));
        $matched = preg_match('/name="history_id" value="([0-9]+)"/', $page->getContent(), $fields);
        $this->assertSame(1, $matched);
        $this->travel(1)->minutes();
        $this->post(route('production.'.$action, $order), ['history_id' => $fields[1], 'notes' => $target->label().' uji.'])
            ->assertRedirectToRoute('production.show', $order)->assertSessionHasNoErrors();
        $entry = $order->latestProductionHistory()->firstOrFail();
        $this->assertSame($target, $entry->status);
        $this->assertSame($target->orderStatus(), $order->fresh()->status);
        $this->assertTrue($entry->created_at->equalTo(now()));

        return $entry;
    }

    private function dashboard(): TestResponse
    {
        return $this->get(route('dashboard'))->assertOk();
    }

    private function assertOperationalReports(Order $order, Order $overdue, Material $paper, Material $ink, StockMovement $receipt, StockMovement $correction): void
    {
        DB::enableQueryLog();
        try {
            $this->dashboard()->assertViewHasAll([
                'cards.active.total' => 1, 'cards.completed.total' => 1, 'cards.due_soon.total' => 0, 'cards.overdue.total' => 1,
                'cards.low_stock.total' => 1, 'distributionTotal' => 2,
                'production' => ['waiting_queue' => 0, 'printing' => 0, 'finishing' => 0, 'completed' => 0],
            ])->assertSee(route('orders.show', $overdue));
            $orders = $this->get(route('reports.orders'))->assertOk()
                ->assertViewHasAll(['total' => 2, 'active' => 1, 'completed' => 1])->assertSee(route('orders.show', $order));
            $this->assertTrue($orders->viewData('rows')->getCollection()->firstWhere('id', $order->id)->trashed());
            $this->get(route('reports.orders', ['from' => '2026-12-03', 'to' => '2026-12-03']))->assertOk()
                ->assertViewHasAll(['total' => 1, 'active' => 0, 'completed' => 1])->assertDontSee($overdue->order_code);

            $stock = $this->get(route('reports.stock'))->assertOk()->assertViewHas('counts', ['in' => 4, 'out' => 3]);
            $groups = $stock->viewData('materialTotals')->getCollection()->keyBy('id');
            $this->assertCount(2, $groups);
            $this->assertSame(['meter', '10.125', '4.125'], [$groups[$paper->id]->unit, $groups[$paper->id]->in_total, $groups[$paper->id]->out_total]);
            $this->assertSame(['kg', '2.750', '2.750'], [$groups[$ink->id]->unit, $groups[$ink->id]->in_total, $groups[$ink->id]->out_total]);
            $this->assertNotNull($groups[$ink->id]->deleted_at);
            $journal = $stock->viewData('rows')->getCollection()->keyBy('id');
            $this->assertSame('0.000', $journal[$receipt->id]->stock_before);
            $this->assertSame('1.000', $journal[$receipt->id]->stock_after);
            $this->assertSame($correction->reverses_id, $journal[$correction->id]->original->id);

            $this->get(route('reports.production'))->assertOk()->assertViewHasAll([
                'activities' => 4, 'uniqueOrders' => 1,
                'summary' => ['waiting_queue' => 1, 'printing' => 1, 'finishing' => 1, 'completed' => 1],
            ])->assertSee(route('orders.show', $order))->assertDontSee($overdue->order_code);

            $queries = DB::getQueryLog();
            $this->assertNotEmpty($queries);
            $this->assertSame([], array_values(array_filter($queries, fn (array $entry) => ! str_starts_with(strtolower($entry['query']), 'select '))));
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    }

    private function assertBusinessInvariants(User $owner): void
    {
        foreach (Material::withTrashed()->get() as $material) {
            $balance = 0;
            foreach ($material->stockMovements()->orderBy('id')->get() as $entry) {
                $this->assertSame(StockQuantity::decimal($balance), $entry->stock_before);
                $quantity = StockQuantity::units($entry->quantity);
                $balance += $entry->type === StockMovementType::In ? $quantity : -$quantity;
                $this->assertGreaterThanOrEqual(0, $balance);
                $this->assertSame(StockQuantity::decimal($balance), $entry->stock_after);
                $this->assertTrue($entry->material->is($material));
            }
            $this->assertSame(StockQuantity::decimal($balance), $material->current_stock);
            if ($material->trashed()) {
                $this->assertFalse($material->activeOrderMaterials()->exists());
            }
        }

        foreach (Order::withTrashed()->get() as $order) {
            $versions = $order->designRevisions()->orderBy('version')->get()->pluck('version')->all();
            $this->assertSame($versions === [] ? [] : range(1, count($versions)), $versions);
            $stages = $order->productionHistories()->orderBy('id')->get()->pluck('status');
            $issues = $order->stockMovements()->orderBy('material_id')->get();
            if ($stages->isEmpty()) {
                $this->assertCount(0, $issues);

                continue;
            }
            $this->assertSame($stages->last()->history(), $stages->all());
            $this->assertSame($stages->last()->orderStatus(), $order->status);
            $needs = $order->orderMaterials()->orderBy('material_id')->get();
            $this->assertSame($needs->pluck('material_id')->all(), $issues->pluck('material_id')->all());
            $this->assertSame($needs->pluck('quantity')->all(), $issues->pluck('quantity')->all());
            foreach ($issues as $issue) {
                $this->assertSame(StockMovementType::Out, $issue->type);
                $this->assertTrue($issue->order->is($order));
                $this->assertNull($issue->reverses_id);
            }
        }

        $this->assertFalse(Customer::onlyTrashed()->whereHas('activeOrders')->exists());
        $this->assertTrue(User::where('role', Role::Owner->value)->where('is_active', true)->sole()->is($owner));
    }
}
