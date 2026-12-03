<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Material;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\StockQuantity;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class StockLedger
{
    public function record(User $actor, int $materialId, array $input): bool
    {
        return $this->recordManually(
            $actor, $materialId, StockMovementType::from($input['type']), $input['quantity'],
            $input['notes'], $input['idempotency_key'],
        );
    }

    public function reverse(User $actor, StockMovement $movement, array $input): bool
    {
        if (! $movement->canBeReversed()) {
            throw ValidationException::withMessages(['movement' => 'Hanya transaksi stok manual asli yang dapat dikoreksi.']);
        }

        return $this->recordManually(
            $actor, $movement->material_id, $movement->type->reverse(), $movement->quantity,
            $input['notes'], $input['idempotency_key'], $movement,
        );
    }

    private function recordManually(User $actor, int $materialId, StockMovementType $type, string $quantity, string $notes, string $key, ?StockMovement $original = null): bool
    {
        try {
            return DB::transaction(function () use ($actor, $materialId, $type, $quantity, $notes, $key, $original): bool {
                $material = Material::withTrashed()->lockForUpdate()->find($materialId);
                Gate::forUser(User::findOrFail($actor->getKey()))->authorize('manage', StockMovement::class);
                $existing = StockMovement::where('idempotency_key', $key)->first();
                $canonicalQuantity = StockQuantity::decimal(StockQuantity::units($quantity));

                if ($existing !== null) {
                    if ($existing->material_id === $materialId && $existing->user_id === $actor->getKey()
                        && $existing->order_id === null && $existing->reverses_id === $original?->getKey()
                        && $existing->type === $type && $existing->quantity === $canonicalQuantity && $existing->notes === $notes) {
                        return false;
                    }

                    throw $this->duplicateRequest();
                }

                if ($material === null || $material->trashed()) {
                    throw ValidationException::withMessages(['material_id' => 'Pilih bahan yang masih aktif.']);
                }

                if ($original?->reversal()->exists()) {
                    throw ValidationException::withMessages(['movement' => 'Pergerakan stok ini sudah dikoreksi.']);
                }

                $units = StockQuantity::validate($quantity, $material);
                $this->append($material, $actor, $type, $units, $notes, $key, original: $original);

                return true;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw $this->duplicateRequest();
        }
    }

    /**
     * The caller holds the material row lock inside the transaction that owns the movement.
     */
    public function append(Material $material, User $actor, StockMovementType $type, int $quantity, string $notes, string $key, ?Order $order = null, ?StockMovement $original = null): void
    {
        $before = StockQuantity::units($material->current_stock);
        $after = $before + ($type === StockMovementType::In ? $quantity : -$quantity);

        if ($after < 0) {
            throw ValidationException::withMessages(['quantity' => 'Saldo stok tidak mencukupi untuk transaksi ini.']);
        }

        if ($after > StockQuantity::MAX) {
            throw ValidationException::withMessages(['quantity' => 'Saldo setelah transaksi melebihi kapasitas stok.']);
        }

        if (! $material->forceFill(['current_stock' => StockQuantity::decimal($after)])->save()) {
            throw new RuntimeException('Saldo bahan gagal disimpan.');
        }

        $movement = $material->stockMovements()->forceCreate([
            'user_id' => $actor->getKey(),
            'order_id' => $order?->getKey(),
            'reverses_id' => $original?->getKey(),
            'type' => $type,
            'quantity' => StockQuantity::decimal($quantity),
            'stock_before' => StockQuantity::decimal($before),
            'stock_after' => StockQuantity::decimal($after),
            'notes' => $notes,
            'idempotency_key' => $key,
        ]);

        if (! $movement->exists) {
            throw new RuntimeException('Pergerakan stok gagal disimpan.');
        }
    }

    private function duplicateRequest(): ValidationException
    {
        return ValidationException::withMessages(['idempotency_key' => 'Token transaksi sudah dipakai. Muat ulang formulir untuk transaksi baru.']);
    }
}
