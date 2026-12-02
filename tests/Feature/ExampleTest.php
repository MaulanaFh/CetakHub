<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_redirects_guests_to_login(): void
    {
        $this->get('/')->assertRedirectToRoute('login');
        $this->get(route('login'))->assertOk();
    }

    public function test_home_redirects_authenticated_active_users_to_dashboard(): void
    {
        $this->actingAs(User::factory()->create(), 'web')->get('/')->assertRedirectToRoute('dashboard');
        $this->get(route('dashboard'))->assertOk();
    }
}
