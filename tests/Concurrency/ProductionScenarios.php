<?php

namespace Tests\Concurrency;

use App\Enums\OrderStatus;
use App\Enums\ProductionStatus;
use App\Enums\Role;
use App\Models\Material;
use App\Models\Order;
use App\Services\OrderMaterialManagement;
use App\Services\ProductionManagement;
use PHPUnit\Framework\Assert;

final class ProductionScenarios
{
    public function __construct(private ContendedPair $pair) {}

    public function cases(): iterable
    {
        yield 'production-advance' => $this->advance(...);
        yield 'production-complete-first' => fn ($id, $f) => $this->complete($id, $f, true);
        yield 'production-complete-second' => fn ($id, $f) => $this->complete($id, $f, false);
    }

    private function advance(string $id, ScenarioFixtures $f): void
    {
        [$order, $material] = $this->ready($f);
        $a = $f->user(Role::Production);
        $b = $f->user(Role::Production);
        $action = [
            'action' => 'production-advance', 'order' => $order->id,
            'history' => $order->latestProductionHistory()->firstOrFail()->id, 'stage' => ProductionStatus::Printing->value,
        ];
        $ledger = $material->stockMovements()->orderBy('id')->get()->toArray();
        $results = $this->pair->run($id, 'orders', $action + ['actor' => $a->id], $action + ['actor' => $b->id]);
        LifecycleScenarios::outcomes($results, 'committed', 'business_rejection');
        Assert::assertStringContainsString('Tahap produksi telah berubah', $results[1]['errors']['production'][0]);
        Assert::assertSame(OrderStatus::InProduction, $order->fresh()->status);
        Assert::assertSame([ProductionStatus::WaitingQueue, ProductionStatus::Printing], $order->productionHistories()->orderBy('id')->get()->pluck('status')->all());
        Assert::assertSame($a->id, $order->latestProductionHistory()->firstOrFail()->user_id);
        $this->assertUnchangedStock($material, $ledger);
    }

    private function complete(string $id, ScenarioFixtures $f, bool $completionFirst): void
    {
        [$order, $material] = $this->ready($f);
        $operator = $f->user(Role::Production);
        foreach ([ProductionStatus::Printing, ProductionStatus::Finishing] as $stage) {
            app(ProductionManagement::class)->advance($order, $operator, $stage, $order->latestProductionHistory()->firstOrFail()->id, null);
        }
        $complete = [
            'action' => 'production-advance', 'order' => $order->id, 'actor' => $operator->id,
            'history' => $order->latestProductionHistory()->firstOrFail()->id, 'stage' => ProductionStatus::Completed->value,
        ];
        $archive = ['action' => 'order-archive', 'order' => $order->id];
        $ledger = $material->stockMovements()->orderBy('id')->get()->toArray();
        $results = $this->pair->run($id, 'orders', ...($completionFirst ? [$complete, $archive] : [$archive, $complete]));
        LifecycleScenarios::outcomes($results, $completionFirst ? 'committed' : 'business_rejection', 'committed');
        if (! $completionFirst) {
            Assert::assertArrayHasKey('order', $results[0]['errors']);
        }
        $finalOrder = Order::withTrashed()->findOrFail($order->id);
        Assert::assertSame(OrderStatus::Completed, $finalOrder->status);
        Assert::assertSame($completionFirst, $finalOrder->trashed());
        Assert::assertSame(ProductionStatus::cases(), $order->productionHistories()->orderBy('id')->get()->pluck('status')->all());
        Assert::assertSame($operator->id, $order->latestProductionHistory()->firstOrFail()->user_id);
        $this->assertUnchangedStock($material, $ledger);
    }

    private function ready(ScenarioFixtures $f): array
    {
        $order = $f->order(OrderStatus::WaitingMaterial);
        $material = $f->material('100');
        $f->require($order, $material, '80');
        app(OrderMaterialManagement::class)->confirm($order, $f->inventory, $f->confirmation($order)['snapshot']);

        return [$order, $material];
    }

    private function assertUnchangedStock(Material $material, array $ledger): void
    {
        Assert::assertSame('20.000', $material->fresh()->current_stock);
        Assert::assertSame($ledger, $material->stockMovements()->orderBy('id')->get()->toArray());
    }
}
