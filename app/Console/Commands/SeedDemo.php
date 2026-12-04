<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Services\DemoDataset;
use App\Support\DemoEnvironment;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;
use Throwable;

class SeedDemo extends Command
{
    protected $signature = 'cetakhub:seed-demo
        {--check : Periksa target dan status migration tanpa menulis data}
        {--date= : Tanggal acuan demo dalam format YYYY-MM-DD}';

    protected $description = 'Membuat dataset sintetis hanya pada lingkungan demo kosong';

    private const LOCK = 'cetakhub_demo.seed';

    public function handle(DemoDataset $dataset, Migrator $migrator): int
    {
        if (PHP_SAPI !== 'cli') {
            return self::FAILURE;
        }

        try {
            DemoEnvironment::validate($this->laravel);
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        try {
            $connection = DB::connection();
            DemoEnvironment::verifyDatabase($connection);
            $files = array_keys($migrator->getMigrationFiles(database_path('migrations')));
            $applied = $migrator->repositoryExists() ? $migrator->getRepository()->getRan() : [];
            $ready = count(array_intersect($files, $applied));
            $existing = false;
            $this->info('Target cetakhub_demo melalui loopback, storage privat storage/demo/app/designs.');
            $this->line("Migration tersedia {$ready}/".count($files).'.');

            if ($ready === count($files)) {
                $tables = $connection->table('information_schema.tables')
                    ->where('table_schema', DemoEnvironment::DATABASE)
                    ->whereIn('table_name', DemoDataset::TABLES)
                    ->where('engine', 'InnoDB')->count();
                if ($tables !== count(DemoDataset::TABLES)) {
                    $this->error('Delapan tabel bisnis demo harus tersedia dengan InnoDB.');

                    return self::FAILURE;
                }
                $existing = $dataset->hasExistingData();
                $this->line($existing ? 'Data atau desain demo sudah tersedia.' : 'Tabel bisnis dan direktori desain demo kosong.');
            }

            if ($this->option('check')) {
                return self::SUCCESS;
            }

            if ($ready !== count($files) || $existing) {
                $this->error('Generator membutuhkan seluruh migration dan target demo kosong.');

                return self::FAILURE;
            }

            $inputDate = $this->option('date');
            if (Validator::make(['date' => $inputDate], ['date' => ['nullable', 'date_format:Y-m-d']])->fails()) {
                $this->error('Tanggal acuan harus mengikuti format YYYY-MM-DD.');

                return self::FAILURE;
            }
            $reference = $inputDate === null
                ? CarbonImmutable::today('Asia/Jakarta')
                : CarbonImmutable::createFromFormat('!Y-m-d', $inputDate, 'Asia/Jakarta');
            $this->line('Tanggal acuan Asia/Jakarta '.$reference->toDateString().'.');

            if (! $this->input->isInteractive() || ! $this->confirm('Buat lima akun dan dataset sintetis pada target demo ini?')) {
                $this->warn('Pembuatan dataset dibatalkan. Gunakan terminal interaktif.');

                return self::FAILURE;
            }

            $passwords = $this->promptPasswords();
            if ($passwords === null) {
                return self::FAILURE;
            }

            return $this->createUnderLock($connection, $dataset, $passwords, $reference);
        } catch (DomainException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        } catch (Throwable) {
            // Query exceptions can contain connection details or bindings. Do not print or report them.
            $this->error('Pemeriksaan atau pembuatan demo gagal. Periksa target, migration, izin penyimpanan, dan hasil audit sebelum mencoba lagi.');

            return self::FAILURE;
        }
    }

    private function promptPasswords(): ?array
    {
        $passwords = [];
        foreach (Role::cases() as $role) {
            try {
                $password = $this->secret('Kata sandi '.$role->value.'@cetakhub.example', false);
                $confirmation = $this->secret('Ulangi kata sandi '.$role->value, false);
            } catch (RuntimeException) {
                $this->error('Terminal ini tidak dapat menyembunyikan kata sandi.');

                return null;
            }

            $validator = Validator::make(
                ['password' => $password, 'password_confirmation' => $confirmation],
                ['password' => ['required', 'confirmed', Password::defaults()]],
            );
            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $this->error($message);
                }

                return null;
            }

            $passwords[$role->value] = $password;
        }

        return $passwords;
    }

    private function createUnderLock(Connection $connection, DemoDataset $dataset, #[\SensitiveParameter] array $passwords, CarbonImmutable $reference): int
    {
        if ((int) $connection->selectOne('SELECT GET_LOCK(?, 0) AS acquired', [self::LOCK])->acquired !== 1) {
            $this->error('Generator lain sedang memegang lock demo.');

            return self::FAILURE;
        }

        try {
            $summary = $dataset->generate($passwords, $reference);
        } finally {
            try {
                $connection->selectOne('SELECT RELEASE_LOCK(?)', [self::LOCK]);
            } catch (Throwable) {
                $connection->disconnect();
            }
        }

        foreach (['tables', 'order_statuses', 'stock_conditions'] as $key) {
            $this->table([$key, 'Jumlah'], collect($summary[$key])->map(
                fn (int $count, string $label) => [$label, $count],
            )->values()->all());
        }
        $this->info($summary['checks'].' pemeriksaan invariant lulus.');

        return self::SUCCESS;
    }
}
