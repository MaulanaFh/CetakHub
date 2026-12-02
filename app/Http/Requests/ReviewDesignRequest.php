<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReviewDesignRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'review_notes' => [$this->routeIs('orders.designs.request-revision') ? 'required' : 'nullable', 'string', 'max:5000'],
            ...array_fill_keys(['order_id', 'reviewed_by', 'reviewed_at', 'approval_status', 'status', 'version'], ['missing']),
        ];
    }

    public function messages(): array
    {
        return ['review_notes.required' => 'Catatan koreksi wajib diisi saat meminta revisi.'];
    }
}
