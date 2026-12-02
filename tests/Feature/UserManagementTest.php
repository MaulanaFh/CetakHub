<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use App\Services\UserManagement;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_view_edit_and_toggle_an_account_without_deleting_it(): void
    {
        $actor = $this->user(Role::Owner);
        $this->actingAs($actor, 'web')->get(route('users.create'))->assertOk()->assertSee('Tambah pengguna');
        $this->post(route('users.store'), $this->accountData(Role::Owner) + ['remember_token' => 'untrusted'])
            ->assertRedirect();
        $account = User::query()->where('email', 'new-account@example.test')->sole();

        $this->assertSame(Role::Owner, $account->assignedRole());
        $this->assertTrue($account->is_active);
        $this->assertTrue(Hash::check('test-password-123', $account->password));
        $this->assertNull($account->remember_token);
        $this->get(route('users.show', $account))->assertOk()->assertSee($account->email)
            ->assertDontSee($account->password)->assertDontSee('test-password-123');
        $this->get(route('users.edit', $account))->assertOk()->assertSee('Edit pengguna');

        $this->put(route('users.update', $account), [
            'name' => 'Nama Baru',
            'email' => $account->email,
            'role' => Role::Inventory->value,
            'password' => '',
        ])->assertRedirectToRoute('users.show', $account);
        $this->assertSame(Role::Inventory, $account->fresh()->assignedRole());
        $this->assertSame($account->password, $account->fresh()->password);

        $this->patch(route('users.status', $account), ['is_active' => '0'])
            ->assertRedirectToRoute('users.show', $account);
        $this->assertFalse($account->fresh()->is_active);
        $this->get(route('users.show', $account))->assertOk()->assertSee('Nonaktif');
        $this->patch(route('users.status', $account), ['is_active' => '1'])
            ->assertRedirectToRoute('users.show', $account);
        $this->assertTrue($account->fresh()->is_active);
        $this->delete(route('users.show', $account))->assertMethodNotAllowed();
        $this->assertModelExists($account);
    }

    public function test_admin_can_manage_only_staff_accounts_and_search_is_scoped(): void
    {
        $owner = $this->user(Role::Owner);
        $admin = $this->user(Role::Admin);
        $anotherAdmin = $this->user(Role::Admin);
        $designer = $this->user(Role::Designer);
        $this->actingAs($admin, 'web');

        $this->get(route('users.index', ['q' => $designer->email]))->assertOk()
            ->assertSee($designer->email)
            ->assertDontSee($owner->email)
            ->assertDontSee($anotherAdmin->email);
        $this->get(route('users.index', ['q' => $owner->email]))->assertOk()
            ->assertSee('Belum ada pengguna yang cocok.')->assertDontSee($owner->name);
        $this->get(route('users.show', $designer))->assertOk();
        $this->get(route('users.edit', $designer))->assertOk();
        $this->post(route('users.store'), $this->accountData(Role::Production))->assertRedirect();
        $this->put(route('users.update', $designer), [
            'name' => $designer->name,
            'email' => $designer->email,
            'role' => Role::Inventory->value,
        ])->assertRedirectToRoute('users.show', $designer);
        $this->patch(route('users.status', $designer), ['is_active' => '0'])->assertRedirect();
        $this->get(route('users.index', ['role' => Role::Inventory->value, 'is_active' => '0']))
            ->assertOk()->assertSee($designer->email)->assertDontSee('new-account@example.test');

        foreach ([$owner, $admin, $anotherAdmin] as $protected) {
            $this->get(route('users.show', $protected))->assertForbidden();
            $this->get(route('users.edit', $protected))->assertForbidden();
            $this->put(route('users.update', $protected))->assertForbidden();
            $this->patch(route('users.status', $protected), ['is_active' => '0'])->assertForbidden();
        }
        $this->get(route('users.show', 99999))->assertNotFound();
    }

    public function test_admin_cannot_assign_owner_or_admin_roles_by_request(): void
    {
        $staff = $this->user(Role::Designer);
        $this->actingAs($this->user(Role::Admin), 'web');

        foreach ([Role::Owner, Role::Admin] as $role) {
            $this->postJson(route('users.store'), $this->accountData($role))->assertForbidden();
            $this->putJson(route('users.update', $staff), [
                'name' => $staff->name,
                'email' => $staff->email,
                'role' => $role->value,
            ])->assertForbidden();
        }

        $this->assertDatabaseMissing('users', ['email' => 'new-account@example.test']);
        $this->assertSame(Role::Designer, $staff->fresh()->assignedRole());
    }

    public function test_staff_cannot_manage_users_by_accessing_routes_directly(): void
    {
        $target = $this->user(Role::Designer);

        foreach (Role::Admin->manageableRoles() as $role) {
            $this->actingAs($this->user($role), 'web');
            $this->get(route('users.index'))->assertForbidden();
            $this->get(route('users.create'))->assertForbidden();
            $this->get(route('users.show', $target))->assertForbidden();
            $this->post(route('users.store'))->assertForbidden();
            $this->put(route('users.update', $target))->assertForbidden();
            $this->patch(route('users.status', $target))->assertForbidden();
        }
    }

    public function test_account_input_and_duplicate_emails_are_validated(): void
    {
        $actor = $this->user(Role::Owner);
        $this->actingAs($actor, 'web')->postJson(route('users.store'), [
            'name' => '',
            'email' => strtoupper($actor->email),
            'role' => 'root',
            'password' => 'short',
            'password_confirmation' => 'short',
            'is_active' => 'yes',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'role', 'password', 'is_active'])
            ->assertJsonPath('errors.email.0', 'email sudah digunakan.');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_a_password_with_a_hash_like_format_is_hashed_as_entered(): void
    {
        $password = Hash::make('synthetic-test-input');
        $data = array_replace($this->accountData(Role::Designer), [
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        $this->actingAs($this->user(Role::Admin), 'web')->post(route('users.store'), $data)->assertRedirect();

        $account = User::query()->where('email', $data['email'])->sole();
        $this->assertTrue(Hash::check($password, $account->password));
    }

    public function test_active_last_owner_cannot_be_deactivated_or_demoted(): void
    {
        $owner = $this->user(Role::Owner);
        User::factory()->create(['role' => Role::Owner->value, 'is_active' => false]);
        $this->actingAs($owner, 'web');

        $this->patchJson(route('users.status', $owner), ['is_active' => '0'])
            ->assertUnprocessable()->assertJsonPath('errors.is_active.0', 'Owner aktif terakhir harus dipertahankan.');
        $this->putJson(route('users.update', $owner), [
            'name' => $owner->name,
            'email' => $owner->email,
            'role' => Role::Admin->value,
        ])->assertUnprocessable()->assertJsonPath('errors.role.0', 'Owner aktif terakhir harus dipertahankan.');
        $this->assertTrue($owner->fresh()->is_active);
        $this->assertSame(Role::Owner, $owner->fresh()->assignedRole());
    }

    public function test_owner_cannot_change_own_role_status_or_bypass_password_verification(): void
    {
        $owner = $this->user(Role::Owner);
        $this->user(Role::Owner);
        $this->actingAs($owner, 'web');
        $identity = ['name' => $owner->name, 'email' => $owner->email];

        $this->putJson(route('users.update', $owner), $identity + ['role' => Role::Admin->value])
            ->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->patchJson(route('users.status', $owner), ['is_active' => '0'])
            ->assertUnprocessable()->assertJsonValidationErrors('is_active');
        $this->putJson(route('users.update', $owner), $identity + [
            'password' => 'test-password-123',
            'password_confirmation' => 'test-password-123',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');

        $this->put(route('users.update', $owner), ['name' => 'Nama Owner Baru', 'email' => $owner->email])
            ->assertRedirectToRoute('users.show', $owner);
        $this->assertSame('Nama Owner Baru', $owner->fresh()->name);
        $this->assertSame($owner->password, $owner->fresh()->password);
    }

    public function test_account_updates_recheck_authority_after_the_actor_has_changed(): void
    {
        $staleOwner = $this->user(Role::Owner);
        $remainingOwner = $this->user(Role::Owner);
        $accounts = app(UserManagement::class);
        $accounts->update($remainingOwner, $staleOwner, ['role' => Role::Admin->value]);

        $this->expectException(AuthorizationException::class);
        $accounts->update($staleOwner, $remainingOwner, ['is_active' => '0']);
    }

    private function user(Role $role): User
    {
        return User::factory()->create(['role' => $role->value]);
    }

    private function accountData(Role $role): array
    {
        return [
            'name' => 'Akun Tes',
            'email' => 'new-account@example.test',
            'role' => $role->value,
            'password' => 'test-password-123',
            'password_confirmation' => 'test-password-123',
            'is_active' => '1',
        ];
    }
}
