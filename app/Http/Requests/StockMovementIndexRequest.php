<?php

namespace App\Http\Requests;

use App\Enums\StockMovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockMovementIndexRequest extends FormRequest
{
    protected $redirectRoute = 'stock-movements.index';

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:255'],
            'material_id' => ['nullable', 'integer', 'min:1'],
            'type' => ['nullable', Rule::enum(StockMovementType::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...($this->filled('from') ? ['after_or_equal:from'] : [])],
            'order_code' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'q' => 'pencarian', 'material_id' => 'bahan', 'type' => 'jenis transaksi',
            'from' => 'tanggal awal', 'to' => 'tanggal akhir', 'order_code' => 'kode pesanan',
        ];
    }
}
