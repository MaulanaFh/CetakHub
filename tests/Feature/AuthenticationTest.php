<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_users_can_sign_in_and_have_a_new_session(): void
    {
        $user = User::factory()->create([
            'role' => Role::Designer->value,
            'email' => 'designer@example.test',
        ]);

        $this->get(route('login'))->assertOk()->assertSee('Masuk ke CetakHub');
        $oldToken = session()->token();
        $oldSession = session()->getId();

        $login = $this->post(route('login.store'), [
            'email' => 'DESIGNER@example.test',
            'password' => 'password',
        ])->assertRedirectToRoute('dashboard');

        $this->assertNotSame($oldToken, session()->token());
        $this->assertNotSame($oldSession, session()->getId());
        $this->assertAuthenticatedAs($user, 'web');
        Auth::forgetGuards();

        $this->withCookie(config('session.cookie'), $login->getCookie(config('session.cookie'))->getValue())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee('Desainer')
            ->assertDontSee(route('customers.index'))
            ->assertDontSee(route('users.index'));
    }

    public function test_wrong_credentials_and_inactive_accounts_receive_the_same_error(): void
    {
        $active = User::factory()->create();
        $inactive = User::factory()->create(['is_active' => false]);
        $unknownRole = User::factory()->create(['role' => 'unknown-role']);

        foreach ([
            [$active->email, 'incorrect'],
            [$inactive->email, 'password'],
            [$unknownRole->email, 'password'],
            ['unknown@example.test', 'password'],
        ] as [$email, $password]) {
            $this->from(route('login'))->post(route('login.store'), compact('email', 'password'))
                ->assertRedirectToRoute('login')
                ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.'])
                ->assertSessionMissing('_old_input.password');
            $this->assertGuest('web');
        }
    }

    public function test_login_input_is_validated_in_indonesian(): void
    {
        $this->postJson(route('login.store'), ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password'])
            ->assertJsonPath('errors.email.0', 'email harus berupa alamat email yang valid.');
    }

    public function test_login_attempts_are_limited_and_expire(): void
    {
        $user = User::factory()->create();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson(route('login.store'), ['email' => $user->email, 'password' => 'incorrect'])
                ->assertUnprocessable();
        }

        $this->postJson(route('login.store'), ['email' => strtoupper($user->email), 'password' => 'password'])
            ->assertTooManyRequests()->assertJsonValidationErrors('email');
        $this->assertGuest('web');

        $this->travel(61)->seconds();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirectToRoute('dashboard');
    }

    #[TestWith(['dashboard'])]
    #[TestWith(['home'])]
    public function test_an_existing_session_is_invalidated_when_the_account_is_disabled(string $route): void
    {
        $user = User::factory()->create();
        $login = $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
        $user->forceFill(['is_active' => false])->save();
        Auth::forgetGuards();

        $this->withCookie(config('session.cookie'), $login->getCookie(config('session.cookie'))->getValue())
            ->get(route($route))->assertRedirectToRoute('login')
            ->assertSessionHasErrors(['email' => 'Sesi akun sudah tidak berlaku.']);
        $this->assertGuest('web');
        $this->get(route('login'))->assertOk();
    }

    public function test_logout_requires_post_and_invalidates_the_session(): void
    {
        $this->actingAs(User::factory()->create(), 'web')->withSession(['private_state' => 'test']);
        $this->get(route('logout'))->assertMethodNotAllowed();
        $oldToken = session()->token();

        $this->post(route('logout'))->assertRedirectToRoute('login')->assertSessionMissing('private_state');

        $this->assertGuest('web');
        $this->assertNotSame($oldToken, session()->token());
        $this->get(route('dashboard'))->assertRedirectToRoute('login');
        $this->get(route('home'))->assertRedirectToRoute('login');
        $this->get(route('login'))->assertOk();
    }

    public function test_logout_rejects_a_request_without_a_csrf_token(): void
    {
        $this->app->bind(ValidateCsrfToken::class, fn ($app) => new class($app, $app['encrypter']) extends ValidateCsrfToken
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });

        $this->actingAs(User::factory()->create(), 'web')->post(route('logout'))->assertStatus(419);
        $this->assertAuthenticated('web');
    }

    public function test_guest_is_redirected_from_dashboard_customers_accounts_and_password_form(): void
    {
        foreach (['dashboard', 'customers.index', 'customers.create', 'users.index', 'password.edit'] as $route) {
            $this->get(route($route))->assertRedirectToRoute('login');
        }

        $this->post(route('customers.store'))->assertRedirectToRoute('login');
        $this->put(route('customers.update', 999))->assertRedirectToRoute('login');
    }

    public function test_public_registration_is_unavailable(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_password_change_requires_current_password_valid_length_and_confirmation(): void
    {
        $user = User::factory()->create(['role' => Role::Production->value]);
        $this->actingAs($user, 'web')->get(route('password.edit'))->assertOk()->assertSee('Kata sandi saat ini');

        $this->putJson(route('password.update'), [
            'current_password' => 'password',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->putJson(route('password.update'), [
            'current_password' => 'incorrect',
            'password' => 'new-test-password',
            'password_confirmation' => 'new-test-password',
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));

        $this->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'new-test-password',
            'password_confirmation' => 'new-test-password',
        ])->assertRedirectToRoute('password.edit');
        $this->assertTrue(Hash::check('new-test-password', $user->fresh()->password));
        $this->assertFalse(Hash::check('password', $user->fresh()->password));
    }
}
