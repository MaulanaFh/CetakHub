<?php

namespace App\Http\Requests;

use App\Enums\StockMovementType;
use App\Support\StockQuantity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockTransactionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('quantity')) {
            $this->merge(['quantity' => StockQuantity::requestInput($this->input('quantity'))]);
        }

        if (is_string($this->input('idempotency_key'))) {
            $this->merge(['idempotency_key' => strtolower($this->input('idempotency_key'))]);
        }
    }

    public function rules(): array
    {
        $isReversal = $this->routeIs('stock-movements.reverse');

        return [
            'material_id' => $isReversal ? ['missing'] : ['required', 'integer', 'min:1'],
            'type' => $isReversal ? ['missing'] : ['required', Rule::enum(StockMovementType::class)],
            'quantity' => $isReversal ? ['missing'] : ['bail', 'required', 'string', StockQuantity::DECIMAL_RULE],
            'notes' => ['required', 'string', 'max:5000'],
            'idempotency_key' => ['required', 'uuid'],
            'order_id' => ['missing'],
            'user_id' => ['missing'],
            'reverses_id' => ['missing'],
            'current_stock' => ['missing'],
            'stock_before' => ['missing'],
            'stock_after' => ['missing'],
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.regex' => 'Jumlah harus memiliki maksimal 11 digit sebelum titik dan 3 angka desimal.',
            'idempotency_key.uuid' => 'Token transaksi tidak valid. Muat ulang formulir.',
            '*.missing' => 'Kolom ini diisi oleh sistem dan tidak boleh dikirim.',
        ];
    }

    public function attributes(): array
    {
        return [
            'material_id' => 'bahan', 'type' => 'jenis transaksi', 'quantity' => 'jumlah',
            'notes' => 'alasan', 'idempotency_key' => 'token transaksi',
        ];
    }
}
