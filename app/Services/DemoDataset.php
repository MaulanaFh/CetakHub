<?php

namespace App\Services;

use App\Enums\DesignApprovalStatus;
use App\Enums\OrderStatus;
use App\Enums\ProductionStatus;
use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\Customer;
use App\Models\DesignRevision;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use SensitiveParameter;
use Throwable;

final class DemoDataset
{
    public const TABLES = ['users', 'customers', 'orders', 'design_revisions', 'materials', 'order_materials', 'stock_movements', 'production_histories'];

    public function __construct(
        private CustomerOrderLifecycle $customers,
        private OrderManagement $orders,
        private DesignManagement $designs,
        private MaterialManagement $materials,
        private StockLedger $stock,
        private OrderMaterialManagement $requirements,
        private ProductionManagement $production,
        private UserManagement $users,
        private DemoDatasetAudit $audit,
    ) {}

    public function hasExistingData(): bool
    {
        foreach (self::TABLES as $table) {
            if (DB::table($table)->exists()) {
                return true;
            }
        }

        return Storage::disk(DesignRevision::DISK)->allFiles() !== [];
    }

    public function generate(#[SensitiveParameter] array $passwords, CarbonImmutable $reference): array
    {
        if ($this->hasExistingData()) {
            throw new RuntimeException('Dataset hanya dapat dibuat pada skema bisnis dan direktori desain kosong.');
        }

        $destination = Storage::disk(DesignRevision::DISK);
        $staging = Storage::build([
            'driver' => 'local',
            'root' => storage_path('framework/demo-seed-'.Str::uuid()),
            'visibility' => 'private',
            'throw' => true,
        ]);
        $published = [];
        $previous = Date::getTestNow();
        $reference = $reference->setTimezone('Asia/Jakarta')->startOfDay();

        try {
            return DB::transaction(function () use ($passwords, $reference, $destination, $staging, &$published): array {
                if ($this->hasExistingData()) {
                    throw new RuntimeException('Target demo sudah berisi data.');
                }

                Storage::set(DesignRevision::DISK, $staging);
                Date::setTestNow($reference->subDays(14)->setTime(9, 0));
                $actors = $this->createAccounts($passwords);
                $customers = $this->createCustomers();
                $materials = $this->createMaterials($actors[Role::Inventory->value]);

                $this->createOrders($reference, $actors, $customers, $materials);
                Date::setTestNow($reference->setTime(9, 0));
                $summary = $this->audit->inspect($actors[Role::Owner->value], $reference);
                if ($summary['violations'] !== []) {
                    throw new DomainException('Invariant dataset demo gagal. '.implode(', ', $summary['violations']));
                }

                foreach ($staging->allFiles() as $path) {
                    if ($destination->exists($path)) {
                        throw new RuntimeException('Nama file demo bertabrakan dengan file yang sudah ada.');
                    }

                    $published[] = $path;
                    if (! $destination->put($path, $staging->get($path), 'private')) {
                        throw new RuntimeException('Publikasi file privat demo gagal.');
                    }
                }

                return $summary;
            });
        } catch (Throwable $error) {
            if ($published !== [] && ! $destination->delete($published)) {
                throw new RuntimeException('Rollback selesai, tetapi pembersihan sebagian file demo gagal.', previous: $error);
            }

            throw $error;
        } finally {
            Date::setTestNow($previous);
            Storage::set(DesignRevision::DISK, $destination);
            $staging->deleteDirectory('');
        }
    }

    private function createAccounts(#[SensitiveParameter] array $passwords): array
    {
        $owner = new User(['name' => 'Owner Demo', 'email' => 'owner@cetakhub.example']);
        $owner->role = Role::Owner->value;
        $owner->is_active = true;
        $owner->setPlainPassword($passwords[Role::Owner->value]);
        if (! $owner->save()) {
            throw new RuntimeException('Akun Owner demo gagal disimpan.');
        }

        $actors = [Role::Owner->value => $owner];
        foreach (Role::Owner->manageableRoles() as $role) {
            if ($role === Role::Owner) {
                continue;
            }

            $actors[$role->value] = $this->users->create($owner, [
                'name' => ucfirst($role->value).' Demo',
                'email' => $role->value.'@cetakhub.example',
                'role' => $role->value,
                'password' => $passwords[$role->value],
                'is_active' => true,
            ]);
        }

        return $actors;
    }

    private function createCustomers(): array
    {
        $names = [
            'Kopi Nusantara', 'Studio Kreasi', 'Toko Maju', 'Rasa Lokal', 'Akademi Cendekia',
            'Komunitas Kreatif', 'Dapur Ceria', 'Arunika Creative', 'Festival Kampus', 'Toko Buku Lentera',
            'Atelier Awan Kertas', 'Kios Sore Reka', 'Pameran Fiksi', 'Koperasi Daun', 'Pustaka Senja',
        ];

        $customers = [];
        foreach ($names as $index => $name) {
            $number = $index + 1;
            $customers[] = Customer::create([
                'name' => $name.' Demo',
                'email' => "pelanggan-{$number}@cetakhub.example",
                'phone' => sprintf('000-000-%04d', $number),
                'address' => "Blok Fiksi {$number}, Kompleks Contoh CetakHub",
            ]);
        }

        return $customers;
    }

    private function createMaterials(User $inventory): array
    {
        $items = [
            ['HVS A4 80 gsm', 'lembar', '50', '650'],
            ['HVS A3 80 gsm', 'lembar', '40', '420'],
            ['Art Paper 120 gsm', 'lembar', '50', '560'],
            ['Art Paper 150 gsm', 'lembar', '40', '380'],
            ['Art Carton 260 gsm', 'lembar', '35', '300'],
            ['Art Carton 310 gsm', 'lembar', '30', '240'],
            ['Tinta Hitam', 'liter', '3.000', '12.500'],
            ['Tinta Cyan', 'liter', '3.000', '3.000'],
            ['Tinta Magenta', 'liter', '3.000', '2.000'],
            ['Tinta Yellow', 'liter', '3.000', '0'],
            ['Banner Flexi', 'meter', '10.000', '60.000'],
            ['Stiker Vinyl', 'meter', '8.000', '32.000'],
            ['Laminasi Glossy', 'meter', '6.000', '5.000'],
            ['Laminasi Doff', 'meter', '6.000', '0'],
        ];

        $materials = [];
        foreach ($items as [$name, $unit, $minimum, $quantity]) {
            $material = $this->materials->create(['name' => $name, 'unit' => $unit, 'minimum_stock' => $minimum]);
            $materials[$name] = $material;
            if ($quantity !== '0') {
                $this->stock->record($inventory, $material->id, [
                    'type' => StockMovementType::In->value,
                    'quantity' => $quantity, 'notes' => 'Penerimaan awal demo.', 'idempotency_key' => (string) Str::uuid(),
                ]);
            }
        }

        Date::setTestNow(now()->addMinutes(10));
        $key = (string) Str::uuid();
        $this->stock->record($inventory, $materials['Art Paper 120 gsm']->id, [
            'type' => StockMovementType::Out->value, 'quantity' => '5',
            'notes' => 'Catatan konsumsi sampel demo.', 'idempotency_key' => $key,
        ]);
        $original = StockMovement::query()->where('idempotency_key', $key)->sole();
        Date::setTestNow(now()->addMinutes(10));
        $this->stock->reverse($inventory, $original, [
            'notes' => 'Koreksi pembukuan sampel demo.', 'idempotency_key' => (string) Str::uuid(),
        ]);
        Date::setTestNow(now()->addMinutes(10));
        $this->stock->record($inventory, $materials['Art Paper 150 gsm']->id, [
            'type' => StockMovementType::Out->value, 'quantity' => '8',
            'notes' => 'Pemakaian sampel cetak demo.', 'idempotency_key' => (string) Str::uuid(),
        ]);

        return $materials;
    }

    private function createOrders(CarbonImmutable $reference, array $actors, array $customers, array $materials): void
    {
        $batches = [
            [OrderStatus::Pending, ['Poster menu kedai', 'Flyer promo toko', 'Stiker produk', 'Spanduk kegiatan']],
            [OrderStatus::InDesign, ['Katalog perlu revisi', 'Undangan lokakarya', 'Label kemasan', 'Poster jadwal kelas']],
            [OrderStatus::WaitingApproval, ['Menu musiman versi 2', 'Brosur seminar', 'Kartu ucapan komunitas']],
            [OrderStatus::WaitingMaterial, ['Spanduk bazar kampus', 'Poster tinta kuning', 'Flyer wisata fiktif', 'Label paket contoh']],
            [OrderStatus::ReadyProduction, ['Brosur seminar digital', 'Poster pameran cetak', 'Flyer kelas ilustrasi']],
            [OrderStatus::InProduction, ['Poster sedang dicetak', 'Katalog sedang dicetak', 'Flyer dalam finishing', 'Kartu dalam finishing']],
            [OrderStatus::Completed, ['Spanduk kegiatan selesai', 'Label kemasan selesai', 'Kartu anggota selesai', 'Brosur kelas selesai', 'Poster pameran selesai', 'Katalog arsip']],
            [OrderStatus::Cancelled, ['Poster acara dibatalkan', 'Brosur arsip dibatalkan']],
        ];

        $sequence = 0;
        $admin = $actors[Role::Admin->value];
        foreach ($batches as [$status, $titles]) {
            foreach ($titles as $index => $title) {
                Date::setTestNow($reference->subDays(12)->setTime(8, 0)->addHours($sequence * 5));
                $archivedCustomer = match ($title) {
                    'Katalog arsip' => $customers[13],
                    'Brosur arsip dibatalkan' => $customers[14],
                    default => null,
                };
                $customer = $archivedCustomer ?? $customers[$sequence % 13];
                $deadline = [-2, 0, 1, 2, 3, 5][$sequence % 6];
                $sequence++;
                $order = $this->customers->createOrder($customer->id, $admin, [
                    'title' => $title.' Demo',
                    'description' => 'Contoh pekerjaan percetakan untuk demonstrasi CetakHub.',
                    'size' => 'A4',
                    'quantity' => 10 + $sequence,
                    'finishing' => 'Potong rapi',
                    'deadline' => $reference->addDays($deadline)->toDateString(),
                ]);
                $this->advanceOrder($order, $status, $index, $actors, $materials);
                if ($order->refresh()->status !== $status) {
                    throw new RuntimeException('Status pesanan sintetis tidak sesuai rencana dataset.');
                }

                if ($archivedCustomer !== null || ($status === OrderStatus::Completed && $index === 0)) {
                    Date::setTestNow(now()->addMinutes(5));
                    $this->orders->archive($order);
                    if ($archivedCustomer !== null) {
                        $this->customers->archive($archivedCustomer);
                    }
                }
            }
        }
    }

    private function advanceOrder(Order $order, OrderStatus $status, int $index, array $actors, array $materials): void
    {
        $admin = $actors[Role::Admin->value];
        if ($status === OrderStatus::Pending) {
            return;
        }
        if ($status === OrderStatus::Cancelled) {
            Date::setTestNow(now()->addMinutes(5));
            $this->orders->cancel($order, $admin, 'Pembatalan sintetis untuk demonstrasi.');

            return;
        }

        $designer = $actors[Role::Designer->value];
        Date::setTestNow(now()->addMinutes(5));
        $this->orders->startDesign($order);
        if ($status === OrderStatus::InDesign && $index !== 0) {
            return;
        }

        $revision = $this->upload($order, $designer, 1);
        if ($index === 0 && in_array($status, [OrderStatus::InDesign, OrderStatus::WaitingApproval, OrderStatus::Completed], true)) {
            Date::setTestNow(now()->addMinutes(5));
            $this->designs->review($order, $revision, $admin, DesignApprovalStatus::RevisionNeeded, 'Perbesar judul dan rapikan margin.');
            if ($status === OrderStatus::InDesign) {
                return;
            }

            $revision = $this->upload($order, $designer, 2);
        }
        if ($status === OrderStatus::WaitingApproval) {
            return;
        }

        Date::setTestNow(now()->addMinutes(5));
        $this->designs->review($order, $revision, $admin, DesignApprovalStatus::Approved, 'Desain sintetis disetujui.');
        $inventory = $actors[Role::Inventory->value];
        Date::setTestNow(now()->addMinutes(5));
        $this->requirements->add($order, $inventory, $materials['HVS A4 80 gsm']->id, '10');
        $ink = $status === OrderStatus::WaitingMaterial && $index === 1 ? 'Tinta Yellow' : 'Tinta Hitam';
        $this->requirements->add($order, $inventory, $materials[$ink]->id, '0.250');
        if ($status === OrderStatus::WaitingMaterial) {
            return;
        }

        $snapshot = OrderMaterialManagement::snapshot($order->orderMaterials()->get(), $revision->id);
        Date::setTestNow(now()->addMinutes(5));
        $this->requirements->confirm($order, $inventory, $snapshot);
        $target = match ($status) {
            OrderStatus::ReadyProduction => ProductionStatus::WaitingQueue,
            OrderStatus::InProduction => $index < 2 ? ProductionStatus::Printing : ProductionStatus::Finishing,
            OrderStatus::Completed => ProductionStatus::Completed,
        };
        foreach (array_slice($target->history(), 1) as $stage) {
            Date::setTestNow(now()->addMinutes(5));
            $historyId = $order->latestProductionHistory()->firstOrFail()->id;
            $this->production->advance($order, $actors[Role::Production->value], $stage, $historyId, 'Tahap produksi demo.');
        }
    }

    private function upload(Order $order, User $designer, int $version): DesignRevision
    {
        Date::setTestNow(now()->addMinutes(5));
        $file = tmpfile();
        if ($file === false) {
            throw new RuntimeException('Tidak dapat membuka file sementara untuk desain demo.');
        }

        try {
            $color = $version === 1 ? '0.31 0.27 0.90' : '0.08 0.50 0.24';
            $stream = "q {$color} rg 35 185 350 70 re f Q\nBT /F1 20 Tf 45 220 Td 1 1 1 rg (CetakHub Demo) Tj ET\n"
                ."BT /F1 13 Tf 45 155 Td (Desain sintetis - versi {$version}) Tj 0 -20 Td ({$order->order_code}) Tj ET\n";
            $objects = [
                '<< /Type /Catalog /Pages 2 0 R >>',
                '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 420 300] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
                '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
                '<< /Length '.strlen($stream)." >>\nstream\n{$stream}endstream",
            ];
            $pdf = "%PDF-1.4\n";
            $entries = "0000000000 65535 f \n";
            foreach ($objects as $index => $object) {
                $entries .= sprintf("%010d 00000 n \n", strlen($pdf));
                $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
            }
            $offset = strlen($pdf);
            $pdf .= "xref\n0 6\n{$entries}trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$offset}\n%%EOF\n";
            if (fwrite($file, $pdf) !== strlen($pdf)) {
                throw new RuntimeException('Tidak dapat membentuk PDF sintetis.');
            }

            $upload = new UploadedFile(stream_get_meta_data($file)['uri'], "cetakhub-demo-v{$version}.pdf", 'application/pdf', null, true);
            $this->designs->upload($order, $designer, $upload, "Contoh desain sintetis versi {$version}.");
        } finally {
            fclose($file);
        }

        return $order->latestDesignRevision()->firstOrFail();
    }
}
