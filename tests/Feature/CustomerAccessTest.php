<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_read_contacts_but_cannot_access_write_endpoints(): void
    {
        $customer = Customer::create(['name' => 'Pelanggan Uji', 'phone' => '081234', 'email' => 'client@example.test']);
        $this->actingAs(User::factory()->create(['role' => Role::Owner->value]), 'web');

        $this->get(route('customers.index'))->assertOk()->assertSee($customer->email)
            ->assertDontSee(route('customers.create'))->assertDontSee(route('customers.edit', $customer));
        $this->get(route('customers.show', $customer))->assertOk()->assertSee($customer->email)
            ->assertDontSee(route('customers.archive', $customer));
        $this->assertCustomerWriteAccessDenied($customer);
        $customer->delete();
        $this->get(route('customers.index', ['status' => 'archived']))->assertOk()->assertSee($customer->email);
        $this->get(route('customers.show', $customer))->assertOk()
            ->assertDontSee(route('customers.restore', $customer));
        $this->patch(route('customers.restore', $customer))->assertForbidden();
    }

    public function test_other_staff_roles_cannot_access_any_customer_contact_endpoint(): void
    {
        $customer = Customer::create(['name' => 'Pelanggan Uji', 'phone' => '081234']);

        foreach (Role::Admin->manageableRoles() as $role) {
            $this->actingAs(User::factory()->create(['role' => $role->value]), 'web');
            $this->get(route('customers.index'))->assertForbidden();
            $this->get(route('customers.index', ['status' => 'archived']))->assertForbidden();
            $this->get(route('customers.show', $customer))->assertForbidden();
            $this->assertCustomerWriteAccessDenied($customer);
            $archived = Customer::factory()->create();
            $archived->delete();
            $this->get(route('customers.show', $archived))->assertForbidden();
            $this->patch(route('customers.restore', $archived))->assertForbidden();
        }
    }

    public function test_guest_is_redirected_from_detail_and_archive_actions(): void
    {
        $customer = Customer::factory()->create();
        $this->get(route('customers.index'))->assertRedirectToRoute('login');
        $this->get(route('customers.show', $customer))->assertRedirectToRoute('login');
        $this->patch(route('customers.archive', $customer))->assertRedirectToRoute('login');
        $customer->delete();
        $this->patch(route('customers.restore', $customer))->assertRedirectToRoute('login');
    }

    public function test_admin_can_use_existing_customer_workflow(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin->value]), 'web');
        $this->get(route('customers.create'))->assertOk();
        $this->post(route('customers.store'), ['name' => 'Pelanggan Uji', 'phone' => '081234'])
            ->assertRedirectToRoute('customers.index');
        $customer = Customer::query()->sole();

        $this->get(route('customers.index'))->assertOk()->assertSee($customer->name);
        $this->get(route('customers.edit', $customer))->assertOk();
        $this->put(route('customers.update', $customer), ['name' => 'Nama Diperbarui', 'phone' => '081234'])
            ->assertRedirectToRoute('customers.index');
        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'name' => 'Nama Diperbarui']);
        $this->get(route('customers.edit', 999))->assertNotFound();
    }

    private function assertCustomerWriteAccessDenied(Customer $customer): void
    {
        $this->get(route('customers.create'))->assertForbidden();
        $this->post(route('customers.store'))->assertForbidden();
        $this->get(route('customers.edit', $customer))->assertForbidden();
        $this->put(route('customers.update', $customer))->assertForbidden();
        $this->patch(route('customers.archive', $customer))->assertForbidden();
    }
}
