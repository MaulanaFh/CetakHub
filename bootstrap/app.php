<?php

use App\Http\Middleware\EnsureActiveUser;
use App\Support\DemoEnvironment;
use Illuminate\Contracts\Session\Middleware\AuthenticatesSessions;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Env;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Output\ConsoleOutput;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
        $middleware->prependToPriorityList(AuthenticatesSessions::class, EnsureActiveUser::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();

$app->beforeBootstrapping(LoadEnvironmentVariables::class, function (Application $app): void {
    if (DemoEnvironment::requested()) {
        try {
            DemoEnvironment::selectStorage($app);
        } catch (RuntimeException $error) {
            // Laravel's exception handler needs configuration, which has not been loaded yet.
            if (PHP_SAPI === 'cli') {
                (new ConsoleOutput)->getErrorOutput()->writeln($error->getMessage());
            } else {
                http_response_code(503);
                echo 'Konfigurasi lingkungan demo belum siap.';
            }

            exit(1);
        }
    }
});

$app->afterBootstrapping(LoadConfiguration::class, function (Application $app): void {
    if (DemoEnvironment::requested() || $app->environment('demo')) {
        $keyGeneration = PHP_SAPI === 'cli' && (new ArgvInput)->getFirstArgument() === 'key:generate';
        DemoEnvironment::validate($app, allowEmptyKey: $keyGeneration);
        $app['config']->set('database.connections', ['mysql' => $app['config']->get('database.connections.mysql')]);
        $app['config']->set('filesystems.links', []);
    }

    if (! $app->environment('testing') && Env::get('APP_ENV') !== 'testing' && ! defined('PHPUNIT_COMPOSER_INSTALL')) {
        return;
    }

    $config = $app['config'];
    $sqlite = $config->get('database.connections.sqlite');

    if (! $app->environment('testing') || $app->configurationIsCached()
        || $config->get('database.default') !== 'sqlite' || ($sqlite['driver'] ?? null) !== 'sqlite'
        || ($sqlite['database'] ?? null) !== ':memory:' || ! empty($sqlite['url'])
        || isset($sqlite['read']) || isset($sqlite['write'])) {
        throw new RuntimeException('Pengujian wajib menggunakan SQLite in-memory tanpa DB_URL atau cache konfigurasi.');
    }

    $config->set('database.connections', ['sqlite' => $sqlite]);
});

return $app;
