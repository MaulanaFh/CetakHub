<?php

namespace Tests\Concurrency;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Application;
use Throwable;

final class RaceWorker
{
    public static function execute(Application $app, string $directory, int $side): array
    {
        $data = json_decode(file_get_contents($directory.'/action-'.$side.'.json'), true, flags: JSON_THROW_ON_ERROR);
        $db = $app['db']->connection();
        $pdo = $db->getPdo();
        $identity = (int) $pdo->query('SELECT CONNECTION_ID()')->fetchColumn();
        file_put_contents($directory.'/id-'.$side, (string) $identity, LOCK_EX);
        StockWorker::signal($directory, 'connected-'.$side);

        $timeout = $side === 1 && str_starts_with($data['coordination'], 'timeout-') ? 1 : 10;
        $pdo->exec('SET SESSION innodb_lock_wait_timeout = '.$timeout);
        $attempts = 0;
        $errors = [];
        $db->beforeStartingTransaction(static function () use (&$attempts): void {
            $attempts++;
        });
        $db->onTransactionError = static function (Throwable $error, int $attempt, int $limit) use (&$errors): void {
            $errors[] = self::error($error) + ['attempt' => $attempt, 'limit' => $limit];
        };

        if ($side === 0 && $data['coordination'] !== 'deadlock') {
            $signalled = false;
            $db->listen(static function (QueryExecuted $event) use ($directory, $data, $db, &$signalled): void {
                if (! $signalled && $db->transactionLevel() === 1 && $db->getPdo()->inTransaction() && self::isLock($event->sql, $data['table'])) {
                    $signalled = true;
                    StockWorker::signal($directory, 'holder-locked');
                    StockWorker::waitFor($directory, 'release-holder');
                }
            });
        }

        if ($data['ordered_material_lock'] ?? false) {
            $db->beforeExecuting(static function (string $sql): void {
                if (self::isLock($sql, 'materials') && ! str_contains(strtolower($sql), 'order by `id` asc')) {
                    throw new \RuntimeException('Lock beberapa bahan harus diurutkan berdasarkan ID menaik.');
                }
            });
        }

        try {
            $value = ServiceActions::execute($app, $data, $directory, $side, static function () use (&$attempts): int {
                return $attempts;
            });
            $outcome = $value === false ? 'replayed' : 'committed';
            $result = ['outcome' => $outcome, 'value' => $value];
        } catch (Throwable $error) {
            $result = self::error($error);
        }

        return $result + [
            'connection_id' => $identity, 'attempts' => $attempts, 'transaction_errors' => $errors,
            'transaction_open' => $db->transactionLevel() !== 0 || $pdo->inTransaction(),
        ];
    }

    public static function isLock(string $sql, string $table): bool
    {
        $sql = strtolower($sql);

        return str_contains($sql, 'from `'.$table.'`') && str_ends_with($sql, ' for update');
    }

    private static function error(Throwable $error): array
    {
        return $error instanceof AuthorizationException
            ? ['outcome' => 'forbidden', 'exception' => $error::class]
            : StockWorker::error($error);
    }
}
