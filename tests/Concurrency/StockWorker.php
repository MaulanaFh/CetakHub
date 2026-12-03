<?php

namespace Tests\Concurrency;

use App\Models\Order;
use App\Models\User;
use App\Services\OrderMaterialManagement;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Validation\ValidationException;
use PDOException;
use RuntimeException;
use Throwable;

final class StockWorker
{
    public static function execute(Application $app, string $directory, string $mode, int $order, int $actor, string $snapshot): array
    {
        $db = $app['db']->connection();
        $pdo = $db->getPdo();
        $connectionId = (int) $pdo->query('SELECT CONNECTION_ID()')->fetchColumn();
        $attempts = 0;
        $errors = [];
        $db->beforeStartingTransaction(static function () use (&$attempts): void {
            $attempts++;
        });

        if ($mode === 'holder') {
            $db->listen(static function (QueryExecuted $event) use ($directory, $db): void {
                if (self::isMaterialLock($event->sql) && $db->transactionLevel() === 1 && $db->getPdo()->inTransaction()) {
                    self::signal($directory, 'material-locked');
                    self::waitFor($directory, 'release-holder');
                }
            });
        } else {
            $pdo->exec('SET SESSION innodb_lock_wait_timeout = 1');
        }

        $db->onTransactionError = static function (Throwable $error, int $attempt, int $limit) use ($directory, $mode, $db, &$errors): void {
            $details = self::error($error);
            $errors[] = $details + ['attempt' => $attempt, 'limit' => $limit];
            if ($mode === 'contender' && $attempt === 1 && $limit > $attempt && ($details['mysql_code'] ?? null) === 1205
                && $error instanceof QueryException && self::isMaterialLock($error->getSql())
                && $db->transactionLevel() === 0 && ! $db->getPdo()->inTransaction()) {
                self::signal($directory, 'contender-lock-timeout');
                self::waitFor($directory, 'holder-committed');
            }
        };

        try {
            $confirmed = $app->make(OrderMaterialManagement::class)->confirm(Order::findOrFail($order), User::findOrFail($actor), $snapshot);
            $result = ['outcome' => $confirmed ? 'confirmed' : 'replayed'];
        } catch (Throwable $error) {
            $result = self::error($error);
        }

        return $result + [
            'connection_id' => $connectionId, 'order_id' => $order, 'attempts' => $attempts,
            'transaction_errors' => $errors, 'transaction_open' => $db->transactionLevel() !== 0 || $pdo->inTransaction(),
        ];
    }

    public static function error(Throwable $error): array
    {
        if ($error instanceof ValidationException) {
            return ['outcome' => 'business_rejection', 'exception' => $error::class, 'errors' => $error->errors()];
        }

        $code = $error instanceof PDOException ? ($error->errorInfo[1] ?? null) : null;

        return [
            'outcome' => match ($code) {
                1205 => 'lock_wait_timeout',
                1213 => 'deadlock',
                default => 'infrastructure_failure',
            },
            'exception' => $error::class,
            'sqlstate' => $error instanceof PDOException ? ($error->errorInfo[0] ?? null) : null,
            'mysql_code' => $code,
        ];
    }

    public static function signal(string $directory, string $signal): void
    {
        $handle = @fopen($directory.'/'.$signal, 'x');
        if ($handle === false) {
            throw new RuntimeException('Sinyal worker gagal dibuat: '.$signal);
        }
        fclose($handle);
    }

    public static function waitFor(string $directory, string $signal, ?callable $checkWorkers = null): void
    {
        $deadline = hrtime(true) + 15_000_000_000;
        while (! is_file($directory.'/'.$signal)) {
            $checkWorkers?->__invoke();
            if (hrtime(true) >= $deadline) {
                throw new RuntimeException('Waktu tunggu sinyal worker habis: '.$signal);
            }
            usleep(20_000);
        }
    }

    private static function isMaterialLock(string $sql): bool
    {
        return str_contains($sql, 'from `materials`') && str_ends_with($sql, ' for update');
    }
}
