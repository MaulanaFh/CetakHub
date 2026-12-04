# PROGRESS.md — CetakHub

**Baseline:** PRD v1.1 | **Terakhir diperbarui:** 2026-12-04
**Repositori target:** https://github.com/MaulanaFh/CetakHub
**Branch lokal:** `main`
**Database pengembangan:** `cetakhub`, koneksi `mysql` ke MariaDB lokal

Status di bawah berdasarkan audit repository, pemeriksaan metadata database, hasil pengujian, dan konfirmasi pengguna hingga 4 Desember 2026. `VERIFIED` berlaku untuk lingkup pemeriksaan yang disebutkan pada tiap baris.

## 1. Legenda status

| Status | Arti |
|---|---|
| UNKNOWN | Kondisi aktual belum diketahui/terkonfirmasi |
| NOT_STARTED | Belum dikerjakan berdasarkan informasi yang ada |
| IN_PROGRESS | Sedang dikerjakan |
| IMPLEMENTED | Kode tersedia/dilaporkan tersedia; belum lulus verifikasi lengkap |
| VERIFIED | Kriteria relevan telah diuji dengan bukti yang dicatat |
| BLOCKED | Terhambat oleh kendala yang dicatat |

## 2. Fondasi proyek dan database

| Item | Status | Bukti/catatan |
|---|---|---|
| PHP, Laravel, Composer | VERIFIED | PHP CLI 8.2.12 dari XAMPP, Laravel 12.74.0, Composer 2.10.3. PHP aktual di bawah target 8.4 tetapi memenuhi `^8.2`; `composer check-platform-reqs` lulus pada `vendor` terpasang. PHPUnit 11.5.58 dan Pint 1.30.4 tercatat di lockfile. |
| Node.js/npm dan dependensi frontend | VERIFIED | Node.js 26.13.0, npm 11.20.0, Vite 6.4.6, Tailwind CSS dan `@tailwindcss/vite` 4.3.5, `laravel-vite-plugin` 1.3.0, dan concurrently 9.2.5. Kandidat Tahap 12 menghapus Axios. Lima dependensi langsung tersisa dan semuanya dev. `package-lock.json` versi 3 tetap mengunci `@rollup/wasm-node` 4.69.2. |
| Baseline Git Tahap 5 | VERIFIED | Sebelum perubahan FR-06, working tree dan staging bersih. `HEAD`, `main`, dan referensi lokal `origin/main` menunjuk checkpoint `61125e5`. Pengguna mengonfirmasi checkpoint FR-01 sampai FR-05 sudah dipush. |
| Baseline Git Tahap 6 | VERIFIED | Working tree dan staging bersih sebelum FR-07. `HEAD` dan referensi lokal `origin/main` menunjuk `f189199` untuk FR-06. |
| Baseline Git Tahap 8 | VERIFIED | Working tree dan staging bersih sebelum FR-09. `HEAD` dan referensi lokal `origin/main` menunjuk checkpoint FR-08 `0d8dbef`. Pengguna mengonfirmasi checkpoint sudah dipush ke `main`. |
| Baseline Git Tahap 9 | VERIFIED | Working tree dan staging bersih sebelum FR-10. `HEAD` dan referensi lokal `origin/main` menunjuk checkpoint FR-09 `982f68e`. |
| Baseline Git Tahap 10 | VERIFIED | Working tree dan staging bersih. `main` dan referensi lokal `origin/main` menunjuk `b36397a`. Pengguna mengonfirmasi commit dan push FR-10 ke `main`. |
| Baseline Git Tahap 12 | VERIFIED | Working tree dan staging bersih saat mulai. `HEAD`, `origin/main` lokal, dan `main` di GitHub menunjuk `def162e`, checkpoint Tahap 11. |
| Baseline Git Tahap 13 | VERIFIED | Checkpoint Tahap 12 `fe42cf7` cocok dengan `HEAD`, referensi lokal `origin/main`, dan `refs/heads/main` di GitHub. Saat dilanjutkan, perubahan frontend Tahap 13 sudah tersedia dan staging kosong. |
| Baseline Git Tahap 14 | VERIFIED | Checkpoint Tahap 13 `0cedd71a6f4bbad8b7b371cef11017db57370ae7` cocok dengan `HEAD`, referensi lokal `origin/main`, dan `refs/heads/main` di GitHub. Working tree dan staging bersih saat mulai. |
| Koneksi pengembangan saat finalisasi Tahap 10 | VERIFIED | MariaDB 10.4.32 kembali dapat diakses. `migrate:status` di dalam transaksi baca-saja mengonfirmasi 13 migration `Ran` hingga batch 9. Delapan tabel bisnis terverifikasi memakai InnoDB. |
| Koneksi MariaDB setelah pemulihan Tahap 13 | VERIFIED | Koneksi Laravel ke MariaDB 10.4.32 berhasil. `migrate:status` di dalam transaksi baca-saja mengonfirmasi 14 migration `Ran` hingga batch 10, termasuk versi sesi. Pengguna mengonfirmasi 14 pemeriksaan pemulihan lulus. |
| Migration bawaan users, cache dan jobs | VERIFIED | Ketiganya `Ran` di batch 1, mencakup tabel infrastruktur seperti `sessions`, `password_reset_tokens`, `cache`, dan `jobs`. Metadata mengonfirmasi indeks unik pada `users.email`. |
| Migration role users | VERIFIED | `2026_12_01_133030_add_role_to_users_table` berstatus `Ran` di batch 2. Kolom `role` berindeks dan migration lama memberi default `admin`. Aplikasi memvalidasi role memakai `App\Enums\Role`. |
| Migration status akun | VERIFIED | `2026_12_02_000000_add_is_active_to_users_table` berstatus `Ran` di batch 3 pada MariaDB lokal. Kolom boolean baru default `true`, termasuk untuk akun yang sudah ada. |
| Migration customers | VERIFIED | Migration awal tercatat di batch 2 dan penambahan `customers.deleted_at` pada batch 4. Telepon dan email tetap bisa digunakan pada pelanggan berbeda. |
| Fondasi tabel `orders` | VERIFIED | Migration di batch 4. Metadata MariaDB lokal mengonfirmasi tabel InnoDB dengan tiga foreign key. Tes SQLite menguji status awal, relasi pelanggan historis dan pemblokiran arsip. |
| `design_revisions` | VERIFIED | `php artisan migrate:status` menunjukkan migration sudah `Ran` di batch 5 pada MariaDB lokal. Relasi dan schema juga lulus di SQLite. |
| `materials` | VERIFIED | Migration lulus di SQLite. Pemeriksaan baca-saja terbaru mengonfirmasi migration sudah `Ran` di batch 6 pada MariaDB lokal. |
| `order_materials`, `stock_movements`, `production_histories` | VERIFIED | Pemeriksaan baca-saja `migrate:status` pada 3 Desember menunjukkan `Ran` pada batch 7, 8, dan 9 secara berurutan. Metadata MariaDB mengonfirmasi ketiganya memakai InnoDB. Migration juga lulus di SQLite in-memory. |
| Prosedur akun awal Owner | VERIFIED | Berdasarkan konfirmasi pengguna, command `php artisan cetakhub:create-owner` berhasil membuat akun Owner awal dan login manual melalui browser berhasil. Skenario command juga lulus di SQLite. Panduan ada di README. |
| Seeder bawaan dan akun awal | VERIFIED | `DatabaseSeeder` tidak lagi membuat akun. Tes SQLite memastikan nol akun setelah seeder dijalankan. Owner awal disediakan melalui `php artisan cetakhub:create-owner` interaktif. |
| Generator demo MVP | VERIFIED | `cetakhub:seed-demo --env=demo --check` lulus pada dataset MariaDB terisi. Pengguna mengonfirmasi pembuatan dataset dan penolakan rerun interaktif melalui `DEMO-02` dan `DEMO-05`. Pengujian SQLite mencakup transaksi, kompensasi file, dan penolakan rerun. |
| Provisioning MariaDB demo | VERIFIED | Skema dan akun loopback `cetakhub_demo` tersedia pada MariaDB XAMPP 10.4.32. Hak terbatas pada skema demo. Akses ke `cetakhub` dan `cetakhub_testing` ditolak pada server target. Konfigurasi, runtime, dan 14 migration demo terverifikasi. [Prosedur](docs/DEMO_SETUP.md) |
| Dataset aktual MariaDB demo | VERIFIED | Snapshot baca-saja mengonfirmasi lima role aktif, 15 pelanggan, 30 pesanan, 14 bahan, 23 PDF privat dengan metadata, 34 kebutuhan, 41 jurnal dan 37 riwayat produksi. Sebanyak 18 invariant bisnis dan 11 kelompok tambahan lulus. |
| Migration versi sesi akun | VERIFIED | Migration maju menambah `users.session_version` dan lulus pada SQLite serta MariaDB `cetakhub_testing`. Pemeriksaan terakhir pada database pengembangan `cetakhub` menunjukkan migration `Ran` di batch 10 dan kolom `BIGINT UNSIGNED NOT NULL DEFAULT 0` tersedia. Total 14 migration tercatat. |
| Isolasi database testing | VERIFIED | `phpunit.xml` memaksa SQLite `:memory:`, DB_URL kosong, cache/sesi array. Bootstrap memblokir konfigurasi cache dan target selain SQLite in-memory, lalu hanya mendaftarkan koneksi SQLite. Tes subprocess mengonfirmasi penolakan MySQL `cetakhub` dan pengalihan lewat DB_URL. |

## 3. Status modul fungsional

| ID | Modul | Status | Keterangan |
|---|---|---|---|
| FR-01 | Autentikasi | VERIFIED | Login sesi, pesan dan validasi Indonesia, batas lima percobaan per menit per email/IP, pemeriksaan akun aktif, logout POST dengan CSRF, serta ganti kata sandi telah diuji di SQLite. Route internal dilindungi dan route registrasi publik tidak tersedia. |
| FR-02 | Manajemen pengguna dan RBAC | VERIFIED | Tes SQLite dan integrasi browser mencakup pengelolaan akun, policy Owner/Admin, dan pencabutan sesi. Konkurensi MariaDB menunjukkan satu Owner tetap aktif saat dua Owner saling menonaktifkan atau menurunkan role, termasuk pengecekan otorisasi setelah lock dan retry. |
| FR-03 | Manajemen pelanggan | VERIFIED | CRUD, pulihkan, policy dan relasi historis teruji di SQLite dan integrasi browser. Konkurensi MariaDB membuktikan kedua urutan arsip dan pembuatan pesanan mencegah pelanggan arsip memiliki pesanan aktif. |
| FR-04 | Manajemen pesanan | VERIFIED | Alur dan policy teruji di SQLite dan checklist manual Tahap 3B lulus. Konkurensi MariaDB memverifikasi kode `ORD-` unik saat pembuatan serentak dan pemindahan pesanan bersamaan dengan pengarsipan pelanggan tujuan. |
| FR-05 | Desain/revisi/persetujuan | VERIFIED | Pengujian manual dan SQLite mencakup riwayat revisi, policy, dan rollback. Konkurensi MariaDB memverifikasi unggahan dan keputusan tunggal, pembatalan, edit spesifikasi, serta file lama dan pembersihan file baru setelah rollback atau timeout. |
| FR-06 | Master persediaan | VERIFIED | Tes SQLite dan 25 acceptance test manual lulus. Konkurensi MariaDB mencakup arsip atau perubahan satuan bersamaan dengan kebutuhan, stok, koreksi, dan konfirmasi pengeluaran. |
| FR-07 | Kebutuhan bahan/pergerakan stok | VERIFIED | Tes manual, SQLite dan konkurensi MariaDB mencakup perebutan stok, pengeluaran multi-bahan atomik, konfirmasi ganda, replay dan konflik token, koreksi, pembatalan, kebutuhan beku, serta penolakan snapshot usang. |
| FR-08 | Produksi | VERIFIED | Seluruh 20 skenario acceptance testing dan tes SQLite lulus. Konkurensi MariaDB memverifikasi penolakan aksi tahap dengan ID riwayat usang selama lock wait, riwayat tunggal tanpa perubahan stok, dan arsip hanya setelah terminal. |
| FR-09 | Dashboard | VERIFIED | Dashboard lima role lulus pada SQLite dan kueri MariaDB baca-saja. Pengguna mengonfirmasi seluruh 32 skenario acceptance testing manual berhasil. |
| FR-10 | Laporan | VERIFIED | Pengguna mengonfirmasi seluruh 42 skenario acceptance testing manual lulus dan checkpoint FR-10 sudah dipush. Ketiga laporan dan matriks role lulus pada SQLite serta pemeriksaan baca-saja MariaDB sebelum Tahap 10. Tahap 10 membandingkan agregat dengan transaksi yang dihasilkan oleh alur lintas role. |

### 3.1 Rincian Customer Management

| Komponen | Status | Catatan |
|---|---|---|
| Tambah, ubah dan validasi | VERIFIED | Form Request bersama memvalidasi empat field, termasuk format telepon serta batas nama 255, telepon 20, email 255 dan alamat 1.000. Email dan alamat opsional. Telepon dan email boleh sama pada beberapa pelanggan. |
| Daftar, detail, pencarian dan pagination | VERIFIED | Pencarian nama/telepon, filter aktif/diarsipkan dan pagination 15 baris mempertahankan parameter. Detail menampilkan kontak dan status berdasarkan policy. |
| Arsip, pulihkan dan guard pesanan aktif | VERIFIED | Soft delete, pemulihan, dan relasi historis teruji di SQLite. Pada MariaDB InnoDB, dua urutan lock pelanggan memastikan arsip dan pesanan aktif tidak tersimpan bersamaan. |
| Otorisasi route pelanggan | VERIFIED | Guest diarahkan ke login. Owner hanya membaca daftar dan detail termasuk arsip. Admin dapat mengelola. Role lain mendapat 403 untuk akses langsung pada data pelanggan yang ada. Route hard delete tidak tersedia. |

## 4. UI, pengujian dan kesiapan demo

| Area | Status | Bukti/catatan |
|---|---|---|
| Layout Blade dan navigasi Tahap 13 | VERIFIED | Shell bersama, sidebar, topbar, menu aktif, dan tindakan dashboard teruji melalui route lima role. Layout menyediakan navigasi statis ketika JavaScript tidak tersedia. |
| Integrasi aset Vite pada layout | VERIFIED | Build Tahap 13 menghasilkan entri CSS dan JS lokal. Manifest dan fallback tanpa aset diuji dengan fixture terisolasi. Rollup WebAssembly 4.69.2 terkonfirmasi. |
| UI responsif, validasi dan flash message Tahap 13 | VERIFIED | Pengguna mengonfirmasi 13 dari 13 skenario `UI-01`–`UI-13` lulus, tanpa masalah UI yang dilaporkan. Bukti implementasi mencakup 39 sampel di enam viewport Chrome headless. |
| Pengujian otomatis Tahap 13 | VERIFIED | Suite finalisasi SQLite in-memory kembali lulus 187 tes dan 3.304 assertion. Build CSS/JS, Pint, audit route dan diff lulus. Bukti browser dan batas cakupan tercatat di [docs/UI_UX_REVIEW.md](docs/UI_UX_REVIEW.md). |
| Audit checkpoint Git Tahap 13 | VERIFIED | Baseline `fe42cf7`. Kandidat akhir berisi 38 file tracked diubah, 22 file baru, dan nol penghapusan. Audit isi dan aturan ignore tidak menemukan file sensitif atau artefak lokal dalam kandidat. Staging kosong. |
| Pengujian generator Tahap 14 | VERIFIED | 14 tes baru mencakup guard sebelum akses DB, konfigurasi runtime, dataset, akses dashboard lima role, hash, rerun, rollback dan kompensasi file. Audit dataset memeriksa 20 invariant tanpa penyimpangan di SQLite in-memory. |
| Verifikasi otomatis Tahap 14 | VERIFIED | Finalisasi mengulang 201 tes dan 3.493 assertion. Pint, build Vite, audit diff dan 63 route lulus. Snapshot baca-saja `cetakhub` mengonfirmasi 14 migration `Ran` hingga batch 10 dan jumlah baris delapan tabel bisnis sama dengan sebelum provisioning. [Ringkasan pengujian](docs/TESTING_SUMMARY.md) |
| Dokumentasi pengguna Tahap 14 | VERIFIED | README, panduan lima role, setup demo, dan skenario presentasi 13 menit tersedia. Pengguna mengonfirmasi tinjauan bahan presentasi melalui `DEMO-06`. |
| Dokumentasi teknis Tahap 14 | IMPLEMENTED | Panduan arsitektur, skema database, ringkasan bukti dan batas verifikasi tersedia. |
| ERD dan diagram Tahap 14 | IMPLEMENTED | Empat sumber Mermaid dan blok Markdown yang cocok tersedia untuk ERD, arsitektur, pesanan dan produksi. |
| Tangkapan layar Tahap 14 | VERIFIED | Edge 158 menghasilkan 16 gambar sintetis termasuk lima dashboard dan tampilan mobile. Seluruh gambar diperiksa visual. [Indeks tangkapan layar](docs/screenshots/README.md) |
| Acceptance manual Tahap 14 | VERIFIED | Pengguna mengonfirmasi langsung telah menjalankan `DEMO-01`–`DEMO-06` dan seluruh enam skenario lulus. [Checklist DEMO-01–DEMO-06](docs/DEMO_SCENARIO.md#checklist-acceptance-tahap-14) |
| Audit checkpoint Git Tahap 14 | VERIFIED | Baseline `0cedd71`. Audit 4 file tracked diubah, 35 file baru, nol penghapusan, serta 16 gambar sintetis dan empat diagram lulus. Staging kosong. |
| Tes otomatis Tahap 1 | VERIFIED | `php artisan test --do-not-cache-result` lulus 29 tes dan 275 assertion di SQLite in-memory. Pint pada file PHP terkait dan `git diff --check` lulus. |
| Integrasi otomatis lintas role Tahap 10 | VERIFIED | Finalisasi mengulang suite SQLite in-memory dan lulus 139 tes serta 2.960 assertion. Matriks PRD §9, hasil, dan batas verifikasi tercatat di [docs/INTEGRATION_TESTING.md](docs/INTEGRATION_TESTING.md). |
| Simulasi browser lintas role Tahap 10 | VERIFIED | Pengguna mengonfirmasi 31 dari 31 skenario berhasil melalui browser untuk Owner, Admin, Designer, Inventory, dan Production. |
| Konsistensi data MariaDB Tahap 10 | VERIFIED | Seluruh 17 pemeriksaan SQL terhadap snapshot baca-saja `cetakhub` menemukan nol penyimpangan. Terdapat satu Owner aktif. Cakupan dan batas bukti tercatat di panduan pengujian integrasi. |
| Guard database dan regresi Tahap 11 | VERIFIED | 21 kasus guard dengan 52 assertion dan suite default 160 tes dengan 3.012 assertion lulus. Provisioning disetujui. `--innodb check` mengonfirmasi driver `mysql`, target `cetakhub_testing`, hak akun yang terbatas, dan penolakan probe `cetakhub` pada instance MariaDB pengujian. |
| Konkurensi InnoDB Tahap 11 | VERIFIED | 51 skenario lulus, termasuk 2 perebutan stok dan 49 skenario lanjutan. Lock wait, deadlock, batas retry dan rollback file terverifikasi pada MariaDB 10.4.32 `REPEATABLE-READ`. Audit 14 invariant pada skema pengujian menemukan nol penyimpangan. MySQL belum diuji. |
| Smoke testing pengembangan Tahap 11 | VERIFIED | Pengguna mengonfirmasi sembilan dari sembilan skenario berhasil. |
| Konsistensi data pengembangan setelah Tahap 11 | VERIFIED | Snapshot baca-saja `cetakhub` mengonfirmasi 13 migration `Ran` hingga batch 9, delapan tabel bisnis InnoDB, satu Owner aktif, dan nol penyimpangan pada 17 pemeriksaan agregat. |
| Review keamanan dan kualitas kode Tahap 12 | VERIFIED | Audit repositori, regresi otomatis, route, dependency dan pengukuran volume sintetis tercatat di [docs/SECURITY_REVIEW.md](docs/SECURITY_REVIEW.md). Sepuluh dari 12 temuan ditutup, termasuk SEC-08 setelah konfirmasi pengguna bahwa kontak historis merupakan data dummy. |
| Pengujian browser sesi Tahap 12 | VERIFIED | Pengguna mengonfirmasi kelima skenario pada 4 Desember 2026. Hasil per skenario tercatat di [docs/SECURITY_REVIEW.md](docs/SECURITY_REVIEW.md#konfirmasi-browser-sesi-tahap-12). |
| Audit kandidat checkpoint Git Tahap 12 | VERIFIED | Seluruh 33 path cocok dengan daftar audit, mencakup 27 perubahan, tiga penghapusan, dan tiga file baru. Kandidat layak untuk commit lokal dan push biasa ke `origin/main` setelah konfirmasi data dummy menutup SEC-08. Staging kosong. |
| Build frontend | VERIFIED | `npm.cmd run build` lulus pada Tahap 13 dengan Vite 6.4.6, manifest CSS/JS, dan Rollup WebAssembly 4.69.2. |
| Tes otomatis Tahap 9 | VERIFIED | Pengujian ulang `php artisan test --compact --do-not-cache-result` pada finalisasi FR-10 lulus 128 tes dan 1.996 assertion pada SQLite in-memory, termasuk 11 feature test FR-10 dan regresi FR-01 sampai FR-09. |
| Tes otomatis Tahap 8 | VERIFIED | `php artisan test --compact --do-not-cache-result` lulus 117 tes dan 1.818 assertion pada SQLite in-memory. Cakupan termasuk delapan feature test dashboard dan regresi FR-01 sampai FR-08. |
| Tes otomatis Tahap 7 | VERIFIED | Pengujian ulang `php artisan test --compact --do-not-cache-result` pada finalisasi FR-08 lulus 109 tes dan 1.669 assertion di SQLite in-memory, termasuk tujuh feature test FR-08 dan regresi FR-01 sampai FR-07. |
| Tes otomatis Tahap 6 | VERIFIED | Pengujian ulang `php artisan test --compact --do-not-cache-result` pada finalisasi FR-07 lulus 102 tes dan 1.458 assertion di SQLite in-memory, termasuk 18 tes FR-07. |
| Tes otomatis Tahap 5 | VERIFIED | `php artisan test --do-not-cache-result` lulus 84 tes dan 1.080 assertion pada SQLite in-memory, termasuk 17 skenario master bahan dan regresi FR-01 sampai FR-05. Pint, daftar middleware 8 route master bahan, dan `git diff --check` lulus. |
| Tes otomatis Tahap 4 | VERIFIED | Seluruh suite lulus 67 tes dan 861 assertion pada SQLite in-memory. Tes desain memakai file sintetis dan `Storage::fake`. Pint pada file PHP terkait, `git diff --check`, dan pemeriksaan middleware empat route desain lulus. |
| Tes otomatis Tahap 3B | VERIFIED | Seluruh suite lulus 51 tes dan 686 assertion pada SQLite in-memory. Pint file terkait, `git diff --check`, dan pemeriksaan middleware route utama lulus. |
| Tes otomatis Tahap 3 | VERIFIED | Seluruh suite lulus 48 tes dan 613 assertion pada SQLite in-memory. Pint pada file terkait dan `git diff --check` lulus. |
| Tes otomatis Tahap 2 | VERIFIED | Seluruh suite lulus dengan 37 tes dan 401 assertion pada SQLite in-memory. Cakupan termasuk regresi autentikasi/RBAC dan pengujian pelanggan. Pint file PHP terkait dan `git diff --check` lulus. |
| Dokumentasi integrasi dan audit checkpoint Tahap 10 | VERIFIED | Panduan mencatat hasil dan batas verifikasi. Seluruh lima file tracked yang berubah dan dua file untracked diaudit. Staging kosong. |

## 5. Tugas saat ini dan langkah berikutnya

**Tahap 14 Data Demo dan Dokumentasi berstatus `VERIFIED` dan siap untuk checkpoint Git.** Pengguna mengonfirmasi keenam skenario acceptance lulus. Setelah checkpoint berhasil, target berikutnya adalah Tahap 15 Final Release dan Presentasi.

## 6. Kendala, asumsi, dan verifikasi tertunda

- `ced808c` masih menjadi leluhur `main` di GitHub pada pemeriksaan checkpoint. Pencocokan di 10 snapshot Git lokal hanya menemukan empat pasangan kontak pada array literal di `ced808c:app/Http/Controllers/CustomerController.php` baris 17–36. Pengguna mengonfirmasi pasangan tersebut merupakan data dummy. Delapan nilai tetap absen dari snapshot aktif dan kandidat checkpoint. SEC-08 ditutup.
- `2026_12_03_000000_add_session_version_to_users_table` tetap `Ran` di batch 10 pada database pengembangan. Pengguna mengonfirmasi kelima uji browser setelah perubahan sesi. Sesi dari sebelum rollout perlu login kembali.
- PHP 8.2.12 aktual lulus pemeriksaan platform paket, sedangkan PRD menargetkan PHP 8.4. Verifikasi MySQL, cookie HTTPS, document root dan batas unggahan SAPI pada server target masih tertunda. MariaDB pengembangan memakai konfigurasi lokal dengan debug aktif dan akun DB administratif melalui loopback.
- Verifikasi Tahap 11 selesai pada MariaDB 10.4.32 dengan `REPEATABLE-READ`. Dua kasus perebutan stok dan 49 kasus lanjutan FR-02–FR-08 lulus. Matriks hasil, ID koneksi worker, dan mekanisme sinkronisasi tercatat di [docs/CONCURRENCY_TESTING.md](docs/CONCURRENCY_TESTING.md). MySQL belum diuji.
- FR-02 memastikan satu Owner tetap aktif dan otorisasi pelaku dibaca ulang setelah lock, termasuk ketika penurunan role memicu retry deadlock. FR-03 dan FR-04 memverifikasi dua urutan arsip pelanggan vs pembuatan/pemindahan pesanan dan kode ORD unik pada pembuatan serentak.
- FR-05 memverifikasi versi dan keputusan tunggal, pembatalan serta edit spesifikasi dalam kedua urutan, dan file lama setelah rollback atau `1205` sesudah penulisan file baru. FR-06 dan FR-07 memverifikasi pengarsipan/perubahan satuan, saldo dan jurnal eksak, snapshot usang, replay, koreksi tunggal, pembatalan, kebutuhan yang beku, dan batch pengeluaran multi-bahan.
- FR-08 memverifikasi penolakan tahap usang dalam transaksi pertama setelah menunggu lock pesanan, satu riwayat baru, serta arsip hanya pada status terminal. Kasus deadlock terkontrol memverifikasi retry setelah `1213`; kasus batas retry berhenti setelah tiga `1205`. Audit baca-saja 14 invariant di skema pengujian menemukan nol penyimpangan.
- MariaDB XAMPP pengembangan dapat dibaca kembali. Error `1030` saat pemberian hak akun pengujian tetap menjadi kendala infrastruktur yang belum diselesaikan. Instance pengujian memakai port `33317` dan direktori data yang diabaikan Git. Skema pengujian kosong dan akun tanpa hak pengujian hasil setup parsial pada server pengembangan dipertahankan.
- Pemulihan tabel sistem `mysql.db` pada Tahap 13 dikonfirmasi pengguna. Pembacaan tabel privilege Aria dan indeksnya berhasil sebelum dan sesudah provisioning Tahap 14. Pemberian hak pada skema demo berhasil tanpa `1030`. Percobaan historis untuk akun konkurensi tetap tercatat dan tidak diulang. Akar penyebab kerusakan fisik belum diketahui.
- SEC-09 dan SEC-11 tetap terbuka. Bukti pemulihan MariaDB mencakup startup normal dan akses aplikasi menurut pengguna. MySQL, PHP 8.4, deployment, HTTPS, dan performa skala besar belum diverifikasi.
- MariaDB lokal dapat diakses kembali pada Tahap 3B. `php artisan migrate:status` mengonfirmasi batch 4 sudah diterapkan. Pemeriksaan dilakukan baca-saja.
- Pengguna mengonfirmasi 31 skenario simulasi browser Tahap 10 dan sembilan smoke test pengembangan setelah Tahap 11 lulus. Bukti lock wait, deadlock dan retry MariaDB terisolasi tersedia pada hasil Tahap 11.
- MariaDB lokal menolak koneksi selama implementasi Tahap 9 dengan SQLSTATE HY000/2002. Saat finalisasi FR-10, koneksi pulih. Pemeriksaan baca-saja mengonfirmasi seluruh migration `Ran` dan ketiga laporan berhasil menjalankan kueri pada MariaDB 10.4.32.
- Selama implementasi Tahap 10, koneksi MariaDB lokal menolak akses dengan `HY000/2002`. Koneksi pulih pada finalisasi dan audit baca-saja berhasil. Snapshot memuat pesanan arsip, riwayat produksinya, dan koreksi. Relasi pesanan ke pelanggan arsip dan jurnal ke bahan arsip tercakup pada SQLite karena snapshot MariaDB tidak memuat pasangan tersebut.

## 7. Development log

### 2026-11-30 — PRD dan persiapan

- PRD v1.0 disusun dengan 11 keputusan terbuka.
- Persiapan lingkungan PHP dan proyek Laravel dibahas.

### 2026-12-01 — Fondasi dan pelanggan

- Migration users/role/customers dilaporkan sukses melalui `php artisan migrate` dan `php artisan migrate:status`.
- Model/controller/index pelanggan dilaporkan dibuat. Error import Customer dilaporkan diperbaiki.
- Tidak ada bukti tes CRUD lengkap dalam informasi yang tersedia.

### 2026-12-02 — Finalisasi dokumen

- PRD v1.1 menetapkan baseline MVP, 10 FR, 5 role, 8 tabel bisnis, alur status, private design storage, persediaan semiotomatis, dan pengujian.
- AGENTS.md v1.1 diselaraskan untuk coding langsung dengan batas kewenangan dan keamanan.
- PROGRESS.md diinisialisasi berdasarkan bukti yang tersedia. Belum ada audit repository atau eksekusi test baru pada tahap dokumentasi.

### 2026-12-02 — Audit repository dan rekonsiliasi PRD v1.1

- Membaca AGENTS.md, PRD.md dan PROGRESS.md; memeriksa manifest, lockfile, konfigurasi proyek, struktur MVC, migration, route, view, factory/seeder dan tes. Di `app` tersedia model `User` dan `Customer`, controller dasar, `CustomerController`, `DashboardController`, serta provider aplikasi. Direktori Form Request, middleware aplikasi dan policy belum ada.
- `php artisan route:list` menampilkan 11 route, terdiri dari 8 route aplikasi dan 3 route kerangka kerja. `route:list -vv --except-vendor` mengonfirmasi lima route `customers.*` dan dashboard menggunakan grup `web` tanpa middleware autentikasi. Route bawaan `/storage/{path}` memakai mekanisme signed URL disk Laravel; unduhan desain sesuai PRD masih memerlukan otorisasi per pesanan.
- `php artisan migrate:status` berhasil. Lima migration berstatus `Ran`, tiga di batch 1 dan dua di batch 2. Pemeriksaan metadata hanya-baca mengonfirmasi dua dari delapan tabel bisnis dan gap kolom yang dicatat di atas.
- `composer check-platform-reqs` lulus dan `php -l` lulus untuk 20 file PHP di aplikasi, bootstrap, route, database, dan tes. Dua tes standar lulus dengan override SQLite in-memory. Build frontend gagal karena Vite tidak tersedia. Pint tersedia dan format otomatis tidak dijalankan.
- `git status`, diff dan referensi branch diperiksa. Sebelum audit ada tiga file tracked yang dimodifikasi dan delapan file untracked, termasuk tiga dokumen. Tidak ada perubahan staged. `PROGRESS.md` satu-satunya file yang diedit pada audit. Tidak ada commit, push, migrasi, atau seeding.
- Target berikutnya adalah FR-01–FR-02, dengan pengamanan route pelanggan sebagai prioritas pertama.

### 2026-12-02 — Konfigurasi frontend sebelum FR-01–FR-02

- Memeriksa `package.json`, `vite.config.js`, `package-lock.json` serta kedua entry point. Instalasi npm pengguna diverifikasi ulang dengan pemeriksaan `engines` ketat pada Node.js 26.13.0. npm memberi peringatan konfigurasi skrip postinstall esbuild. Transformasi esbuild berhasil saat diuji langsung.
- Mengubah `resources/views/layouts/app.blade.php` untuk memuat aset pada mode dev dan build. Nama kelas `.app-shell` menghindari benturan dengan utility Tailwind `.container`. `resources/css/app.css` memuat tema dan utility Tailwind tanpa Preflight untuk mempertahankan gaya bawaan judul, input, tombol dan tabel.
- `npm.cmd run build` berhenti saat Windows memblokir modul Rollup native, termasuk di luar sandbox. Percobaan konfigurasi Rollup WebAssembly belum mengganti paket versi sama pada lockfile. Izin unduh eksplisit lanjutan tidak diberikan. `package.json` dan lockfile dipulihkan ke kondisi awal, lalu instalasi offline diverifikasi lagi.
- Pengujian render lulus untuk fallback tanpa aset, penanda dev server sintetis, dan manifest sintetis. Dashboard dan form tambah mengembalikan HTTP 200, form menampilkan token CSRF, dan keadaan daftar kosong dirender dari data sintetis. Kompilasi utility Tailwind dan bundling JavaScript dengan Axios lulus secara terpisah. `php artisan test --do-not-cache-result` lulus 2 tes dan 2 assertion dengan SQLite in-memory serta sesi/cache array.
- `.gitignore` sudah mencakup `node_modules`, `public/build` dan `public/hot`. Lockfile hasil instalasi pengguna tersedia sebagai file untracked. PRD, konfigurasi database, dan skema tidak berubah. Target implementasi berikutnya tetap FR-01–FR-02 setelah verifikasi build dapat dilanjutkan.

### 2026-12-02 — Perbaikan build Rollup dengan WebAssembly

- Windows Application Control menolak pemuatan `rollup.win32-x64-msvc.node` oleh Node (`ERR_DLOPEN_FAILED`). Metadata npm resmi mengonfirmasi `@rollup/wasm-node` 4.69.2 berasal dari `rollup/rollup`. URL tarball dan integritas SHA-512 di lockfile cocok dengan registry resmi. Versi 4.69.2 memenuhi rentang Rollup `^4.34.9` dari Vite 6.4.6 dan syarat Node/npm paket terpenuhi.
- `package.json` menambahkan satu override khusus Rollup di bawah Vite. `package-lock.json` mengganti Rollup dengan paket WebAssembly versi sama beserta dependensi opsionalnya. Versi Vite, Tailwind, dan paket lain yang sudah dipakai tetap sama.
- Instalasi di atas `node_modules` lama menyisakan direktori Rollup native bernomor versi sama. `npm.cmd ci` dari lockfile yang terverifikasi memasang 86 paket, dan `npm.cmd ls rollup --all` serta pemuatan modul langsung mengonfirmasi Vite memakai `@rollup/wasm-node@4.69.2`. Tidak ada penggunaan opsi `--force` atau perubahan pengaturan keamanan Windows.
- `npm.cmd run build` lulus dan menghasilkan manifest, CSS, serta JavaScript. Pemeriksaan render Laravel dengan manifest aktual lulus pada `/dashboard` dan `/customers/create` (HTTP 200 dan kedua referensi aset benar). Dua tes Laravel bawaan lulus dengan SQLite in-memory dan sesi/cache array. Build frontend berubah dari `BLOCKED` menjadi `VERIFIED`.
- `node_modules` dan `public/build` tetap diabaikan Git. `package-lock.json` tersedia sebagai file untracked. Tidak ada perubahan PRD atau database dan tidak ada commit atau push. Target berikutnya adalah FR-01–FR-02.

### 2026-12-02 — Tahap 1 autentikasi, RBAC, dan manajemen akun

- Menambah controller sesi, kata sandi dan pengguna, middleware akun aktif, policy, enum lima role, Form Request, service transaksi akun dan command `cetakhub:create-owner`. Route pelanggan yang sudah ada memakai policy baca/kelola. Sidebar mengikuti policy, topbar memakai identitas sesi, dan Blade baru memakai integrasi aset yang sudah tersedia.
- `php artisan migrate:status` awal menunjukkan satu migration tertunda. Metadata mengonfirmasi target lokal `cetakhub`, tabel `users` InnoDB, dan kolom `role`. Hanya migration maju `2026_12_02_000000_add_is_active_to_users_table` diterapkan dan tercatat di batch 3. Migration lama, role lama, dan kredensial akun tetap dipertahankan. Tidak ada seeding atau pembuatan Owner otomatis.
- `php artisan route:list -vv --except-vendor` menampilkan 20 route aplikasi. Dashboard, pengguna, pelanggan, logout dan penggantian kata sandi dilindungi autentikasi serta middleware akun aktif. Registrasi publik dan penghapusan akun tidak memiliki route.
- Suite awal mendeteksi nilai default kolom pada instance factory yang baru tersimpan belum tersedia. Default model dan deklarasi role factory diselaraskan. Suite akhir lulus 29 tes dan 275 assertion. Cakupan meliputi login/logout, CSRF, rate limit, sesi akun nonaktif, ganti kata sandi, hashing input yang menyerupai hash, policy pelanggan, pembatasan Admin, perilaku Owner terakhir, dan fail-fast database.
- `npm.cmd run build` dan Pint lulus. Vite, Tailwind, dan override Rollup WebAssembly tetap sama. FR-01 tercatat `VERIFIED`; FR-02 `IMPLEMENTED` dengan verifikasi fungsi pada SQLite dan uji row lock MySQL/MariaDB yang masih tertunda. Petunjuk command Owner tersedia di README.

### 2026-12-02 — Tahap 2 Customer Management

- Pengguna mengonfirmasi akun Owner awal berhasil dibuat melalui command dan login manual melalui browser berhasil.
- Memperluas controller, policy dan Blade pelanggan. Menambah Form Request bersama, pencarian/pagination, detail, filter, arsip/pulihkan dan factory pelanggan.
- Menambah dua migration maju pada batch 4, yaitu kolom `customers.deleted_at` dan tabel `orders` sesuai PRD. Metadata MariaDB lokal mengonfirmasi kolom arsip, tabel InnoDB dan tiga foreign key. Migration lama dipertahankan. Tidak ada seeding.
- Arsip dan pembuatan pesanan internal mengunci baris pelanggan yang sama sebelum memutuskan status atau menulis pesanan. Aturan status dan relasi historis teruji secara berurutan di SQLite. Request bersamaan perlu diverifikasi pada MySQL/MariaDB terisolasi.
- `php artisan test --do-not-cache-result` lulus 37 tes dan 401 assertion. Pint, build Vite, dan `git diff --check` lulus. `route:list` mengonfirmasi delapan route pelanggan memakai autentikasi, middleware akun aktif dan policy.
- Target berikutnya adalah FR-04 dengan menggunakan fondasi skema dan transaksi yang tersedia.

### 2026-12-02 — Tahap 3 Order Management

- Audit awal mempertahankan FR-03 sebagai `IMPLEMENTED`. Fondasi migration dan guard tersedia serta regresi SQLite lulus. Uji konkurensi FR-02 ditunda ke integration testing atas keputusan pengguna.
- Menambah `OrderController`, Form Request untuk pesanan, pencarian dan pembatalan, `OrderPolicy`, service `OrderManagement`, Blade pesanan dan feature test. Memperluas `OrderStatus`, `Order`, web routes, navigasi dan terjemahan. Skema batch 4 dipakai kembali. Kode menggunakan format PRD `ORD-<ULID>` dengan unique index yang sudah ada.
- Aksi eksplisit saat ini mencakup mulai desain oleh Designer dan pembatalan oleh Admin sebelum pengeluaran bahan. Arsip/pulihkan hanya untuk status terminal. Saat tabel revisi tersedia, keberadaan unggahan pertama mengunci spesifikasi walaupun pesanan kembali ke `in_design`. Kedua aturan cakupan riwayat diuji memakai tabel sintetis pada SQLite.
- Filter tenggat awalnya gagal pada tanggal batas yang sama karena penyimpanan waktu SQLite. Model kini menulis tanggal kalender `YYYY-MM-DD` sesuai kolom `DATE`.
- Hasil akhir: `php artisan test --do-not-cache-result` lulus 48 tes dan 613 assertion. Pint, `git diff --check`, `npm.cmd run build`, dan daftar 10 route pesanan lulus. MariaDB lokal menolak koneksi saat pengecekan status migrasi. Tidak ada migration baru pada Tahap 3.
- Berikutnya FR-05. Ganti pengecekan keberadaan tabel desain dan fixture sintetis dengan relasi dan factory resmi setelah migration revisi desain tersedia. Jaga konsistensi lock terhadap edit spesifikasi dan pembatalan.

### 2026-12-02 — Tahap 3B Hasil manual testing FR-03 dan FR-04

- Label **Pesanan baru** adalah perilaku normal dari `OrderStatus::Pending`. Kueri baca-saja mengonfirmasi nilai `pending` pada pesanan terakhir di MariaDB lokal. Feature test kini memeriksa nilai yang tersimpan dan label pada halaman daftar serta detail. State machine dipertahankan.
- Dugaan bahwa server mengizinkan arsip dengan pesanan aktif tidak terulang. Tes sebelum perbaikan sudah menunjukkan 422 untuk keenam status aktif. Pemeriksaan baca-saja juga tidak menemukan pelanggan arsip dengan pesanan aktif pada data lokal saat diperiksa. Masalah antarmuka berhasil direproduksi dari kondisi Blade yang menampilkan tombol arsip untuk semua pelanggan aktif saat dilihat Admin.
- Daftar dan detail kini menampilkan pesan **Pelanggan masih memiliki pesanan aktif** sebagai pengganti tombol arsip. Relasi `activeOrders` dipakai juga oleh guard transaksi dengan `lockForUpdate`. Tes form lama mengonfirmasi server kembali ke detail dengan pesan penolakan dan pelanggan tetap aktif. Pemulihan pelanggan arsip tetap tersedia.
- Route `/` sebelumnya mengembalikan teks sambutan. Named route `home` kini menggunakan autentikasi dan middleware akun aktif. Guest menuju login, akun aktif menuju dashboard, dan sesi akun nonaktif dibersihkan sebelum menuju login. Tes juga memeriksa akses root sesudah logout dan memastikan halaman tujuan dapat dibuka.
- Seluruh tes lulus 51 tes dan 686 assertion di SQLite in-memory. Pint, `git diff --check`, `npm.cmd run build`, `route:list --name=home`, dan pemeriksaan baca-saja `migrate:status` lulus. Data pengembangan dan skema tidak diubah. FR-03 dan FR-04 tetap `IMPLEMENTED`. Konkurensi FR-02, FR-03, dan FR-04 ditunda ke integration testing pada MySQL/MariaDB terisolasi.

Pengujian manual yang perlu diulang

1. Buka `/` tanpa login dan dengan sesi aktif. Periksa tujuan login atau dashboard. Ulangi setelah logout.
2. Periksa label **Pesanan baru** pada daftar dan detail pesanan yang berstatus `pending`.
3. Buka daftar dan detail pelanggan yang memiliki pesanan aktif sebagai Admin. Periksa pesan penolakan dan ketiadaan tombol arsip.
4. Pada lingkungan demo terpisah dengan data sintetis, uji sesi akun yang baru dinonaktifkan, form arsip lama setelah pesanan dibuat, dan arsip/pulihkan pelanggan yang memenuhi aturan.

### 2026-12-02 — Tahap 4 Design Management, Revision, dan Approval

- Pengguna mengonfirmasi seluruh checklist pengujian ulang manual Tahap 3B berhasil. Baseline FR-01 sampai FR-04 dan keputusan menunda uji konkurensi ke integration testing dipertahankan.
- Menambah migration `2026_12_02_000003_create_design_revisions_table.php`, enum persetujuan, model, factory, policy, service transaksi, dua Form Request, controller serta bagian desain pada detail pesanan. Relasi resmi menggantikan pemeriksaan keberadaan tabel dan fixture desain sintetis FR-04. Metadata memuat pesanan, pengunggah, nomor versi, path privat, nama asli, catatan desainer, keputusan, peninjau, waktu dan catatan keputusan, serta timestamps. Foreign key membatasi penghapusan dan indeks unik menjaga pasangan pesanan/versi serta path.
- Unggahan dan keputusan mengunci baris pesanan yang sama dengan edit/pembatalan. File berada pada disk `designs` di `storage/app/designs`, di luar root publik dan root disk yang melayani signed URL. Unduhan streaming lewat policy, autentikasi, akun aktif, dan binding pesanan–revisi. Inventory hanya melihat status. Production hanya mengunduh versi terbaru yang disetujui pada pesanan dalam cakupannya.
- Metadata menggunakan path unik sebelum file ditulis. Kegagalan rollback membersihkan path unggahan baru, dan tes memastikan versi lama tetap utuh. Nama asli hanya untuk tampilan dan nama attachment. Aplikasi menyimpan nama UUID dengan ekstensi yang telah diverifikasi.
- Seluruh suite lulus 67 tes dan 861 assertion di SQLite in-memory. Tes mencakup file tepat 20 MiB, penolakan lebih dari batas, MIME/ekstensi, review terbaru, scope unduhan, manipulasi ID, file hilang, tabrakan nama, dan kompensasi rollback. Build Vite, Pint, dan diff check lulus. Empat route desain terdaftar dengan middleware yang diharapkan.
- `php --ini` memakai PHP CLI XAMPP dan pemeriksaan menunjukkan `file_uploads=On`, `upload_max_filesize=40M`, `post_max_size=40M`. Konfigurasi ini sudah cukup untuk batas aplikasi 20 MiB. Bila memakai PHP/SAPI berbeda, pastikan batas file minimal 20M dan batas POST lebih besar untuk overhead multipart, misalnya 24M. Konfigurasi PHP global tidak diubah.
- `php artisan migrate:status` hanya membaca status dan menunjukkan migration desain masih pending. Operator dapat menerapkan migration yang ditentukan dengan `php artisan migrate --path=database/migrations/2026_12_02_000003_create_design_revisions_table.php` setelah memastikan target lokal. Tidak ada perubahan data pengembangan, migration, atau seeding yang dijalankan pada tahap ini. Status FR-05 `IMPLEMENTED` menunggu verifikasi browser dan konkurensi MySQL/MariaDB terisolasi.

### 2026-12-02 — Audit Git checkpoint FR-01 sampai FR-05

- Pengguna mengonfirmasi pengujian manual FR-05. Audit mencatat konfirmasi itu tanpa menambahkan rincian skenario yang belum dilaporkan. Pemeriksaan migration MariaDB baca-saja mengonfirmasi semua migration `Ran`, termasuk `design_revisions` batch 5.
- Memeriksa 18 perubahan tracked dan 68 file untracked. `composer.lock` sudah tracked dan cocok untuk checkpoint. `package-lock.json`, AGENTS.md, PRD.md, dan PROGRESS.md tersedia untuk ditambahkan. `package-lock.json` versi 3 sesuai dengan manifest dan override Rollup WebAssembly. Staging tetap kosong.
- Memperkuat `.gitignore` untuk varian `.env`, konfigurasi autentikasi lokal, berkas kunci, log, database/dump, dan file sementara. `git check-ignore` mengonfirmasi perlindungan file desain, cache, build, vendor, dan node_modules. `.env.example` tetap tracked dengan field kredensial kosong.
- Pemeriksaan kandidat menemukan data dan kata sandi sintetis untuk tes serta contoh seeder bawaan Laravel. Seeder bawaan yang memakai factory dengan kata sandi fixture dapat membuat akun yang mudah ditebak bila dijalankan. Gunakan command Owner interaktif untuk akun awal.
- `git ls-remote` mengonfirmasi GitHub masih pada `6448851`. Commit lokal belum dipush `ced808c` memuat empat alamat contoh berdomain publik dan nomor telepon di array pelanggan lama. Snapshot terbaru sudah menggantinya. Asal data contoh belum dikonfirmasi, sehingga push yang akan membawa commit tersebut perlu ditahan sampai data dipastikan aman. Tidak ada perubahan riwayat.
- `php artisan test --do-not-cache-result` lulus 67 tes dan 861 assertion di SQLite in-memory. Build Vite dan `git diff --check` lulus. Pemeriksaan untracked menemukan lima hard line break Markdown di awal PRD. Pertahankan format dokumen dan jalankan pengecekan PRD dengan pengecualian whitespace per perintah saat staging diotorisasi.
- Rekomendasi satu commit checkpoint FR-01–FR-05 karena autentikasi, transaksi pesanan, revisi, views, dan tes berbagi perubahan lintas tahap. Tidak ada staging, commit, atau push pada audit ini.

### 2026-12-02 — Tahap 5 Master Persediaan (FR-06)

- Pengguna mengonfirmasi checklist manual FR-05 dan publikasi checkpoint FR-01 sampai FR-05. Baseline lokal `main` serta `origin/main` adalah `61125e5` dengan working tree bersih. Pemeriksaan baca-saja mengonfirmasi migration `design_revisions` FR-05 sudah `Ran` di batch 5.
- Menambah migration `2026_12_02_000004_create_materials_table.php`, model, factory, enum kondisi stok, policy, controller, Form Request, service transaksi, Blade, dan feature test. Tabel `materials` punya nama unik termasuk arsip, satuan, saldo dan batas minimum `DECIMAL(14,3)` nonnegatif, timestamps, serta indeks `deleted_at` untuk soft delete. Saldo baru default nol.
- Input master mengizinkan nama, satuan, dan batas minimum. Request yang mengirim `current_stock` ditolak, dan model mengecualikannya dari mass assignment. Stok dibaca lewat cast desimal tiga digit. Satuan lembar/buah mensyaratkan nilai bulat, dan perubahan ke satuan bulat juga memeriksa saldo terkini. Persamaan SQL yang sama mengatur filter dan badge. Nol ditampilkan sebagai habis dan ikut filter stok rendah.
- Inventory mengelola master. Owner dan Admin membaca bahan aktif serta arsip. Production melihat ketersediaan bahan aktif, sedangkan Designer tidak memiliki akses. Arsip mengunci baris dan memeriksa saldo nol, tanpa mengubah jumlah atau menghapus riwayat. Pemulihan mempertahankan data.
- Suite SQLite in-memory lulus 84 tes dan 1.080 assertion, termasuk 17 tes FR-06. Pint, `git diff --check`, build Vite 6.4.6 dengan 61 modul, dan pemeriksaan delapan route bahan lulus. Konfigurasi dependensi serta Rollup WebAssembly dipertahankan.
- Migration FR-06 masih `Pending` di MariaDB. Setelah mengecek target lokal, operator dapat menjalankan `php artisan migrate --path=database/migrations/2026_12_02_000004_create_materials_table.php`. Browser dan perilaku lock InnoDB masih perlu diverifikasi. Tidak ada migration pengembangan, seeding, commit, atau push yang dijalankan.

### 2026-12-02 — Koreksi migration materials pada MariaDB

- Percobaan migration pengguna gagal dengan SQLSTATE 42000/1064. Grammar MySQL Laravel menambahkan `NOT NULL` setelah definisi `rawColumn` yang telah memuat `CHECK`, sehingga MariaDB menolak SQL. Pemeriksaan baca-saja menemukan tabel `materials` belum ada dan migration belum tercatat.
- Migration yang masih pending kini memakai Schema Builder untuk `DECIMAL(14,3) UNSIGNED NOT NULL DEFAULT 0` pada MariaDB. SQLite mempertahankan `CHECK` untuk batas dan presisi. MariaDB menerima perintah `CREATE TABLE` yang dihasilkan saat SQL dipersiapkan tanpa dieksekusi. Suite SQLite lulus 84 tes dan 1.080 assertion, dan Pint lulus.
- Migration pengembangan tetap menunggu pengguna. Tidak diperlukan rollback.

- Pemeriksaan baca-saja sebelum checkpoint berikutnya mengonfirmasi migration `materials` sudah `Ran` di batch 6. Penerapan migration dan pengujian manual fitur dicatat sebagai verifikasi terpisah.

### 2026-12-02 — Tahap 6 Kebutuhan Bahan dan Pergerakan Stok (FR-07)

- Pengguna mengonfirmasi seluruh 25 skenario pengujian manual FR-06 lulus. Baseline Git `f189199` bersih dan migration `materials` terkonfirmasi `Ran` pada batch 6.
- Migration `000005` membuat `order_materials` dengan pasangan pesanan–bahan unik. Migration `000006` membuat `stock_movements` dengan tipe masuk/keluar, saldo awal dan akhir, pelaku dan alasan, referensi pesanan opsional, token unik, dan satu pembalikan per transaksi asal. Migration `000007` membuat `production_histories` dengan pasangan pesanan–status unik. Ketiga tabel menyatakan InnoDB pada MariaDB/MySQL. Foreign key melindungi riwayat dari penghapusan fisik, dan relasi historis memuat bahan serta pesanan arsip. Nilai stok disimpan sebagai `DECIMAL(14,3)` dan dihitung dalam satuan seperseribu dengan bilangan bulat.
- Inventory mencatat stok masuk dan keluar umum dengan alasan serta bahan aktif. Koreksi mencatat transaksi kebalikan dan mempertahankan entri asal. Pengeluaran pesanan memakai konfirmasi khusus. Replay token dengan data sama menghasilkan satu transaksi. Penggunaan ulang token dengan data berbeda ditolak.
- Inventory mengelola kebutuhan saat `waiting_material` dan desain terbaru disetujui. Blade menampilkan stok dan kekurangan per bahan tanpa reservasi. Konfirmasi membaca ulang desain, snapshot kebutuhan, satuan, status bahan, dan stok. Seluruh pengeluaran, perubahan saldo, transisi `ready_production`, dan catatan awal `waiting_queue` dengan pelaku Inventory tersimpan dalam satu transaksi.
- Master bahan menolak arsip jika saldo positif atau ada kebutuhan pesanan aktif. Perubahan satuan ditolak jika ada baris kebutuhan yang masih tercatat atau jurnal stok. Draft kebutuhan yang dihapus sebelum pengeluaran tidak menjadi catatan historis. Pembatalan dan perubahan kebutuhan ditolak setelah pengeluaran.
- Policy membatasi akses tulis pada Inventory. Owner dan Admin membaca data. Production membaca pergerakan untuk lingkup produksi dan kebutuhan yang telah dikeluarkan. Designer ditolak mengakses kebutuhan dan jurnal. Daftar riwayat menyediakan pencarian, filter, dan pagination. Detail bahan memuat lima pergerakan terbaru sesuai cakupan role.
- `php artisan test --compact --do-not-cache-result` lulus 102 tes dan 1.458 assertion. Cakupan termasuk rollback setelah perubahan status sebelum commit, stok kurang, request ulang, formulir lama, akun nonaktif, cakupan role, dan manipulasi ID. Pint, `git diff --check`, dan build Vite 6.4.6 dengan 61 modul lulus. `route:list -vv --except-vendor` menunjukkan sembilan route baru dengan autentikasi, middleware akun aktif, dan policy.
- Pemeriksaan `migrate:status` dan metadata baca-saja menemukan ketiga migration FR-07 `Pending` serta ketiga tabel belum ada di database pengembangan. MariaDB 10.4.32 menerima seluruh 24 perintah DDL melalui native prepare tanpa eksekusi. Eksekusi migration MariaDB, pengujian manual, dan konkurensi InnoDB masih tertunda.

Pengujian manual FR-07 pada lingkungan lokal dengan data sintetis

1. Setelah memastikan target, jalankan `php artisan migrate --path=database/migrations/2026_12_02_000005_create_order_materials_table.php`, `php artisan migrate --path=database/migrations/2026_12_02_000006_create_stock_movements_table.php`, kemudian `php artisan migrate --path=database/migrations/2026_12_02_000007_create_production_histories_table.php`. Periksa dengan `php artisan migrate:status`.
2. Sebagai Inventory, catat stok masuk dan keluar, lalu koreksi transaksi manual. Cocokkan saldo awal dan akhir, alasan, pelaku, serta referensi. Uji penolakan stok kurang, koreksi ganda, dan pecahan pada satuan lembar atau buah.
3. Siapkan pesanan dengan desain disetujui dan dua bahan. Tambah, ubah, dan hapus kebutuhan. Periksa saldo tetap selama penyusunan kebutuhan. Konfirmasi saat stok kurang, lalu isi saldo dan ulangi. Cocokkan kedua pengeluaran, kedua saldo, dan status siap produksi.
4. Buka pesanan pada dua tab. Ubah kebutuhan pada tab pertama dan kirim formulir lama dari tab kedua sebelum memakai formulir terbaru. Kirim ulang konfirmasi yang sudah berhasil dan periksa saldo. Coba batalkan pesanan siap produksi sebagai Admin.
5. Uji arsip bahan stok nol yang masih dipakai pesanan aktif, perubahan satuan dengan riwayat, filter jurnal, dan rincian bahan. Periksa akses baca Owner/Admin, cakupan Production, dan penolakan Designer.

### 2026-12-03 — Finalisasi FR-07

- Pengguna mengonfirmasi pengujian manual FR-07 berhasil. Pemeriksaan baca-saja memastikan `order_materials`, `stock_movements`, dan `production_histories` berstatus `Ran` pada batch 7, 8, dan 9. Ketiganya memakai InnoDB.
- Pengujian ulang lulus dengan 102 tes dan 1.458 assertion di SQLite in-memory. `npm.cmd run build` lulus dengan Vite 6.4.6 dan 61 modul.
- Saat audit dimulai, `main` dan referensi lokal `origin/main` menunjuk commit FR-07 `5e78a77`. Working tree dan staging bersih. Audit mencakup 37 file pada commit tersebut dan pemeriksaan file untracked. Pemeriksaan diff tidak menemukan kredensial, data pelanggan nyata, atau file desain yang disertakan. Aturan ignore untuk konfigurasi lokal, file privat, dan aset build terkonfirmasi. `git diff --check` lulus.
- FR-07 berstatus `VERIFIED` untuk pengujian fungsional. Skenario konkurensi InnoDB tetap tercatat di bagian 6. FR-08 ditetapkan sebagai target berikutnya.

### 2026-12-03 — Tahap 7 Manajemen Produksi (FR-08)

- Baseline Git `5e78a77` pada `main` dan referensi lokal `origin/main`. Pembaruan finalisasi FR-07 pada `PROGRESS.md` dipertahankan. Pemeriksaan baca-saja menunjukkan semua migration sudah `Ran`, dengan `production_histories` di batch 9. Tahap ini menggunakan tabel dan unique constraint pasangan pesanan–tahap tersebut.
- Antrean menggunakan desain versi terbaru yang disetujui, bukti pengeluaran yang cocok satu per satu dengan kebutuhan, dan urutan penuh riwayat yang konsisten dengan status pesanan. Pencarian memakai kode atau judul. Tenggat terdekat menjadi urutan awal dengan ID sebagai pemecah seri. Ringkasan per tahap mengikuti pencarian dan rentang tenggat. Filter tahap menyaring tabel, sementara ringkasan terus menampilkan hitungan setiap tahap.
- `ProductionManagement` memakai transaksi dan penguncian pesanan dari `OrderManagement`. Pemeriksaan ulang role, desain, pengeluaran, urutan riwayat, dan ID tahap dari form dilakukan setelah lock. Aksi eksplisit menambahkan riwayat `printing`, `finishing`, atau `completed` dengan pelaku sesi, waktu, dan catatan opsional. Status pesanan menjadi `in_production` saat mulai cetak, tetap pada saat finishing, dan menjadi `completed` saat selesai. Stok dan entri awal `waiting_queue` dipertahankan.
- Controller, Form Request, policy, route, dan Blade produksi menambah antrean, detail, dan timeline. Owner/Admin memantau, Production memantau dan mengubah tahap, Designer/Inventory membaca label tahap pada detail pesanan sesuai cakupan lama. Pesanan lengkap yang diarsipkan tetap dapat dibaca dari detail. Unduhan desain tetap memakai route privat FR-05.
- `php artisan test --compact --do-not-cache-result` lulus 109 tes dan 1.669 assertion. Cakupan mencakup alur dari pengeluaran bahan FR-07 sampai selesai, rollback setelah tulis riwayat dan status, request lama atau berulang, akses role, serta pencarian, filter, pagination, dan arsip. Pint, `git diff --check`, dan `npm.cmd run build` lulus. Lima route produksi memakai autentikasi, middleware akun aktif, dan policy. MariaDB menerima persiapan lima varian kueri antrean tanpa menjalankan kueri tersebut.
- FR-08 berstatus `IMPLEMENTED`. Verifikasi browser dan konkurensi InnoDB masih tertunda. Target implementasi berikutnya adalah FR-09 Dashboard Operasional.

Pengujian manual FR-08 pada lingkungan lokal dengan data sintetis

1. Setelah Inventory berhasil mengeluarkan bahan, buka menu Produksi. Periksa antrean, pengurutan tenggat, filter tahap, dan bahwa pesanan menunggu bahan tidak muncul.
2. Sebagai Production, buka detail dan unduh desain final. Jalankan **Mulai cetak**, **Mulai finishing**, lalu **Selesaikan produksi**. Cocokkan tahap, pelaku, waktu, catatan dan status pesanan. Pastikan saldo serta jurnal stok tetap.
3. Gunakan dua tab untuk mencoba formulir tahap yang telah kedaluwarsa. Masuk sebagai Owner atau Admin untuk melihat timeline tanpa aksi perubahan. Setelah Admin mengarsipkan pesanan selesai, periksa bahwa riwayat masih terbuka dari detail pesanan arsip.

### 2026-12-03 — Finalisasi FR-08

- Pengguna mengonfirmasi seluruh acceptance testing manual FR-08 berhasil. Status FR-08 menjadi `VERIFIED` untuk cakupan fungsional. Pengujian dua operator serta penyelesaian bersamaan dengan pengarsipan di InnoDB tetap tertunda sebagaimana dicatat di bagian 6.
- Pengujian ulang lulus dengan 109 tes dan 1.669 assertion di SQLite in-memory. `npm.cmd run build` lulus dengan Vite 6.4.6 dan 61 modul. Pemeriksaan baca-saja `migrate:status` menunjukkan seluruh migration `Ran`, termasuk `production_histories` pada batch 9.
- Audit checkpoint dari `5e78a77` mencakup tujuh file tracked yang berubah dan delapan file baru. Tidak ditemukan kredensial, file desain privat, database lokal, atau data pelanggan nyata dalam kandidat commit. Data kontak pada tes merupakan fixture sintetis. Aturan Git ignore dan `git diff --check` terverifikasi. Staging kosong.
- Target berikutnya adalah FR-09 Dashboard Operasional.

### 2026-12-03 — Tahap 8 Dashboard Operasional (FR-09)

- Baseline `main` dan referensi lokal `origin/main` bersih di `0d8dbef`. Pengguna mengonfirmasi commit dan push FR-08 serta keberhasilan seluruh 20 skenario manual, termasuk dua tab. Konfirmasi ini melengkapi bukti fungsional, sementara pengujian konkurensi transaksi InnoDB di bagian 6 tetap tertunda.
- `DashboardController` memakai `DashboardMetrics` dan view Blade bersama. Ringkasan menggunakan agregasi SQL, scope sumber, eager loading, serta batas lima entri per daftar. Agregat tahap produksi mengelompokkan satu tahap terakhir per pesanan yang memenuhi scope FR-08 pada satu kueri. Otorisasi baca dan pemilihan data dilakukan di server sebelum view dirender.
- Owner/Admin melihat jumlah aktif, distribusi status, total selesai, tenggat, stok, tahap produksi, serta aktivitas terbaru dari pesanan, keputusan desain, stok, dan produksi. Admin juga melihat hitungan persetujuan desain yang menunggu. Designer melihat antrean desain baru, dalam desain, menunggu persetujuan, revisi versi terbaru, dan tenggat desain. Inventory melihat pesanan menunggu bahan dengan desain akhir disetujui, stok rendah/habis, tenggat terkait, dan jurnal terbaru. Production melihat tahap terkini dan tenggat pekerjaan yang memenuhi syarat produksi.
- Tanggal acuan tunggal memakai Asia/Jakarta. Tenggat aktif sebelum hari ini dihitung terlambat. Tenggat aktif hari ini sampai H+3 inklusif dihitung mendekati tenggat. Batas dapat disetel melalui `DASHBOARD_DEADLINE_DAYS` dengan nilai bawaan 3. Daftar prioritas diurutkan dari tenggat paling awal, berikut ID untuk tenggat yang sama.
- Distribusi status dan total selesai Owner/Admin menghitung semua periode, termasuk pesanan terminal yang diarsipkan. Ringkasan produksi mengikuti daftar FR-08 dan memakai pesanan yang belum diarsipkan. Pekerjaan aktif serta peringatan persediaan mengecualikan arsip. Stok nol termasuk stok rendah berdasarkan scope FR-06 dan ditampilkan dengan label habis.
- `php artisan test --compact --do-not-cache-result` lulus 117 tes dan 1.818 assertion. Pint, `git diff --check`, dan `npm.cmd run build` lulus. Route dashboard tetap memakai autentikasi dan middleware akun aktif. Seluruh delapan tabel bisnis tersedia dan semua migration `Ran` pada pemeriksaan baca-saja. Tahap ini memakai skema yang ada.
- Kueri dashboard kelima role berhasil pada MariaDB dalam transaksi baca-saja. Pemeriksaan mencatat 13 SELECT untuk Owner/Admin, 4 untuk Designer, 6 untuk Inventory, dan 3 untuk Production pada data yang tersedia. Metadata mengonfirmasi indeks status/tenggat pesanan, arsip bahan, waktu jurnal/riwayat, dan relasi unik pesanan. Jumlah baris pratinjau tidak menambah kueri per entri.
- FR-09 berstatus `IMPLEMENTED` sambil menunggu pengujian browser. FR-10 menjadi target implementasi berikutnya.

Pengujian manual FR-09 pada lingkungan lokal dengan data sintetis

1. Buka `/dashboard` sebagai Owner dan Admin. Cocokkan hitungan pesanan aktif, distribusi, aktivitas, stok, dan ringkasan produksi dengan modul asal.
2. Periksa pesanan aktif dengan tenggat kemarin, hari ini, H+3, dan H+4. Pastikan hari ini dan H+3 masuk mendekati tenggat, sedangkan kemarin hanya masuk terlambat. Ulangi pada pesanan selesai dan dibatalkan untuk memeriksa pengecualian.
3. Masuk sebagai Designer, Inventory, dan Production. Cocokkan kartu serta tautan dengan tanggung jawab masing-masing. Bandingkan stok sama dengan minimum dan stok habis dengan halaman Persediaan. Bandingkan ringkasan produksi dengan daftar Produksi setelah satu pesanan berpindah tahap.
4. Periksa keadaan kosong dan keterbacaan tabel pada layar sempit. Verifikasi tautan yang tampil dapat dibuka oleh role terkait.

### 2026-12-03 — Audit checkpoint FR-09

- `git ls-remote` mengonfirmasi `main` di GitHub cocok dengan HEAD lokal `0d8dbef`. Kandidat checkpoint terdiri dari empat file tracked yang berubah dan lima file baru. Audit diff dan file baru tidak menemukan kredensial, data pelanggan nyata, database lokal, atau desain privat. Konfigurasi lokal, desain, database, dependensi terpasang, dan aset build terverifikasi diabaikan Git.
- Pengujian ulang SQLite in-memory lulus 117 tes dan 1.818 assertion. Pint, `git diff --check`, dan `npm.cmd run build` lulus. Pemeriksaan migration baca-saja menunjukkan seluruh migration `Ran`. Vite tetap menggunakan Rollup WebAssembly 4.69.2.
- Kandidat siap untuk checkpoint kode. Verifikasi manual browser FR-09 belum dikonfirmasi, sehingga status tetap `IMPLEMENTED`. Skenario InnoDB di bagian 6 tetap dijadwalkan untuk integration testing. Staging kosong.

### 2026-12-03 — Tahap 9 Laporan Operasional (FR-10)

- Baseline `main` bersih pada `982f68e`. Konfirmasi pengguna bahwa seluruh 32 skenario acceptance testing dashboard lulus dicatat sebagai bukti fungsional FR-09.
- Menambahkan `ReportController`, `OperationalReportRequest`, `OperationalReports`, `ReportPolicy`, tiga route GET, dan Blade laporan. Scope `includingTerminalArchives` dipakai bersama oleh laporan dan dashboard. Owner dan Admin membaca ketiga laporan, Inventory hanya pergerakan persediaan, Production hanya riwayat produksi yang memenuhi scope FR-08, dan Designer tidak memiliki akses laporan. Scope dan filter diterapkan sebelum agregasi serta pagination. Tautan pesanan pada laporan stok hanya muncul bila pesanan berada dalam cakupan role.
- Laporan pesanan memakai tanggal pembuatan dan status terkini dari `orders`, meliputi pesanan terminal arsip. Ringkasan menghitung satu baris per pesanan. Laporan stok memakai `stock_movements`, termasuk bahan arsip, transaksi asal dan koreksi, serta saldo historis. Agregat masuk dan keluar dikelompokkan per bahan dan satuan dengan `SUM` desimal pada MariaDB/MySQL dan agregasi bilangan bulat seperseribu pada SQLite. Laporan produksi memakai `production_histories`, termasuk `waiting_queue` dan pesanan selesai yang diarsipkan. Aktivitas per tahap dihitung dari baris riwayat dan jumlah pesanan unik memakai `COUNT(DISTINCT order_id)`.
- Periode bawaan 30 hari kalender terakhir termasuk hari ini dalam Asia/Jakarta. Batas awal inklusif dan batas akhir memakai awal hari berikutnya secara eksklusif. Jika hanya satu tanggal diisi, sisi lain tidak dibatasi. Penelusuran koreksi menggunakan filter nomor transaksi dan tanggal transaksi asal. Semua ringkasan memakai hasil filter penuh. Tabel memakai 15 baris per halaman dan ringkasan bahan 10 bahan per halaman; relasi di-eager-load.
- Seluruh suite lulus 128 tes dan 1.996 assertion pada SQLite in-memory. Pint, `git diff --check`, dan build Vite 6.4.6 dengan 61 modul lulus. Ketiga route laporan terverifikasi memakai autentikasi, middleware akun aktif, dan gate yang sesuai. Rollup WebAssembly 4.69.2 tetap aktif.
- Pemeriksaan migration dan uji kueri MariaDB langsung tertunda karena koneksi lokal ditolak. Skema memakai migration yang ada. Indeks yang tersedia mencakup `orders.status`, `stock_movements.created_at`, pasangan bahan/waktu jurnal, serta `production_histories.created_at`. Kebutuhan indeks tanggal dibuat pesanan dapat dievaluasi saat uji volume pada integration testing.
- FR-10 berstatus `IMPLEMENTED`. Target berikutnya adalah integration testing sesuai PRD bagian 9. Skenario konkurensi InnoDB tetap tertunda.

Pengujian manual FR-10 dengan data sintetis

1. Setelah MariaDB lokal tersedia, jalankan `php artisan migrate:status`. Masuk sebagai Owner atau Admin dan buka **Laporan**. Bandingkan pesanan aktif, selesai, dan arsip dengan daftar pesanan. Uji tanggal awal/akhir, filter status, pencarian, reset, dan pagination.
2. Sebagai Inventory, cocokkan total masuk dan keluar per bahan serta satuan dengan jurnal. Buka referensi koreksi untuk menemukan transaksi asal. Cocokkan saldo sebelum dan sesudah pada satu baris dengan riwayatnya.
3. Sebagai Production, periksa pesanan selesai yang diarsipkan pada laporan produksi. Cocokkan jumlah aktivitas dengan jumlah pesanan unik, lalu saring satu tahap. Pastikan Inventory tidak bisa membuka laporan produksi dan Designer tidak dapat membuka laporan apa pun.

### 2026-12-03 — Finalisasi FR-10

- Pengguna mengonfirmasi seluruh 42 skenario acceptance testing manual FR-10 berhasil. FR-10 berstatus `VERIFIED` untuk pengujian fungsional.
- MariaDB 10.4.32 kembali dapat diakses. `php artisan migrate:status` baca-saja menunjukkan 13 migration berstatus `Ran` hingga batch 9. Pemeriksaan tiga laporan pada transaksi baca-saja menjalankan 402 kueri `SELECT`, termasuk kueri pembanding dan pemeriksaan fixture yang tersedia. Owner/Admin dapat menjalankan semua laporan, Inventory hanya laporan stok, Production hanya laporan produksi, dan Designer ditolak sebelum eksekusi kueri laporan.
- Agregat per status, total desimal per bahan, hitungan aktivitas dan pesanan unik, filter tanggal dan jenis, serta hasil dan parameter pagination cocok dengan kueri pembanding. Data lokal memuat satu pesanan arsip dan satu koreksi yang dapat ditelusuri dengan saldo historis. Skenario bahan arsip dan riwayat produksi arsip tercakup di SQLite karena data lokal tidak memuat contoh keduanya.
- Pengujian ulang lulus 128 tes dan 1.996 assertion pada SQLite in-memory. Pint, `npm.cmd run build`, dan `git diff --check` lulus. Ketiga route memakai autentikasi, middleware akun aktif, dan gate laporan.
- Audit kandidat dari `982f68e` mencakup enam file tracked yang berubah dan sepuluh file baru. Tidak ditemukan kredensial, desain privat, database lokal, atau data pelanggan nyata. Alamat kontak pada feature test adalah fixture sintetis. Staging kosong.
- Target berikutnya adalah integration testing sesuai PRD bagian 9. Skenario konkurensi InnoDB tetap tercatat di bagian 6 dan belum dijalankan.

### 2026-12-03 — Tahap 10 Pengujian Integrasi

- Baseline bersih pada `b36397a` di `main` dan referensi lokal `origin/main`. Pengguna mengonfirmasi 42 skenario manual dan push FR-10. Pemeriksaan versi menghasilkan PHP 8.2.12, Laravel 12.74.0, Composer 2.10.3, Node.js 26.13.0, dan npm 11.20.0.
- Suite awal lulus 128 tes dan 1.996 assertion. `BusinessWorkflowTest` menambah pengujian alur penuh lima role, pembatalan, pencabutan sesi, snapshot usang, replay, konsistensi saldo dan riwayat, serta agregat dashboard dan laporan setelah arsip. `DesignManagementTest` menambah variasi rollback unggahan dan review. Matriks keterlacakan PRD §9 dan skenario demo disimpan di `docs/INTEGRATION_TESTING.md`.
- Delapan kasus regresi mereproduksi perubahan parsial ketika Eloquent menolak penyimpanan tanpa exception. `DesignManagement`, `OrderMaterialManagement`, dan `StockLedger` memeriksa hasil setiap penulisan terkait dan memicu rollback bila gagal. Unggahan membersihkan berkas baru saat rollback. Skema memakai 13 migration yang sudah ada. Data pengembangan dan berkas desain pengguna tidak digunakan dalam tes.
- `php artisan test --compact --do-not-cache-result` lulus 139 tes dan 2.960 assertion. Pint pada lima file PHP terkait, `git diff --check`, serta `npm.cmd run build` lulus. Audit 62 route menemukan 59 route internal dengan autentikasi dan middleware akun aktif, serta 54 route modul dengan policy/gate. Rollup WebAssembly 4.69.2 terkonfirmasi.
- `php artisan migrate:status` dan percobaan transaksi MariaDB baca-saja ditolak dengan `HY000/2002`. Status 13 migration `Ran` hingga batch 9 dan delapan tabel bisnis tetap merujuk checkpoint FR-10. Tidak ada migration atau seeder yang dijalankan pada `cetakhub`.
- Integrasi otomatis Tahap 10 berstatus `VERIFIED` untuk SQLite in-memory. Verifikasi ulang MariaDB berstatus `BLOCKED`, dan konkurensi InnoDB berstatus `NOT_STARTED`. Target berikutnya adalah Tahap 11 pada database terisolasi dengan dua koneksi independen.

### 2026-12-03 — Finalisasi Tahap 10 sebelum checkpoint Git

- Pengguna mengonfirmasi seluruh 31 skenario simulasi integrasi lima role melalui browser berhasil. Tahap 10 berstatus `VERIFIED` untuk verifikasi fungsional. Matriks PRD §9 dan batas cakupan diselaraskan di `docs/INTEGRATION_TESTING.md`.
- `migrate:status` pada snapshot transaksi baca-saja mengonfirmasi MariaDB 10.4.32, 13 migration `Ran` hingga batch 9 dan delapan tabel bisnis InnoDB. Audit 17 invariant menemukan nol penyimpangan pada rekonsiliasi saldo dan koreksi, kecocokan kebutuhan/pengeluaran, urutan desain dan produksi, arsip dan relasi. Terdapat satu Owner aktif. Audit hanya menggunakan agregat dan mengakhiri transaksi dengan `ROLLBACK`.
- `php artisan test --compact --do-not-cache-result` lulus 139 tes dan 2.960 assertion. Pint pada lima file PHP, `npm.cmd run build` dengan Vite 6.4.6 dan 61 modul, serta `git diff --check` lulus. Override Rollup WebAssembly 4.69.2 terkonfirmasi.
- Kandidat dari `b36397a` terdiri dari lima file tracked yang berubah dan dua file baru. Audit isi dan aturan Git ignore tidak menemukan kredensial operasional, database lokal, berkas desain privat, atau data pribadi dalam kandidat. Kontak, sandi, dan desain pada tes adalah fixture sintetis. Staging tetap kosong. Finalisasi mengubah dokumentasi dan tidak menjalankan migration atau mutasi data pengembangan.
- Target berikutnya adalah Tahap 11 Concurrency Testing InnoDB pada database terisolasi dengan dua koneksi independen. Seluruh skenario konkurensi di bagian 6 tetap tertunda.

### 2026-12-03 — Tahap 11 pengujian konkurensi InnoDB

- Baseline Git bersih pada `01c5cea` di `main` dan referensi lokal `origin/main`. Audit baca-saja mengonfirmasi MariaDB `10.4.32-MariaDB`, isolation level `REPEATABLE-READ`, 13 migrasi `Ran` sampai batch 9 dan delapan tabel bisnis InnoDB. `route:list --except-vendor` menampilkan 62 route.
- Menambahkan runner, pekerja CLI, fixture sintetis, suite transaksi dan audit invariant di `tests/Concurrency`. Menambahkan guard regresi di `tests/Unit/InnoDbIsolationTest.php`, contoh konfigurasi tanpa sandi dan dokumentasi. Runner memasang PDO `mysql` setelah guard skema, hak akses dan probe development lulus. Disk desain dipisah per run di `storage/framework/testing`.
- Setup disetujui. Pemberian hak pada server XAMPP pengembangan terputus dengan `2006`, kemudian memberi `1030` setelah layanan dijalankan kembali atas persetujuan pengguna. `migrate:status` pengembangan tetap menunjukkan 13 migrasi hingga batch 9. Instance MariaDB khusus pengujian pada port `33317` memakai data baru di workspace dan akun terbatas. `check` lulus, dan 13 migrasi maju diterapkan pada skema pengujian. Tidak ada migration atau pengujian mutasi di skema pengembangan.
- `--innodb stock` lulus kedua urutan. Pasangan worker `149/150` dan `151/152` memberi bukti `1205` saat holder masih aktif. Setelah retry, hanya pemenang tercatat untuk setiap perebutan. Saldo masing-masing `20.000`, satu pengeluaran, dan satu `waiting_queue`; pesanan yang kalah tetap `waiting_material`. `--innodb suite` lulus 49 kasus tanpa kegagalan atau skip. `--innodb audit` menemukan nol penyimpangan pada 14 invariant.
- Uji terkontrol memberi `1213/40001` pada worker `205`, yang kemudian berhasil pada percobaan kedua tanpa jurnal dan riwayat ganda. Worker `203` gagal setelah tiga `1205` sesuai batas. Unggahan yang memperoleh `1205` melakukan satu percobaan dan file barunya dibersihkan. Penurunan role Owner juga menunjukkan retry `1213` dan pemeriksaan actor ulang. Harness dikoreksi untuk menerima retry sah dan mengharapkan penolakan status aktual saat pembatalan lebih dulu. Tidak ada perubahan service atau migration.
- `php artisan test --filter=InnoDbIsolationTest --do-not-cache-result` lulus 21 tes dan 52 assertion. Suite default `php artisan test --compact --do-not-cache-result` lulus 160 tes dan 3.012 assertion. Pint untuk file PHP terkait, `git diff --check` dan `npm.cmd run build` lulus. Build Vite 6.4.6 memuat 61 modul dan Rollup WebAssembly tetap 4.69.2.
- Tahap 11 berstatus `VERIFIED` untuk MariaDB InnoDB. MySQL belum diuji. Keputusan setup, matriks hasil, cara menjalankan ulang, dan prosedur cleanup tercatat di [docs/CONCURRENCY_TESTING.md](docs/CONCURRENCY_TESTING.md). Target berikutnya adalah Tahap 12 Review Keamanan dan Kualitas Kode.

### 2026-12-03 — Finalisasi Tahap 11 sebelum checkpoint Git

- Pengguna mengonfirmasi sembilan dari sembilan smoke test aplikasi pengembangan lulus. Status terkini FR-02–FR-05 dinaikkan ke `VERIFIED`. FR-06–FR-08 tetap `VERIFIED` dengan bukti konkurensi yang diselaraskan.
- `migrate:status` dijalankan di dalam transaksi baca-saja `cetakhub` dan dikonfirmasi silang dengan daftar file migration. Semua 13 migration `Ran` hingga batch 9. MariaDB `10.4.32-MariaDB` memakai `REPEATABLE-READ`, delapan tabel bisnis InnoDB, dan satu Owner aktif. Tujuh belas pemeriksaan agregat menemukan nol penyimpangan. Pemeriksaan dikembalikan dengan `ROLLBACK` tanpa menulis data pengembangan.
- Bukti pengujian mencatat dua kasus perebutan stok dan 49 kasus suite lanjutan lulus pada MariaDB. `--innodb check` dan `--innodb audit` diulang dengan akun terbatas pada instance `33317`. Probe terhadap `cetakhub` ditolak dan seluruh 14 invariant pengujian kembali menunjukkan nol penyimpangan. MySQL belum diuji.
- Runner menolak semua SAPI selain `cli` sebelum bootstrap. Audit 62 route tidak menemukan endpoint runner. Probe HTTP loopback terhadap file runner mengembalikan 404 dengan body kosong. Prosedur menjalankan ulang dan shutdown MariaDB `33317` didokumentasikan. PID, listener loopback, path executable dan akses event shutdown diperiksa tanpa menghentikan instance. Error `1030` pada pemberian hak di server pengembangan masih belum diselesaikan. Setup parsial dipertahankan.
- Suite SQLite default lulus 160 tes dan 3.012 assertion. Isolasi lulus 21 tes dengan 52 assertion. Pint, `git diff --check`, dan `npm.cmd run build` lulus. Build menggunakan Vite 6.4.6, 61 modul, dan Rollup WebAssembly 4.69.2.
- Audit 20 kandidat dari `01c5cea` mencakup dua file tracked yang berubah dan 18 file baru. Konfigurasi lokal, data dan runtime MariaDB, dump, log, desain dan file sementara dikecualikan. Contoh konfigurasi `33317` tanpa sandi disertakan. Staging kosong. Tahap 11 siap untuk checkpoint Git. Target berikutnya tetap Tahap 12 Review Keamanan dan Kualitas Kode.

### 2026-12-03 — Tahap 12 review keamanan dan kualitas kode

- Mengonfirmasi checkpoint Git `def162e` dan baseline 160 tes serta 3.012 assertion. Mengelompokkan 12 temuan menurut severity di [docs/SECURITY_REVIEW.md](docs/SECURITY_REVIEW.md). Satu High, satu Medium, dan lima Low diperbaiki.
- Mengikat sesi ke hash kredensial, menyeragamkan batas byte bcrypt, menangani old input non-skalar pada tiga form, menghapus provisioning Admin dari seeder bawaan, membatasi nama internal unduhan, menonaktifkan route Storage yang tidak terpakai, dan menghilangkan kueri berulang pada riwayat desain. Tambahan regresi mencakup CSRF asli, escaping, dan halaman dengan 50 versi desain.
- Memeriksa 63 route termasuk 59 internal dan 54 dengan policy/gate, serta CSRF pada 32 route dengan method tulis. `migrate:status` dan metadata baca-saja menunjukkan 13 migration `Ran` hingga batch 9 dan delapan tabel bisnis InnoDB. Tidak ada perubahan skema, environment utama, atau data pengembangan.
- Suite final `php artisan test --compact --do-not-cache-result` lulus 173 tes dan 3.100 assertion pada SQLite in-memory. Pint dalam mode pemeriksaan dan `git diff --check` lulus. Staging kosong.
- Mengulang pemeriksaan dan suite InnoDB pada MariaDB terisolasi. Dua perebutan stok dan 49 skenario lanjutan lulus. Pemeriksaan akhir mengulang kedua skenario Owner dengan hasil lulus. Audit 14 invariant kembali menemukan nol penyimpangan. MySQL belum diuji dan error 1030 server pengembangan tetap tercatat.
- `composer check-platform-reqs` lulus. Audit Composer dan npm, termasuk scope production, melaporkan nol advisory melalui registry setelah akses jaringan diizinkan. Build Vite 6.4.6 lulus dengan 61 modul. Override Rollup WebAssembly 4.69.2 tetap aktif.
- Probe SQLite dengan 1.000 pesanan sintetis, 300 riwayat produksi dan 325 pergerakan stok mencatat 13 kueri dashboard dan 4/9/6 kueri laporan pesanan/stok/produksi. Laporan tetap paginated dan dua kueri yang diperiksa melalui EXPLAIN memakai indeks yang sudah ada.
- Pemeriksaan dan perbaikan otomatis Tahap 12 berstatus `VERIFIED`. Target berikutnya Tahap 13 Penyempurnaan UI/UX.

### 2026-12-03 — Finalisasi keamanan Tahap 12 sebelum checkpoint Git

- Merekam dua kegagalan regresi sebelum patch. Cookie staf lama masih mendapat HTTP 200 ketika akun dinonaktifkan lalu diaktifkan kembali melalui kedua route pengelolaan akun, dengan hash kata sandi tetap sama.
- Menambahkan `users.session_version`, menaikkannya saat akun beralih dari aktif ke nonaktif di transaksi akun, dan mencocokkannya pada semua route internal. Sesi yang sudah dicabut dan sesi sebelum rollout diminta login kembali. Regresi rollback memverifikasi status, versi, dan sesi lama tetap berlaku bila transaksi penonaktifan gagal.
- MariaDB InnoDB terisolasi hanya menerapkan satu migration maju. Kedua skenario Owner terakhir lulus dan audit 14 invariant kembali menemukan nol penyimpangan. Pemeriksaan baca-saja pengembangan mengonfirmasi migration baru masih `Pending`, dengan 13 migration sebelumnya `Ran` hingga batch 9.
- Suite final SQLite in-memory lulus 178 tes dan 3.196 assertion. Tiga variasi aktivasi ulang lulus dengan 85 assertion, termasuk penyimpanan sesi pada tabel SQLite. Pint dan `git diff --check` lulus.
- Menghapus Axios, bootstrap JavaScript dan template welcome bawaan yang tidak dipakai. Audit lockfile menunjukkan 27 paket dihapus, tanpa paket baru, perubahan versi, atau perubahan integritas paket tersisa. Build Vite 6.4.6 lulus dengan manifest CSS. Override Rollup WebAssembly tetap 4.69.2.
- Setelah finalisasi, sembilan dari 12 temuan ditangani. SEC-08 (asal kontak historis), SEC-09 (kesiapan deployment), dan SEC-11 (performa pada skala besar) tetap terbuka. Staging kosong. Target berikutnya checkpoint Git Tahap 12.

### 2026-12-03 — Audit checkpoint Git Tahap 12

- Mengaudit 33 path kandidat dari `def162e`, meliputi 27 perubahan, tiga penghapusan, dan tiga file baru. Pemeriksaan isi dan aturan ignore tidak menemukan kredensial operasional, environment lokal, data atau runtime MariaDB, desain privat, atau data pelanggan nyata di kandidat. Literal kredensial pada pengujian hanya masuk fixture sintetis pada database terisolasi. Kandidat layak untuk checkpoint lokal.
- Regression test ulang lulus 178 tes dan 3.196 assertion pada SQLite in-memory. `--innodb check` dan `--innodb audit` baca-saja mengonfirmasi isolasi MariaDB dan nol penyimpangan pada 14 invariant. Kedua skenario Owner tetap merujuk hasil finalisasi sebelumnya. Pint, `git diff --check`, dan build Vite lulus.
- Audit Composer lockfile dan npm untuk cakupan penuh dan tanpa dependensi dev melaporkan nol advisory. Composer juga melaporkan nol paket abandoned dan pemeriksaan platform pada PHP CLI 8.2.12 lulus. Pengecekan lockfile npm mengonfirmasi penghapusan 27 paket tanpa perubahan versi atau integritas paket yang tersisa.
- Bukti manual yang tercatat dari pengguna tetap 31/31 skenario browser Tahap 10 dan 9/9 smoke test Tahap 11. Uji browser finalisasi sesi Tahap 12 menunggu konfirmasi. Migration versi sesi tetap `Pending` pada pengembangan. Verifikasi HTTPS, server target, MySQL dan PHP 8.4 serta kendala MariaDB 1030 dicatat di bagian 6.
- Pemeriksaan baca-saja GitHub mengonfirmasi `main` menunjuk `def162e`. Kontak `ced808c` tetap dapat dijangkau melalui riwayat dan membutuhkan keputusan pemilik repositori sebelum distribusi lanjutan. Staging kosong. Target berikutnya Tahap 13 Penyempurnaan UI/UX.

### 2026-12-03 — Keputusan akhir checkpoint Tahap 12

- `php artisan migrate:status` dan pemeriksaan metadata baca-saja pada MariaDB pengembangan `cetakhub` mengonfirmasi seluruh 14 migration `Ran`. Migration versi sesi yang pada audit sebelumnya `Pending` kini tercatat di batch 10. Kolom `users.session_version` tersedia sebagai `BIGINT UNSIGNED NOT NULL DEFAULT 0`.
- Konfirmasi manual pengguna yang tercatat tetap 31/31 skenario browser Tahap 10 dan 9/9 smoke test Tahap 11. Belum ada konfirmasi uji browser Tahap 12 atau konfirmasi baru tentang asal dan izin penggunaan empat pasangan kontak `ced808c`. Nilai kontak lama tidak ditemukan di kandidat.
- Seluruh 33 path cocok dengan daftar audit. Pemeriksaan isi dan aturan ignore tidak menemukan file sensitif, kredensial operasional, atau perubahan di luar daftar. Kandidat layak untuk commit lokal. Push disarankan ditunda sampai pemilik repositori menentukan penanganan SEC-08. `HEAD` dan `main` di GitHub masih menunjuk `def162e`. Staging tetap kosong.
- Regresi SQLite in-memory pada pemeriksaan akhir kembali lulus 178 tes dan 3.196 assertion. `git diff --check` lulus.
- Verifikasi HTTPS dan server target, MySQL, PHP 8.4, serta performa pada skala besar tetap terbuka. Kendala pemberian hak pada MariaDB XAMPP 1030 masih terpisah. Tahap 13 tetap menjadi target berikutnya dan belum dimulai.

### 2026-12-03 — Konfirmasi data dummy dan kesiapan push Tahap 12

- Pengguna mengonfirmasi empat pasangan kontak di `ced808c` adalah data dummy. SEC-08 ditutup berdasarkan konfirmasi tersebut. Kandidat 33 path siap untuk commit lokal dan push biasa ke `origin/main`. SEC-09 dan SEC-11 tetap terbuka. Staging masih kosong dan Tahap 13 belum dimulai.

### 2026-12-04 — Pemulihan MariaDB XAMPP dan kelanjutan Tahap 13

- Pengguna melaporkan startup MariaDB terhenti saat membaca tabel privilege `mysql.db`, dengan indeks `db.MAI` rusak, `aria_chk` gagal membaca definisi indeks, dan error checkpoint Aria. Menurut laporan pengguna, pemulihan dilakukan setelah backup fisik dengan startup sementara tanpa grant tables dan jaringan, lalu koneksi named pipe Windows. `REPAIR TABLE mysql.db USE_FRM` melaporkan Wrong CRC pada datapage 1–21 dengan status akhir OK. `CHECK TABLE mysql.db` berstatus OK.
- Pengguna mengonfirmasi 14 pemeriksaan pemulihan lulus, termasuk shutdown mode recovery, startup normal, phpMyAdmin, database `cetakhub`, login/dashboard, integritas pelanggan/pesanan/persediaan, hak akun yang diperiksa, dan backup SQL pascapemulihan. Pemeriksaan ulang aplikasi pada transaksi baca-saja mendapatkan MariaDB 10.4.32 dan 14 migration `Ran` hingga batch 10. Akar kerusakan fisik belum diketahui. Error historis `1030` saat pemberian privilege belum diuji ulang, dan uji sesi browser Tahap 12 masih menunggu konfirmasi.
- `HEAD`, referensi lokal `origin/main`, dan GitHub `main` terkonfirmasi di `fe42cf7`. Perubahan Tahap 13 yang sudah tersedia, termasuk shell, tema, komponen, halaman dan tes UI, dipertahankan. Kelanjutan menyelaraskan umpan balik form, merapikan kontainer tabel agar label tersembunyi tidak memicu overflow, dan mempertahankan label versi desain yang diverifikasi suite.
- Baseline 178 tes dan 3.196 assertion lulus. Suite akhir lulus 187 tes dan 3.304 assertion di SQLite in-memory. Pint, `git diff --check`, pemeriksaan route dan build Vite lulus. Chrome headless memeriksa 39 halaman sintetis pada enam viewport, sebanyak 234 render tanpa overflow atau error konsol. Fokus, Escape, fallback tanpa JS, validasi dan konfirmasi diuji sesuai cakupan di panduan UI.
- Tahap 13 berstatus `IMPLEMENTED` dengan verifikasi otomatis dan browser sintetis. Acceptance testing dan checkpoint Git masih tertunda. Tidak ada perubahan backend, migration, atau dependensi. Tahap 14 Data Demo dan Dokumentasi menjadi target setelah kedua langkah tersebut.

### 2026-12-04 — Finalisasi Tahap 13 sebelum checkpoint Git

- Pengguna mengonfirmasi seluruh 13 skenario acceptance `UI-01`–`UI-13` lulus dan tidak melaporkan masalah UI. Hasil per skenario dicatat di `docs/UI_UX_REVIEW.md`. Status Tahap 13 berubah dari `IMPLEMENTED` menjadi `VERIFIED`.
- Pengguna juga mengonfirmasi penggantian kata sandi, penolakan kata sandi lama, pencabutan sesi pada browser lain, penolakan akun nonaktif, dan penolakan sesi lama setelah akun diaktifkan kembali. Hasil ini melengkapi bukti browser Tahap 12 dan dicatat terpisah di `docs/SECURITY_REVIEW.md`. SEC-09 dan SEC-11 tetap terbuka.
- Suite SQLite in-memory kembali lulus 187 tes dan 3.304 assertion. Pint, build Vite, `git diff --check` dan audit route lulus. Terdapat 63 route termasuk route health, dengan 59 route internal dan 54 route bermiddleware policy atau gate. Finalisasi mengubah dokumentasi saja. Bukti pengujian Chrome headless tetap mengacu pada 234 render Tahap 13.
- `migrate:status` dalam snapshot transaksi baca-saja mengonfirmasi MariaDB 10.4.32 dan 14 migration `Ran` hingga batch 10. Delapan tabel bisnis memakai InnoDB, satu Owner aktif tersedia, kolom versi sesi terkonfirmasi, dan 17 pemeriksaan invariant mencatat nol penyimpangan. Transaksi audit diakhiri dengan `ROLLBACK`.
- Audit kandidat dari `fe42cf7` mencakup 38 file tracked diubah, 22 file baru dan nol penghapusan. Kandidat bertambah satu file tracked karena hasil uji sesi dicatat di laporan keamanan. Berkas lokal dan artefak browser berada di luar kandidat. Staging kosong.
- Tahap 13 siap untuk checkpoint Git. Tahap 14 Data Demo dan Dokumentasi menjadi target setelah checkpoint berhasil.

### 2026-12-04 — Implementasi Tahap 14 Data Demo dan Dokumentasi

- Checkpoint Tahap 13 `0cedd71` terkonfirmasi di `HEAD`, `origin/main` lokal dan `main` GitHub. Baseline bersih dan 187 tes SQLite dengan 3.304 assertion lulus.
- Tambah template environment demo, command interaktif dengan pemeriksaan target baca-saja, generator dan audit invariant. Runtime `storage/demo/` terpisah dan diabaikan Git. Migration serta `DatabaseSeeder` bawaan tetap sama.
- Suite akhir lulus 201 tes, 3.493 assertion, dan 20 invariant dataset sintetis. Build Vite, Pint, 63 route dan pemeriksaan diff lulus. Snapshot baca-saja MariaDB development 10.4.32 mengonfirmasi 14 migration `Ran` hingga batch 10.
- README, panduan setup dan role, dokumentasi proyek, empat diagram Mermaid, skenario presentasi, dan 16 tangkapan layar sintetis tersedia. Provisioning database, dataset MariaDB demo, dan simulasi manual masih tertunda. Tahap 14 berstatus `IMPLEMENTED`.
- Kandidat checkpoint mencakup 4 file tracked diubah, 35 file baru dan nol penghapusan. Kandidat berisi template tanpa kredensial, kode dan tes, dokumentasi, dan 16 gambar sintetis. Staging kosong.

### 2026-12-04 — Provisioning dan migration MariaDB demo

- Pengguna menyetujui provisioning demo. Konfirmasi backup SQL development pascapemulihan tercatat pada Tahap 13. Audit awal mengonfirmasi MariaDB XAMPP 10.4.32 di `127.0.0.1:3306` berjalan dalam mode normal, `mysql.db` dapat dibaca, dan target demo belum ada.
- Buat skema `cetakhub_demo` dengan `utf8mb4_unicode_ci` dan akun `cetakhub_demo` untuk `127.0.0.1`. Hak yang diberikan adalah `SELECT`, `INSERT`, `UPDATE`, `DELETE`, `CREATE`, `ALTER`, `INDEX`, dan `REFERENCES` pada skema demo. Hak global efektif dan `GRANT OPTION` tidak ada. Probe `USE cetakhub` dan `USE cetakhub_testing` pada server target masing-masing ditolak dengan `1044`.
- `.env.demo` dibuat dari template dengan kunci dan sandi database acak khusus demo. Runtime dan cookie terpisah. ACL Windows pada konfigurasi dan runtime dibatasi. Git mengabaikan keduanya. Guard menolak percobaan override `DB_URL` dan `APP_CONFIG_CACHE`.
- `seed-demo --check` mengonfirmasi target demo dari `0/14` menjadi `14/14` setelah migration maju. Semua migration demo `Ran` pada batch 1, delapan tabel bisnis InnoDB kosong, dan direktori desain kosong. Development tetap `14/14 Ran` hingga batch 10 dengan jumlah baris kedelapan tabel bisnis sama sebelum dan sesudah.
- Generator interaktif diserahkan kepada pengguna untuk mengisi lima kata sandi. Pembuatan dataset, pemeriksaan HTTP demo, dan simulasi manual masih tertunda. Tahap 14 berstatus `IMPLEMENTED`.

### 2026-12-04 — Finalisasi teknis Tahap 14

- PHP dari akun Windows pengguna sempat menerima `Permission denied` saat membaca `.env.demo`. ACL awal hanya mencakup SYSTEM, Administrators, dan akun sandbox provisioning. Pengguna memberi `Read` pada file dan `Modify` pada `storage/demo` beserta turunannya dari PowerShell Administrator. Seluruh 11 lokasi runtime berhasil diproses. `is_readable` dan `is_writable` bernilai `true` di PowerShell biasa, dan `seed-demo --check` lulus untuk `cetakhub_demo` dengan 14 migration. [Troubleshooting Windows](docs/DEMO_SETUP.md#troubleshooting-izin-windows)
- Audit snapshot MariaDB demo mencakup 18 invariant bisnis dan 11 kelompok tambahan. Semua lulus. Saldo, jurnal, pengeluaran bahan, versi dan 23 file desain privat, urutan produksi, dashboard lima role, serta tiga laporan direkonsiliasi. Jumlah fixture awal hanya dicatat sebagai pembanding. Akses dari akun demo ke skema development dan konkurensi ditolak dengan `1044` pada server target.
- Development tetap dapat diakses dengan 14 migration `Ran` dan jumlah baris pada delapan tabel bisnis sama dengan snapshot sebelum provisioning. Audit database dilakukan dalam transaksi baca-saja. Dataset demo dipertahankan.
- Suite lulus 201 tes dan 3.493 assertion. Audit SQLite memeriksa 20 invariant. Pint, build Vite, diff, dan 63 route lulus. Kandidat dari `0cedd71` tetap 4 file diubah, 35 baru, 0 dihapus. Empat diagram dan 16 gambar sintetis diaudit. Render Mermaid di GitHub belum diperiksa. Staging kosong.
- `DEMO-01` lulus. Tahap 14 tetap `IMPLEMENTED` sampai hasil manual `DEMO-02`–`DEMO-06` terkonfirmasi. [Checklist acceptance](docs/DEMO_SCENARIO.md#checklist-acceptance-tahap-14)

### 2026-12-04 — Penutupan acceptance Tahap 14

- Pengguna mengonfirmasi langsung bahwa keenam skenario `DEMO-01`–`DEMO-06` telah dijalankan dan semuanya lulus. Tahap 14 berstatus `VERIFIED` dan siap untuk checkpoint Git.
- Pembaruan ini mencatat hasil acceptance di dokumentasi. Bukti regresi dan audit teknis tetap mengacu pada finalisasi sebelumnya. Daftar kandidat cocok satu per satu dengan 39 path yang telah diaudit dari `0cedd71` dan staging kosong.
- Tahap 15 Final Release dan Presentasi menjadi target setelah checkpoint Tahap 14 berhasil.

## 8. Format pencatatan pekerjaan selanjutnya

Tambahkan entri terbaru setelah setiap tugas; pertahankan log historis. Perbarui tabel di atas, tanggal terakhir, dan satu tugas berikutnya. Jangan mencantumkan secret atau data pelanggan nyata.

```text
### YYYY-MM-DD — [modul/tugas]
- Target dan FR:
- Status sebelum → sesudah:
- File dibuat/diubah:
- Migration/schema:
- Perintah/test yang dijalankan dan hasil aktual:
- Batas pengujian/kendala:
- Keputusan yang disetujui (jika ada):
- Langkah berikutnya:
```
