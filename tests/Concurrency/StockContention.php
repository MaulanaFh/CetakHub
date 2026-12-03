<?php

namespace Tests\Concurrency;

use App\Enums\DesignApprovalStatus;
use App\Enums\OrderStatus;
use App\Enums\ProductionStatus;
use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\Customer;
use App\Models\Material;
use App\Models\Order;
use App\Models\User;
use App\Services\CustomerOrderLifecycle;
use App\Services\DesignManagement;
use App\Services\OrderManagement;
use App\Services\OrderMaterialManagement;
use App\Services\StockLedger;
use Illuminate\Foundation\Application;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use PHPUnit\Framework\Assert;
use RuntimeException;
use Symfony\Component\Process\Process;

final class StockContention
{
    public function __construct(private Application $app, private string $runId, private string $path) {}

    public function run(string $first): void
    {
        $directory = $this->path.'/first-'.$first;
        if (! mkdir($directory, 0700)) {
            throw new RuntimeException('Direktori koordinasi skenario gagal dibuat.');
        }

        [$actor, $material, $orders, $snapshots] = $this->fixtures($first);
        $db = $this->app['db']->connection();
        Assert::assertSame(0, $db->transactionLevel());
        Assert::assertFalse($db->getPdo()->inTransaction());

        $second = $first === 'a' ? 'b' : 'a';
        $workers = [
            'holder' => $this->worker($first, 'holder', $orders[$first], $actor, $snapshots[$first]),
            'contender' => $this->worker($first, 'contender', $orders[$second], $actor, $snapshots[$second]),
        ];

        try {
            $workers['holder']->start();
            StockWorker::waitFor($directory, 'material-locked', fn () => $this->mustBeRunning($workers['holder']));
            $workers['contender']->start();
            StockWorker::waitFor($directory, 'contender-lock-timeout', function () use ($workers): void {
                $this->mustBeRunning($workers['holder']);
                $this->mustBeRunning($workers['contender']);
            });
            $this->mustBeRunning($workers['holder']);
            StockWorker::signal($directory, 'release-holder');
            $winner = $this->result($workers['holder']);
            Assert::assertSame('confirmed', $winner['outcome']);
            Assert::assertSame(1, $winner['attempts']);
            Assert::assertFalse($winner['transaction_open']);

            StockWorker::signal($directory, 'holder-committed');
            $loser = $this->result($workers['contender']);
            Assert::assertNotSame($winner['connection_id'], $loser['connection_id']);
            $observerId = (int) $db->getPdo()->query('SELECT CONNECTION_ID()')->fetchColumn();
            Assert::assertNotContains($observerId, [$winner['connection_id'], $loser['connection_id']]);
            Assert::assertSame('business_rejection', $loser['outcome']);
            Assert::assertStringContainsString('tidak mencukupi', $loser['errors']['requirements'][0]);
            Assert::assertSame(2, $loser['attempts']);
            Assert::assertSame(1205, $loser['transaction_errors'][0]['mysql_code']);
            Assert::assertSame(3, $loser['transaction_errors'][0]['limit']);
            Assert::assertFalse($loser['transaction_open']);

            $movements = $material->stockMovements()->orderBy('id')->get();
            Assert::assertSame('20.000', $material->fresh()->current_stock);
            Assert::assertCount(2, $movements);
            [$receipt, $issue] = $movements->all();
            Assert::assertSame([StockMovementType::In, '100.000', '0.000', '100.000', null], [
                $receipt->type, $receipt->quantity, $receipt->stock_before, $receipt->stock_after, $receipt->order_id,
            ]);
            Assert::assertSame([StockMovementType::Out, '80.000', '100.000', '20.000', $orders[$first]->id, $actor->id], [
                $issue->type, $issue->quantity, $issue->stock_before, $issue->stock_after, $issue->order_id, $issue->user_id,
            ]);
            Assert::assertSame("order:{$orders[$first]->id}:{$material->id}", $issue->idempotency_key);
            Assert::assertSame(OrderStatus::ReadyProduction, $orders[$first]->fresh()->status);
            Assert::assertSame(OrderStatus::WaitingMaterial, $orders[$second]->fresh()->status);
            Assert::assertSame(1, $orders[$first]->stockMovements()->count());
            Assert::assertSame(0, $orders[$second]->stockMovements()->count());
            $histories = $orders[$first]->productionHistories()->get();
            Assert::assertCount(1, $histories);
            Assert::assertSame(ProductionStatus::WaitingQueue, $histories[0]->status);
            Assert::assertSame($actor->id, $histories[0]->user_id);
            Assert::assertSame(0, $orders[$second]->productionHistories()->count());
            foreach ($orders as $order) {
                $requirements = $order->orderMaterials()->get();
                Assert::assertCount(1, $requirements);
                Assert::assertSame('80.000', $requirements[0]->quantity);
                Assert::assertSame($material->id, $requirements[0]->material_id);
            }

            echo json_encode([
                'scenario' => 'stock-first-'.$first, 'status' => 'passed', 'observer_connection_id' => $observerId,
                'material_id' => $material->id, 'final_stock' => $material->fresh()->current_stock,
                'issued_order_id' => $issue->order_id, 'queue_order_id' => $histories[0]->order_id,
                'winner_status' => $orders[$first]->fresh()->status->value, 'loser_status' => $orders[$second]->fresh()->status->value,
            ], JSON_THROW_ON_ERROR).PHP_EOL;
        } finally {
            foreach ($workers as $mode => $process) {
                if (! $process->isStarted()) {
                    continue;
                }
                $process->stop(1);
                echo json_encode([
                    'scenario' => 'stock-first-'.$first, 'worker' => $mode, 'exit_code' => $process->getExitCode(),
                    'result' => json_decode(trim($process->getOutput()), true),
                    'stderr_present' => $process->getErrorOutput() !== '',
                ], JSON_THROW_ON_ERROR).PHP_EOL;
            }
        }
    }

    private function fixtures(string $scenario): array
    {
        $tag = $this->runId.'-'.$scenario;
        $users = [];
        foreach ([Role::Admin, Role::Designer, Role::Inventory] as $role) {
            $users[$role->value] = User::factory()->create([
                'name' => "Uji {$tag} {$role->value}", 'email' => "{$tag}-{$role->value}@example.test", 'role' => $role->value, 'is_active' => true,
            ]);
        }
        $admin = $users[Role::Admin->value];
        $designer = $users[Role::Designer->value];
        $inventory = $users[Role::Inventory->value];
        $customer = Customer::factory()->create(['name' => "Pelanggan {$tag}", 'phone' => '08000000000', 'email' => null, 'address' => null]);
        $material = Material::factory()->create(['name' => "Kertas {$tag}", 'unit' => 'lembar']);
        $this->app->make(StockLedger::class)->record($inventory, $material->id, [
            'type' => StockMovementType::In->value, 'quantity' => '100.000',
            'notes' => 'Saldo awal pengujian InnoDB', 'idempotency_key' => (string) Str::uuid(),
        ]);

        $orders = $snapshots = [];
        foreach (['a', 'b'] as $label) {
            $order = $this->app->make(CustomerOrderLifecycle::class)->createOrder($customer->id, $admin, [
                'title' => "Pesanan {$tag} {$label}", 'description' => 'Spesifikasi cetak sintetis',
                'quantity' => 1, 'deadline' => today()->toDateString(),
            ]);
            $this->app->make(OrderManagement::class)->startDesign($order);
            $file = UploadedFile::fake()->createWithContent('lembar-uji.pdf', "%PDF-1.4\n%%EOF\n");
            $designs = $this->app->make(DesignManagement::class);
            $designs->upload($order, $designer, $file, null);
            $revision = $order->latestDesignRevision()->firstOrFail();
            $designs->review($order, $revision, $admin, DesignApprovalStatus::Approved, null);
            $this->app->make(OrderMaterialManagement::class)->add($order, $inventory, $material->id, '80.000');
            $orders[$label] = $order;
            $snapshots[$label] = OrderMaterialManagement::snapshot($order->orderMaterials()->get(), $revision->id);
        }

        return [$inventory, $material, $orders, $snapshots];
    }

    private function worker(string $first, string $mode, Order $order, User $actor, string $snapshot): Process
    {
        $process = new Process([
            PHP_BINARY, $this->app->basePath('tests/Concurrency/run.php'), '--innodb', 'stock-worker', $this->runId,
            $first, $mode, (string) $order->id, (string) $actor->id, $snapshot,
        ], $this->app->basePath(), timeout: 35);

        return $process;
    }

    private function mustBeRunning(Process $process): void
    {
        $process->checkTimeout();
        if (! $process->isRunning()) {
            throw new RuntimeException('Worker berhenti sebelum transaksi melewati barrier.');
        }
    }

    private function result(Process $process): array
    {
        $process->wait();
        Assert::assertTrue($process->isSuccessful(), 'Worker melaporkan kegagalan.');

        return json_decode(trim($process->getOutput()), true, flags: JSON_THROW_ON_ERROR);
    }
}
