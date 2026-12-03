<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductionTransitionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'history_id' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'order_id' => ['missing'],
            'user_id' => ['missing'],
            'status' => ['missing'],
            'stage' => ['missing'],
            'created_at' => ['missing'],
        ];
    }

    public function attributes(): array
    {
        return ['history_id' => 'versi tahap produksi', 'notes' => 'catatan'];
    }
}
