<?php

namespace Tests;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function actingAs(Authenticatable $user, $guard = null): static
    {
        parent::actingAs($user, $guard);

        // Tests that bypass the login route still use an authenticated web session.
        if ($user instanceof User && ($guard ?? config('auth.defaults.guard')) === 'web') {
            $this->withSession([User::SESSION_VERSION_KEY => $user->session_version]);
        }

        return $this;
    }

    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));

        return $app;
    }
}
