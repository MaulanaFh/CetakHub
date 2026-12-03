<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderMaterialRequest;
use App\Models\Order;
use App\Models\OrderMaterial;
use App\Services\OrderMaterialManagement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderMaterialController extends Controller
{
    public function store(OrderMaterialRequest $request, Order $order, OrderMaterialManagement $materials): RedirectResponse
    {
        $materials->add($order, $request->user(), (int) $request->validated('material_id'), $request->validated('quantity'));

        return to_route('orders.show', $order)->with('success', 'Kebutuhan bahan berhasil ditambahkan.');
    }

    public function update(OrderMaterialRequest $request, Order $order, OrderMaterial $orderMaterial, OrderMaterialManagement $materials): RedirectResponse
    {
        $materials->update($order, $request->user(), $orderMaterial, $request->validated('quantity'));

        return to_route('orders.show', $order)->with('success', 'Jumlah kebutuhan bahan berhasil diperbarui.');
    }

    public function destroy(Request $request, Order $order, OrderMaterial $orderMaterial, OrderMaterialManagement $materials): RedirectResponse
    {
        $materials->remove($order, $request->user(), $orderMaterial);

        return to_route('orders.show', $order)->with('success', 'Kebutuhan bahan berhasil dihapus.');
    }

    public function confirm(Request $request, Order $order, OrderMaterialManagement $materials): RedirectResponse
    {
        $input = $request->validate(
            ['snapshot' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/']],
            ['snapshot.required' => 'Muat ulang halaman untuk mendapatkan daftar kebutuhan terbaru.', 'snapshot.regex' => 'Versi kebutuhan tidak valid. Muat ulang halaman.'],
        );
        $issued = $materials->confirm($order, $request->user(), $input['snapshot']);

        return to_route('orders.show', $order)->with('success', $issued
            ? 'Bahan berhasil dikeluarkan. Pesanan siap produksi.'
            : 'Pengeluaran bahan untuk pesanan ini sudah tercatat.');
    }
}
