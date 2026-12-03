<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\ReportPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('view-order-report', [ReportPolicy::class, 'orders']);
        Gate::define('view-stock-report', [ReportPolicy::class, 'stock']);
        Gate::define('view-production-report', [ReportPolicy::class, 'production']);

        Password::defaults(fn () => Password::min(8)->rules([
            function (string $attribute, mixed $value, \Closure $fail): void {
                if (is_string($value) && ! User::hasSupportedPasswordFormat($value)) {
                    $fail('Kata sandi maksimal 72 byte dan tidak boleh mengandung karakter NUL.');
                }
            },
        ]));
    }
}
