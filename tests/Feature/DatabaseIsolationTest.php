<?php

namespace Tests\Feature;

use Symfony\Component\Process\Process;
use Tests\TestCase;

class DatabaseIsolationTest extends TestCase
{
    public function test_only_the_in_memory_sqlite_connection_is_registered_for_tests(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(['sqlite'], array_keys(config('database.connections')));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
    }

    public function test_bootstrap_refuses_the_development_database_in_testing_environment(): void
    {
        $this->assertUnsafeConfigurationIsRefused([
            'DB_CONNECTION' => 'mysql',
            'DB_DATABASE' => 'cetakhub',
            'DB_URL' => '',
        ]);
    }

    public function test_database_url_cannot_override_sqlite_in_memory(): void
    {
        $this->assertUnsafeConfigurationIsRefused([
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => ':memory:',
            'DB_URL' => 'mysql://127.0.0.1/cetakhub',
        ]);
    }

    private function assertUnsafeConfigurationIsRefused(array $variables): void
    {
        $process = new Process([PHP_BINARY, 'artisan', 'route:list', '--no-ansi'], base_path(), [
            'APP_ENV' => 'testing',
        ] + $variables);
        $process->run();

        $this->assertFalse($process->isSuccessful());
        $this->assertStringContainsString('Pengujian wajib menggunakan SQLite in-memory', $process->getOutput());
    }
}
