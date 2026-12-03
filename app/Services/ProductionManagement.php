<?php

namespace App\Services;

use App\Enums\ProductionStatus;
use App\Models\Order;
use App\Models\ProductionHistory;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ProductionManagement
{
    public function __construct(private OrderManagement $orders) {}

    public function advance(Order $order, User $actor, ProductionStatus $target, int $historyId, ?string $notes): void
    {
        $this->orders->withLockedOrder($order, function (Order $locked) use ($actor, $target, $historyId, $notes): void {
            Gate::forUser(User::findOrFail($actor->getKey()))->authorize('advance', [ProductionHistory::class, $locked]);

            if ($locked->trashed() || $locked->status->isTerminal()) {
                throw ValidationException::withMessages(['production' => 'Pesanan terminal atau arsip tidak dapat diproses.']);
            }

            if (! $locked->approvedDesign()->exists()) {
                throw ValidationException::withMessages(['production' => 'Desain versi terbaru harus disetujui sebelum produksi.']);
            }

            if (! Order::query()->whereKey($locked->getKey())->withConfirmedMaterialIssue()->exists()) {
                throw ValidationException::withMessages(['production' => 'Bukti pengeluaran bahan pesanan belum lengkap atau tidak sesuai.']);
            }

            $current = $locked->latestProductionHistory()->first();
            $currentStage = $current === null ? null : ProductionStatus::tryFrom($current->getRawOriginal('status'));
            if ($currentStage === null || ! Order::query()->whereKey($locked->getKey())->atProductionStage($currentStage)->exists()) {
                throw ValidationException::withMessages(['production' => 'Tahap dan riwayat produksi pesanan tidak konsisten.']);
            }

            if ($current->getKey() !== $historyId) {
                throw ValidationException::withMessages(['production' => 'Tahap produksi telah berubah. Muat ulang halaman sebelum melanjutkan.']);
            }

            if ($currentStage->next() !== $target) {
                throw ValidationException::withMessages(['production' => 'Produksi hanya dapat maju satu tahap sesuai urutan.']);
            }

            $nextOrderStatus = $target->orderStatus();
            if ($locked->status !== $nextOrderStatus) {
                $this->orders->ensureTransition($locked, $nextOrderStatus);
            }

            $entry = $locked->productionHistories()->create([
                'user_id' => $actor->getKey(),
                'status' => $target,
                'notes' => $notes,
            ]);

            if (! $entry->exists) {
                throw new RuntimeException('Riwayat produksi gagal disimpan.');
            }

            if ($locked->status !== $nextOrderStatus && ! $locked->forceFill(['status' => $nextOrderStatus])->save()) {
                throw new RuntimeException('Perubahan status pesanan gagal disimpan.');
            }
        });
    }
}
