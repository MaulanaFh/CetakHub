<?php

namespace App\Http\Requests;

use App\Models\Material;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MaterialRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $value = $this->input('minimum_stock');
        if (is_int($value) || (is_float($value) && is_finite($value))) {
            $this->merge(['minimum_stock' => json_encode($value, JSON_THROW_ON_ERROR)]);
        }
    }

    public function rules(): array
    {
        $material = $this->route('material');
        $name = Rule::unique(Material::class);
        if ($material instanceof Material) {
            $name->ignore($material);
        }

        return [
            'name' => ['required', 'string', 'max:255', $name],
            'unit' => ['required', 'string', 'max:255'],
            'minimum_stock' => [
                'bail', 'required', 'string', 'regex:/\A[0-9]{1,11}(?:\.[0-9]{1,3})?\z/',
                function (string $attribute, string $value, Closure $fail): void {
                    $unit = $this->input('unit');
                    if (is_string($unit) && Material::usesWholeUnits($unit) && Material::hasFraction($value)) {
                        $fail('Batas minimum untuk satuan lembar atau buah harus berupa bilangan bulat.');
                    }
                },
            ],
            'current_stock' => ['missing'],
        ];
    }

    public function messages(): array
    {
        return [
            'minimum_stock.regex' => 'Batas minimum harus nonnegatif, dengan maksimal 11 digit sebelum titik dan 3 angka desimal.',
            'current_stock.missing' => 'Saldo stok hanya dapat diubah melalui transaksi persediaan.',
        ];
    }
}
