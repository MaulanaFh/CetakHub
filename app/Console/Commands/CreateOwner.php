<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class CreateOwner extends Command
{
    protected $signature = 'cetakhub:create-owner';

    protected $description = 'Membuat akun Owner awal melalui terminal interaktif';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Jalankan perintah di terminal interaktif.');

            return self::FAILURE;
        }

        if (User::query()->where('role', Role::Owner->value)->exists()) {
            $this->error('Akun Owner sudah tersedia.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Nama'));
        $email = Str::lower(trim((string) $this->ask('Email')));

        try {
            $password = $this->secret('Kata sandi', false);
            $passwordConfirmation = $this->secret('Ulangi kata sandi', false);
        } catch (RuntimeException) {
            $this->error('Terminal ini tidak dapat menyembunyikan kata sandi.');

            return self::FAILURE;
        }

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        try {
            $created = DB::transaction(function () use ($validator): bool {
                $owners = User::query()->where('role', Role::Owner->value)
                    ->orderBy('id')->lockForUpdate()->pluck('id');

                if ($owners->isNotEmpty()) {
                    return false;
                }

                $user = new User($validator->safe()->only(['name', 'email']));
                $user->setPlainPassword($validator->validated()['password']);
                $user->role = Role::Owner->value;
                $user->is_active = true;
                $user->save();

                return true;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            $this->error('Email sudah digunakan.');

            return self::FAILURE;
        }

        if (! $created) {
            $this->error('Akun Owner sudah tersedia.');

            return self::FAILURE;
        }

        $this->info('Akun Owner awal berhasil dibuat.');

        return self::SUCCESS;
    }
}
