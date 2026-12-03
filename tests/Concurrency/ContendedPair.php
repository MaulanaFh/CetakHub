<?php

namespace Tests\Concurrency;

use Illuminate\Foundation\Application;
use PDO;
use PHPUnit\Framework\Assert;
use RuntimeException;
use Symfony\Component\Process\Process;

final class ContendedPair
{
    public function __construct(private Application $app, private string $run, private string $path) {}

    public function run(string $case, string $table, array $left, array $right, string $coordination = 'wait'): array
    {
        $directory = $this->path.'/'.$case;
        if (! mkdir($directory, 0700)) {
            throw new RuntimeException('Direktori skenario gagal dibuat.');
        }
        $db = $this->app['db']->connection();
        Assert::assertSame(0, $db->transactionLevel());
        Assert::assertFalse($db->getPdo()->inTransaction());
        $workers = [];
        foreach ([$left, $right] as $side => $action) {
            $json = json_encode($action + ['table' => $table, 'coordination' => $coordination], JSON_THROW_ON_ERROR);
            if (file_put_contents($directory.'/action-'.$side.'.json', $json, LOCK_EX) !== strlen($json)) {
                throw new RuntimeException('Input worker gagal ditulis.');
            }
            $workers[$side] = new Process([
                PHP_BINARY, $this->app->basePath('tests/Concurrency/run.php'), '--innodb', 'race-worker', $this->run, $case, (string) $side,
            ], $this->app->basePath(), timeout: 40);
        }

        $results = [];
        try {
            $workers[0]->start();
            if ($coordination !== 'deadlock') {
                StockWorker::waitFor($directory, 'holder-locked', fn () => $this->mustBeRunning($workers[0]));
            }
            $workers[1]->start();

            $overlap = null;
            if (str_starts_with($coordination, 'wait')) {
                StockWorker::waitFor($directory, 'connected-1', fn () => $this->mustBeRunning($workers[1]));
                $id = (int) file_get_contents($directory.'/id-1');
                $overlap = $this->observeWaitingQuery($db->getPdo(), $id, $table, $workers);
            } elseif (str_starts_with($coordination, 'timeout-')) {
                $limit = $coordination === 'timeout-exhaust' ? 3 : 1;
                $results[1] = $this->result($workers[1]);
                $this->mustBeRunning($workers[0]);
                Assert::assertSame('lock_wait_timeout', $results[1]['outcome']);
                Assert::assertSame(array_fill(0, $limit, 1205), array_column($results[1]['transaction_errors'], 'mysql_code'));
                Assert::assertSame(array_fill(0, $limit, $limit), array_column($results[1]['transaction_errors'], 'limit'));
                Assert::assertSame($limit, $results[1]['attempts']);
                $overlap = ['mysql_code' => 1205, 'attempts' => $limit, 'holder_open' => true];
            }

            if ($coordination !== 'deadlock') {
                StockWorker::signal($directory, 'release-holder');
            }
            $results[0] = $this->result($workers[0]);
            $results[1] ??= $this->result($workers[1]);
            Assert::assertNotSame($results[0]['connection_id'], $results[1]['connection_id']);
            foreach ($results as $entry) {
                Assert::assertFalse($entry['transaction_open']);
            }

            if ($coordination === 'wait') {
                Assert::assertSame(1, $results[0]['attempts']);
                Assert::assertSame(1, $results[1]['attempts']);
            } elseif ($coordination === 'wait-retry') {
                foreach ($results as $result) {
                    Assert::assertLessThanOrEqual(3, $result['attempts']);
                    foreach (array_slice($result['transaction_errors'], 0, $result['attempts'] - 1) as $retry) {
                        Assert::assertSame(1213, $retry['mysql_code']);
                    }
                }
            } elseif ($coordination === 'deadlock') {
                $retries = array_merge($results[0]['transaction_errors'], $results[1]['transaction_errors']);
                Assert::assertCount(1, $retries);
                Assert::assertSame('deadlock', $retries[0]['outcome']);
                Assert::assertSame(1213, $retries[0]['mysql_code']);
                Assert::assertSame(3, $results[0]['attempts'] + $results[1]['attempts']);
                $overlap = $retries[0];
            }

            echo json_encode(['scenario' => $case, 'overlap' => $overlap], JSON_THROW_ON_ERROR).PHP_EOL;

            return [$results[0], $results[1]];
        } finally {
            foreach ($workers as $side => $worker) {
                if ($worker->isStarted()) {
                    $worker->stop(1);
                    echo json_encode([
                        'scenario' => $case, 'worker' => $side, 'exit_code' => $worker->getExitCode(),
                        'result' => json_decode(trim($worker->getOutput()), true),
                        'stderr_present' => $worker->getErrorOutput() !== '',
                    ], JSON_THROW_ON_ERROR).PHP_EOL;
                }
            }
        }
    }

    private function observeWaitingQuery(PDO $pdo, int $contender, string $table, array $workers): array
    {
        $deadline = hrtime(true) + 5_000_000_000;
        do {
            $this->mustBeRunning($workers[0]);
            $this->mustBeRunning($workers[1]);
            foreach ($pdo->query('SHOW FULL PROCESSLIST')->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if ((int) $row['Id'] === $contender && RaceWorker::isLock($row['Info'] ?? '', $table)) {
                    return ['connection_id' => $contender, 'lock_table' => $table, 'state' => $row['State'], 'holder_open' => true];
                }
            }
            usleep(20_000);
        } while (hrtime(true) < $deadline);

        throw new RuntimeException('SELECT FOR UPDATE contender tidak terlihat ketika holder masih aktif.');
    }

    private function mustBeRunning(Process $process): void
    {
        $process->checkTimeout();
        if (! $process->isRunning()) {
            throw new RuntimeException('Worker berhenti sebelum transaksi melewati barrier.');
        }
    }

    private function result(Process $worker): array
    {
        $worker->wait();
        $result = json_decode(trim($worker->getOutput()), true, flags: JSON_THROW_ON_ERROR);
        $expected = in_array($result['outcome'], ['committed', 'replayed', 'business_rejection', 'forbidden'], true) ? 0 : 1;
        Assert::assertSame($expected, $worker->getExitCode());

        return $result;
    }
}
