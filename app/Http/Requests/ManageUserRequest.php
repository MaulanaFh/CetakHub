<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ManageUserRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }

    public function rules(): array
    {
        $target = $this->route('user');
        $email = Rule::unique(User::class);

        if ($target instanceof User) {
            $email->ignore($target);
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', $email],
            'password' => [$target ? 'nullable' : 'required', 'confirmed', Password::defaults()],
            'role' => [$target ? 'sometimes' : 'required', Rule::enum(Role::class)],
            'is_active' => [$target ? 'sometimes' : 'required', 'boolean'],
        ];
    }
}
