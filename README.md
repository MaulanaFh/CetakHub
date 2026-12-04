# CetakHub

CetakHub adalah aplikasi web untuk mengelola pesanan percetakan dari pencatatan pelanggan hingga produksi selesai. Proyek ini dibuat untuk tugas akhir Pengembangan Aplikasi Web. CetakHub membantu tim yang sebelumnya mencatat revisi desain, kebutuhan bahan, dan progres produksi secara terpisah untuk melihat alur pekerjaan dan riwayatnya di satu tempat.

## Fitur dan pengguna

CetakHub mencakup login, pengelolaan akun, pelanggan dan pesanan, revisi desain privat, persediaan dan jurnal stok, tahapan produksi, dashboard, serta tiga laporan operasional.

| Role | Tanggung jawab |
|---|---|
| Owner | Memantau operasi, membaca laporan, dan mengelola akun. |
| Admin | Mengelola pelanggan dan pesanan, mencatat keputusan desain, dan mengelola akun staf sesuai policy. |
| Designer | Memulai desain, mengunggah versi, dan menindaklanjuti catatan revisi. |
| Inventory | Mengelola bahan dan jurnal, mencatat kebutuhan, serta mengonfirmasi pengeluaran. |
| Production | Mengunduh desain final dan menjalankan cetak, finishing, serta penyelesaian. |

## Teknologi dan prasyarat

- Laravel 12, Blade, Tailwind CSS 4, JavaScript lokal, dan Vite 6.
- PHP CLI dan Composer 2. Manifest menerima PHP `^8.2`. PHP 8.2.12 adalah versi yang diuji pada proyek ini. Target PRD adalah PHP 8.4 dan belum diuji. Siapkan extension yang diminta Composer serta `pdo_mysql`, `pdo_sqlite`, dan `fileinfo`.
- Node.js dan npm untuk build. Node.js 26.13.0 dan npm 11.20.0 dipakai pada verifikasi. Lockfile mempertahankan override Rollup WebAssembly 4.69.2.
- MariaDB 10.4.32 dengan InnoDB telah diverifikasi. MySQL belum diuji. Suite otomatis default memakai SQLite in-memory.

Di PowerShell gunakan `npm.cmd` jika kebijakan sistem memblokir `npm.ps1`. Perintah di bawah menggunakan PowerShell dari root repository.

## Instalasi baru

1. Ambil source dan instal dependency dari lockfile.

   ```powershell
   git clone https://github.com/MaulanaFh/CetakHub.git
   Set-Location CetakHub
   composer install
   composer check-platform-reqs
   npm.cmd ci
   ```

2. Buat `.env` untuk instalasi baru. Isi koneksi ke skema development `cetakhub` yang disiapkan administrator, dengan akun database lokal yang sesuai. Gunakan `DB_CONNECTION=mysql` untuk MariaDB sesuai konfigurasi proyek. Isi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`. Kosongkan `DB_URL` bila memakai field tersebut.

   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   php artisan migrate:status
   php artisan migrate
   php artisan migrate:status
   ```

   Pada skema baru, status awal dapat menunjukkan tabel migration belum ada. Verifikasi bahwa target adalah database baru yang dimaksud sebelum migration maju.

3. Buat satu Owner awal dengan prompt terminal tersembunyi. Masukkan nama, email unik, dan kata sandi minimal delapan karakter. Akun berikutnya dibuat melalui **Pengguna** sesuai policy.

   ```powershell
   php artisan cetakhub:create-owner
   ```

4. Bangun aset dan jalankan server loopback. Buka [login lokal](http://127.0.0.1:8000/login). Gunakan `npm.cmd run dev` di terminal lain bila memerlukan pemantauan perubahan aset saat pengembangan.

   ```powershell
   npm.cmd run build
   php artisan serve --host=127.0.0.1 --port=8000
   ```

### Repository yang sudah digunakan

Gunakan `.env`, `APP_KEY`, dan data yang sudah tersedia. Setelah memperbarui source, tinjau `php artisan migrate:status`, pasang ulang dependency bila lockfile berubah, lalu jalankan migration maju yang tertunda pada target yang sudah diverifikasi dan bangun ulang aset. Akun Owner yang sudah ada dapat langsung masuk melalui halaman login.

## Pengujian dan demo

```powershell
php artisan test --compact --do-not-cache-result
php vendor/bin/pint --test
npm.cmd run build
```

Bootstrap menolak konfigurasi pengujian di luar SQLite in-memory. Pengujian dua koneksi InnoDB memakai instance terpisah. Demo menggunakan skema dan akun `cetakhub_demo`, konfigurasi `.env.demo`, serta runtime privat tersendiri. Ikuti prosedur persetujuan provisioning di panduan demo.

| Dokumentasi | Isi |
|---|---|
| [Panduan pengguna](docs/USER_GUIDE.md) | Cara menjalankan pekerjaan sesuai role dan membaca pesan penolakan. |
| [Dokumentasi teknis](docs/TECHNICAL_DOCUMENTATION.md) dan [database](docs/DATABASE_DOCUMENTATION.md) | Arsitektur, transaksi, keamanan, skema, ERD, dan diagram workflow. |
| [Setup demo](docs/DEMO_SETUP.md) dan [skenario presentasi](docs/DEMO_SCENARIO.md) | Isolasi, generator sintetis, rundown 10–15 menit, dan fallback. |
| [Ringkasan pengujian](docs/TESTING_SUMMARY.md) | Bukti dan tautan ke laporan integrasi, konkurensi, keamanan, serta UI/UX. |
| [Tangkapan layar](docs/screenshots/README.md) | Lima dashboard dan halaman operasional dengan data sintetis. |
| [Batasan](docs/KNOWN_LIMITATIONS.md), [PRD](PRD.md), dan [progres](PROGRESS.md) | Cakupan MVP dan verifikasi yang masih tertunda. |

CetakHub adalah MVP untuk demonstrasi. Penggunaan publik memerlukan verifikasi deployment, HTTPS, runtime target, dan performa yang dicatat dalam batasan proyek.
