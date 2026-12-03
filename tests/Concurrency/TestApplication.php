<?php

namespace Tests\Concurrency;

use App\Models\DesignRevision;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Application;
use PDO;
use RuntimeException;

final class TestApplication
{
    public static function boot(string $base, string $path, PDO $pdo): Application
    {
        // Pass the existing SQLite bootstrap guard without loading either development dotenv file.
        foreach ([
            'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
            'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'DB_URL' => '',
            'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
            'LOG_CHANNEL' => 'null', 'MAIL_MAILER' => 'array', 'BCRYPT_ROUNDS' => '4',
        ] as $key => $value) {
            $_ENV[$key] = $_SERVER[$key] = $value;
            putenv("{$key}={$value}");
        }

        $app = require $base.'/bootstrap/app.php';
        $app->useEnvironmentPath($path.'/environment');
        $app->useStoragePath($path);
        $app->make(Kernel::class)->bootstrap();
        $config = $app['config'];
        $designs = $config->get('filesystems.disks.'.DesignRevision::DISK);
        if (str_replace('\\', '/', $designs['root'] ?? '') !== $path.'/app/designs'
            || ($designs['driver'] ?? null) !== 'local' || ($designs['serve'] ?? true) !== false) {
            throw new RuntimeException('Disk desain pengujian tidak terisolasi.');
        }

        $database = Configuration::DATABASE;
        Connection::resolverFor('mysql', fn ($connection, $name, $prefix, $settings) => new ObservedMySqlConnection($connection, $name, $prefix, $settings));
        $app['db']->purge('sqlite');
        $config->set('database.default', 'mysql');
        $config->set('database.connections', ['mysql' => [
            'driver' => 'mysql', 'database' => $database, 'engine' => 'InnoDB',
            'prefix' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
        ]]);
        $connection = $app['db']->connection();
        $connection->setPdo($pdo)->setReconnector(static function (): never {
            throw new RuntimeException('Koneksi pengujian terputus. Sambungan ulang otomatis dinonaktifkan.');
        });

        return $app;
    }
}
