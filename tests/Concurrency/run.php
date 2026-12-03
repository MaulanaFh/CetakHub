<?php

use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\TextUI\CliArguments\Builder as PhpUnitArguments;
use PHPUnit\TextUI\Configuration\Registry as PhpUnitConfiguration;
use PHPUnit\TextUI\XmlConfiguration\Loader as PhpUnitXml;
use Tests\Concurrency\Configuration;
use Tests\Concurrency\ContendedPair;
use Tests\Concurrency\InvariantAudit;
use Tests\Concurrency\InventoryScenarios;
use Tests\Concurrency\LifecycleScenarios;
use Tests\Concurrency\ProductionScenarios;
use Tests\Concurrency\RaceWorker;
use Tests\Concurrency\RunDirectory;
use Tests\Concurrency\ScenarioFixtures;
use Tests\Concurrency\StockContention;
use Tests\Concurrency\StockWorker;
use Tests\Concurrency\TestApplication;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$base = dirname(__DIR__, 2);
require $base.'/vendor/autoload.php';

try {
    Configuration::checkOptIn($argv, $base);
    $command = $argv[2] ?? null;
    if (in_array($command, ['check', 'migrate', 'stock', 'audit'], true) && count($argv) === 3) {
        $worker = null;
    } elseif ($command === 'suite' && count($argv) <= 4) {
        $worker = null;
    } elseif ($command === 'race-worker' && count($argv) === 6
        && preg_match('/\A[a-z][a-z0-9-]{2,60}\z/', $argv[4]) && in_array($argv[5], ['0', '1'], true)) {
        $worker = array_slice($argv, 3);
    } elseif ($command === 'stock-worker' && count($argv) === 9
        && in_array($argv[4], ['a', 'b'], true) && in_array($argv[5], ['holder', 'contender'], true)
        && ctype_digit($argv[6]) && ctype_digit($argv[7]) && preg_match('/\A[0-9a-f]{64}\z/', $argv[8])) {
        $worker = array_slice($argv, 3);
    } else {
        throw new RuntimeException('Gunakan --innodb check, migrate, stock, suite [awalan-skenario] atau audit.');
    }

    $directories = new RunDirectory($base);
    $directories->root();
    $pdo = Configuration::connect(Configuration::load($base));
    $target = [
        'database' => $pdo->query('SELECT DATABASE()')->fetchColumn(),
        'driver' => $pdo->getAttribute(PDO::ATTR_DRIVER_NAME),
        'version' => $pdo->query('SELECT VERSION()')->fetchColumn(),
        'isolation' => $pdo->query("SHOW SESSION VARIABLES WHERE Variable_name IN ('transaction_isolation', 'tx_isolation')")->fetchAll(PDO::FETCH_KEY_PAIR),
        'connection_id' => (int) $pdo->query('SELECT CONNECTION_ID()')->fetchColumn(),
        'development_access' => 'denied',
    ];

    if ($command === 'check') {
        echo json_encode($target, JSON_THROW_ON_ERROR).PHP_EOL;
        exit(0);
    }

    if ($command === 'audit') {
        $pdo->exec('START TRANSACTION READ ONLY');
        try {
            $counts = InvariantAudit::counts($pdo);
        } finally {
            $pdo->exec('ROLLBACK');
        }
        echo json_encode($target + ['violations' => $counts], JSON_THROW_ON_ERROR).PHP_EOL;
        exit(array_sum($counts) === 0 ? 0 : 1);
    }

    if ($worker === null && (int) $pdo->query("SELECT GET_LOCK('cetakhub_testing:tahap11', 0)")->fetchColumn() !== 1) {
        throw new RuntimeException('Runner InnoDB lain sedang memakai skema pengujian.');
    }

    $runId = $worker[0] ?? $directories->create();
    $path = $directories->path($runId);
    $app = TestApplication::boot($base, $path, $pdo);

    if ($command === 'race-worker') {
        [, $case, $side] = $worker;
        $directory = $path.'/'.$case;
        if (str_replace('\\', '/', realpath($directory) ?: '') !== $directory || is_link($directory)) {
            throw new RuntimeException('Direktori koordinasi worker tidak valid.');
        }
        $result = RaceWorker::execute($app, $directory, (int) $side);
        echo json_encode($result, JSON_THROW_ON_ERROR).PHP_EOL;
        exit(in_array($result['outcome'], ['committed', 'replayed', 'business_rejection', 'forbidden'], true) && ! $result['transaction_open'] ? 0 : 1);
    }

    if ($worker !== null) {
        [, $first, $mode, $order, $actor, $snapshot] = $worker;
        $directory = $path.'/first-'.$first;
        if (str_replace('\\', '/', realpath($directory) ?: '') !== $directory || is_link($directory)) {
            throw new RuntimeException('Direktori koordinasi worker tidak valid.');
        }
        $result = StockWorker::execute($app, $directory, $mode, (int) $order, (int) $actor, $snapshot);
        echo json_encode($result, JSON_THROW_ON_ERROR).PHP_EOL;
        exit(in_array($result['outcome'], ['confirmed', 'replayed', 'business_rejection'], true) && ! $result['transaction_open'] ? 0 : 1);
    }

    echo json_encode($target + ['run' => $runId], JSON_THROW_ON_ERROR).PHP_EOL;
    if ($command === 'migrate') {
        $migrator = $app['migrator'];
        $migrator->setConnection('mysql');
        $repository = $migrator->getRepository();
        if (! $repository->repositoryExists()) {
            if ((int) $pdo->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->fetchColumn() !== 0) {
                throw new RuntimeException('Skema pengujian tanpa tabel migrations harus kosong sebelum migrasi awal.');
            }
            $repository->createRepository();
        }
        $ran = $migrator->run([$base.'/database/migrations']);
        echo json_encode(['migrations_applied' => array_map(basename(...), $ran)], JSON_THROW_ON_ERROR).PHP_EOL;
        exit(0);
    }

    $migrator = $app['migrator'];
    $migrator->setConnection('mysql');
    $repository = $migrator->getRepository();
    $expected = array_keys($migrator->getMigrationFiles([$base.'/database/migrations']));
    if (! $repository->repositoryExists() || array_diff($expected, $repository->getRan()) !== []) {
        throw new RuntimeException('Migrasi belum lengkap. Jalankan mode migrate setelah mendapat persetujuan.');
    }
    $engine = $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND ENGINE = 'InnoDB' AND TABLE_NAME IN ('users','customers','orders','design_revisions','materials','order_materials','stock_movements','production_histories')");
    if ((int) $engine->fetchColumn() !== 8) {
        throw new RuntimeException('Delapan tabel bisnis InnoDB wajib tersedia.');
    }

    // Register assertion formatting only. The default XML environment is not applied by this runner.
    PhpUnitConfiguration::init((new PhpUnitArguments)->fromParameters([]), (new PhpUnitXml)->load($base.'/phpunit.xml'));

    if ($command === 'suite') {
        $pair = new ContendedPair($app, $runId, $path);
        $cases = iterator_to_array((new LifecycleScenarios($pair))->cases())
            + iterator_to_array((new InventoryScenarios($pair))->cases())
            + iterator_to_array((new ProductionScenarios($pair))->cases());
        $counts = ['passed' => 0, 'failed' => 0, 'skipped' => 0];
        foreach ($cases as $case => $execute) {
            if (! str_starts_with($case, $argv[3] ?? '')) {
                $counts['skipped']++;

                continue;
            }

            try {
                $execute($case, new ScenarioFixtures($runId.'-'.$case));
                $counts['passed']++;
                echo json_encode(['scenario' => $case, 'status' => 'passed'], JSON_THROW_ON_ERROR).PHP_EOL;
            } catch (Throwable $error) {
                $counts['failed']++;
                $details = $error instanceof PDOException ? StockWorker::error($error) : ['exception' => $error::class, 'message' => $error->getMessage()];
                echo json_encode(['scenario' => $case, 'status' => 'failed'] + $details, JSON_THROW_ON_ERROR).PHP_EOL;
            }
        }
        echo json_encode(['suite' => $counts], JSON_THROW_ON_ERROR).PHP_EOL;
        exit($counts['failed'] === 0 && $counts['passed'] > 0 ? 0 : 1);
    }

    $suite = new StockContention($app, $runId, $path);
    $failed = false;
    foreach (['a', 'b'] as $first) {
        try {
            $suite->run($first);
        } catch (AssertionFailedError|RuntimeException $error) {
            $failed = true;
            echo json_encode(['scenario' => 'stock-first-'.$first, 'status' => 'failed', 'exception' => $error::class, 'message' => $error->getMessage()], JSON_THROW_ON_ERROR).PHP_EOL;
        }
    }
    exit($failed ? 1 : 0);
} catch (PDOException $error) {
    fwrite(STDERR, json_encode(StockWorker::error($error), JSON_THROW_ON_ERROR).PHP_EOL);
} catch (RuntimeException $error) {
    fwrite(STDERR, $error->getMessage().PHP_EOL);
} catch (Throwable $error) {
    fwrite(STDERR, json_encode(StockWorker::error($error), JSON_THROW_ON_ERROR).PHP_EOL);
}

exit(1);
