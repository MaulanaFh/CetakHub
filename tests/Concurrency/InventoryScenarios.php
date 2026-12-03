<?php

namespace Tests\Concurrency;

use App\Enums\OrderStatus;
use App\Enums\ProductionStatus;
use App\Enums\StockMovementType;
use App\Models\Material;
use App\Models\Order;
use App\Services\StockLedger;
use PHPUnit\Framework\Assert;

final class InventoryScenarios
{
    public function __construct(private ContendedPair $pair) {}

    public function cases(): iterable
    {
        yield 'issue-duplicate' => fn ($id, $f) => $this->duplicate($id, $f, false);
        yield 'issue-multi-material' => $this->multiMaterial(...);
        yield 'stock-in-replay' => fn ($id, $f) => $this->manualStock($id, $f, 'in', false);
        yield 'stock-out-replay' => fn ($id, $f) => $this->manualStock($id, $f, 'out', false);
        yield 'stock-token-conflict' => fn ($id, $f) => $this->manualStock($id, $f, 'in', true);
        yield 'correction-same-token' => fn ($id, $f) => $this->correction($id, $f, true);
        yield 'correction-other-token' => fn ($id, $f) => $this->correction($id, $f, false);
        yield 'retry-exhausted' => fn ($id, $f) => $this->duplicate($id, $f, true);
        yield 'retry-deadlock' => $this->deadlock(...);
        foreach ([true, false] as $first) {
            $suffix = $first ? '-first' : '-second';
            yield 'issue-cancel'.$suffix => fn ($id, $f) => $this->cancel($id, $f, $first);
            yield 'requirement-edit'.$suffix => fn ($id, $f) => $this->changeRequirement($id, $f, 'requirement-update', $first);
            yield 'requirement-delete'.$suffix => fn ($id, $f) => $this->changeRequirement($id, $f, 'requirement-remove', $first);
            foreach (['need', 'stock', 'correction', 'issue'] as $operation) {
                yield 'material-archive-'.$operation.$suffix => fn ($id, $f) => $this->master($id, $f, 'archive', $operation, $first);
            }
            foreach (['need', 'stock', 'issue'] as $operation) {
                yield 'material-unit-'.$operation.$suffix => fn ($id, $f) => $this->master($id, $f, 'unit', $operation, $first);
            }
        }
    }

    private function duplicate(string $id, ScenarioFixtures $f, bool $exhaust): void
    {
        [$order, $material] = $this->readyToIssue($f);
        $action = $f->confirmation($order);
        $results = $this->pair->run($id, 'orders', $action, $action, $exhaust ? 'timeout-exhaust' : 'wait');
        LifecycleScenarios::outcomes($results, 'committed', $exhaust ? 'lock_wait_timeout' : 'replayed');
        $this->assertIssued($order, [$material->id => '80.000'], $f);
        $this->assertStock($material, '20.000', 2);
    }

    private function multiMaterial(string $id, ScenarioFixtures $f): void
    {
        $first = $f->material('200');
        $second = $f->material('100');
        $winner = $f->order(OrderStatus::WaitingMaterial);
        $loser = $f->order(OrderStatus::WaitingMaterial);
        foreach ([$first, $second] as $material) {
            $f->require($winner, $material, '80');
        }
        foreach ([$second, $first] as $material) {
            $f->require($loser, $material, '80');
        }
        $results = $this->pair->run($id, 'materials', $f->confirmation($winner) + ['ordered_material_lock' => true], $f->confirmation($loser) + ['ordered_material_lock' => true]);
        LifecycleScenarios::outcomes($results, 'committed', 'business_rejection');
        Assert::assertStringContainsString('tidak mencukupi', $results[1]['errors']['requirements'][0]);
        $this->assertIssued($winner, [$first->id => '80.000', $second->id => '80.000'], $f);
        $this->assertPending($loser);
        $this->assertStock($first, '120.000', 2);
        $this->assertStock($second, '20.000', 2);
    }

    private function manualStock(string $id, ScenarioFixtures $f, string $type, bool $conflict): void
    {
        $material = $f->material('20');
        $fields = ScenarioFixtures::stockFields('5', $type);
        $action = ['action' => 'stock-record', 'actor' => $f->inventory->id, 'material' => $material->id];
        $results = $this->pair->run($id, 'materials', $action + ['fields' => $fields], $action + ['fields' => $conflict ? ['quantity' => '6'] + $fields : $fields]);
        LifecycleScenarios::outcomes($results, 'committed', $conflict ? 'business_rejection' : 'replayed');
        if ($conflict) {
            Assert::assertArrayHasKey('idempotency_key', $results[1]['errors']);
        }
        $this->assertStock($material, $type === 'in' ? '25.000' : '15.000', 2);
        $movement = $material->stockMovements()->where('idempotency_key', $fields['idempotency_key'])->sole();
        Assert::assertSame([$type, '5.000', null], [$movement->type->value, $movement->quantity, $movement->order_id]);
    }

    private function correction(string $id, ScenarioFixtures $f, bool $sameToken): void
    {
        $material = $f->material('10');
        $original = $material->stockMovements()->sole();
        $fields = ScenarioFixtures::stockFields('10');
        $action = ['action' => 'stock-reverse', 'actor' => $f->inventory->id, 'movement' => $original->id];
        $results = $this->pair->run($id, 'materials', $action + ['fields' => $fields], $action + ['fields' => $sameToken ? $fields : ScenarioFixtures::stockFields('10')]);
        LifecycleScenarios::outcomes($results, 'committed', $sameToken ? 'replayed' : 'business_rejection');
        if (! $sameToken) {
            Assert::assertArrayHasKey('movement', $results[1]['errors']);
        }
        $reversal = $original->reversal()->sole();
        Assert::assertSame([$original->id, StockMovementType::Out, '10.000', '10.000', '0.000'], [$reversal->reverses_id, $reversal->type, $reversal->quantity, $reversal->stock_before, $reversal->stock_after]);
        $this->assertStock($material, '0.000', 2);
    }

    private function cancel(string $id, ScenarioFixtures $f, bool $cancelFirst): void
    {
        [$order, $material] = $this->readyToIssue($f);
        $issue = $f->confirmation($order);
        $cancel = ['action' => 'order-cancel', 'order' => $order->id, 'actor' => $f->admin->id];
        $results = $this->pair->run($id, 'orders', ...($cancelFirst ? [$cancel, $issue] : [$issue, $cancel]));
        LifecycleScenarios::outcomes($results, 'committed', 'business_rejection');
        Assert::assertArrayHasKey('order', $results[1]['errors']);
        if ($cancelFirst) {
            $this->assertPending($order, OrderStatus::Cancelled);
            Assert::assertSame($f->admin->id, $order->fresh()->cancelled_by);
            $this->assertStock($material, '100.000', 1);
        } else {
            $this->assertIssued($order, [$material->id => '80.000'], $f);
            $this->assertStock($material, '20.000', 2);
        }
    }

    private function changeRequirement(string $id, ScenarioFixtures $f, string $action, bool $changeFirst): void
    {
        [$order, $material] = $this->readyToIssue($f);
        $second = $f->material('100');
        $f->require($order, $second, '10');
        $issue = $f->confirmation($order);
        $row = $order->orderMaterials()->where('material_id', $material->id)->firstOrFail();
        $change = ['action' => $action, 'order' => $order->id, 'actor' => $f->inventory->id, 'requirement' => $row->id, 'quantity' => '30'];
        $results = $this->pair->run($id, 'orders', ...($changeFirst ? [$change, $issue] : [$issue, $change]));
        LifecycleScenarios::outcomes($results, 'committed', 'business_rejection');
        if ($changeFirst) {
            Assert::assertStringContainsString('Kebutuhan atau desain berubah', $results[1]['errors']['requirements'][0]);
            $this->assertPending($order);
            $this->assertStock($material, '100.000', 1);
            $this->assertStock($second, '100.000', 1);
            if ($action === 'requirement-remove') {
                Assert::assertNull($row->fresh());
            } else {
                Assert::assertSame('30.000', $row->fresh()->quantity);
            }
        } else {
            $this->assertIssued($order, [$material->id => '80.000', $second->id => '10.000'], $f);
            $this->assertStock($material, '20.000', 2);
            $this->assertStock($second, '90.000', 2);
            Assert::assertSame('80.000', $row->fresh()->quantity);
        }
    }

    private function master(string $id, ScenarioFixtures $f, string $masterAction, string $operation, bool $masterFirst): void
    {
        $changeUnit = $masterAction === 'unit';
        $unit = $changeUnit ? 'meter' : 'lembar';
        $isIssue = $operation === 'issue';
        $material = $f->material($isIssue ? '80' : ($operation === 'correction' ? '5' : '0'), $unit);
        $order = $isIssue || $operation === 'need' ? $f->order(OrderStatus::WaitingMaterial) : null;
        if ($isIssue) {
            $f->require($order, $material, '80');
        }
        if ($operation === 'correction') {
            app(StockLedger::class)->record($f->inventory, $material->id, ScenarioFixtures::stockFields('5', 'out'));
            $original = $material->stockMovements()->where('type', 'out')->sole();
        }

        $quantity = $changeUnit ? '0.500' : '5.000';
        $master = ['action' => $changeUnit ? 'material-update' : 'material-archive', 'material' => $material->id];
        $master['fields'] = ['unit' => 'lembar', 'name' => $material->name, 'minimum_stock' => '0'];
        $other = match ($operation) {
            'need' => ['action' => 'requirement-add', 'order' => $order->id, 'quantity' => $quantity],
            'stock' => ['action' => 'stock-record', 'fields' => ScenarioFixtures::stockFields($quantity)],
            'correction' => ['action' => 'stock-reverse', 'movement' => $original->id, 'fields' => ScenarioFixtures::stockFields($quantity)],
            'issue' => $f->confirmation($order),
        };
        // Confirm must lock the material only inside the service. The other actions load it by ID.
        $other += ['actor' => $f->inventory->id] + ($isIssue ? [] : ['material' => $material->id]);
        $results = $this->pair->run($id, 'materials', ...($masterFirst ? [$master, $other] : [$other, $master]));
        $masterWins = $masterFirst && ! $isIssue;
        LifecycleScenarios::outcomes($results,
            $isIssue && $masterFirst ? 'business_rejection' : 'committed',
            $isIssue && $masterFirst ? 'committed' : 'business_rejection');

        $fresh = Material::withTrashed()->findOrFail($material->id);
        Assert::assertSame(! $changeUnit && $masterWins, $fresh->trashed());
        Assert::assertSame($changeUnit && $masterWins ? 'lembar' : $unit, $fresh->unit);
        if ($isIssue) {
            $this->assertIssued($order, [$material->id => '80.000'], $f);
            $this->assertStock($material, '0.000', 2);
        } elseif ($operation === 'need') {
            Assert::assertSame($masterWins ? [] : [$quantity], $order->orderMaterials()->pluck('quantity')->all());
            $this->assertStock($material, '0.000', 0);
            $this->assertPending($order);
        } elseif ($operation === 'stock') {
            $this->assertStock($material, $masterWins ? '0.000' : $quantity, $masterWins ? 0 : 1);
        } else {
            $this->assertStock($material, $masterWins ? '0.000' : '5.000', $masterWins ? 2 : 3);
            Assert::assertSame(! $masterWins, $original->reversal()->exists());
        }
    }

    private function deadlock(string $id, ScenarioFixtures $f): void
    {
        [$a, $first] = $this->readyToIssue($f);
        [$b, $second] = $this->readyToIssue($f);
        $results = $this->pair->run($id, 'materials', $f->confirmation($a) + ['deadlock_material' => $second->id], $f->confirmation($b) + ['deadlock_material' => $first->id], 'deadlock');
        LifecycleScenarios::outcomes($results, 'committed', 'committed');
        $this->assertIssued($a, [$first->id => '80.000'], $f);
        $this->assertIssued($b, [$second->id => '80.000'], $f);
        $this->assertStock($first, '20.000', 2);
        $this->assertStock($second, '20.000', 2);
    }

    private function readyToIssue(ScenarioFixtures $f): array
    {
        $order = $f->order(OrderStatus::WaitingMaterial);
        $material = $f->material('100');
        $f->require($order, $material, '80');

        return [$order, $material];
    }

    private function assertIssued(Order $order, array $quantities, ScenarioFixtures $f): void
    {
        Assert::assertSame(OrderStatus::ReadyProduction, $order->fresh()->status);
        $movements = $order->stockMovements()->orderBy('material_id')->get();
        Assert::assertSame($quantities, $movements->pluck('quantity', 'material_id')->all());
        foreach ($movements as $movement) {
            Assert::assertSame([StockMovementType::Out, $f->inventory->id, "order:{$order->id}:{$movement->material_id}"], [$movement->type, $movement->user_id, $movement->idempotency_key]);
        }
        $history = $order->productionHistories()->sole();
        Assert::assertSame([ProductionStatus::WaitingQueue, $f->inventory->id], [$history->status, $history->user_id]);
    }

    private function assertPending(Order $order, OrderStatus $status = OrderStatus::WaitingMaterial): void
    {
        Assert::assertSame($status, $order->fresh()->status);
        Assert::assertSame(0, $order->stockMovements()->count());
        Assert::assertSame(0, $order->productionHistories()->count());
    }

    private function assertStock(Material $material, string $balance, int $count): void
    {
        Assert::assertSame($balance, Material::withTrashed()->findOrFail($material->id)->current_stock);
        Assert::assertSame($count, $material->stockMovements()->count());
    }
}
