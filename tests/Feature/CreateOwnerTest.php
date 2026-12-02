<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateOwnerTest extends TestCase
{
    use RefreshDatabase;

    public function test_interactive_command_creates_the_first_owner_with_a_hashed_password(): void
    {
        $this->artisan('cetakhub:create-owner')
            ->expectsQuestion('Nama', 'Owner Uji')
            ->expectsQuestion('Email', 'OWNER@example.test')
            ->expectsQuestion('Kata sandi', 'test-owner-password')
            ->expectsQuestion('Ulangi kata sandi', 'test-owner-password')
            ->expectsOutput('Akun Owner awal berhasil dibuat.')
            ->doesntExpectOutputToContain('test-owner-password')
            ->assertSuccessful();

        $owner = User::query()->sole();
        $this->assertSame(Role::Owner, $owner->assignedRole());
        $this->assertTrue($owner->is_active);
        $this->assertSame('owner@example.test', $owner->email);
        $this->assertTrue(Hash::check('test-owner-password', $owner->password));
        $this->artisan('cetakhub:create-owner')->expectsOutput('Akun Owner sudah tersedia.')->assertFailed();
    }

    public function test_command_rejects_noninteractive_duplicate_and_weak_password_inputs(): void
    {
        $user = User::factory()->create();
        $this->artisan('cetakhub:create-owner', ['--no-interaction' => true])
            ->expectsOutput('Jalankan perintah di terminal interaktif.')->assertFailed();
        $this->artisan('cetakhub:create-owner')
            ->expectsQuestion('Nama', 'Owner Uji')
            ->expectsQuestion('Email', $user->email)
            ->expectsQuestion('Kata sandi', 'short')
            ->expectsQuestion('Ulangi kata sandi', 'different')
            ->expectsOutput('email sudah digunakan.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 1);
    }
}
