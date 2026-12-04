<?php

namespace App\Support;

use Dotenv\Dotenv;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Application;
use Illuminate\Support\Env;
use RuntimeException;
use Symfony\Component\Console\Input\ArgvInput;
use Throwable;

final class DemoEnvironment
{
    public const DATABASE = 'cetakhub_demo';

    public const STORAGE = 'storage/demo';

    public static function requested(): bool
    {
        return Env::get('APP_ENV') === 'demo'
            || (PHP_SAPI === 'cli' && (new ArgvInput)->getParameterOption('--env') === 'demo');
    }

    public static function selectStorage(Application $app): void
    {
        self::environmentValues($app->basePath('.env.demo'));

        $root = $app->basePath(self::STORAGE);
        foreach (['', '/app', '/app/designs', '/app/private', '/framework', '/framework/cache', '/framework/cache/data',
            '/framework/sessions', '/framework/views', '/logs'] as $folder) {
            self::requireDirectory($root.$folder);
        }

        // Keep Artisan's generated config path separate, even when the main instance uses config cache.
        $cache = $root.'/framework/demo-config.php';
        $override = Env::get('APP_CONFIG_CACHE');
        if ($override !== null && $override !== $cache) {
            throw new RuntimeException('Hapus override APP_CONFIG_CACHE dari proses demo.');
        }

        $_ENV['APP_CONFIG_CACHE'] = $_SERVER['APP_CONFIG_CACHE'] = $cache;
        putenv('APP_CONFIG_CACHE='.$cache);
        if ($app->configurationIsCached()) {
            throw new RuntimeException('Lingkungan demo wajib menggunakan konfigurasi tanpa cache.');
        }

        $app->useStoragePath($root);
    }

    public static function validate(Application $app, bool $allowEmptyKey = false): void
    {
        $config = $app['config'];
        $root = $app->basePath(self::STORAGE);
        if (! $app->environment('demo') || $config->get('app.env') !== 'demo'
            || $app->environmentFile() !== '.env.demo' || $app->configurationIsCached()
            || $app->storagePath() !== $root) {
            throw new RuntimeException('Gunakan lingkungan demo eksplisit, file .env.demo, dan storage demo tanpa cache konfigurasi.');
        }

        $connection = $config->get('database.connections.mysql', []);
        $port = filter_var($connection['port'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
        if ($config->get('database.default') !== 'mysql' || ($connection['driver'] ?? null) !== 'mysql'
            || ($connection['database'] ?? null) !== self::DATABASE || ($connection['username'] ?? null) !== self::DATABASE
            || ($connection['host'] ?? null) !== '127.0.0.1' || $port === false || $port === 33317
            || ! in_array($connection['url'] ?? null, [null, ''], true) || ! in_array($connection['unix_socket'] ?? null, [null, ''], true)
            || isset($connection['read']) || isset($connection['write'])
            || ($connection['prefix'] ?? '') !== '') {
            throw new RuntimeException('Target wajib skema dan akun cetakhub_demo melalui loopback tanpa DB_URL atau koneksi terpisah.');
        }

        $expected = [
            'app.debug' => false,
            'app.url' => 'http://127.0.0.1:8014',
            'app.previous_keys' => [],
            'app.maintenance.driver' => 'file',
            'session.driver' => 'file',
            'session.cookie' => 'cetakhub_demo_session',
            'session.domain' => null,
            'session.http_only' => true,
            'cache.default' => 'file',
            'filesystems.default' => 'local',
            'filesystems.disks.designs.driver' => 'local',
            'filesystems.disks.designs.visibility' => 'private',
            'filesystems.disks.designs.serve' => false,
            'filesystems.disks.designs.throw' => true,
            'logging.default' => 'single',
            'queue.default' => 'sync',
            'mail.default' => 'array',
        ];
        foreach ($expected as $setting => $value) {
            if ($config->get($setting) !== $value) {
                throw new RuntimeException("Pengaturan demo tidak sesuai untuk {$setting}.");
            }
        }

        foreach ([
            'filesystems.disks.designs.root' => 'app/designs',
            'filesystems.disks.local.root' => 'app/private',
            'session.files' => 'framework/sessions',
            'cache.stores.file.path' => 'framework/cache/data',
            'cache.stores.file.lock_path' => 'framework/cache/data',
            'view.compiled' => 'framework/views',
        ] as $setting => $folder) {
            $expectedPath = self::requireDirectory($root.'/'.$folder);
            $configuredPath = $config->get($setting);
            if (! is_string($configuredPath) || realpath($configuredPath) !== $expectedPath) {
                throw new RuntimeException("Path runtime demo tidak sesuai untuk {$setting}.");
            }
        }

        $values = self::environmentValues($app->environmentFilePath());
        $key = $config->get('app.key');
        $password = $connection['password'] ?? null;
        if ($key !== ($values['APP_KEY'] ?? null) || ! is_string($password)
            || $password === '' || $password !== ($values['DB_PASSWORD'] ?? null)) {
            throw new RuntimeException('Gunakan APP_KEY dan DB_PASSWORD dari file demo tanpa override proses.');
        }

        if ((! $allowEmptyKey || $key !== '') && (! is_string($key) || ! str_starts_with($key, 'base64:')
            || strlen((string) base64_decode(substr($key, 7), true)) !== 32)) {
            throw new RuntimeException('Buat APP_KEY lokal demo dengan key:generate sebelum menggunakan aplikasi.');
        }
    }

    public static function verifyDatabase(Connection $connection): void
    {
        if ($connection->getDriverName() !== 'mysql' || $connection->getDatabaseName() !== self::DATABASE) {
            throw new RuntimeException('Koneksi efektif tidak menunjuk cetakhub_demo.');
        }

        $identity = $connection->selectOne("SELECT DATABASE() AS schema_name, SUBSTRING_INDEX(CURRENT_USER(), '@', 1) AS account_name");
        if ($identity?->schema_name !== self::DATABASE || $identity->account_name !== self::DATABASE) {
            throw new RuntimeException('Identitas skema atau akun MariaDB demo tidak sesuai.');
        }
    }

    private static function environmentValues(string $path): array
    {
        if (! is_file($path) || is_link($path)) {
            throw new RuntimeException('Siapkan file lokal .env.demo sebelum memilih lingkungan demo.');
        }

        try {
            $contents = file_get_contents($path);
            if ($contents !== false) {
                return Dotenv::parse($contents);
            }
        } catch (Throwable) {
            // Dotenv parse errors can include lines containing credentials.
        }

        throw new RuntimeException('Konfigurasi lokal demo tidak dapat diperiksa.');
    }

    private static function requireDirectory(string $path): string
    {
        $actual = realpath($path);
        $normalized = str_replace('\\', '/', $path);
        if ($actual === false || ! is_dir($actual) || is_link($path)
            || str_replace('\\', '/', $actual) !== $normalized) {
            throw new RuntimeException('Siapkan direktori runtime demo yang valid dan terpisah sesuai panduan.');
        }

        return $actual;
    }
}
