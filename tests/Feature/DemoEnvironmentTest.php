<?php

namespace Tests\Feature;

use App\Support\DemoEnvironment;
use Illuminate\Database\MySqlConnection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class DemoEnvironmentTest extends TestCase
{
    #[TestWith(['cetakhub', null, 'mysql'])]
    #[TestWith(['cetakhub_testing', null, 'mysql'])]
    #[TestWith(['cetakhub_demo', null, 'sqlite'])]
    #[TestWith(['cetakhub_demo', 'mysql://127.0.0.1/cetakhub', 'mysql'])]
    #[TestWith(['cetakhub_demo', '0', 'mysql'])]
    public function test_command_refuses_development_concurrency_wrong_driver_and_url_before_opening_a_connection(string $database, ?string $url, string $driver): void
    {
        $this->app->detectEnvironment(fn () => 'demo');
        $this->app->loadEnvironmentFrom('.env.demo')->useStoragePath(base_path(DemoEnvironment::STORAGE));
        config([
            'app.env' => 'demo',
            'database.default' => 'mysql',
            'database.connections.mysql' => [
                'driver' => $driver, 'database' => $database, 'host' => '127.0.0.1', 'port' => '3306',
                'username' => 'cetakhub_demo', 'url' => $url,
            ],
        ]);
        DB::shouldReceive('connection')->never();

        $this->artisan('cetakhub:seed-demo', ['--check' => true])
            ->expectsOutputToContain('Target wajib skema dan akun cetakhub_demo')->assertFailed();
    }

    public function test_command_rejects_production_even_for_check_mode(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['app.env' => 'production']);
        DB::shouldReceive('connection')->never();

        $this->artisan('cetakhub:seed-demo', ['--check' => true])
            ->expectsOutputToContain('Gunakan lingkungan demo eksplisit')->assertFailed();
    }

    public function test_valid_demo_configuration_requires_its_own_credentials_and_paths(): void
    {
        $disk = Storage::fake('demo-config');
        $base = $disk->path('workspace');
        $folders = [
            'filesystems.disks.designs.root' => 'app/designs',
            'filesystems.disks.local.root' => 'app/private',
            'session.files' => 'framework/sessions',
            'cache.stores.file.path' => 'framework/cache/data',
            'cache.stores.file.lock_path' => 'framework/cache/data',
            'view.compiled' => 'framework/views',
        ];
        $settings = [];
        foreach ($folders as $setting => $folder) {
            $relative = 'workspace/'.DemoEnvironment::STORAGE.'/'.$folder;
            $disk->makeDirectory($relative);
            $settings[$setting] = $disk->path($relative);
        }
        $key = 'base64:'.base64_encode(str_repeat('x', 32));
        $disk->put('workspace/.env.demo', "APP_KEY={$key}\nDB_PASSWORD=fixture-only\n");

        $this->app->setBasePath($base);
        $this->app->detectEnvironment(fn () => 'demo');
        $this->app->loadEnvironmentFrom('.env.demo')->useStoragePath(base_path(DemoEnvironment::STORAGE));
        config($settings + [
            'app.env' => 'demo', 'app.debug' => false, 'app.key' => $key,
            'app.url' => 'http://127.0.0.1:8014', 'app.previous_keys' => [], 'app.maintenance.driver' => 'file',
            'database.default' => 'mysql', 'database.connections.mysql' => [
                'driver' => 'mysql', 'database' => 'cetakhub_demo', 'host' => '127.0.0.1', 'port' => '3306',
                'username' => 'cetakhub_demo', 'password' => 'fixture-only', 'url' => null,
            ],
            'session.driver' => 'file', 'session.cookie' => 'cetakhub_demo_session', 'session.domain' => null,
            'session.http_only' => true, 'cache.default' => 'file', 'filesystems.default' => 'local',
            'logging.default' => 'single', 'queue.default' => 'sync', 'mail.default' => 'array',
        ]);
        DB::shouldReceive('connection')->never();

        DemoEnvironment::validate($this->app);

        config(['database.connections.mysql.password' => 'unexpected-fixture-override']);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Gunakan APP_KEY dan DB_PASSWORD dari file demo tanpa override proses.');
        DemoEnvironment::validate($this->app);
    }

    #[TestWith(['cetakhub', 'cetakhub_demo'])]
    #[TestWith(['cetakhub_demo', 'root'])]
    public function test_effective_database_and_account_cannot_differ_from_demo(string $schema, string $account): void
    {
        $connection = Mockery::mock(MySqlConnection::class);
        $connection->shouldReceive('getDriverName')->andReturn('mysql');
        $connection->shouldReceive('getDatabaseName')->andReturn('cetakhub_demo');
        $connection->shouldReceive('selectOne')->once()->andReturn((object) ['schema_name' => $schema, 'account_name' => $account]);

        $this->expectExceptionMessage('Identitas skema atau akun MariaDB demo tidak sesuai.');
        DemoEnvironment::verifyDatabase($connection);
    }
}
