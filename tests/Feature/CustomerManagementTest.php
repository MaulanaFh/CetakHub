<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use App\Services\CustomerOrderLifecycle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_validation_enforces_field_lengths_email_and_phone_format(): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        $customer = Customer::factory()->create();

        $this->postJson(route('customers.store'))->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'phone']);
        $this->putJson(route('customers.update', $customer), [
            'name' => str_repeat('n', 256),
            'phone' => str_repeat('1', 21),
            'email' => 'tidak-valid',
            'address' => str_repeat('a', 1001),
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'phone', 'email', 'address']);

        foreach (['+ ( )-', '08x123', "08\t123"] as $phone) {
            $this->postJson(route('customers.store'), ['name' => 'Uji', 'phone' => $phone])
                ->assertUnprocessable()->assertJsonPath('errors.phone.0',
                    'Nomor telepon harus memuat minimal satu digit dan hanya boleh berisi angka, tanda tambah, spasi, tanda kurung, atau tanda hubung.');
        }

        $this->postJson(route('customers.store'), [
            'name' => 'Uji',
            'phone' => '081',
            'email' => str_repeat('a', 250).'@example.test',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_optional_contact_fields_and_duplicate_phone_or_email_are_allowed(): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        $phone = '+62 (21) 123-456';
        $email = 'test@example.test';

        Customer::factory()->create(compact('phone', 'email'));
        $this->post(route('customers.store'), [
            'name' => 'Pelanggan baru',
            'phone' => $phone,
            'email' => $email,
            'deleted_at' => now()->toDateTimeString(),
        ])->assertRedirectToRoute('customers.index');
        $this->assertSame(2, Customer::where('email', $email)->where('phone', $phone)->count());
        $this->post(route('customers.store'), ['name' => 'Tanpa kontak opsional', 'phone' => '081'])
            ->assertRedirectToRoute('customers.index');
        $this->assertDatabaseHas('customers', ['name' => 'Tanpa kontak opsional', 'email' => null, 'address' => null]);
    }

    public function test_customer_list_filters_and_preserves_search_across_pages(): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        Customer::factory()->count(16)->create(['name' => 'Toko Serupa', 'phone' => '0881-913']);
        Customer::factory()->create(['name' => 'Nama Berbeda', 'phone' => '031-427']);
        $archived = Customer::factory()->create(['name' => 'Toko Serupa Arsip', 'phone' => '0881-913']);
        $archived->delete();

        $this->get(route('customers.index', ['q' => 'Serupa', 'status' => 'active']))->assertOk()
            ->assertViewHas('customers', fn ($page) => $page->total() === 16
                && $page->count() === 15
                && str_contains($page->nextPageUrl(), 'q=Serupa')
                && str_contains($page->nextPageUrl(), 'status=active'))
            ->assertDontSee($archived->name);
        $this->get(route('customers.index', ['q' => 'Serupa', 'page' => 2]))->assertOk()
            ->assertViewHas('customers', fn ($page) => $page->count() === 1);
        $this->get(route('customers.index', ['q' => '031']))->assertOk()
            ->assertSee('Nama Berbeda')->assertDontSee('Toko Serupa');
        $this->get(route('customers.index', ['q' => '913', 'status' => 'archived']))->assertOk()
            ->assertViewHas('customers', fn ($page) => $page->total() === 1)->assertSee($archived->name);
        $this->get(route('customers.index', ['q' => '%']))->assertOk()->assertSee('Tidak ada pelanggan yang cocok.');
    }

    public function test_admin_can_archive_and_restore_but_cannot_edit_archive_or_hard_delete(): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        $customer = Customer::factory()->create(['name' => 'Toko Arsip', 'address' => 'Alamat contoh']);

        $this->get(route('customers.show', $customer))->assertOk()->assertSee('Alamat contoh');
        $this->patch(route('customers.archive', $customer))->assertRedirectToRoute('customers.show', $customer);
        $this->assertSoftDeleted($customer);
        $archivedAt = $customer->fresh()->deleted_at;
        $this->patch(route('customers.archive', $customer))->assertRedirectToRoute('customers.show', $customer);
        $this->assertEquals($archivedAt, $customer->fresh()->deleted_at);
        $this->get(route('customers.index'))->assertDontSee($customer->name);
        $this->get(route('customers.show', $customer))->assertOk()->assertSee('Diarsipkan');
        $this->get(route('customers.edit', $customer))->assertNotFound();
        $this->put(route('customers.update', $customer))->assertNotFound();
        $this->delete(route('customers.show', $customer))->assertMethodNotAllowed();
        $this->patch(route('customers.restore', $customer))->assertRedirectToRoute('customers.show', $customer);
        $this->assertNotSoftDeleted($customer);
        $this->get(route('customers.index'))->assertSee($customer->name);
    }

    public function test_active_orders_block_archive_and_terminal_orders_keep_historical_customer_links(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin->value]);
        $this->actingAs($admin, 'web');

        foreach (OrderStatus::cases() as $status) {
            $customer = Customer::factory()->create();
            $order = $this->createOrder($customer, $admin);
            $order->forceFill(['status' => $status])->save();

            if (in_array($status, [OrderStatus::Completed, OrderStatus::Cancelled], true)) {
                if ($status === OrderStatus::Cancelled) {
                    $order->delete();
                }

                $this->patch(route('customers.archive', $customer))->assertRedirectToRoute('customers.show', $customer);
                $this->assertSoftDeleted($customer);
                $this->assertTrue(Order::withTrashed()->findOrFail($order->id)->customer->is($customer));
            } else {
                $this->get(route('customers.index'))->assertOk()
                    ->assertDontSee(route('customers.archive', $customer))
                    ->assertSeeText('Pelanggan masih memiliki pesanan aktif.');
                $this->get(route('customers.show', $customer))->assertOk()
                    ->assertDontSee(route('customers.archive', $customer))
                    ->assertSeeText('Pelanggan masih memiliki pesanan aktif.');
                $this->patchJson(route('customers.archive', $customer))->assertUnprocessable()
                    ->assertJsonPath('errors.customer.0', 'Pelanggan masih memiliki pesanan aktif.');
                $this->assertNotSoftDeleted($customer);
            }
        }
    }

    public function test_stale_archive_form_shows_rejection_and_archived_customers_can_still_be_restored(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin->value]);
        $this->actingAs($admin, 'web');
        $customer = Customer::factory()->create();
        $detail = route('customers.show', $customer);
        $archive = route('customers.archive', $customer);
        $this->get($detail)->assertOk()->assertSee($archive);

        $this->createOrder($customer, $admin);
        $this->from($detail)->patch($archive)->assertRedirect($detail)
            ->assertSessionHasErrors(['customer' => 'Pelanggan masih memiliki pesanan aktif.']);
        $this->get($detail)->assertOk()->assertSeeText('Pelanggan masih memiliki pesanan aktif.');
        $this->assertNotSoftDeleted($customer);

        // Simulate a historical archived customer with an active order in the isolated fixture.
        $customer->delete();
        $this->get($detail)->assertOk()->assertSee(route('customers.restore', $customer));
        $this->patch(route('customers.restore', $customer))->assertRedirect($detail);
        $this->assertNotSoftDeleted($customer);
    }

    public function test_order_creation_rechecks_customer_after_an_archive(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin->value]);
        $customer = Customer::factory()->create();
        $this->actingAs($admin, 'web')->patch(route('customers.archive', $customer))
            ->assertRedirectToRoute('customers.show', $customer);

        try {
            $this->createOrder($customer, $admin);
            $this->fail('Pembuatan pesanan semestinya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('customer_id', $exception->errors());
        }

        $this->assertDatabaseCount('orders', 0);
        $this->patch(route('customers.restore', $customer))->assertRedirectToRoute('customers.show', $customer);
        $order = $this->createOrder($customer, $admin);
        $this->assertStringStartsWith('ORD-', $order->order_code);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertTrue($order->creator->is($admin));
    }

    public function test_order_creation_rejects_nonpositive_quantity(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin->value]);
        $customer = Customer::factory()->create();

        try {
            app(CustomerOrderLifecycle::class)->createOrder($customer->id, $admin, ['quantity' => 0]);
            $this->fail('Kuantitas nol semestinya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $this->assertDatabaseCount('orders', 0);
    }

    private function createOrder(Customer $customer, User $creator): Order
    {
        return app(CustomerOrderLifecycle::class)->createOrder($customer->id, $creator, [
            'title' => 'Pesanan uji',
            'description' => 'Spesifikasi uji',
            'quantity' => 1,
            'deadline' => today()->addDay()->toDateString(),
        ]);
    }
}
