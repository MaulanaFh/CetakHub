<?php

namespace App\Services;

use App\Enums\DesignApprovalStatus;
use App\Enums\OrderStatus;
use App\Enums\ProductionStatus;
use App\Enums\StockMovementType;
use App\Models\Material;
use App\Models\Order;
use App\Models\OrderMaterial;
use App\Models\User;
use App\Support\StockQuantity;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class OrderMaterialManagement
{
    public function __construct(private OrderManagement $orders, private StockLedger $ledger) {}

    public function add(Order $order, User $actor, int $materialId, string $quantity): void
    {
        $this->orders->withLockedOrder($order, function (Order $locked) use ($actor, $materialId, $quantity): void {
            $this->authorizeChange($locked, $actor);
            $material = Material::query()->lockForUpdate()->find($materialId);

            if ($material === null) {
                throw ValidationException::withMessages(['material_id' => 'Pilih bahan yang masih aktif.']);
            }

            if ($locked->orderMaterials()->where('material_id', $materialId)->exists()) {
                throw ValidationException::withMessages(['material_id' => 'Bahan ini sudah ada dalam kebutuhan pesanan.']);
            }

            StockQuantity::validate($quantity, $material);
            $locked->orderMaterials()->create(['material_id' => $materialId, 'quantity' => $quantity]);
        });
    }

    public function update(Order $order, User $actor, OrderMaterial $requirement, string $quantity): void
    {
        $this->orders->withLockedOrder($order, function (Order $locked) use ($actor, $requirement, $quantity): void {
            $this->authorizeChange($locked, $actor);
            $row = $locked->orderMaterials()->findOrFail($requirement->getKey());
            $material = Material::query()->lockForUpdate()->find($row->material_id);

            if ($material === null) {
                throw ValidationException::withMessages(['material_id' => 'Bahan ini sudah diarsipkan. Hapus kebutuhan tersebut dan pilih bahan aktif.']);
            }

            StockQuantity::validate($quantity, $material);
            $row->update(['quantity' => $quantity]);
        });
    }

    public function remove(Order $order, User $actor, OrderMaterial $requirement): void
    {
        $this->orders->withLockedOrder($order, function (Order $locked) use ($actor, $requirement): void {
            $this->authorizeChange($locked, $actor);
            $row = $locked->orderMaterials()->findOrFail($requirement->getKey());
            Material::withTrashed()->lockForUpdate()->findOrFail($row->material_id);
            $row->delete();
        });
    }

    public function confirm(Order $order, User $actor, string $snapshot): bool
    {
        return $this->orders->withLockedOrder($order, function (Order $locked) use ($actor, $snapshot): bool {
            $actor = User::findOrFail($actor->getKey());
            Gate::forUser($actor)->authorize('manage', [OrderMaterial::class, $locked]);
            $rows = $locked->orderMaterials()->orderBy('material_id')->get();
            $designId = $this->approvedDesignId($locked);

            if (in_array($locked->status, [OrderStatus::ReadyProduction, OrderStatus::InProduction, OrderStatus::Completed], true)
                && $locked->productionHistories()->where('status', ProductionStatus::WaitingQueue)->exists()
                && $locked->stockMovements()->exists()) {
                $this->ensureSnapshot($snapshot, $rows, $designId);

                return false;
            }

            $this->orders->ensureTransition($locked, OrderStatus::ReadyProduction);

            if ($rows->isEmpty()) {
                throw ValidationException::withMessages(['requirements' => 'Tambahkan minimal satu kebutuhan bahan sebelum konfirmasi.']);
            }

            $this->ensureSnapshot($snapshot, $rows, $designId);
            $materials = Material::withTrashed()->whereKey($rows->pluck('material_id')->all())
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($rows as $row) {
                $material = $materials->get($row->material_id);
                if ($material === null || $material->trashed()) {
                    throw ValidationException::withMessages(['requirements' => 'Semua kebutuhan harus menggunakan bahan aktif.']);
                }

                $quantity = StockQuantity::validate($row->quantity, $material);
                if (StockQuantity::units($material->current_stock) < $quantity) {
                    throw ValidationException::withMessages(['requirements' => "Stok {$material->name} tidak mencukupi. Pengeluaran bahan dibatalkan."]);
                }
            }

            foreach ($rows as $row) {
                $this->ledger->append(
                    $materials->get($row->material_id), $actor, StockMovementType::Out, StockQuantity::units($row->quantity),
                    'Pengeluaran bahan untuk pesanan '.$locked->order_code, "order:{$locked->id}:{$row->material_id}", $locked,
                );
            }

            $queue = $locked->productionHistories()->create([
                'user_id' => $actor->getKey(),
                'status' => ProductionStatus::WaitingQueue,
            ]);

            if (! $queue->exists) {
                throw new RuntimeException('Riwayat antrean produksi gagal disimpan.');
            }

            if (! $locked->forceFill(['status' => OrderStatus::ReadyProduction])->save()) {
                throw new RuntimeException('Perubahan status pesanan gagal disimpan.');
            }

            return true;
        });
    }

    public static function snapshot(Collection $rows, int $designId): string
    {
        $requirements = $rows->sortBy('material_id')->values()
            ->map(fn (OrderMaterial $row) => [$row->id, $row->material_id, $row->quantity]);

        return hash('sha256', json_encode([$designId, $requirements], JSON_THROW_ON_ERROR));
    }

    private function ensureSnapshot(string $snapshot, Collection $rows, int $designId): void
    {
        if (! hash_equals(self::snapshot($rows, $designId), $snapshot)) {
            throw ValidationException::withMessages(['requirements' => 'Kebutuhan atau desain berubah. Muat ulang halaman sebelum mengonfirmasi pengeluaran.']);
        }
    }

    private function authorizeChange(Order $order, User $actor): void
    {
        Gate::forUser(User::findOrFail($actor->getKey()))->authorize('manage', [OrderMaterial::class, $order]);
        $this->orders->ensureTransition($order, OrderStatus::ReadyProduction);
        $this->approvedDesignId($order);
    }

    private function approvedDesignId(Order $order): int
    {
        $latest = $order->latestDesignRevision()->first();
        if ($latest?->approval_status !== DesignApprovalStatus::Approved) {
            throw ValidationException::withMessages(['requirements' => 'Desain versi terbaru harus disetujui terlebih dahulu.']);
        }

        return $latest->getKey();
    }
}
