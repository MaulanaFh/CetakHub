<?php

namespace Tests\Concurrency;

use Dotenv\Dotenv;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

final class Configuration
{
    public const DATABASE = 'cetakhub_testing';

    public const ACCOUNT = 'cetakhub_test_runner';

    private const PRIVILEGES = ['SELECT', 'INSERT', 'UPDATE', 'DELETE', 'CREATE', 'ALTER', 'INDEX', 'REFERENCES'];

    public static function checkOptIn(array $arguments, string $base): void
    {
        if (($arguments[1] ?? null) !== '--innodb') {
            throw new RuntimeException('Gunakan opt-in eksplisit --innodb.');
        }

        foreach (['DB_URL', 'APP_CONFIG_CACHE'] as $name) {
            foreach ([getenv($name), $_ENV[$name] ?? null, $_SERVER[$name] ?? null] as $value) {
                if ($value !== false && $value !== null && $value !== '') {
                    throw new RuntimeException("Konfigurasi ditolak karena {$name} aktif.");
                }
            }
        }

        if (file_exists($base.'/bootstrap/cache/config.php') || is_link($base.'/bootstrap/cache/config.php')) {
            throw new RuntimeException('Cache konfigurasi Laravel terdeteksi.');
        }
    }

    public static function load(string $base): array
    {
        $path = $base.'/.env.innodb';
        if (! is_file($path) || is_link($path)) {
            throw new RuntimeException('Konfigurasi lokal .env.innodb belum tersedia sebagai file biasa.');
        }

        try {
            $settings = Dotenv::parse(file_get_contents($path));
        } catch (Throwable) {
            throw new RuntimeException('Format .env.innodb tidak dapat dibaca.');
        }

        return self::validate($settings);
    }

    public static function validate(array $settings): array
    {
        $allowed = ['DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'];

        if (array_diff(array_keys($settings), $allowed) !== []) {
            throw new RuntimeException('Konfigurasi lokal berisi opsi di luar allowlist.');
        }

        if (($settings['DB_CONNECTION'] ?? null) !== 'mysql'
            || ($settings['DB_HOST'] ?? null) !== '127.0.0.1'
            || ($settings['DB_DATABASE'] ?? null) !== self::DATABASE
            || ($settings['DB_USERNAME'] ?? null) !== self::ACCOUNT
            || ! is_string($settings['DB_PASSWORD'] ?? null) || $settings['DB_PASSWORD'] === ''
            || filter_var($settings['DB_PORT'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]) === false) {
            throw new RuntimeException('Driver, host, port, skema atau akun InnoDB tidak memenuhi allowlist.');
        }

        return $settings;
    }

    public static function connect(array $settings): PDO
    {
        $settings = self::validate($settings);
        $port = (int) $settings['DB_PORT'];
        $database = self::DATABASE;
        $pdo = new PDO("mysql:host=127.0.0.1;port={$port};dbname={$database};charset=utf8mb4", self::ACCOUNT, $settings['DB_PASSWORD'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_PERSISTENT => false,
            PDO::ATTR_TIMEOUT => 5,
        ]);
        self::checkSession($pdo);

        return $pdo;
    }

    public static function checkSession(PDO $pdo): void
    {
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql' || $pdo->query('SELECT DATABASE()')->fetchColumn() !== self::DATABASE) {
            throw new RuntimeException('Driver PDO atau SELECT DATABASE() berbeda dari target pengujian.');
        }

        $identity = $pdo->query('SELECT CURRENT_USER()')->fetchColumn();
        if (! in_array($identity, [self::ACCOUNT.'@127.0.0.1', self::ACCOUNT.'@localhost'], true)) {
            throw new RuntimeException('Akun efektif server di luar allowlist lokal.');
        }

        if (! in_array($pdo->query('SELECT CURRENT_ROLE()')->fetchColumn(), [null, 'NONE'], true)) {
            throw new RuntimeException('Akun pengujian tidak boleh memiliki role aktif.');
        }

        self::checkGrants($pdo->query('SHOW GRANTS FOR CURRENT_USER')->fetchAll(PDO::FETCH_COLUMN));

        try {
            $pdo->query('SELECT 1 FROM `cetakhub`.`users` LIMIT 0');
        } catch (PDOException $error) {
            if (in_array($error->errorInfo[1] ?? null, [1044, 1142], true)) {
                return;
            }

            throw $error;
        }

        throw new RuntimeException('Akun pengujian memiliki akses baca ke database pengembangan.');
    }

    public static function checkGrants(array $grants): void
    {
        $allowed = [];
        foreach ($grants as $grant) {
            if (stripos($grant, 'WITH GRANT OPTION') !== false) {
                throw new RuntimeException('Akun pengujian tidak boleh memiliki GRANT OPTION.');
            }

            if (str_starts_with($grant, 'GRANT USAGE ON *.* TO ')) {
                continue;
            }

            // An unescaped underscore in a schema-level grant can match other schemas.
            $target = ' ON `cetakhub\_testing`.* TO ';
            $offset = strpos($grant, $target);
            if (! str_starts_with($grant, 'GRANT ') || $offset === false) {
                throw new RuntimeException('Ditemukan role atau grant di luar skema pengujian literal.');
            }

            $privileges = array_map(trim(...), explode(',', substr($grant, 6, $offset - 6)));
            if (array_diff($privileges, self::PRIVILEGES) !== []) {
                throw new RuntimeException('Ditemukan privilege tambahan di luar allowlist.');
            }

            $allowed = array_merge($allowed, $privileges);
        }

        if (array_diff(self::PRIVILEGES, $allowed) !== []) {
            throw new RuntimeException('Grant terbatas yang diperlukan untuk skema pengujian belum lengkap.');
        }
    }
}
