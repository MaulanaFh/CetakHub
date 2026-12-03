<?php

namespace App\Http\Requests;

use App\Support\StockQuantity;
use Illuminate\Foundation\Http\FormRequest;

class OrderMaterialRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('quantity')) {
            $this->merge(['quantity' => StockQuantity::requestInput($this->input('quantity'))]);
        }
    }

    public function rules(): array
    {
        return [
            'material_id' => $this->isMethod('POST') ? ['required', 'integer', 'min:1'] : ['missing'],
            'quantity' => ['bail', 'required', 'string', StockQuantity::DECIMAL_RULE],
            'order_id' => ['missing'],
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.regex' => 'Jumlah harus memiliki maksimal 11 digit sebelum titik dan 3 angka desimal.',
            '*.missing' => 'Kolom ini tidak dapat diubah melalui formulir ini.',
        ];
    }

    public function attributes(): array
    {
        return ['material_id' => 'bahan', 'quantity' => 'jumlah'];
    }
}
