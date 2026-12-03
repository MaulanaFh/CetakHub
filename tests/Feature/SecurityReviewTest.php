<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SecurityReviewTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['login', 'login.store', null, 'email'])]
    #[TestWith(['customers.create', 'customers.store', 'admin', 'name'])]
    #[TestWith(['users.create', 'users.store', 'owner', 'name'])]
    #[TestWith(['users.create', 'users.store', 'owner', 'is_active'])]
    public function test_forms_remain_usable_after_rejecting_a_non_scalar_input(string $form, string $submit, ?string $role, string $field): void
    {
        if ($role !== null) {
            $this->actingAs(User::factory()->create(['role' => $role]), 'web');
        }

        $this->from(route($form))->post(route($submit), [$field => ['contoh']])
            ->assertRedirectToRoute($form)->assertSessionHasErrors($field);

        $this->get(route($form))->assertOk();
    }

    public function test_csrf_checks_login_and_a_business_form_using_the_web_middleware(): void
    {
        $this->app->bind(ValidateCsrfToken::class, fn ($app) => new class($app, $app['encrypter']) extends ValidateCsrfToken
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });

        $admin = User::factory()->create(['role' => Role::Admin->value]);
        $credentials = ['email' => $admin->email, 'password' => 'password'];
        $this->get(route('login'))->assertOk();
        $this->post(route('login.store'), $credentials)->assertStatus(419);
        $this->assertGuest('web');
        $this->post(route('login.store'), $credentials + ['_token' => session()->token()])->assertRedirectToRoute('dashboard');

        $customer = ['name' => 'Pelanggan "A" & B', 'phone' => '0000001234'];
        $this->post(route('customers.store'), $customer + ['_token' => 'invalid'])->assertStatus(419);
        $this->assertDatabaseCount('customers', 0);
        $this->post(route('customers.store'), $customer + ['_token' => session()->token()])->assertRedirectToRoute('customers.index');
        $this->assertDatabaseHas('customers', $customer);
        $this->get(route('customers.index'))->assertOk()->assertSee($customer['name'])->assertDontSee($customer['name'], false);
    }

    public function test_default_seeder_does_not_provision_a_login_account(): void
    {
        $this->seed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_local_filesystem_does_not_register_http_routes(): void
    {
        $this->assertFalse(Route::has('storage.local'));
        $this->assertFalse(Route::has('storage.local.upload'));
    }
}
