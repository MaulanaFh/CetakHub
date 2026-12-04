<?php

namespace Tests\Feature;

use App\Enums\DesignApprovalStatus;
use App\Enums\Role;
use App\Models\Customer;
use App\Models\DesignRevision;
use App\Models\Material;
use App\Models\Order;
use App\Models\ProductionHistory;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\DemoDataset;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use finfo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class DemoDatasetTest extends TestCase
{
    use RefreshDatabase;

    private const REFERENCE = '2026-12-04 09:00:00';

    private const SYNTHETIC_PASSWORD = 'synthetic-demo-fixture-password';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(DesignRevision::DISK);
        $this->travelTo(CarbonImmutable::parse(self::REFERENCE, 'Asia/Jakarta'));
    }

    public function test_demo_generates_real_workflows_with_dated_stock_and_private_designs(): void
    {
        $summary = $this->generate();

        $this->assertSame(20, $summary['checks']);
        $this->assertSame([], $summary['violations']);
        $this->assertSame([
            'users' => 5, 'customers' => 15, 'orders' => 30, 'design_revisions' => 23,
            'materials' => 14, 'order_materials' => 34, 'stock_movements' => 41, 'production_histories' => 37,
        ], $summary['tables']);
        $this->assertSame([
            'pending' => 4, 'in_design' => 4, 'waiting_approval' => 3, 'waiting_material' => 4,
            'ready_production' => 3, 'in_production' => 4, 'completed' => 6, 'cancelled' => 2,
        ], $summary['order_statuses']);
        $this->assertEquals(['safe' => 9, 'low' => 3, 'empty' => 2], $summary['stock_conditions']);
        $this->assertSame(self::REFERENCE, now()->toDateTimeString());
        $this->assertSame('sqlite', DB::getDefaultConnection());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());

        foreach (Role::cases() as $role) {
            $actor = User::where('email', $role->value.'@cetakhub.example')->sole();
            $this->assertSame($role, $actor->assignedRole());
            $this->assertTrue($actor->is_active);
            $this->assertNotSame(self::SYNTHETIC_PASSWORD, $actor->password);
            $this->assertTrue(Hash::check(self::SYNTHETIC_PASSWORD, $actor->password));
            $this->actingAs($actor)->get(route('dashboard'))->assertOk();
            $this->post(route('logout'))->assertRedirectToRoute('login');
            Auth::forgetGuards();
        }

        $disk = Storage::disk(DesignRevision::DISK);
        $mime = new finfo(FILEINFO_MIME_TYPE);
        foreach (DesignRevision::all() as $design) {
            $pdf = $disk->get($design->file_path);
            $this->assertSame('application/pdf', $mime->buffer($pdf));
            $this->assertMatchesRegularExpression('/startxref\n\d+\n%%EOF\n$/', $pdf);
            preg_match('/startxref\n(\d+)\n%%EOF/', $pdf, $xref);
            $this->assertSame('xref', substr($pdf, (int) $xref[1], 4));
        }
        $this->assertCount($summary['tables']['design_revisions'], $disk->allFiles());
        $this->assertSame(3, Order::onlyTrashed()->count());
        $this->assertSame(2, Customer::onlyTrashed()->count());
        $this->assertFalse(Customer::onlyTrashed()->whereHas('activeOrders')->exists());
        $this->assertSame(1, DesignRevision::where('approval_status', DesignApprovalStatus::RevisionNeeded)
            ->whereHas('order', fn ($order) => $order->where('status', 'in_design'))->count());
        $this->assertSame('0.000', Material::where('name', 'Tinta Yellow')->sole()->current_stock);
        $this->assertSame(1, StockMovement::whereNotNull('reverses_id')->count());

        $owner = User::where('role', Role::Owner->value)->sole();
        $this->actingAs($owner)->get(route('reports.orders'))->assertOk()->assertViewHas('total', 30);
        $this->get(route('reports.stock'))->assertOk()->assertViewHas('counts');
        $this->get(route('reports.production'))->assertOk()->assertViewHas('activities', $summary['tables']['production_histories']);
    }

    public function test_rerun_and_preexisting_storage_refuse_to_overwrite_data(): void
    {
        $disk = Storage::disk(DesignRevision::DISK);
        $disk->put('file-existing.pdf', 'fixture yang harus dipertahankan');
        try {
            $this->generate();
            $this->fail('Target dengan berkas harus ditolak.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('kosong', $error->getMessage());
        }
        $this->assertDatabaseEmpty('users');
        $this->assertSame('fixture yang harus dipertahankan', $disk->get('file-existing.pdf'));
        $disk->delete('file-existing.pdf');

        $this->generate();
        $files = $disk->allFiles();
        try {
            $this->generate();
            $this->fail('Generator ulang harus ditolak.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('kosong', $error->getMessage());
        }
        $this->assertDatabaseCount('orders', 30);
        $this->assertDatabaseCount('users', 5);
        $this->assertSame($files, $disk->allFiles());
    }

    public function test_db_failure_rolls_back_all_business_rows_and_restores_the_private_disk(): void
    {
        $disk = Storage::disk(DesignRevision::DISK);
        ProductionHistory::created(static fn () => throw new RuntimeException('Kegagalan produksi sintetis.'));
        try {
            $this->generate();
            $this->fail('Kegagalan setelah stok dan desain harus dipicu.');
        } catch (RuntimeException $error) {
            $this->assertSame('Kegagalan produksi sintetis.', $error->getMessage());
        }

        foreach (DemoDataset::TABLES as $table) {
            $this->assertDatabaseEmpty($table);
        }
        $this->assertSame($disk, Storage::disk(DesignRevision::DISK));
        $this->assertSame([], $disk->allFiles());
        $this->assertSame(self::REFERENCE, now()->toDateTimeString());
    }

    public function test_publication_failure_compensates_previously_published_files(): void
    {
        $disk = Storage::disk(DesignRevision::DISK);
        $target = Mockery::mock($disk);
        $target->shouldReceive('put')->twice()->andReturnUsing(static function (string $path, string $contents) use ($disk): bool {
            return $disk->allFiles() === [] && $disk->put($path, $contents, 'private');
        });
        Storage::set(DesignRevision::DISK, $target);

        try {
            $this->generate();
            $this->fail('Publikasi file kedua harus gagal.');
        } catch (RuntimeException $error) {
            $this->assertSame('Publikasi file privat demo gagal.', $error->getMessage());
        }

        $this->assertSame([], $disk->allFiles());
        foreach (DemoDataset::TABLES as $table) {
            $this->assertDatabaseEmpty($table);
        }
    }

    public function test_default_seeder_does_not_create_demo_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (DemoDataset::TABLES as $table) {
            $this->assertDatabaseEmpty($table);
        }
        $this->assertSame([], Storage::disk(DesignRevision::DISK)->allFiles());
    }

    private function generate(): array
    {
        return app(DemoDataset::class)->generate(
            array_fill_keys(array_column(Role::cases(), 'value'), self::SYNTHETIC_PASSWORD),
            CarbonImmutable::parse(self::REFERENCE, 'Asia/Jakarta'),
        );
    }
}
