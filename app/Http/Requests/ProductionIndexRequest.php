<?php

namespace App\Http\Requests;

use App\Enums\ProductionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductionIndexRequest extends FormRequest
{
    protected $redirectRoute = 'production.index';

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:255'],
            'stage' => ['nullable', Rule::enum(ProductionStatus::class)],
            'deadline_from' => ['nullable', 'date_format:Y-m-d'],
            'deadline_to' => ['nullable', 'date_format:Y-m-d', ...($this->filled('deadline_from') ? ['after_or_equal:deadline_from'] : [])],
            'sort' => ['nullable', Rule::in(['deadline_asc', 'deadline_desc'])],
        ];
    }

    public function attributes(): array
    {
        return ['q' => 'pencarian', 'stage' => 'tahap', 'deadline_from' => 'tenggat dari', 'deadline_to' => 'tenggat sampai', 'sort' => 'urutan'];
    }
}
