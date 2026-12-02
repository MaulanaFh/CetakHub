<?php

namespace App\Http\Requests;

use App\Enums\StockCondition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MaterialIndexRequest extends FormRequest
{
    protected $redirectRoute = 'materials.index';

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['active', 'archived'])],
            'stock' => ['nullable', Rule::enum(StockCondition::class)],
        ];
    }
}
