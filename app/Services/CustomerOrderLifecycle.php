<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerOrderLifecycle
{
    public function archive(Customer $customer): void
    {
        DB::transaction(function () use ($customer): void {
            $locked = $this->lockCustomer($customer->getKey());

            if ($locked->trashed()) {
                return;
            }

            if ($locked->activeOrders()->lockForUpdate()->first(['id']) !== null) {
                throw ValidationException::withMessages(['customer' => 'Pelanggan masih memiliki pesanan aktif.']);
            }

            $locked->delete();
        }, 3);
    }

    public function restore(Customer $customer): void
    {
        DB::transaction(function () use ($customer): void {
            $locked = $this->lockCustomer($customer->getKey());

            if ($locked->trashed()) {
                $locked->restore();
            }
        }, 3);
    }

    /** @param array<string, mixed> $attributes Validated order specifications. */
    public function createOrder(int $customerId, User $creator, array $attributes): Order
    {
        abort_unless($creator->is_active && $creator->assignedRole() === Role::Admin, 403);

        if (filter_var($attributes['quantity'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 4294967295],
        ]) === false) {
            throw ValidationException::withMessages(['quantity' => 'Kuantitas harus berupa bilangan bulat positif dalam rentang penyimpanan.']);
        }

        return DB::transaction(function () use ($customerId, $creator, $attributes): Order {
            $customer = $this->lockCustomer($customerId);

            if ($customer->trashed()) {
                throw ValidationException::withMessages(['customer_id' => 'Pilih pelanggan yang masih aktif.']);
            }

            $order = new Order($attributes);
            $order->order_code = 'ORD-'.Str::ulid();
            $order->creator()->associate($creator);
            $customer->orders()->save($order);

            return $order;
        }, 3);
    }

    // All operations that attach a new active order lock the customer before writing the order.
    private function lockCustomer(int $id): Customer
    {
        return Customer::withTrashed()->lockForUpdate()->findOrFail($id);
    }
}
