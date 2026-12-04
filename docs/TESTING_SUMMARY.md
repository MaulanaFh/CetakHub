# Ringkasan pengujian CetakHub

## Bukti Tahap 14 · 4 Desember 2026

| Pemeriksaan | Hasil |
|---|---|
| Suite unit dan feature SQLite in-memory | Finalisasi lulus 201 tes dan 3.493 assertion, sama dengan baseline Tahap 14. Sebelum penambahan generator, baseline lulus 187 tes dan 3.304 assertion. |
| Pengujian generator | 14 kasus baru mencakup penolakan target development, konkurensi, production dan pengalihan koneksi sebelum akses DB. Cakupan juga meliputi konfigurasi runtime, akun efektif, lima role dan hashing, variasi data, rerun, rollback database, kompensasi file, serta `DatabaseSeeder` bawaan tanpa data demo. |
| Dataset SQLite | Dibentuk melalui service bisnis pada SQLite `:memory:` dengan desain pada disk palsu terisolasi. Semua 20 pemeriksaan invariant lulus tanpa penyimpangan. |
| Pemeriksaan kode dan aset | Finalisasi lulus Pint `--test`, `npm.cmd run build`, dan `git diff --check`. `php artisan route:list` tetap menghasilkan 63 route, termasuk health check. |
| Database development | Transaksi baca-saja pada `cetakhub` mengonfirmasi 14 migration `Ran` hingga batch 10 pada MariaDB 10.4.32. Jumlah baris delapan tabel bisnis sama dengan snapshot awal sebelum provisioning. Perbandingan agregat mendukung isolasi operasi demo. |
| Render browser sintetis | Edge 158 menghasilkan 16 tangkapan layar tanpa error konsol. Lima dashboard, login kosong, halaman modul, dan tampilan mobile diaudit ulang. Gambar berasal dari SQLite sintetis. [Tangkapan layar](screenshots/README.md) |
| Database demo | Akun `cetakhub_demo` melalui loopback melihat 14 migration `Ran` dan delapan tabel bisnis InnoDB. Akses ke `cetakhub` dan `cetakhub_testing` ditolak dengan kode `1044` pada server yang sama. Guard `--check` lulus pada dataset yang sudah terisi. |
| Acceptance demo MariaDB | Pengguna mengonfirmasi langsung telah menjalankan `DEMO-01`–`DEMO-06` dan seluruh 6 skenario lulus. Hasil regresi dan audit MariaDB mengacu pada finalisasi teknis sebelumnya. [Checklist acceptance Tahap 14](DEMO_SCENARIO.md#checklist-acceptance-tahap-14) |

Dataset yang dibangkitkan di SQLite memuat lima akun aktif, 15 pelanggan dengan dua arsip, 30 pesanan dengan tiga arsip, 23 revisi beserta 23 PDF privat, 14 bahan, 34 kebutuhan, 41 jurnal stok, dan 37 entri riwayat produksi. Distribusi pesanan ialah 4 baru, 4 proses desain, 3 menunggu persetujuan, 4 menunggu bahan, 3 siap produksi, 4 dalam produksi, 6 selesai, dan 2 dibatalkan. Bahan terdiri dari 9 stok aman, 3 rendah termasuk satu tepat pada minimum, dan 2 habis. Audit membandingkan riwayat, waktu, peran, perubahan stok, file, dan hasil query dashboard serta ketiga laporan dengan sumber datanya. [Panduan demo dan interpretasi hasil](DEMO_SETUP.md)

### Audit dataset aktual MariaDB

Snapshot baca-saja memeriksa 18 invariant bisnis dari audit generator dan 11 kelompok tambahan, dengan nol penyimpangan. Pemeriksaan bisnis meliputi saldo dan rantai jurnal tiga desimal, koreksi, kebutuhan dan pengeluaran, versi dan approval desain, arsip, pelaku, kronologi, serta urutan produksi. Pemeriksaan tambahan mencakup koneksi dan hak efektif, dua penolakan lintas skema, migration, engine InnoDB, disk privat, metadata dan MIME file, dashboard, serta tiga laporan. Agregat laporan dibandingkan dengan sumber pada rentang 30 hari yang sama. Jumlah fixture awal dicatat sebagai pembanding saat snapshot dan dapat berubah melalui transaksi yang sah.

Snapshot aktual kebetulan sama dengan jumlah fixture awal. Ada 26 pengeluaran terkait 13 pesanan, satu koreksi, dan 23 PDF privat dengan metadata lengkap tanpa file yatim. Dashboard mencatat 22 pesanan aktif untuk Owner dan Admin, 11 pekerjaan desain, 4 pesanan menunggu bahan, dan 7 pekerjaan produksi aktif. Laporan 30 hari memuat 30 pesanan, 41 pergerakan stok, serta 37 aktivitas produksi pada 13 pesanan unik.

## Bukti historis dari checkpoint sebelumnya

| Tahap | Lingkup yang dikonfirmasi |
|---|---|
| 10 — Integrasi | Pengguna melaporkan 31 dari 31 simulasi browser lintas role berhasil. Snapshot development melalui pembacaan 17 invariant menemukan nol penyimpangan. [Laporan integrasi](INTEGRATION_TESTING.md) |
| 11 — Konkurensi | 51 skenario MariaDB InnoDB lulus, termasuk lock wait, deadlock, retry dan rollback file. Audit 14 invariant skema pengujian menemukan nol penyimpangan. Pengguna juga mengonfirmasi sembilan smoke test development lulus. [Laporan konkurensi](CONCURRENCY_TESTING.md) |
| 12 — Review keamanan | Sepuluh dari 12 temuan ditutup dan dua tetap terbuka. Pengguna mengonfirmasi lima dari lima tes sesi browser lulus, termasuk perubahan kata sandi, penolakan kata sandi lama, pencabutan sesi lain, larangan akun nonaktif dan penolakan sesi lama setelah reaktivasi. [Review keamanan](SECURITY_REVIEW.md) |
| 13 — UI/UX | Pengguna mengonfirmasi 13 dari 13 skenario acceptance lulus. Bukti responsif mencakup 234 render Chrome headless dari 39 sampel pada enam viewport. [Review UI/UX](UI_UX_REVIEW.md) |

Angka per checkpoint mencakup pengujian ulang. Verifikasi SQLite, MariaDB InnoDB, dan browser memiliki cakupan berbeda. Status SEC-09, SEC-11, PHP 8.4, MySQL, server target, HTTPS, performa skala besar dan kendala MariaDB tercatat terpisah. [Batasan CetakHub](KNOWN_LIMITATIONS.md)
