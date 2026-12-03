<?php

namespace Tests\Feature;

use App\Enums\DesignApprovalStatus;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Customer;
use App\Models\DesignRevision;
use App\Models\Order;
use App\Models\User;
use App\Services\CustomerOrderLifecycle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Ramsey\Uuid\Uuid;
use RuntimeException;
use Tests\TestCase;

class DesignManagementTest extends TestCase
{
    use RefreshDatabase;

    private const PDF = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n";

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAACklEQVR4nGMAAQAABQABDQottAAAAABJRU5ErkJggg==';

    /** @var list<string> */
    private array $temporaryFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(DesignRevision::DISK);
        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $path) {
            unlink($path);
        }

        parent::tearDown();
    }

    public function test_designer_uploads_first_revision_to_private_disk_and_order_waits_for_approval(): void
    {
        $order = $this->order();
        $designer = $this->actor(Role::Designer);
        $name = 'layout pelanggan.php.pdf';
        $this->actingAs($designer, 'web')->get(route('orders.show', $order))->assertOk()
            ->assertSeeText('Belum ada desain yang diunggah.')->assertSee('multipart/form-data', false);
        $this->post(route('orders.designs.store', $order), [
            'design_file' => $this->file($name),
            'notes' => 'Pratinjau untuk dicatat',
        ])->assertRedirectToRoute('orders.show', $order);

        $revision = $order->designRevisions()->sole();
        $this->assertSame(1, $revision->version);
        $this->assertSame($name, $revision->original_filename);
        $this->assertSame('Pratinjau untuk dicatat', $revision->notes);
        $this->assertSame(DesignApprovalStatus::Pending, $revision->approval_status);
        $this->assertTrue($revision->uploader->is($designer));
        $this->assertTrue($order->latestDesignRevision()->first()->is($revision));
        $this->assertSame(OrderStatus::WaitingApproval, $order->fresh()->status);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}\.pdf$/', $revision->file_path);
        $this->assertSame(self::PDF, Storage::disk(DesignRevision::DISK)->get($revision->file_path));
        Storage::disk('public')->assertMissing($revision->file_path);
        $this->assertFalse(config('filesystems.disks.designs.serve'));

        $this->get(route('orders.show', $order))->assertOk()->assertSeeText($name)
            ->assertSeeText('Versi terbaru: 1')->assertDontSee($revision->file_path);
        $response = $this->get(route('orders.designs.download', [$order, $revision]));
        $response->assertDownload($name)->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Type', 'application/octet-stream');
        $this->assertSame(self::PDF, $response->streamedContent());
    }

    #[TestWith(['file.txt', 'pdf'])]
    #[TestWith(['file.png', 'pdf'])]
    #[TestWith(['file.pdf', 'png'])]
    #[TestWith(['file.pdf', 'text'])]
    public function test_unsupported_or_mismatched_extension_and_mime_are_rejected(string $name, string $body): void
    {
        $order = $this->order();
        $contents = match ($body) {
            'pdf' => self::PDF,
            'png' => base64_decode(self::PNG, true),
            'text' => 'data sintetis untuk uji MIME',
        };
        $this->actingAs($this->actor(Role::Designer), 'web')->postJson(route('orders.designs.store', $order), [
            'design_file' => $this->file($name, $contents),
        ])->assertUnprocessable()->assertJsonValidationErrors('design_file');

        $this->assertDatabaseCount('design_revisions', 0);
        $this->assertSame([], Storage::disk(DesignRevision::DISK)->allFiles());
        $this->assertSame(OrderStatus::InDesign, $order->fresh()->status);
    }

    public function test_upload_rejects_over_limit_and_accepts_exact_twenty_mib(): void
    {
        $order = $this->order();
        $url = route('orders.designs.store', $order);
        $this->actingAs($this->actor(Role::Designer), 'web')->postJson($url, [
            'design_file' => $this->file('besar.pdf', bytes: 20 * 1024 * 1024 + 1),
        ])->assertUnprocessable()->assertJsonPath('errors.design_file.0', 'Ukuran file desain maksimal 20 MiB.');
        $this->assertDatabaseCount('design_revisions', 0);

        $this->post($url, ['design_file' => $this->file('batas.pdf', bytes: 20 * 1024 * 1024)])
            ->assertRedirectToRoute('orders.show', $order);
        $this->assertSame(20 * 1024 * 1024, Storage::disk(DesignRevision::DISK)->size($order->designRevisions()->sole()->file_path));
    }

    #[TestWith(['jpg'])]
    #[TestWith(['jpeg'])]
    public function test_both_jpeg_extensions_are_accepted_for_jpeg_content(string $extension): void
    {
        $order = $this->order();
        $jpeg = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00\xFF\xD9";
        $this->actingAs($this->actor(Role::Designer), 'web')->post(route('orders.designs.store', $order), [
            'design_file' => $this->file('desain.'.$extension, $jpeg),
        ])->assertRedirectToRoute('orders.show', $order);
        $this->assertSame($jpeg, Storage::disk(DesignRevision::DISK)->get($order->latestDesignRevision()->firstOrFail()->file_path));
    }

    public function test_upload_validates_required_file_notes_and_server_managed_metadata(): void
    {
        $order = $this->order();
        $url = route('orders.designs.store', $order);
        $this->actingAs($this->actor(Role::Designer), 'web')->postJson($url, [
            'notes' => str_repeat('a', 5001),
            'file_path' => 'path-mock.pdf',
            'version' => 12,
            'user_id' => 10,
        ])->assertUnprocessable()->assertJsonValidationErrors(['design_file', 'notes', 'file_path', 'version', 'user_id']);
        $this->assertDatabaseCount('design_revisions', 0);
    }

    public function test_revision_loop_then_approval_preserves_history_and_original_bytes(): void
    {
        $order = $this->order();
        $designer = $this->actor(Role::Designer);
        $admin = $this->actor(Role::Admin);
        $first = $this->upload($order, $designer);
        $this->actingAs($admin, 'web');
        $this->patchJson(route('orders.designs.request-revision', [$order, $first]), [])
            ->assertUnprocessable()->assertJsonValidationErrors('review_notes');
        $this->patch(route('orders.designs.request-revision', [$order, $first]), ['review_notes' => 'Perbarui warna'])
            ->assertRedirectToRoute('orders.show', $order);
        $first->refresh();
        $this->assertSame(OrderStatus::InDesign, $order->fresh()->status);
        $this->assertSame(DesignApprovalStatus::RevisionNeeded, $first->approval_status);
        $this->assertSame('Perbarui warna', $first->review_notes);
        $this->assertTrue($first->reviewer->is($admin));
        $this->assertNotNull($first->reviewed_at);
        $this->putJson(route('orders.update', $order), ['deadline' => today()->toDateString(), 'title' => 'Ubah spesifikasi'])
            ->assertUnprocessable()->assertJsonValidationErrors('title');

        $secondBytes = base64_decode(self::PNG, true);
        $this->actingAs($designer, 'web')->post(route('orders.designs.store', $order), [
            'design_file' => $this->file('versi-kedua.png', $secondBytes),
        ])->assertRedirectToRoute('orders.show', $order);
        $second = $order->latestDesignRevision()->firstOrFail();
        $this->assertSame(2, $second->version);
        $this->assertNotSame($first->file_path, $second->file_path);
        $this->assertSame(self::PDF, Storage::disk(DesignRevision::DISK)->get($first->file_path));
        $this->assertSame($secondBytes, Storage::disk(DesignRevision::DISK)->get($second->file_path));
        $this->assertSame('Perbarui warna', $first->fresh()->review_notes);

        $this->actingAs($admin, 'web')->get(route('orders.show', $order))->assertOk()
            ->assertSeeText('Perbarui warna')->assertSeeText($first->original_filename)->assertSeeText('versi-kedua.png');
        $this->patchJson(route('orders.designs.approve', [$order, $first]))->assertUnprocessable();
        $approve = route('orders.designs.approve', [$order, $second]);
        $this->patch($approve, ['review_notes' => 'Pelanggan menyetujui'])
            ->assertRedirectToRoute('orders.show', $order);
        $this->patchJson($approve, ['review_notes' => 'Tidak boleh mengganti catatan'])->assertUnprocessable();
        $second->refresh();
        $this->assertSame(OrderStatus::WaitingMaterial, $order->fresh()->status);
        $this->assertSame(DesignApprovalStatus::Approved, $second->approval_status);
        $this->assertTrue($order->approvedDesign()->firstOrFail()->is($second));
        $this->assertTrue($second->reviewer->is($admin));
        $this->assertSame('Pelanggan menyetujui', $second->review_notes);
        $this->assertNotNull($second->reviewed_at);
        $this->actingAs($designer, 'web')->postJson(route('orders.designs.store', $order), ['design_file' => $this->file()])
            ->assertUnprocessable();
        $this->assertDatabaseCount('design_revisions', 2);
    }

    public function test_cancelled_archived_and_wrong_status_orders_cannot_upload_or_be_reviewed(): void
    {
        $designer = $this->actor(Role::Designer);
        $admin = $this->actor(Role::Admin);
        $pending = $this->order(OrderStatus::Pending);
        $order = $this->order();
        $revision = $this->upload($order, $designer);
        $this->postJson(route('orders.designs.store', $pending), ['design_file' => $this->file()])->assertUnprocessable();
        $this->postJson(route('orders.designs.store', $order), ['design_file' => $this->file()])->assertUnprocessable();
        $this->actingAs($admin, 'web')->patch(route('orders.cancel', $order), ['cancellation_reason' => 'Uji pembatalan'])
            ->assertRedirectToRoute('orders.show', $order);
        $this->patchJson(route('orders.designs.approve', [$order, $revision]))->assertUnprocessable();
        $this->patch(route('orders.archive', $order))->assertRedirectToRoute('orders.show', $order);
        $this->patchJson(route('orders.designs.request-revision', [$order, $revision]), ['review_notes' => 'Tidak boleh'])
            ->assertUnprocessable();
        $this->actingAs($designer, 'web')->postJson(route('orders.designs.store', $order), ['design_file' => $this->file()])
            ->assertUnprocessable();
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(DesignApprovalStatus::Pending, $revision->fresh()->approval_status);
        Storage::disk(DesignRevision::DISK)->assertExists($revision->file_path);
    }

    public function test_download_and_mutations_follow_role_order_scope_and_scoped_binding(): void
    {
        $designer = $this->actor(Role::Designer);
        $order = $this->order();
        $revision = $this->upload($order, $designer);
        $other = $this->order();
        $url = route('orders.designs.download', [$order, $revision]);
        $approve = route('orders.designs.approve', [$order, $revision]);
        $upload = route('orders.designs.store', $other);
        $this->patchJson($approve)->assertForbidden();

        foreach ([Role::Owner, Role::Inventory, Role::Production, Role::Admin] as $role) {
            $this->actingAs($this->actor($role), 'web');
            $this->postJson($upload, ['design_file' => $this->file()])->assertForbidden();
            if (in_array($role, [Role::Owner, Role::Admin], true)) {
                $this->get($url)->assertDownload($revision->original_filename);
            } else {
                $this->get($url)->assertForbidden();
            }

            if ($role !== Role::Admin) {
                $this->patchJson($approve)->assertForbidden();
            }
        }

        $this->get(route('orders.designs.download', [$other, $revision]))->assertNotFound();
        $this->patchJson(route('orders.designs.approve', [$other, $revision]))->assertNotFound();
        $this->assertSame(DesignApprovalStatus::Pending, $revision->fresh()->approval_status);
        $this->get('/storage/'.$revision->file_path)->assertNotFound();
    }

    public function test_inventory_sees_only_approval_status_and_production_can_download_only_final_design(): void
    {
        $order = $this->order(OrderStatus::ReadyProduction);
        $old = DesignRevision::factory()->for($order)->create([
            'original_filename' => 'desain-lama.pdf',
            'approval_status' => DesignApprovalStatus::RevisionNeeded,
        ]);
        $final = DesignRevision::factory()->for($order)->create([
            'version' => 2,
            'original_filename' => 'desain-final.pdf',
            'approval_status' => DesignApprovalStatus::Approved,
        ]);
        Storage::disk(DesignRevision::DISK)->put($final->file_path, self::PDF);
        $oldUrl = route('orders.designs.download', [$order, $old]);
        $finalUrl = route('orders.designs.download', [$order, $final]);
        $detail = route('orders.show', $order);

        $this->actingAs($this->actor(Role::Inventory), 'web')->get($detail)->assertOk()
            ->assertSeeText('Status desain: Disetujui.')->assertDontSee($old->original_filename)->assertDontSee($final->original_filename);
        $this->get($finalUrl)->assertForbidden();
        $this->actingAs($this->actor(Role::Production), 'web')->get($detail)->assertOk()
            ->assertSeeText($final->original_filename)->assertDontSee($old->original_filename);
        $this->get($finalUrl)->assertDownload($final->original_filename);
        $this->get($oldUrl)->assertForbidden();

        DesignRevision::factory()->for($order)->create(['version' => 3]);
        $this->assertNull($order->approvedDesign()->first());
        $this->get($finalUrl)->assertForbidden();
    }

    public function test_guest_and_inactive_user_cannot_download_and_missing_file_returns_safe_message(): void
    {
        $order = $this->order(OrderStatus::WaitingApproval);
        $revision = DesignRevision::factory()->for($order)->create();
        $url = route('orders.designs.download', [$order, $revision]);
        $this->get($url)->assertRedirectToRoute('login');
        $inactive = User::factory()->create(['role' => Role::Owner->value, 'is_active' => false]);
        $this->actingAs($inactive, 'web')->getJson($url)->assertUnauthorized();
        $this->actingAs($this->actor(Role::Owner), 'web')->getJson($url)->assertNotFound()
            ->assertJsonPath('message', 'File desain tidak tersedia.')
            ->assertDontSee($revision->file_path);
    }

    public function test_failed_transaction_removes_only_new_file_and_preserves_order_status_and_history(): void
    {
        $order = $this->order();
        $designer = $this->actor(Role::Designer);
        $previous = $this->upload($order, $designer);
        $this->actingAs($this->actor(Role::Admin), 'web')->patch(route('orders.designs.request-revision', [$order, $previous]), [
            'review_notes' => 'Uji riwayat lama',
        ])->assertRedirect();
        $this->actingAs($designer, 'web');
        Event::listen('eloquent.updated: '.Order::class, function (): never {
            throw new RuntimeException('Simulasi transaksi gagal');
        });

        $this->withoutExceptionHandling();
        try {
            $this->post(route('orders.designs.store', $order), ['design_file' => $this->file()]);
            $this->fail('Kesalahan transaksi seharusnya dipicu.');
        } catch (RuntimeException $error) {
            $this->assertSame('Simulasi transaksi gagal', $error->getMessage());
        }

        $this->assertDatabaseCount('design_revisions', 1);
        $this->assertSame(OrderStatus::InDesign, $order->fresh()->status);
        $this->assertSame([$previous->file_path], Storage::disk(DesignRevision::DISK)->allFiles());
        $this->assertSame(self::PDF, Storage::disk(DesignRevision::DISK)->get($previous->file_path));
        $this->assertSame('Uji riwayat lama', $previous->fresh()->review_notes);
    }

    #[TestWith(['eloquent.creating: '.DesignRevision::class])]
    #[TestWith(['eloquent.updating: '.Order::class])]
    public function test_upload_rolls_back_the_revision_and_file_when_a_write_is_cancelled(string $event): void
    {
        $order = $this->order();
        $designer = $this->actor(Role::Designer);
        Event::listen($event, static fn (): bool => false);

        $failure = $this->actingAs($designer)->postJson(route('orders.designs.store', $order), ['design_file' => $this->file()]);

        $this->assertSame(OrderStatus::InDesign, $order->fresh()->status);
        $this->assertDatabaseCount('design_revisions', 0);
        $this->assertSame([], Storage::disk(DesignRevision::DISK)->allFiles());
        $failure->assertInternalServerError();
    }

    #[TestWith(['eloquent.updating: '.DesignRevision::class])]
    #[TestWith(['eloquent.updating: '.Order::class])]
    public function test_review_rolls_back_both_the_decision_and_the_order_when_a_write_is_cancelled(string $event): void
    {
        $order = $this->order();
        $design = $this->upload($order, $this->actor(Role::Designer));
        $admin = $this->actor(Role::Admin);
        Event::listen($event, static fn (): bool => false);

        $failure = $this->actingAs($admin)->patchJson(route('orders.designs.approve', [$order, $design]));

        $this->assertSame(OrderStatus::WaitingApproval, $order->fresh()->status);
        $this->assertSame(DesignApprovalStatus::Pending, $design->refresh()->approval_status);
        $this->assertNull($design->reviewed_by);
        $this->assertNull($design->reviewed_at);
        $this->assertSame(self::PDF, Storage::disk(DesignRevision::DISK)->get($design->file_path));
        $failure->assertInternalServerError();
    }

    public function test_a_storage_path_collision_cannot_overwrite_an_existing_file(): void
    {
        $designer = $this->actor(Role::Designer);
        $existing = $this->upload($this->order(), $designer);
        $newOrder = $this->order();
        Str::createUuidsUsing(fn () => Uuid::fromString(pathinfo($existing->file_path, PATHINFO_FILENAME)));

        try {
            $this->postJson(route('orders.designs.store', $newOrder), ['design_file' => $this->file(contents: self::PDF.'berbeda')])
                ->assertUnprocessable()->assertJsonValidationErrors('design_file');
        } finally {
            Str::createUuidsNormally();
        }

        $this->assertDatabaseCount('design_revisions', 1);
        $this->assertSame(OrderStatus::InDesign, $newOrder->fresh()->status);
        $this->assertSame(self::PDF, Storage::disk(DesignRevision::DISK)->get($existing->file_path));
    }

    public function test_showing_design_history_uses_a_constant_number_of_queries(): void
    {
        $order = $this->order();
        $designer = $this->actor(Role::Designer);
        $this->actingAs($designer, 'web');
        $first = DesignRevision::factory()->for($order)->for($designer, 'uploader')->create();

        DB::enableQueryLog();
        $this->get(route('orders.show', $order))->assertOk()
            ->assertSee(route('orders.designs.download', [$order, $first]));
        $singleRevision = count(DB::getQueryLog());

        $last = $first;
        for ($version = 2; $version <= 50; $version++) {
            $last = DesignRevision::factory()->for($order)->for($designer, 'uploader')->create(['version' => $version]);
        }

        DB::flushQueryLog();
        $this->get(route('orders.show', $order))->assertOk()
            ->assertSee(route('orders.designs.download', [$order, $first]))
            ->assertSee(route('orders.designs.download', [$order, $last]));
        $fiftyRevisions = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($singleRevision, $fiftyRevisions, 'Riwayat desain harus memakai jumlah kueri tetap.');
    }

    public function test_download_rejects_an_internal_name_outside_the_design_filename_format(): void
    {
        $order = $this->order();
        $revision = DesignRevision::factory()->for($order)->create(['file_path' => 'unrelated.pdf']);
        Storage::disk(DesignRevision::DISK)->put($revision->file_path, self::PDF);

        $this->actingAs($this->actor(Role::Admin), 'web')
            ->get(route('orders.designs.download', [$order, $revision]))
            ->assertNotFound()->assertDontSee($revision->file_path);
    }

    private function order(OrderStatus $status = OrderStatus::InDesign): Order
    {
        $customer = Customer::factory()->create();
        $order = app(CustomerOrderLifecycle::class)->createOrder($customer->id, $this->actor(Role::Admin), [
            'title' => 'Pesanan desain uji',
            'description' => 'Spesifikasi cetak sintetis',
            'quantity' => 10,
            'deadline' => today()->toDateString(),
        ]);
        $order->forceFill(['status' => $status])->save();

        return $order;
    }

    private function actor(Role $role): User
    {
        return User::factory()->create(['role' => $role->value]);
    }

    private function upload(Order $order, User $designer): DesignRevision
    {
        $this->actingAs($designer, 'web')->post(route('orders.designs.store', $order), ['design_file' => $this->file()])
            ->assertRedirectToRoute('orders.show', $order);

        return $order->latestDesignRevision()->firstOrFail();
    }

    private function file(string $name = 'desain.pdf', string $contents = self::PDF, ?int $bytes = null): UploadedFile
    {
        $directory = storage_path('framework/testing');
        $path = tempnam($directory, 'design-');
        $this->temporaryFiles[] = $path;
        file_put_contents($path, $contents);

        if ($bytes !== null) {
            $stream = fopen($path, 'r+b');
            ftruncate($stream, $bytes);
            fclose($stream);
        }

        return new UploadedFile($path, $name, 'application/octet-stream', null, true);
    }
}
