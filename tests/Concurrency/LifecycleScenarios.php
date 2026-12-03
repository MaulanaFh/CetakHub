<?php

namespace Tests\Concurrency;

use App\Enums\DesignApprovalStatus;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Customer;
use App\Models\DesignRevision;
use App\Models\User;
use App\Services\DesignManagement;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Assert;

final class LifecycleScenarios
{
    public function __construct(private ContendedPair $pair) {}

    public function cases(): iterable
    {
        yield 'owners-deactivate' => fn ($id, $f) => $this->owners($id, $f, ['is_active' => false]);
        yield 'owners-demote' => fn ($id, $f) => $this->owners($id, $f, ['role' => Role::Inventory->value]);
        foreach ([true, false] as $first) {
            $suffix = $first ? '-first' : '-second';
            yield 'customer-archive'.$suffix => fn ($id, $f) => $this->customerArchive($id, $f, $first);
            yield 'order-move'.$suffix => fn ($id, $f) => $this->move($id, $f, $first);
            yield 'design-cancel-upload'.$suffix => fn ($id, $f) => $this->cancelDesign($id, $f, 'upload', $first);
            yield 'design-cancel-review'.$suffix => fn ($id, $f) => $this->cancelDesign($id, $f, 'review', $first);
            yield 'design-edit'.$suffix => fn ($id, $f) => $this->editDesign($id, $f, $first);
        }
        yield 'orders-unique' => $this->createOrders(...);
        yield 'design-uploads' => $this->uploadTwice(...);
        yield 'design-decisions' => $this->reviewTwice(...);
        yield 'design-rollback' => $this->rollbackDesign(...);
        yield 'design-upload-timeout' => $this->uploadTimeout(...);
    }

    private function owners(string $id, ScenarioFixtures $f, array $fields): void
    {
        $a = $f->user(Role::Owner);
        $b = $f->user(Role::Owner);
        $change = ['action' => 'user-update', 'fields' => $fields];
        try {
            $results = $this->pair->run($id, 'users', $change + ['actor' => $a->id, 'target' => $b->id], $change + ['actor' => $b->id, 'target' => $a->id], 'wait-retry');
            self::outcomes($results, 'committed', 'forbidden');
            $a->refresh();
            $b->refresh();
            Assert::assertTrue($a->is_active);
            Assert::assertSame(Role::Owner, $a->assignedRole());
            Assert::assertSame(0, $a->session_version);
            Assert::assertSame(1, User::whereKey([$a->id, $b->id])->where('role', Role::Owner->value)->where('is_active', true)->count());
            if (isset($fields['role'])) {
                Assert::assertTrue($b->is_active);
                Assert::assertSame(Role::Inventory, $b->assignedRole());
                Assert::assertSame(0, $b->session_version);
            } else {
                Assert::assertFalse($b->is_active);
                Assert::assertSame(Role::Owner, $b->assignedRole());
                Assert::assertSame(1, $b->session_version);
            }
        } finally {
            // Retire only the synthetic actors created for this case so later Owner races have fresh participants.
            User::whereKey([$a->id, $b->id])->update(['is_active' => false]);
        }
    }

    private function customerArchive(string $id, ScenarioFixtures $f, bool $archiveFirst): void
    {
        $customer = $f->customer();
        $archive = ['action' => 'customer-archive', 'customer' => $customer->id];
        $create = ['action' => 'order-create', 'customer' => $customer->id, 'actor' => $f->admin->id, 'fields' => $f->orderFields()];
        $results = $this->pair->run($id, 'customers', ...($archiveFirst ? [$archive, $create] : [$create, $archive]));
        self::outcomes($results, 'committed', 'business_rejection');
        Assert::assertArrayHasKey($archiveFirst ? 'customer_id' : 'customer', $results[1]['errors']);
        Assert::assertSame($archiveFirst, Customer::withTrashed()->findOrFail($customer->id)->trashed());
        Assert::assertSame($archiveFirst ? 0 : 1, $customer->activeOrders()->count());
    }

    private function createOrders(string $id, ScenarioFixtures $f): void
    {
        $customer = $f->customer();
        $base = ['action' => 'order-create', 'customer' => $customer->id, 'actor' => $f->admin->id];
        $results = $this->pair->run($id, 'customers', $base + ['fields' => $f->orderFields()], $base + ['fields' => $f->orderFields()]);
        self::outcomes($results, 'committed', 'committed');
        $orders = $customer->orders()->get();
        Assert::assertCount(2, $orders);
        Assert::assertCount(2, $orders->pluck('order_code')->unique());
        foreach ($orders as $order) {
            Assert::assertStringStartsWith('ORD-', $order->order_code);
            Assert::assertSame(OrderStatus::Pending, $order->status);
        }
    }

    private function move(string $id, ScenarioFixtures $f, bool $moveFirst): void
    {
        $order = $f->order();
        $destination = $f->customer();
        $move = ['action' => 'order-update', 'order' => $order->id, 'fields' => ['customer_id' => $destination->id, 'deadline' => $order->deadline->toDateString()]];
        $archive = ['action' => 'customer-archive', 'customer' => $destination->id];
        $results = $this->pair->run($id, 'customers', ...($moveFirst ? [$move, $archive] : [$archive, $move]));
        self::outcomes($results, 'committed', 'business_rejection');
        Assert::assertArrayHasKey($moveFirst ? 'customer' : 'customer_id', $results[1]['errors']);
        Assert::assertSame($moveFirst ? $destination->id : $order->customer_id, $order->fresh()->customer_id);
        Assert::assertSame(! $moveFirst, Customer::withTrashed()->findOrFail($destination->id)->trashed());
    }

    private function uploadTwice(string $id, ScenarioFixtures $f): void
    {
        [$order, $original] = $this->revisionRequested($f);
        $disk = Storage::disk(DesignRevision::DISK);
        $oldBytes = $disk->get($original->file_path);
        $action = ['action' => 'upload', 'order' => $order->id, 'actor' => $f->designer->id];
        $before = count($disk->allFiles());
        self::outcomes($this->pair->run($id, 'orders', $action, $action), 'committed', 'business_rejection');
        $revisions = $order->designRevisions()->orderBy('version')->get();
        Assert::assertSame([1, 2], $revisions->pluck('version')->all());
        Assert::assertSame($oldBytes, $disk->get($original->file_path));
        Assert::assertTrue($disk->exists($revisions[1]->file_path));
        Assert::assertCount($before + 1, $disk->allFiles());
        Assert::assertSame(OrderStatus::WaitingApproval, $order->fresh()->status);
    }

    private function reviewTwice(string $id, ScenarioFixtures $f): void
    {
        $order = $f->order(OrderStatus::WaitingApproval);
        $revision = $order->latestDesignRevision()->firstOrFail();
        $action = ['action' => 'review', 'order' => $order->id, 'actor' => $f->admin->id, 'revision' => $revision->id];
        $results = $this->pair->run($id, 'orders', $action + ['decision' => 'approved'], $action + ['decision' => 'revision_needed']);
        self::outcomes($results, 'committed', 'business_rejection');
        Assert::assertArrayHasKey('design_review', $results[1]['errors']);
        Assert::assertSame(DesignApprovalStatus::Approved, $revision->fresh()->approval_status);
        Assert::assertSame($f->admin->id, $revision->fresh()->reviewed_by);
        Assert::assertSame(OrderStatus::WaitingMaterial, $order->fresh()->status);
    }

    private function cancelDesign(string $id, ScenarioFixtures $f, string $type, bool $cancelFirst): void
    {
        $reviewing = $type === 'review';
        $order = $f->order($reviewing ? OrderStatus::WaitingApproval : OrderStatus::InDesign);
        $change = $reviewing
            ? ['action' => 'review', 'actor' => $f->admin->id, 'revision' => $order->latestDesignRevision()->firstOrFail()->id, 'decision' => 'approved']
            : ['action' => 'upload', 'actor' => $f->designer->id];
        $change += ['order' => $order->id];
        $cancel = ['action' => 'order-cancel', 'actor' => $f->admin->id, 'order' => $order->id];
        $results = $this->pair->run($id, 'orders', ...($cancelFirst ? [$cancel, $change] : [$change, $cancel]));
        self::outcomes($results, 'committed', $cancelFirst ? ($reviewing ? 'business_rejection' : 'forbidden') : 'committed');
        Assert::assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        Assert::assertSame($f->admin->id, $order->fresh()->cancelled_by);
        Assert::assertSame($reviewing || ! $cancelFirst ? 1 : 0, $order->designRevisions()->count());
        if ($reviewing) {
            Assert::assertSame($cancelFirst ? DesignApprovalStatus::Pending : DesignApprovalStatus::Approved, $order->latestDesignRevision()->firstOrFail()->approval_status);
        }
    }

    private function editDesign(string $id, ScenarioFixtures $f, bool $editFirst): void
    {
        $order = $f->order(OrderStatus::InDesign);
        $upload = ['action' => 'upload', 'order' => $order->id, 'actor' => $f->designer->id];
        $edit = ['action' => 'order-update', 'order' => $order->id, 'fields' => ['title' => 'Judul spesifikasi baru', 'deadline' => $order->deadline->toDateString()]];
        $results = $this->pair->run($id, 'orders', ...($editFirst ? [$edit, $upload] : [$upload, $edit]));
        self::outcomes($results, 'committed', $editFirst ? 'committed' : 'business_rejection');
        Assert::assertSame($editFirst ? $edit['fields']['title'] : $order->title, $order->fresh()->title);
        Assert::assertSame([1], $order->designRevisions()->pluck('version')->all());
        Assert::assertSame(OrderStatus::WaitingApproval, $order->fresh()->status);
    }

    private function rollbackDesign(string $id, ScenarioFixtures $f): void
    {
        [$order, $original] = $this->revisionRequested($f);
        $disk = Storage::disk(DesignRevision::DISK);
        $oldBytes = $disk->get($original->file_path);
        $files = $disk->allFiles();
        $upload = ['action' => 'upload-rollback', 'order' => $order->id, 'actor' => $f->designer->id];
        $cancel = ['action' => 'order-cancel', 'actor' => $f->admin->id, 'order' => $order->id];
        $results = $this->pair->run($id, 'orders', $upload, $cancel);
        self::outcomes($results, 'infrastructure_failure', 'committed');
        Assert::assertSame([1], array_column($results[0]['transaction_errors'], 'limit'));
        Assert::assertSame([1], $order->designRevisions()->pluck('version')->all());
        Assert::assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        Assert::assertSame($oldBytes, $disk->get($original->file_path));
        Assert::assertSame($files, $disk->allFiles());
    }

    private function revisionRequested(ScenarioFixtures $f): array
    {
        $order = $f->order(OrderStatus::WaitingApproval);
        $revision = $order->latestDesignRevision()->firstOrFail();
        app(DesignManagement::class)->review($order, $revision, $f->admin, DesignApprovalStatus::RevisionNeeded, 'Revisi sintetis');

        return [$order->refresh(), $revision->refresh()];
    }

    private function uploadTimeout(string $id, ScenarioFixtures $f): void
    {
        [$order, $original] = $this->revisionRequested($f);
        $disk = Storage::disk(DesignRevision::DISK);
        $oldBytes = $disk->get($original->file_path);
        $files = $disk->allFiles();
        $material = $f->material();
        $record = ['action' => 'stock-record', 'actor' => $f->inventory->id, 'material' => $material->id, 'fields' => ScenarioFixtures::stockFields('10')];
        $upload = ['action' => 'upload', 'order' => $order->id, 'actor' => $f->designer->id, 'upload_lock_material' => $material->id];
        $results = $this->pair->run($id, 'materials', $record, $upload, 'timeout-no-retry');
        self::outcomes($results, 'committed', 'lock_wait_timeout');
        Assert::assertSame(OrderStatus::InDesign, $order->fresh()->status);
        Assert::assertSame([1], $order->designRevisions()->pluck('version')->all());
        Assert::assertSame($files, $disk->allFiles());

        app(DesignManagement::class)->upload($order, $f->designer, ServiceActions::file('Percobaan ulang eksplisit'), null);
        Assert::assertSame([1, 2], $order->designRevisions()->orderBy('version')->pluck('version')->all());
        Assert::assertSame(OrderStatus::WaitingApproval, $order->fresh()->status);
        Assert::assertCount(count($files) + 1, $disk->allFiles());
        Assert::assertSame($oldBytes, $disk->get($original->file_path));
        Assert::assertSame('10.000', $material->fresh()->current_stock);
        Assert::assertSame(1, $material->stockMovements()->count());
    }

    public static function outcomes(array $results, string $first, string $second): void
    {
        Assert::assertSame([$first, $second], array_column($results, 'outcome'));
    }
}
