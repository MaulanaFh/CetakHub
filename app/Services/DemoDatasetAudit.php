<?php

namespace App\Services;

use App\Enums\DesignApprovalStatus;
use App\Enums\OrderStatus;
use App\Enums\ProductionStatus;
use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\Customer;
use App\Models\DesignRevision;
use App\Models\Material;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\StockQuantity;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class DemoDatasetAudit
{
    public function __construct(private DashboardMetrics $dashboard, private OperationalReports $reports) {}

    public function inspect(User $owner, CarbonImmutable $reference): array
    {
        $checks = array_fill_keys([
            'owner_aktif', 'email_unik', 'kode_pesanan_unik', 'pelanggan_arsip',
            'stok_nonnegatif', 'saldo_akhir_jurnal', 'rantai_saldo', 'koreksi_sah', 'koreksi_tunggal',
            'versi_desain', 'file_desain', 'persetujuan_desain', 'pengeluaran_sesuai_kebutuhan',
            'pengeluaran_tunggal', 'urutan_produksi', 'status_produksi', 'aturan_arsip',
            'role_pelaku', 'kronologi', 'agregat_operasional',
        ], true);
        $check = static function (string $name, bool $valid) use (&$checks): void {
            $checks[$name] = $checks[$name] && $valid;
        };

        $users = User::all()->keyBy('id');
        $movements = StockMovement::query()->orderBy('id')->get();
        $movementsByMaterial = $movements->groupBy('material_id');
        $movementsByOrder = $movements->whereNotNull('order_id')->groupBy('order_id');
        $originals = $movements->keyBy('id');
        $materials = Material::withTrashed()->withStockCondition()->withExists('activeOrderMaterials')->get();
        $orders = Order::withTrashed()->with(['customer', 'orderMaterials', 'designRevisions' => fn ($query) => $query->orderBy('version'),
            'productionHistories' => fn ($query) => $query->orderBy('id')])->get();
        $disk = Storage::disk(DesignRevision::DISK);
        $actorRole = fn (?int $id): ?Role => $users->get($id)?->assignedRole();

        $check('owner_aktif', $owner->is_active && $owner->assignedRole() === Role::Owner);
        $check('email_unik', $users->pluck('email')->map(fn (string $email) => strtolower($email))->unique()->count() === $users->count());
        $check('kode_pesanan_unik', $orders->pluck('order_code')->unique()->count() === $orders->count());
        $check('pelanggan_arsip', ! Customer::onlyTrashed()->whereHas('activeOrders')->exists());
        $check('koreksi_tunggal', $movements->whereNotNull('reverses_id')->pluck('reverses_id')->duplicates()->isEmpty());

        foreach ($materials as $material) {
            $balance = 0;
            $previous = $material->created_at;
            foreach ($movementsByMaterial->get($material->id, collect()) as $movement) {
                $quantity = StockQuantity::units($movement->quantity);
                $before = StockQuantity::units($movement->stock_before);
                $after = StockQuantity::units($movement->stock_after);
                $check('stok_nonnegatif', $before >= 0 && $after >= 0);
                $check('rantai_saldo', $before === $balance && $quantity > 0
                    && $after === $before + ($movement->type === StockMovementType::In ? $quantity : -$quantity));
                $balance = $after;
                $check('role_pelaku', $actorRole($movement->user_id) === Role::Inventory);
                $check('kronologi', $movement->created_at->gte($previous));
                $previous = $movement->created_at;

                if ($movement->reverses_id !== null) {
                    $origin = $originals->get($movement->reverses_id);
                    $check('koreksi_sah', $origin !== null && $origin->material_id === $movement->material_id
                        && $origin->order_id === null && $movement->order_id === null && $origin->reverses_id === null
                        && $origin->type !== $movement->type && $origin->quantity === $movement->quantity
                        && $origin->id < $movement->id && $movement->created_at->gte($origin->created_at));
                }
            }
            $check('saldo_akhir_jurnal', StockQuantity::units($material->current_stock) === $balance);
            $check('stok_nonnegatif', StockQuantity::units($material->current_stock) >= 0);
            $check('aturan_arsip', ! $material->trashed() || ($balance === 0 && ! $material->active_order_materials_exists));
        }

        foreach ($orders as $order) {
            $check('role_pelaku', $actorRole($order->user_id) === Role::Admin
                && ($order->cancelled_by === null || $actorRole($order->cancelled_by) === Role::Admin));
            $check('aturan_arsip', ! $order->trashed() || $order->status->isTerminal());
            $check('kronologi', $order->updated_at->gte($order->created_at)
                && ($order->deleted_at === null || $order->deleted_at->gte($order->created_at))
                && ($order->cancelled_at === null || $order->cancelled_at->gte($order->created_at)));

            $previous = $order->created_at;
            foreach ($order->designRevisions as $index => $design) {
                $check('versi_desain', $design->version === $index + 1);
                $check('file_desain', $disk->exists($design->file_path) && str_starts_with($disk->get($design->file_path), '%PDF-'));
                $check('role_pelaku', $actorRole($design->user_id) === Role::Designer
                    && ($design->reviewed_by === null || $actorRole($design->reviewed_by) === Role::Admin));
                $check('kronologi', $design->created_at->gte($previous)
                    && ($design->reviewed_at === null || $design->reviewed_at->gte($design->created_at)));
                $previous = $design->reviewed_at ?? $design->created_at;
            }

            $latestDesign = $order->designRevisions->last();
            $inWorkflow = in_array($order->status, [OrderStatus::ReadyProduction, OrderStatus::InProduction, OrderStatus::Completed], true);
            if ($inWorkflow || $order->status === OrderStatus::WaitingMaterial) {
                $check('persetujuan_desain', $latestDesign?->approval_status === DesignApprovalStatus::Approved && $latestDesign->reviewed_at !== null);
            } elseif ($order->status === OrderStatus::WaitingApproval) {
                $check('persetujuan_desain', $latestDesign?->approval_status === DesignApprovalStatus::Pending);
            } elseif ($order->status === OrderStatus::InDesign && $latestDesign !== null) {
                $check('persetujuan_desain', $latestDesign->approval_status === DesignApprovalStatus::RevisionNeeded);
            }

            $issues = $movementsByOrder->get($order->id, collect());
            $history = $order->productionHistories;
            $current = $history->last();
            $check('pengeluaran_tunggal', $issues->pluck('material_id')->duplicates()->isEmpty());
            if ($inWorkflow) {
                $needs = $order->orderMaterials->pluck('quantity', 'material_id')->sortKeys()->all();
                $issueQuantities = $issues->pluck('quantity', 'material_id')->sortKeys()->all();
                $check('pengeluaran_sesuai_kebutuhan', $needs !== [] && $needs === $issueQuantities
                    && $issues->every(fn (StockMovement $entry) => $entry->type === StockMovementType::Out && $entry->reverses_id === null));
            } else {
                $check('pengeluaran_sesuai_kebutuhan', $issues->isEmpty());
            }
            $check('urutan_produksi', $history->pluck('status')->all() === ($current?->status->history() ?? []));
            $check('status_produksi', $inWorkflow ? $current?->status->orderStatus() === $order->status : $current === null);
            foreach ($issues as $issue) {
                $check('kronologi', $issue->created_at->gte($previous) && $history->first()?->created_at->gte($issue->created_at));
            }
            foreach ($history as $entry) {
                $check('role_pelaku', $actorRole($entry->user_id) === ($entry->status === ProductionStatus::WaitingQueue ? Role::Inventory : Role::Production));
                $check('kronologi', $entry->created_at->gte($previous));
                $previous = $entry->created_at;
            }
        }

        $active = $orders->reject(fn (Order $order) => $order->status->isTerminal())->count();
        $completed = $orders->where('status', OrderStatus::Completed)->count();
        $filters = ['from' => $reference->subDays(29)->toDateString(), 'to' => $reference->toDateString()];
        $metrics = $this->dashboard->for($owner);
        $orderReport = $this->reports->orders($owner, $filters);
        $stockReport = $this->reports->stock($owner, $filters);
        $productionReport = $this->reports->production($owner, $filters);
        $check('agregat_operasional', $metrics['cards']['active']['total'] === $active
            && $metrics['cards']['completed']['total'] === $completed
            && $orderReport['total'] === $orders->count() && $orderReport['active'] === $active
            && array_sum($stockReport['counts']) === $movements->count()
            && $productionReport['activities'] === $orders->sum(fn (Order $order) => $order->productionHistories->count())
            && $productionReport['uniqueOrders'] === $orders->filter(fn (Order $order) => $order->productionHistories->isNotEmpty())->count());

        return [
            'tables' => collect(DemoDataset::TABLES)->mapWithKeys(fn (string $table) => [$table => DB::table($table)->count()])->all(),
            'order_statuses' => $orders->countBy(fn (Order $order) => $order->status->value)->all(),
            'stock_conditions' => $materials->countBy(fn (Material $material) => $material->stock_condition->value)->all(),
            'checks' => count($checks),
            'violations' => array_keys(array_filter($checks, fn (bool $valid) => ! $valid)),
        ];
    }
}
