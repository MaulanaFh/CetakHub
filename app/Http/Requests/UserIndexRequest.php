<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserIndexRequest extends FormRequest
{
    protected $redirectRoute = 'users.index';

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', Rule::enum(Role::class)->only($this->user()->assignedRole()->manageableRoles())],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
