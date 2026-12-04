# Menyiapkan lingkungan demo

Lingkungan demo menghasilkan data sintetis sendiri. Gunakan [skenario presentasi](DEMO_SCENARIO.md) setelah target dan dataset diverifikasi.

| Lingkungan | Target dan runtime |
|---|---|
| Development | `cetakhub`, `.env`, storage development, HTTP 8000 bila memakai perintah di README. |
| Konkurensi | `cetakhub_testing` pada instance pengujian dan `.env.innodb`. |
| Otomatis default | SQLite `:memory:` dengan konfigurasi PHPUnit. |
| Demo | Skema dan akun `cetakhub_demo`, `.env.demo`, cookie `cetakhub_demo_session`, runtime `storage/demo/`, HTTP loopback 8014. |

## Prasyarat dan persetujuan provisioning

Siapkan PHP, Composer, Node.js dan MariaDB sesuai [README](../README.md). Administrator basis data perlu menyetujui pembuatan skema baru `cetakhub_demo` pada MariaDB yang dapat diakses lewat `127.0.0.1`. Gunakan charset `utf8mb4`, collation `utf8mb4_unicode_ci`, dan engine default InnoDB. Setelah persetujuan, administrator membuat akun lokal khusus bernama `cetakhub_demo` dengan kata sandi acak yang disimpan secara lokal, lalu membatasi haknya pada skema demo. Generator memeriksa nama akun efektif dari koneksi.

Hak untuk migration maju mencakup pembacaan metadata dan DDL yang dipakai migration proyek seperti `CREATE`, `ALTER`, `INDEX`, dan `REFERENCES`. Aplikasi membutuhkan `SELECT`, `INSERT`, `UPDATE`, dan `DELETE` pada skema demo. Tindakan server seperti `CREATE USER`, `GRANT`, penggantian konfigurasi, atau recovery memerlukan persetujuan.

Provisioning workspace CetakHub selesai pada 4 Desember 2026. Target demo memiliki 14 migration `Ran` dan dataset aktual telah tersedia. Gunakan pemeriksaan `--check` sebelum membuka demo yang sudah terisi. Langkah pembuatan konfigurasi, migration, dan generator di bawah ditujukan untuk instalasi baru dengan target demo kosong. [PROGRESS.md](../PROGRESS.md)

## File lokal dan runtime

1. Pada setup demo baru, salin [.env.example.demo](../.env.example.demo) ke `.env.demo`. Pertahankan target database, akun, cookie, dan URL demo. Isi `DB_PASSWORD` dengan kredensial lokal akun demo setelah tersedia. `DB_URL` tetap kosong. `.env.demo` dan `storage/demo/` diabaikan Git.

   ```powershell
   Copy-Item .env.example.demo .env.demo
   $demoDirectories = @(
       'storage/demo/app/designs', 'storage/demo/app/private',
       'storage/demo/framework/cache/data', 'storage/demo/framework/sessions',
       'storage/demo/framework/views', 'storage/demo/logs'
   )
   New-Item -ItemType Directory -Force -Path $demoDirectories | Out-Null
   ```

2. Gunakan terminal khusus demo. Pastikan variabel yang diwariskan seperti `APP_KEY`, `DB_URL`, atau `APP_CONFIG_CACHE` tidak mengalihkan konfigurasi demo. Aplikasi menolak konfigurasi cache, symlink direktori runtime, konfigurasi file yang tidak sesuai, serta ketidakcocokan kunci dan sandi database terhadap `.env.demo`. Kunci, cookie, session file, cache file, log, view cache, serta desain privat terpisah dari development.

3. Buat kunci hanya untuk instalasi demo baru. `--check` memeriksa target efektif dan menghitung migration yang tersedia dengan pembacaan basis data serta daftar berkas privat. Jalankan migration maju hanya setelah target terkonfirmasi dan persetujuan provisioning tersedia.

   ```powershell
   php artisan key:generate --env=demo
   php artisan cetakhub:seed-demo --env=demo --check
   php artisan migrate --env=demo
   php artisan migrate:status --env=demo
   php artisan cetakhub:seed-demo --env=demo --check
   ```

   Status setelah migration diharapkan menunjukkan 14 migration `Ran`. Pemeriksaan target menolak skema development, skema konkurensi, akun lain, konfigurasi production, `DB_URL`, serta port instance konkurensi yang diketahui.

## Buat dataset dan jalankan demo

```powershell
php artisan cetakhub:seed-demo --env=demo
npm.cmd run build
php artisan serve --env=demo --host=127.0.0.1 --port=8014 --no-reload
```

Generator menampilkan target dan meminta konfirmasi sebelum menulis. Lima akun dibuat dari prompt kata sandi dan konfirmasi yang disembunyikan. Gunakan kata sandi yang memenuhi validasi aplikasi dan simpan di pengelola sandi lokal. Akun dapat dikenali dari alamat `owner@cetakhub.example`, `admin@cetakhub.example`, `designer@cetakhub.example`, `inventory@cetakhub.example`, dan `production@cetakhub.example`. Generator menyediakan Owner awal sehingga provisioning Owner biasa tidak diperlukan pada target demo.

Tanggal acuan default adalah hari ini di Asia/Jakarta. Gunakan `--date=YYYY-MM-DD` untuk mengulang tanggal pada skema demo kosong. Pilih tanggal mendekati hari presentasi agar tenggat dan periode laporan bawaan tetap relevan. Kode pesanan, hash, dan nama file internal dibuat baru untuk tiap instalasi.

Buka [login demo](http://127.0.0.1:8014/login). Gunakan `Ctrl+C` di terminal server untuk menghentikannya. Kembali ke development melalui terminal lain dan perintah loopback biasa pada [README](../README.md). Konfigurasi utama tetap digunakan oleh proses development.

## Troubleshooting izin Windows

`Permission denied` saat PHP membaca `.env.demo` dapat terjadi jika ACL hanya mengizinkan SYSTEM, Administrators, dan akun sandbox provisioning. Akun Windows yang menjalankan PowerShell biasa membutuhkan `Read` langsung pada `.env.demo` dan `Modify` pada runtime demo. Pengguna menerapkan perbaikan tersebut dari PowerShell Administrator dan melaporkan 11 lokasi runtime berhasil diproses.

Jika masalah yang sama terjadi, buka PowerShell Administrator di root repository. Ganti placeholder dengan akun dari keluaran `whoami` pada terminal PowerShell biasa yang menjalankan PHP. Terapkan hanya pada dua lokasi demo berikut.

```powershell
$demoWindowsUser = '<KOMPUTER-ATAU-DOMAIN>\<AKUN_WINDOWS>'
icacls '.env.demo' /grant "${demoWindowsUser}:R"
icacls 'storage\demo' /grant "${demoWindowsUser}:(OI)(CI)M" /T /C
```

Pertahankan ACL yang sudah berfungsi dan hindari grant kepada `Everyone`. Buka kembali terminal biasa dan verifikasi akses serta target.

```powershell
php -r "var_dump(is_readable('.env.demo'), is_writable('storage/demo'));"
php artisan cetakhub:seed-demo --env=demo --check
```

Pengguna mengonfirmasi kedua nilai `true`, target `cetakhub_demo`, dan migration `14/14` pada terminal biasa. Pemeriksaan `--check` dapat diulang pada dataset terisi.

### Rerun, file dan backup

Generator hanya berjalan ketika kedelapan tabel bisnis dan disk desain demo kosong. Tabel infrastruktur seperti `migrations` dapat sudah terisi. Advisory lock server menolak generator demo lain yang berjalan bersamaan. Jalankan generator sebelum membuka server demo atau menjalankan perintah lain yang menulis ke target tersebut. Transaksi mencakup pembuatan dataset dan audit sebelum commit. Desain dibentuk sebagai PDF valid pada disk sementara, dipublikasikan ke disk privat, dan file yang telah disalin oleh run itu dikompensasi jika terjadi exception.

Untuk memulai demonstrasi baru setelah dataset dipakai, minta administrator menyiapkan target demo kosong sesuai proses persetujuan terpisah. Simpan backup yang diperlukan dari skema demo dan desain privat sebelum tindakan penyiapan ulang. Hasil commit database dan filesystem tetap memerlukan inspeksi bila proses dihentikan paksa atau koneksi terputus saat commit. Tolak rerun sampai keadaan target diketahui. Artefak desain runtime tidak masuk Git.

Generator dan invariant awal telah diuji di SQLite in-memory. Audit baca-saja juga mengonfirmasi dataset aktual, isolasi akun, migration, integritas stok dan produksi, file privat, serta agregat dashboard dan laporan di MariaDB demo. Pengguna mengonfirmasi keenam skenario acceptance manual lulus. [Checklist acceptance](DEMO_SCENARIO.md#checklist-acceptance-tahap-14) · [Ringkasan pengujian](TESTING_SUMMARY.md)
