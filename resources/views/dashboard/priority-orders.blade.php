<section class="account-card" aria-labelledby="priority-title">
    <div class="section-heading">
        <h2 id="priority-title">Pesanan prioritas</h2>
        <a href="{{ $orderListUrl }}">Lihat daftar</a>
    </div>
    <p class="text-sm text-slate-600">{{ $workLabel }} dengan tenggat sampai {{ $deadlineEnd->format('d/m/Y') }}, termasuk yang terlambat.</p>
    <div class="table-scroll" tabindex="0" role="region" aria-label="Pesanan prioritas">
        <table class="account-table">
            <thead>
                <tr><th scope="col">Pesanan</th><th scope="col">Status</th><th scope="col">Tenggat</th></tr>
            </thead>
            <tbody>
                @forelse ($priorityOrders as $order)
                    <tr>
                        <td>
                            <a href="{{ $order['url'] }}">{{ $order['code'] }}</a>
                            <span class="block break-words">{{ $order['title'] }}</span>
                        </td>
                        <td>{{ $order['status'] }}</td>
                        <td>
                            <time datetime="{{ $order['deadline']->toDateString() }}">{{ $order['deadline']->format('d/m/Y') }}</time>
                            @if ($order['days'] < 0)
                                <span class="block text-sm font-semibold text-red-800">Terlambat {{ abs($order['days']) }} hari</span>
                            @elseif ($order['days'] === 0)
                                <span class="block text-sm font-semibold text-amber-900">Hari ini</span>
                            @else
                                <span class="block text-sm text-slate-700">{{ $order['days'] }} hari lagi</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3"><x-empty-state>Tidak ada pesanan prioritas.</x-empty-state></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
