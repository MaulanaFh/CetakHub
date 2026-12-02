<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderManagement
{
    public function update(Order $order, array $attributes): void
    {
        DB::transaction(function () use ($order, $attributes): void {
            $customers = collect();
            $requestedCustomer = isset($attributes['customer_id']) ? (int) $attributes['customer_id'] : null;

            if ($requestedCustomer !== null) {
                // Customer rows are always locked before order rows, as in customer archival.
                $customers = Customer::withTrashed()->whereKey([$order->customer_id, $requestedCustomer])
                    ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            }

            $locked = Order::withTrashed()->lockForUpdate()->findOrFail($order->getKey());
            $this->ensureMutable($locked);

            if (Arr::only($attributes, Order::SPECIFICATION_FIELDS) !== [] && ! $locked->canEditSpecifications(lockHistory: true)) {
                throw ValidationException::withMessages(['order' => 'Spesifikasi hanya dapat diubah sebelum unggahan desain pertama.']);
            }

            if ($requestedCustomer !== null) {
                if ($locked->customer_id !== $order->customer_id) {
                    throw ValidationException::withMessages(['order' => 'Pelanggan pesanan berubah. Muat ulang halaman dan coba lagi.']);
                }

                $customer = $customers->get($requestedCustomer);
                if ($customer === null || $customer->trashed()) {
                    throw ValidationException::withMessages(['customer_id' => 'Pilih pelanggan yang masih aktif.']);
                }

                $locked->customer()->associate($customer);
            }

            if ($attributes['deadline'] !== $locked->deadline->toDateString() && $attributes['deadline'] < today()->toDateString()) {
                throw ValidationException::withMessages(['deadline' => 'Tenggat baru harus hari ini atau setelahnya.']);
            }

            $locked->fill(Arr::except($attributes, 'customer_id'))->save();
        }, 3);
    }

    public function startDesign(Order $order): void
    {
        $this->withLockedOrder($order, function (Order $locked): void {
            $this->ensureTransition($locked, OrderStatus::InDesign);
            // Starting work and requesting a revision are distinct actions.
            if ($locked->status !== OrderStatus::Pending) {
                throw ValidationException::withMessages(['order' => 'Desain hanya dapat dimulai dari pesanan baru.']);
            }

            $locked->forceFill(['status' => OrderStatus::InDesign])->save();
        });
    }

    public function cancel(Order $order, User $actor, string $reason): void
    {
        $this->withLockedOrder($order, function (Order $locked) use ($actor, $reason): void {
            $this->ensureTransition($locked, OrderStatus::Cancelled);
            $locked->forceFill([
                'status' => OrderStatus::Cancelled,
                'cancelled_by' => $actor->getKey(),
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ])->save();
        });
    }

    public function archive(Order $order): void
    {
        $this->withLockedOrder($order, function (Order $locked): void {
            $this->ensureTerminal($locked);

            if (! $locked->trashed()) {
                $locked->delete();
            }
        });
    }

    public function restore(Order $order): void
    {
        $this->withLockedOrder($order, function (Order $locked): void {
            $this->ensureTerminal($locked);

            if ($locked->trashed()) {
                $locked->restore();
            }
        });
    }

    private function ensureMutable(Order $order): void
    {
        if ($order->trashed() || $order->status->isTerminal()) {
            throw ValidationException::withMessages(['order' => 'Pesanan terminal atau arsip tidak dapat diubah.']);
        }
    }

    public function ensureTransition(Order $order, OrderStatus $target): void
    {
        $this->ensureMutable($order);

        if (! $order->status->canTransitionTo($target)) {
            throw ValidationException::withMessages(['order' => 'Status pesanan saat ini tidak mengizinkan tindakan ini.']);
        }
    }

    private function ensureTerminal(Order $order): void
    {
        if (! $order->status->isTerminal()) {
            throw ValidationException::withMessages(['order' => 'Hanya pesanan selesai atau dibatalkan yang dapat diarsipkan atau dipulihkan.']);
        }
    }

    public function withLockedOrder(Order $order, Closure $callback, int $attempts = 3): mixed
    {
        return DB::transaction(fn () => $callback(Order::withTrashed()->lockForUpdate()->findOrFail($order->getKey())), $attempts);
    }
}
