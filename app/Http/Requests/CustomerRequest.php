<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CustomerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['bail', 'required', 'string', 'max:20', 'regex:/\A(?=[+ ()0-9-]*[0-9])[+ ()0-9-]+\z/'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Nomor telepon harus memuat minimal satu digit dan hanya boleh berisi angka, tanda tambah, spasi, tanda kurung, atau tanda hubung.',
        ];
    }
}
