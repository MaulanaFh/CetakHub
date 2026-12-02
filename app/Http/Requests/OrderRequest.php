<?php

namespace App\Http\Requests;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderRequest extends FormRequest
{
    public function rules(): array
    {
        $order = $this->route('order');
        $specifications = [
            'customer_id' => ['required', 'integer', Rule::exists(Customer::class, 'id')->withoutTrashed()],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'size' => ['nullable', 'string', 'max:255'],
            'requested_material' => ['nullable', 'string', 'max:255'],
            'finishing' => ['nullable', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'regex:/\A[0-9]+\z/', 'min:1', 'max:4294967295'],
        ];

        if ($order && ! $order->canEditSpecifications()) {
            $specifications = array_fill_keys(array_keys($specifications), ['missing']);
        }

        return [
            ...$specifications,
            'deadline' => ['required', 'date_format:Y-m-d', ...(! $order ? ['after_or_equal:today'] : [])],
            'notes' => ['nullable', 'string', 'max:5000'],
            ...array_fill_keys(['id', 'order_code', 'user_id', 'created_by', 'status', 'cancelled_by', 'cancelled_at',
                'cancellation_reason', 'created_at', 'updated_at', 'deleted_at'], ['missing']),
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.exists' => 'Pilih pelanggan yang masih aktif.',
            'deadline.after_or_equal' => 'Tenggat harus hari ini atau setelahnya.',
            'quantity.regex' => 'Kuantitas harus berupa bilangan bulat positif.',
        ];
    }
}
