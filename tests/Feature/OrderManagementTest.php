<?php

namespace Tests\Feature;

use App\Enums\DesignApprovalStatus;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Customer;
use App\Models\DesignRevision;
use App\Models\Order;
use App\Models\User;
use App\Services\CustomerOrderLifecycle;
use App\Services\OrderManagement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_records_pending_orders_with_distinct_codes_and_authenticated_creator(): void
    {
        $admin = $this->actor(Role::Admin);
        $customer = Customer::factory()->create();
        $archived = Customer::factory()->create(['name' => 'Kontak lama']);
        $archived->delete();
        $this->actingAs($admin, 'web')->get(route('orders.create'))->assertOk()
            ->assertSee($customer->name)->assertDontSee($archived->name);

        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->post(route('orders.store'), $this->data($customer))->assertRedirectToRoute('orders.show', Order::latest('id')->first());
        }

        $orders = Order::all();
        $this->assertCount(2, $orders->pluck('order_code')->unique());
        foreach ($orders as $order) {
            $this->assertMatchesRegularExpression('/^ORD-[0-9A-HJKMNP-TV-Z]{26}$/', $order->order_code);
            $this->assertSame(OrderStatus::Pending, $order->status);
            $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'pending']);
            $this->get(route('orders.show', $order))->assertOk()->assertSeeText('Pesanan baru');
            $this->assertTrue($order->customer->is($customer));
            $this->assertTrue($order->creator->is($admin));
        }
        $this->get(route('orders.index'))->assertOk()->assertSeeText('Pesanan baru');
    }

    public function test_order_validation_rejects_archived_customer_invalid_fields_and_system_fields(): void
    {
        $this->actingAs($this->actor(Role::Admin), 'web');
        $customer = Customer::factory()->create();
        $customer->delete();

        $this->postJson(route('orders.store'), array_replace($this->data($customer), [
            'title' => '',
            'description' => str_repeat('x', 5001),
            'quantity' => 0,
            'deadline' => today()->subDay()->toDateString(),
            'size' => str_repeat('x', 256),
            'requested_material' => str_repeat('x', 256),
            'finishing' => str_repeat('x', 256),
            'notes' => str_repeat('x', 5001),
            'status' => OrderStatus::Completed->value,
            'created_by' => 123,
            'user_id' => 123,
            'order_code' => 'ORD-PALSU',
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'customer_id', 'title', 'description', 'quantity', 'deadline', 'size', 'requested_material', 'finishing',
            'notes', 'status', 'created_by', 'user_id', 'order_code',
        ]);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_list_search_and_date_filters_preserve_query_parameters(): void
    {
        $admin = $this->actor(Role::Admin);
        $customer = Customer::factory()->create(['name' => 'Toko Sasaran']);
        $other = Customer::factory()->create(['name' => 'Toko Berbeda']);
        $this->actingAs($admin, 'web');

        for ($i = 0; $i < 16; $i++) {
            $this->order($admin, OrderStatus::Pending, $customer);
        }
        $excluded = $this->order($admin, OrderStatus::Cancelled, $customer);
        $otherOrder = $this->order($admin, OrderStatus::Pending, $other);
        $day = today()->toDateString();
        $this->get(route('orders.index', ['q' => 'Sasaran', 'status' => 'pending', 'deadline_from' => $day, 'deadline_to' => $day]))
            ->assertOk()->assertViewHas('orders', fn ($orders) => $orders->total() === 16 && $orders->count() === 15
                && str_contains($orders->nextPageUrl(), 'q=Sasaran') && str_contains($orders->nextPageUrl(), 'deadline_to='))
            ->assertDontSee($excluded->order_code);
        $this->get(route('orders.index', ['q' => 'Sasaran', 'status' => 'pending', 'page' => 2]))
            ->assertViewHas('orders', fn ($orders) => $orders->count() === 1);
        $this->get(route('orders.index', ['q' => $otherOrder->order_code]))->assertViewHas('orders', fn ($orders) => $orders->total() === 1);
        $this->get(route('orders.index', ['deadline_from' => today()->addDay()->toDateString()]))->assertSee('Tidak ada pesanan');
    }

    public function test_scope_for_each_role_applies_to_lists_and_direct_urls_without_customer_contacts(): void
    {
        $admin = $this->actor(Role::Admin);
        $customer = Customer::factory()->create(['email' => 'private@example.test', 'phone' => '081234567899']);
        $pending = $this->order($admin, OrderStatus::Pending, $customer);
        $waiting = $this->order($admin, OrderStatus::WaitingMaterial, $customer);
        $ready = $this->order($admin, OrderStatus::ReadyProduction, $customer);

        foreach ([
            [Role::Designer, [$pending], [$waiting, $ready]],
            [Role::Inventory, [$waiting, $ready], [$pending]],
            [Role::Production, [$ready], [$pending, $waiting]],
            [Role::Owner, [$pending, $waiting, $ready], []],
        ] as [$role, $visible, $hidden]) {
            $this->actingAs($this->actor($role), 'web');
            $list = $this->get(route('orders.index', ['q' => $customer->name]))->assertOk();
            foreach ($visible as $order) {
                $list->assertSee($order->order_code);
                $this->get(route('orders.show', $order))->assertOk()->assertSee($customer->name)
                    ->assertDontSee($customer->email)->assertDontSee($customer->phone);
            }
            foreach ($hidden as $order) {
                $list->assertDontSee($order->order_code);
                $this->get(route('orders.show', $order))->assertForbidden();
            }
            $this->postJson(route('orders.store'), $this->data($customer))->assertForbidden();
            $this->putJson(route('orders.update', $pending), $this->data($customer))->assertForbidden();
            $this->patchJson(route('orders.cancel', $pending), ['cancellation_reason' => 'Uji'])->assertForbidden();
        }
    }

    public function test_guest_cannot_open_order_routes(): void
    {
        $order = $this->order($this->actor(Role::Admin));
        $this->get(route('orders.index'))->assertRedirectToRoute('login');
        $this->get(route('orders.show', $order))->assertRedirectToRoute('login');
        $this->post(route('orders.store'))->assertRedirectToRoute('login');
        $this->patch(route('orders.archive', $order))->assertRedirectToRoute('login');
    }

    public function test_designer_can_start_only_pending_orders_and_module_transitions_are_unavailable(): void
    {
        $admin = $this->actor(Role::Admin);
        $order = $this->order($admin);
        $waiting = $this->order($admin, OrderStatus::WaitingApproval);
        $this->actingAs($admin, 'web')->patchJson(route('orders.start-design', $order))->assertForbidden();
        $this->actingAs($this->actor(Role::Designer), 'web')->patch(route('orders.start-design', $order))
            ->assertRedirectToRoute('orders.show', $order);
        $this->assertSame(OrderStatus::InDesign, $order->fresh()->status);
        $this->patchJson(route('orders.start-design', $order))->assertUnprocessable();
        $this->patchJson(route('orders.start-design', $waiting))->assertUnprocessable();
        foreach (['status', 'approve', 'issue-materials', 'complete'] as $action) {
            $this->patchJson('/orders/'.$order->id.'/'.$action)->assertNotFound();
        }
    }

    public function test_admin_can_edit_early_specifications_but_only_deadline_and_notes_after_first_upload(): void
    {
        $admin = $this->actor(Role::Admin);
        $this->actingAs($admin, 'web');
        $order = $this->order($admin, OrderStatus::InDesign);
        $customer = Customer::factory()->create();
        $this->get(route('orders.edit', $order))->assertOk()->assertSee('name="customer_id"', false);
        $this->put(route('orders.update', $order), $this->data($customer))->assertRedirectToRoute('orders.show', $order);
        $this->assertTrue($order->fresh()->customer->is($customer));
        $this->putJson(route('orders.update', $order), $this->data($customer) + ['status' => 'pending'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');

        DesignRevision::factory()->for($order)->create(['approval_status' => DesignApprovalStatus::RevisionNeeded]);

        $this->get(route('orders.edit', $order))->assertOk()->assertDontSee('name="customer_id"', false);
        $this->putJson(route('orders.update', $order), $this->data($customer))
            ->assertUnprocessable()->assertJsonValidationErrors(['customer_id', 'description', 'quantity']);
        $this->putJson(route('orders.update', $order), ['deadline' => today()->subDay()->toDateString()])
            ->assertUnprocessable()->assertJsonValidationErrors('deadline');
        $this->put(route('orders.update', $order), ['deadline' => today()->addDay()->toDateString(), 'notes' => 'Baru'])
            ->assertRedirectToRoute('orders.show', $order);
        $this->assertSame('Baru', $order->fresh()->notes);
        $this->assertSame(OrderStatus::InDesign, $order->fresh()->status);
    }

    public function test_design_history_and_approved_cancellation_preserve_staff_scope(): void
    {
        $admin = $this->actor(Role::Admin);
        $approved = $this->order($admin, OrderStatus::Cancelled);
        $unapproved = $this->order($admin, OrderStatus::Cancelled);
        $unrelated = $this->order($admin, OrderStatus::Cancelled);
        DesignRevision::factory()->for($approved)->create(['approval_status' => DesignApprovalStatus::Approved]);
        DesignRevision::factory()->for($unapproved)->create(['approval_status' => DesignApprovalStatus::RevisionNeeded]);

        $this->actingAs($this->actor(Role::Designer), 'web')->get(route('orders.index'))
            ->assertSee($approved->order_code)->assertSee($unapproved->order_code)->assertDontSee($unrelated->order_code);
        $this->get(route('orders.show', $unapproved))->assertOk();
        $this->get(route('orders.show', $unrelated))->assertForbidden();
        $this->actingAs($this->actor(Role::Inventory), 'web')->get(route('orders.index'))
            ->assertSee($approved->order_code)->assertDontSee($unapproved->order_code);
        $this->get(route('orders.show', $approved))->assertOk();
        $this->get(route('orders.show', $unapproved))->assertForbidden();
    }

    public function test_stale_order_edit_cannot_assign_a_customer_archived_after_validation(): void
    {
        $admin = $this->actor(Role::Admin);
        $order = $this->order($admin);
        $target = Customer::factory()->create();
        app(CustomerOrderLifecycle::class)->archive($target);

        try {
            app(OrderManagement::class)->update($order, $this->data($target));
            $this->fail('Pelanggan arsip seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('customer_id', $exception->errors());
        }

        $this->assertSame($order->customer_id, $order->fresh()->customer_id);
    }

    public function test_cancellation_only_before_material_issue_records_actor_time_and_reason(): void
    {
        $admin = $this->actor(Role::Admin);
        $this->actingAs($admin, 'web');
        foreach (OrderStatus::cases() as $status) {
            $order = $this->order($admin, $status);
            if ($status->allowsCancellation()) {
                $this->patchJson(route('orders.cancel', $order))->assertUnprocessable()->assertJsonValidationErrors('cancellation_reason');
                $this->patch(route('orders.cancel', $order), ['cancellation_reason' => 'Dibatalkan pelanggan'])
                    ->assertRedirectToRoute('orders.show', $order);
                $order->refresh();
                $this->assertSame(OrderStatus::Cancelled, $order->status);
                $this->assertTrue($order->canceller->is($admin));
                $this->assertNotNull($order->cancelled_at);
                $this->assertSame('Dibatalkan pelanggan', $order->cancellation_reason);
            } else {
                $this->patchJson(route('orders.cancel', $order), ['cancellation_reason' => 'Terlambat'])->assertUnprocessable();
                $this->assertSame($status, $order->fresh()->status);
            }
        }
    }

    public function test_only_terminal_orders_can_be_archived_and_restore_preserves_terminal_status(): void
    {
        $admin = $this->actor(Role::Admin);
        $this->actingAs($admin, 'web');
        $active = $this->order($admin);
        $this->patchJson(route('orders.archive', $active))->assertUnprocessable();
        $this->patchJson(route('customers.archive', $active->customer))->assertUnprocessable()->assertJsonValidationErrors('customer');

        $order = $this->order($admin, OrderStatus::Completed);
        $this->putJson(route('orders.update', $order), ['deadline' => today()->toDateString()])->assertUnprocessable();
        $this->patch(route('orders.archive', $order))->assertRedirectToRoute('orders.show', $order);
        $this->assertSoftDeleted($order);
        $this->patch(route('customers.archive', $order->customer))->assertRedirect();
        $this->get(route('orders.index'))->assertDontSee($order->order_code);
        $this->get(route('orders.index', ['archive' => 'archived']))->assertSee($order->order_code);
        $this->get(route('orders.show', $order))->assertOk()->assertSee($order->customer->name);
        $this->patch(route('orders.restore', $order))->assertRedirectToRoute('orders.show', $order);
        $this->assertNotSoftDeleted($order);
        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);
        $this->deleteJson(route('orders.show', $order))->assertMethodNotAllowed();
    }

    private function actor(Role $role): User
    {
        return User::factory()->create(['role' => $role->value]);
    }

    private function order(User $admin, OrderStatus $status = OrderStatus::Pending, ?Customer $customer = null): Order
    {
        $customer ??= Customer::factory()->create();
        $order = app(CustomerOrderLifecycle::class)->createOrder($customer->id, $admin, $this->data($customer));
        $order->forceFill(['status' => $status])->save();

        return $order;
    }

    private function data(Customer $customer): array
    {
        return [
            'customer_id' => $customer->id,
            'title' => 'Pesanan uji',
            'description' => 'Spesifikasi uji cetak',
            'quantity' => 10,
            'deadline' => today()->toDateString(),
        ];
    }
}
