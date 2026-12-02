@can('manage', \App\Models\Customer::class)
    @if ($customer->trashed())
        <form method="POST" action="{{ route('customers.restore', $customer) }}">
            @csrf
            @method('PATCH')
            <button class="button button-secondary" type="submit">Pulihkan</button>
        </form>
    @else
        <a href="{{ route('customers.edit', $customer) }}">Edit</a>
        @if ($customer->active_orders_exists)
            <span class="text-sm text-slate-700">Pelanggan masih memiliki pesanan aktif.</span>
        @else
            <form method="POST" action="{{ route('customers.archive', $customer) }}"
                onsubmit="return confirm('Arsipkan pelanggan ini?')">
                @csrf
                @method('PATCH')
                <button class="button button-secondary" type="submit">Arsipkan</button>
            </form>
        @endif
    @endif
@endcan
