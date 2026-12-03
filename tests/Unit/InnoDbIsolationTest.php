<?php

namespace Tests\Unit;

use PDO;
use PDOException;
use PDOStatement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\Concurrency\Configuration;

class InnoDbIsolationTest extends TestCase
{
    private const LIMITED_GRANT = 'GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES ON `cetakhub\_testing`.* TO u';

    public static function unsafeSettings(): array
    {
        return [
            'database pengembangan' => [['DB_DATABASE' => 'cetakhub']],
            'nama mirip' => [['DB_DATABASE' => 'cetakhub_test']],
            'driver SQLite' => [['DB_CONNECTION' => 'sqlite']],
            'host selain loopback yang diizinkan' => [['DB_HOST' => '192.0.2.10']],
            'port tidak sah' => [['DB_PORT' => '3306;dbname=cetakhub']],
            'akun root' => [['DB_USERNAME' => 'root']],
            'password kosong' => [['DB_PASSWORD' => '']],
            'URL' => [['DB_URL' => 'mysql://127.0.0.1/cetakhub']],
            'socket' => [['DB_SOCKET' => 'socket']],
        ];
    }

    #[DataProvider('unsafeSettings')]
    public function test_refuses_unsafe_settings_before_opening_a_database_connection(array $overrides): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(array_intersect(['DB_URL', 'DB_SOCKET'], array_keys($overrides)) === []
            ? 'tidak memenuhi allowlist'
            : 'berisi opsi di luar allowlist');
        Configuration::connect($overrides + [
            'DB_CONNECTION' => 'mysql', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '3306',
            'DB_DATABASE' => Configuration::DATABASE, 'DB_USERNAME' => Configuration::ACCOUNT, 'DB_PASSWORD' => 'sintetis-untuk-validasi',
        ]);
    }

    public static function unsafeGrants(): array
    {
        return [
            'global' => ['GRANT SELECT ON *.* TO u'],
            'pengembangan' => ['GRANT SELECT ON `cetakhub`.* TO u'],
            'underscore wildcard' => ['GRANT SELECT ON `cetakhub_testing`.* TO u'],
            'role' => ['GRANT `developer` TO u'],
            'drop' => ['GRANT DROP ON `cetakhub\_testing`.* TO u'],
            'grant option' => [self::LIMITED_GRANT.' WITH GRANT OPTION'],
        ];
    }

    #[DataProvider('unsafeGrants')]
    public function test_refuses_grants_outside_the_testing_scope(string $grant): void
    {
        $this->expectException(RuntimeException::class);
        Configuration::checkGrants(['GRANT USAGE ON *.* TO u', self::LIMITED_GRANT, $grant]);
    }

    public function test_checks_effective_database_and_never_touches_an_unexpected_database(): void
    {
        $statement = $this->createStub(PDOStatement::class);
        $statement->method('fetchColumn')->willReturn('cetakhub');
        $pdo = $this->createMock(PDO::class);
        $pdo->expects($this->once())->method('getAttribute')->with(PDO::ATTR_DRIVER_NAME)->willReturn('mysql');
        $pdo->expects($this->once())->method('query')->with('SELECT DATABASE()')->willReturn($statement);
        $pdo->expects($this->never())->method('exec');

        $this->expectExceptionMessage('SELECT DATABASE() berbeda');
        Configuration::checkSession($pdo);
    }

    public function test_refuses_an_account_if_the_read_only_development_probe_succeeds(): void
    {
        Configuration::checkGrants(['GRANT USAGE ON *.* TO u', self::LIMITED_GRANT]);

        $this->expectExceptionMessage('memiliki akses baca ke database pengembangan');
        Configuration::checkSession($this->session(false));
    }

    public function test_accepts_a_session_only_when_the_probe_is_denied(): void
    {
        Configuration::checkSession($this->session(true));
    }

    private function session(bool $denyAccess): PDO
    {
        $queries = [
            ['SELECT DATABASE()', Configuration::DATABASE],
            ['SELECT CURRENT_USER()', Configuration::ACCOUNT.'@localhost'],
            ['SELECT CURRENT_ROLE()', null],
            ['SHOW GRANTS FOR CURRENT_USER', ['GRANT USAGE ON *.* TO u', self::LIMITED_GRANT]],
            ['SELECT 1 FROM `cetakhub`.`users` LIMIT 0', null],
        ];

        $pdo = $this->createMock(PDO::class);
        $pdo->expects($this->once())->method('getAttribute')->with(PDO::ATTR_DRIVER_NAME)->willReturn('mysql');
        $pdo->expects($this->never())->method('exec');
        $pdo->expects($this->exactly(count($queries)))->method('query')->willReturnCallback(function (string $actual) use (&$queries, $denyAccess): PDOStatement {
            [$expected, $value] = array_shift($queries);
            self::assertSame($expected, $actual);
            if ($queries === [] && $denyAccess) {
                $error = new PDOException;
                $error->errorInfo = ['42000', 1142, 'SELECT command denied'];

                throw $error;
            }

            $statement = $this->createStub(PDOStatement::class);
            if (is_array($value)) {
                $statement->method('fetchAll')->willReturn($value);
            } else {
                $statement->method('fetchColumn')->willReturn($value);
            }

            return $statement;
        });

        return $pdo;
    }

    public static function rejectedCommands(): array
    {
        return [
            'tanpa opt-in' => [['migrate'], [], 'Gunakan opt-in eksplisit'],
            'override URL' => [['--innodb', 'migrate'], ['DB_URL' => 'mysql://127.0.0.1/cetakhub'], 'DB_URL aktif'],
            'override cache' => [['--innodb', 'stock'], ['APP_CONFIG_CACHE' => 'bootstrap/cache/alternate.php'], 'APP_CONFIG_CACHE aktif'],
        ];
    }

    #[DataProvider('rejectedCommands')]
    public function test_cli_aborts_before_configuration_or_mutation(array $arguments, array $environment, string $expected): void
    {
        $process = new Process([PHP_BINARY, 'tests/Concurrency/run.php', ...$arguments], dirname(__DIR__, 2), $environment + ['DB_URL' => false, 'APP_CONFIG_CACHE' => false]);
        $process->run();

        self::assertSame(1, $process->getExitCode());
        self::assertSame('', $process->getOutput());
        self::assertStringContainsString($expected, $process->getErrorOutput());
    }
}
