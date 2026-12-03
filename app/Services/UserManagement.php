<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\User;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class UserManagement
{
    public function create(User $actor, array $attributes): User
    {
        return $this->transaction(function () use ($actor, $attributes): User {
            $this->lockActiveOwners();
            $actor = User::query()->lockForUpdate()->findOrFail($actor->getKey());
            $role = Role::from($attributes['role']);
            Gate::forUser($actor)->authorize('assignRole', [User::class, $role]);

            $user = new User(Arr::only($attributes, ['name', 'email']));
            $user->setPlainPassword($attributes['password']);
            $user->role = $role->value;
            $user->is_active = (bool) $attributes['is_active'];
            $user->save();

            return $user;
        });
    }

    public function update(User $actor, User $target, array $attributes): User
    {
        return $this->transaction(function () use ($actor, $target, $attributes): User {
            $activeOwners = $this->lockActiveOwners();
            $accounts = User::query()->whereKey([$actor->getKey(), $target->getKey()])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $actor = $accounts->get($actor->getKey()) ?? abort(403);
            $user = $accounts->get($target->getKey()) ?? abort(404);
            Gate::forUser($actor)->authorize('update', $user);

            $role = $user->role;
            if (array_key_exists('role', $attributes)) {
                $nextRole = Role::from($attributes['role']);
                Gate::forUser($actor)->authorize('assignRole', [User::class, $nextRole]);
                $role = $nextRole->value;
            }

            $active = (bool) ($attributes['is_active'] ?? $user->is_active);

            if ($activeOwners->count() === 1 && $activeOwners->containsStrict($user->getKey())
                && (! $active || $role !== Role::Owner->value)) {
                $field = $role === Role::Owner->value ? 'is_active' : 'role';

                throw ValidationException::withMessages([$field => 'Owner aktif terakhir harus dipertahankan.']);
            }

            if ($actor->is($user) && ($role !== $user->role || ! $active)) {
                $field = $role !== $user->role ? 'role' : 'is_active';

                throw ValidationException::withMessages([$field => 'Anda tidak dapat mengubah role atau menonaktifkan akun sendiri.']);
            }

            if ($actor->is($user) && isset($attributes['password'])) {
                throw ValidationException::withMessages(['password' => 'Gunakan halaman Ganti kata sandi untuk akun sendiri.']);
            }

            $user->fill(Arr::only($attributes, ['name', 'email']));
            $user->role = $role;
            if ($user->is_active && ! $active) {
                $user->session_version++;
            }
            $user->is_active = $active;

            if (isset($attributes['password'])) {
                $user->setPlainPassword($attributes['password']);
            }

            if (! $user->save()) {
                throw new RuntimeException('Perubahan akun gagal disimpan.');
            }

            return $user;
        });
    }

    private function lockActiveOwners(): Collection
    {
        // Read the current active set under the same locks in every account mutation.
        return User::query()->where('role', Role::Owner->value)->where('is_active', true)
            ->orderBy('id')->lockForUpdate()->pluck('id');
    }

    private function transaction(Closure $callback): User
    {
        try {
            return DB::transaction($callback, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Email sudah digunakan.']);
        }
    }
}
