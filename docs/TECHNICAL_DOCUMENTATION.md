# Dokumentasi teknis CetakHub

CetakHub memakai Laravel MVC. [Named routes web](../routes/web.php) mengarahkan request ke controller, middleware menjaga sesi dan akses, model Eloquent menangani relasi, dan Blade merender respons. Tampilan terdiri dari komponen [Blade](../resources/views/components), token dan kelas [Tailwind/CSS](../resources/css/app.css), serta [JavaScript lokal](../resources/js/ui.js) untuk drawer dan konfirmasi. [Vite](../vite.config.js) membangun CSS dan JS.

## Komponen dan keputusan desain

| Area | Lokasi dan perilaku |
|---|---|
| Autentikasi | [SessionController](../app/Http/Controllers/SessionController.php), [PasswordController](../app/Http/Controllers/PasswordController.php), dan [User](../app/Models/User.php) menggunakan guard `web`, Hash, rotasi sesi, CSRF, serta rate limit login. Form kata sandi mengikuti batas bcrypt dan memerlukan kata sandi saat ini untuk perubahan mandiri. |
| Sesi | [EnsureActiveUser](../app/Http/Middleware/EnsureActiveUser.php) memeriksa status aktif dan `session_version`. [UserManagement](../app/Services/UserManagement.php) menaikkan versi saat akun dinonaktifkan dalam transaksi yang sama. Middleware `auth.session` memeriksa kecocokan hash setelah perubahan kata sandi. |
| Validasi dan izin | [Form Request](../app/Http/Requests) memvalidasi payload di server. [Policy](../app/Policies), [Gate laporan](../app/Providers/AppServiceProvider.php), scoped binding dan scope Eloquent membatasi tindakan serta objek. [Enum](../app/Enums) menyimpan nama internal role dan status. |
| Pelanggan dan pesanan | [CustomerOrderLifecycle](../app/Services/CustomerOrderLifecycle.php) mengunci pelanggan sebelum operasi yang dapat menambah pesanan aktif. [OrderManagement](../app/Services/OrderManagement.php) memeriksa transisi, membatasi edit spesifikasi, serta mengatur pembatalan, arsip dan pemulihan. |
| Desain privat | [UploadDesignRequest](../app/Http/Requests/UploadDesignRequest.php) memeriksa format dan ukuran. [DesignManagement](../app/Services/DesignManagement.php) mengunci pesanan, memberi UUID dan versi, serta menyimpan file sebelum transaksi selesai. File baru dibersihkan ketika penyimpanan gagal. Unggahan memakai satu percobaan transaksi. [Unduhan](../app/Http/Controllers/DesignRevisionController.php) melewati policy dan memvalidasi nama internal. |
| Jurnal dan presisi | [StockLedger](../app/Services/StockLedger.php) menyimpan saldo sebelum/sesudah serta idempotency key. [StockQuantity](../app/Support/StockQuantity.php) menghitung satuan seperseribu dengan bilangan bulat. Koreksi membalik jurnal manual yang sah dengan referensi asal. |
| Pengeluaran bahan | [OrderMaterialManagement](../app/Services/OrderMaterialManagement.php) mengunci pesanan lalu bahan menurut ID. Hash snapshot mengikat versi desain dan kebutuhan yang terlihat saat form dibuka. Seluruh pengeluaran, antrean, dan perubahan status disimpan atomik. Replay dengan snapshot yang sama membaca hasil yang sudah ada. |
| Produksi | [ProductionManagement](../app/Services/ProductionManagement.php) memeriksa desain, jurnal yang sesuai kebutuhan, tahap saat ini, dan `history_id`. Tahap baru dan status pesanan disimpan atomik. |
| Retry dan soft delete | Layanan transaksi memakai retry Laravel hingga tiga percobaan pada jalur yang sesuai. Penguncian dan idempotensi membatasi efek replay. Pelanggan, bahan dan pesanan memakai soft delete. Riwayat memuat arsip melalui relasi yang sesuai. |
| Agregat | [DashboardMetrics](../app/Services/DashboardMetrics.php) dan [OperationalReports](../app/Services/OperationalReports.php) menerapkan cakupan role dan filter sebelum agregat serta pagination. Stok memakai agregat desimal pada MariaDB dan konversi seperseribu pada SQLite. Produksi membedakan jumlah aktivitas dan pesanan unik. |
| Isolasi | [Bootstrap](../bootstrap/app.php) membatasi tes otomatis ke SQLite in-memory. [Runner InnoDB](../tests/Concurrency/run.php) mempunyai guard sendiri. [DemoEnvironment](../app/Support/DemoEnvironment.php) dan [SeedDemo](../app/Console/Commands/SeedDemo.php) memisahkan runtime demo, memeriksa skema dan akun aktual, serta menolak pengisian target yang sudah terisi. |
| Database dan storage | [Schema, indeks dan ERD](DATABASE_DOCUMENTATION.md) merujuk migration serta FK yang benar-benar ada. [Disk desain](../config/filesystems.php) berada di luar document root. Demo memakai disk desain di `storage/demo/app/designs`. |

## Diagram arsitektur

[Sumber Mermaid](diagrams/architecture.mmd)

```mermaid
flowchart LR
    browser["Browser"] --> routes["Named routes Laravel"]
    routes --> middleware["Web, CSRF, autentikasi dan validasi sesi"]
    middleware --> guards["Policy dan Gate"]
    guards --> controller["Controller dan Form Request"]
    controller --> blade["Blade, komponen dan aset Vite"]
    blade --> browser
    controller --> service["Service bisnis dan agregat"]
    service --> eloquent["Model Eloquent"]
    eloquent --> database["MariaDB InnoDB"]
    service --> disk["Storage privat desain"]
    demo["Artisan seed-demo"] --> target["Guard env, skema, akun dan storage demo"]
    target --> service
```

## Workflow pesanan

Arsip mengubah `deleted_at` dari status terminal, dan pemulihan mempertahankan status terminal. Status versi desain dibedakan dari status pesanan. Penolakan stok kurang atau snapshot usang mempertahankan status `waiting_material`. [Sumber Mermaid](diagrams/order-workflow.mmd)

```mermaid
stateDiagram-v2
    [*] --> pending : Admin membuat pesanan
    pending --> in_design : Designer mulai desain
    in_design --> waiting_approval : Designer unggah versi
    waiting_approval --> in_design : Admin minta revisi desain
    waiting_approval --> waiting_material : Admin setujui versi terbaru
    waiting_material --> waiting_material : Stok kurang atau snapshot usang ditolak
    waiting_material --> ready_production : Pengeluaran atomik dan waiting_queue
    ready_production --> in_production : Mulai cetak
    in_production --> in_production : Finishing
    in_production --> completed : Selesaikan produksi
    pending --> cancelled : Admin batalkan dengan alasan
    in_design --> cancelled : Admin batalkan dengan alasan
    waiting_approval --> cancelled : Admin batalkan dengan alasan
    waiting_material --> cancelled : Admin batalkan dengan alasan
    completed --> completed : Arsip atau pulihkan flag deleted_at
    cancelled --> cancelled : Arsip atau pulihkan flag deleted_at
    note right of waiting_approval : revision_needed adalah keputusan versi desain
```

## Workflow produksi

Tahap ditambahkan berurutan setelah pengeluaran bahan berhasil. Permintaan dengan ID riwayat usang ditolak. [Sumber Mermaid](diagrams/production-workflow.mmd)

```mermaid
stateDiagram-v2
    [*] --> waiting_queue : Inventory berhasil mengeluarkan seluruh bahan
    waiting_queue --> printing : Production mulai cetak
    printing --> finishing : Production mulai finishing
    finishing --> completed : Production selesaikan
    completed --> [*]
    note right of waiting_queue : Pesanan ready_production
    note right of printing : Pesanan in_production
    note right of finishing : Pesanan tetap in_production
    note right of completed : Pesanan completed
```
