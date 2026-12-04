# Penyempurnaan UI/UX CetakHub

Tahap 13, 3–4 Desember 2026. Acuan fungsional adalah PRD v1.1. Checkpoint Tahap 12 `fe42cf7` terkonfirmasi pada `HEAD`, referensi lokal `origin/main`, dan `refs/heads/main` di GitHub melalui `git ls-remote`. Tahap 13 berstatus `VERIFIED` untuk cakupan acceptance berikut.

## Audit awal dan desain

Layout awal memakai kombinasi CSS inline dan stylesheet yang terpisah. Sidebar memenuhi lebar layar pada perangkat sempit, tetapi belum memiliki drawer. Label tahap, status persediaan, status akun, dan status pesanan memakai gaya yang berbeda. Halaman error masih memakai tampilan bawaan Laravel. Perubahan Tahap 13 yang sudah tersedia saat dilanjutkan mencakup layout, ikon, token, komponen, dan sebagian besar halaman. Pekerjaan lanjutan memeriksa integrasi, melengkapi umpan balik, dan menjalankan ulang pengujian.

CetakHub memakai konsep dashboard SaaS operasional dengan tema terang, sidebar navy, dan wordmark cetak berbasis SVG lokal. Tipografi memakai `system-ui` dengan fallback lokal. Judul halaman, judul bagian, label form, dan nilai numerik memiliki ukuran dan bobot berbeda. Kartu memakai radius `0.875rem`, kontrol memakai radius `0.55rem`, dan panel memakai border serta bayangan tipis. Jarak antarbagian dan padding konten diatur bersama di `resources/css/app.css`.

| Token | Nilai | Pemakaian |
|---|---|---|
| Primer dan hover | `#4F46E5`, `#4338CA` | Tombol, fokus, tautan aktif, indikator |
| Sidebar | `#17243B` | Navigasi utama |
| Latar dan permukaan | `#F1F5F9`, `#FFFFFF` | Latar kerja dan panel |
| Teks utama dan sekunder | `#0F172A`, `#64748B` | Isi dan placeholder. Teks pendamping di permukaan berwarna memakai `#475569`. |
| Border | `#E2E8F0` | Pemisah dan panel. Kontrol masukan memiliki border yang lebih gelap. |
| Sukses, peringatan, bahaya | `#15803D`, `#B45309`, `#DC2626` | Dasar kategori status, pesan, dan aksi berisiko |

## Komponen dan layout

| Bagian | Implementasi |
|---|---|
| Dokumen dan shell | `layouts/base`, `layouts/app`, `layouts/navigation`, dan `layouts/feedback` berbagi metadata, aset Vite, navigasi sesuai policy, identitas akun, dan notifikasi. Fallback tanpa manifest memberi navigasi dan form yang tetap dapat dipakai. |
| Heading dan navigasi | `x-page-heading`, `x-breadcrumb`, `x-nav-link`, `x-brand`, `x-icon`. Menu aktif memiliki `aria-current` dan indikator visual. Semua ikon dekoratif dikeluarkan dari nama yang dibaca teknologi bantu. |
| Data dan status | `x-stat-card`, `x-badge`, `x-empty-state` serta kelas bersama untuk panel, tabel, grid, dan timeline. Statistik dan progress bar memakai data controller. |
| Form dan umpan balik | Kelas bersama untuk input, select, textarea, checkbox, tombol primer, sekunder, bahaya dan ghost, serta status disabled. Label terhubung dengan field. Field wajib mendapat indikator visual. `x-field-error` dan `x-alert` menampilkan umpan balik dari server. Konfirmasi lokal membaca `data-confirm` dari form atau tombol yang dikirim. |
| Tabel dan pagination | Header tabel menggunakan `scope`. Area tabel yang dapat digulir memiliki nama dan dapat difokuskan. View `pagination.app` mempertahankan URL paginator, filter, halaman aktif, dan tombol sebelumnya/berikutnya. |
| Error | Satu layout untuk 403, 404, 419, dan 500 dengan tautan ke route beranda. Status HTTP ditetapkan Laravel. Halaman produksi menggunakan pesan aman ketika debug dimatikan. |

Sidebar desktop selebar `15.75rem` atau sekitar 252 px pada ukuran font bawaan. Lebar di bawah `64rem` memakai drawer jika JavaScript tersedia. Tombol pembuka menyatakan keadaan lewat `aria-expanded`. Fokus masuk ketika dibuka, dibatasi pada navigasi saat drawer aktif, dan kembali ke tombol pembuka ketika ditutup. Escape, tombol tutup, dan klik area latar menutup drawer. Navigasi tetap terbuka dalam alur dokumen ketika JavaScript tidak tersedia. Form tetap memakai mekanisme submit HTML, dengan konfirmasi tambahan ketika JavaScript aktif.

Pada `48rem`, filter yang sesuai dapat beralih ke beberapa kolom. Pada `64rem`, shell beralih ke sidebar tetap dan konten. Pada `76rem`, pasangan panel dashboard dan detail produksi dapat tampil berdampingan. Kartu statistik memakai grid yang menyesuaikan lebar ruang yang tersedia.

## Halaman dan matriks role

| Role | Navigasi utama yang tersedia | Fokus dan tindakan |
|---|---|---|
| Owner | Dashboard, Pesanan, Pelanggan, Persediaan, Pergerakan Stok, Produksi, Laporan, Pengguna, Ganti kata sandi | Ringkasan lintas modul, tiga laporan, dan pengelolaan akun. Operasi bisnis dibaca sesuai policy. |
| Admin | Dashboard, Pesanan, Pelanggan, Persediaan, Pergerakan Stok, Produksi, Laporan, Pengguna, Ganti kata sandi | Tambah pesanan dari dashboard, kelola pelanggan/pesanan dan akun staf, serta catat keputusan desain. |
| Designer | Dashboard, Pesanan, Ganti kata sandi | Antrean, revisi, tenggat, unggah, dan riwayat desain yang diizinkan melalui detail pesanan. |
| Inventory | Dashboard, Pesanan, Persediaan, Pergerakan Stok, Laporan, Ganti kata sandi | Kebutuhan dan pengeluaran bahan, master bahan, stok masuk/keluar, koreksi, dan laporan persediaan. |
| Production | Dashboard, Pesanan, Persediaan, Pergerakan Stok, Produksi, Laporan, Ganti kata sandi | Antrean, desain final, timeline, perubahan tahap, dan laporan produksi. |

| Modul | Halaman yang diperbarui |
|---|---|
| Autentikasi | Login, ganti kata sandi, pesan validasi dan autentikasi |
| Dashboard | Lima dashboard dengan kartu statistik, pesanan prioritas, dan bagian lain sesuai cakupan role |
| Pengguna dan pelanggan | Daftar, filter, pagination, tambah, edit, detail, status dan aksi yang diizinkan |
| Pesanan dan desain | Daftar, filter, formulir, ringkasan detail, indikator status aktual, histori desain, unggah, keputusan, dan unduh privat |
| Persediaan dan stok | Daftar dan detail bahan, kondisi stok, kebutuhan per pesanan, saldo dan kekurangan, jurnal, stok masuk/keluar dan koreksi |
| Produksi | Antrean dan filter, kartu jumlah per tahap, detail, desain final, bahan yang dikeluarkan dan timeline |
| Laporan | Pesanan, persediaan dan produksi dengan tab sesuai izin, filter, ringkasan, tabel dan pagination |
| Error | 403, 404, 419, dan 500 |

## Inventaris perubahan

File yang dibuat mencakup `resources/js/ui.js`, `tests/Feature/UiPresentationTest.php`, dokumen ini, dan view berikut.

- `resources/views/components/` memuat `alert`, `badge`, `brand`, `breadcrumb`, `empty-state`, `icon`, `nav-link`, `page-heading`, dan `stat-card`.
- `resources/views/errors/` memuat `403`, `404`, `419`, `500`, dan `layout`.
- `resources/views/layouts/` menambah `base`, `feedback`, dan `navigation`. View baru lain adalah `orders/workflow.blade.php` dan `pagination/app.blade.php`.

File yang diubah mencakup `resources/css/app.css`, `vite.config.js`, `PROGRESS.md`, `docs/SECURITY_REVIEW.md`, dan view berikut.

- `auth/` untuk `login` dan `password`, serta `components/field-error.blade.php` dan `layouts/app.blade.php`.
- `customers/` untuk `actions`, `form`, `index`, dan `show`. `users/` untuk `form`, `index`, dan `show`.
- `dashboard/` untuk `index`, `priority-orders`, dan `stock-alerts`. `orders/` untuk `designs`, `form`, `index`, `materials`, `show`, dan `status`.
- `materials/` untuk `form`, `index`, `show`, dan `stock-condition`. `stock-movements/` untuk `form`, `index`, dan `table`.
- `production/` untuk `index` dan `show`. `reports/` untuk `layout`, `orders`, `production`, `stock`, dan `summary`.

Jumlah file yang dihapus adalah nol.

## Pemetaan status

| Pesanan | Label aplikasi | Warna |
|---|---|---|
| `pending` | Pesanan baru | Slate |
| `in_design` | Proses desain | Violet |
| `waiting_approval` | Menunggu persetujuan | Indigo |
| `waiting_material` | Menunggu bahan | Amber |
| `ready_production` | Siap produksi | Cyan |
| `in_production` | Dalam produksi | Biru |
| `completed` | Selesai | Hijau |
| `cancelled` | Dibatalkan | Merah |

Desain menunggu persetujuan memakai indigo, perlu revisi memakai amber, dan disetujui memakai hijau. Produksi memakai cyan untuk antrean, biru untuk cetak, amber untuk finishing, dan hijau untuk selesai. Stok aman, rendah, dan habis memakai hijau, amber, dan merah. Akun aktif memakai hijau. Akun nonaktif dan arsip memakai slate. Semua badge menyertakan teks, dan alur pesanan menandai status aktual dengan teks **Saat ini**. Pembatalan ditampilkan sebagai status terminal tersendiri.

## Verifikasi dan batas cakupan

| Pemeriksaan | Hasil |
|---|---|
| Suite baseline | 178 tes lulus, 3.196 assertion di SQLite in-memory |
| Suite setelah perubahan | `php artisan test --compact --do-not-cache-result` lulus 187 tes, 3.304 assertion. Sembilan kasus baru meliputi navigasi dan aksi lima role, status/empty state, validasi, flash, error 403/404/419/500, dan aset. |
| Render sampel | 39 halaman dirender lewat route Laravel dengan fixture sintetis SQLite. Pengujian PHP yang menghasilkan sampel lulus 43 assertion. |
| Tooling | `php vendor/bin/pint --test`, `git diff --check`, `npm.cmd run build` dan pemeriksaan route lulus. Ada 62 route aplikasi, 59 memakai middleware akun aktif. Manifest memuat `resources/css/app.css` dan `resources/js/ui.js`. |
| MariaDB pascapemulihan | `migrate:status` pada transaksi baca-saja mengonfirmasi MariaDB 10.4.32 dan seluruh 14 migration `Ran` hingga batch 10. Riwayat pemulihan tercatat di [PROGRESS.md](../PROGRESS.md). |

### Pengujian browser aktual

Chrome headless 159.0.8154.59 memuat 39 halaman sintetis beserta aset Vite lokal di 360, 390, 768, 1024, 1280, dan 1440 px. Seluruh 234 render berakhir tanpa overflow halaman atau error konsol. Pemeriksaan memvalidasi satu `h1` per sampel, ID unik, label kontrol, dan visibilitas pembuka drawer sesuai breakpoint. Tangkapan dashboard desktop dan drawer mobile ditinjau secara visual.

Pengujian keyboard memeriksa skip link, focus ring, buka drawer dengan Enter, fokus di tombol tutup, batas Tab, Escape, dan pemulihan fokus. Pemeriksaan tambahan mencakup penutupan via backdrop, navigasi statis tanpa JS, scroll tabel yang dapat difokuskan, keterkaitan error dengan input, validasi native login, serta pembatalan submit pada dialog konfirmasi. Browser memeriksa snapshot kebutuhan dan ID tahap tetap tersedia di form. `prefers-reduced-motion` memberi durasi transisi nol, dan rasio kontras sampel teks tombol primer adalah 6,29:1.

Uji awal menemukan label tersembunyi pada tabel kebutuhan memicu overflow halaman di 360 px. Kontainer tabel sekarang membatasi posisi label tersebut. Pengujian ulang browser lulus. Alur data dan kode status HTTP diverifikasi lewat feature test Laravel. Uji otomatis browser memakai halaman hasil render sintetis. Hasil acceptance pengguna dicatat pada checklist di bawah.

Aplikasi memakai Laravel Blade, Tailwind CSS, Vite, dan override Rollup WebAssembly yang sama. Entry JS lokal menangani drawer dan konfirmasi. Backend, skema, dependensi, dan harness InnoDB tidak berubah. Hasil 51 skenario konkurensi tetap tercatat sebagai bukti Tahap 11. [Dokumen Tahap 11](CONCURRENCY_TESTING.md)

Target desain adalah WCAG 2.2 AA untuk fokus, navigasi keyboard, label, reflow, dan penggunaan warna. Bukti mencakup pemeriksaan yang tercantum pada checklist dan pengujian browser. [W3C WCAG 2.2](https://www.w3.org/TR/WCAG22/)

## Checklist acceptance testing manual

Pada 4 Desember 2026, pengguna mengonfirmasi seluruh `UI-01` sampai `UI-13` lulus. Tidak ada masalah UI yang dilaporkan. Pengujian browser sesi Tahap 12 juga dikonfirmasi secara terpisah. [Hasil pengujian sesi](SECURITY_REVIEW.md#konfirmasi-browser-sesi-tahap-12)

| ID | Halaman dan role | Langkah dan hasil yang diharapkan | Hasil |
|---|---|---|---|
| UI-01 | Login, guest | Pada 360 dan 390 px, periksa label, autofill, urutan Tab, fokus, pesan kredensial salah dan validasi email. Login sah menuju dashboard. Logout memakai aksi Keluar. | Lulus |
| UI-02 | Shell, lima role | Cocokkan sidebar dengan matriks. Cek menu aktif setelah membuka detail dan tab laporan. Pada mobile, buka via keyboard, periksa fokus di drawer, tutup dengan Escape, dan pastikan fokus kembali. | Lulus |
| UI-03 | Ganti kata sandi dan sesi, akun sintetis | Uji form dan pesan saat kata sandi lama salah, konfirmasi tidak cocok, dan perubahan yang valid. Uji invalidasi sesi lama secara terpisah pada dua sesi browser sesuai catatan Tahap 12. | Lulus |
| UI-04 | Dashboard Owner dan Admin | Cocokkan statistik, tenggat, stok, aktivitas dan daftar prioritas dengan transaksi. Owner dapat membaca. Admin dapat membuka Tambah Pesanan dan antrean persetujuan melalui modul pesanan. | Lulus |
| UI-05 | Dashboard Designer | Cocokkan antrean, tenggat dan revisi dengan pesanan yang terlihat. Buka detail desain melalui tautan yang tampil. | Lulus |
| UI-06 | Dashboard Inventory dan Production | Cocokkan stok dan kebutuhan dengan jurnal. Cocokkan tahap serta tenggat produksi dengan antrean. Buka tautan pekerjaan yang dapat diakses oleh role. | Lulus |
| UI-07 | Pengguna, Owner/Admin | Cek badge role dan status, pencarian dan filter, tambah/edit, status sendiri, pembatasan role, serta dialog sebelum nonaktifkan. | Lulus |
| UI-08 | Pelanggan dan pesanan, Admin/Owner | Uji filter dan pagination, tampilan kontak, old input setelah validasi, banner pesanan aktif, detail, status batal dan arsip. Owner dapat membaca tanpa tombol tulis. | Lulus |
| UI-09 | Desain, Designer/Admin/Production | Uji unggah dan pesan kesalahan, permintaan revisi, V2 final, unduhan yang diizinkan, dan penolakan akses versi lama untuk Production. | Lulus |
| UI-10 | Bahan dan jurnal, Inventory | Cek badge kondisi, perbandingan kebutuhan dan saldo, satuan dan tiga desimal, koreksi, serta konfirmasi pengeluaran. Uji satu formulir usang dari tab lain. | Lulus |
| UI-11 | Produksi, Production/Owner/Admin | Cek antrean, catatan, pelaku, waktu, unduh final, indikator tahap saat ini dan transisi berurutan. Pastikan tombol perubahan tahap hanya terlihat bagi operator yang diizinkan. | Lulus |
| UI-12 | Laporan, Owner/Admin/Inventory/Production | Cek tab sesuai izin, filter tanggal/status/bahan, total dari hasil filter penuh, pagination, keadaan kosong, dan tautan detail. Pastikan Designer ditolak dari route laporan. | Lulus |
| UI-13 | Error dan layout | Periksa 403, 404, 419, dan 500 pada instance uji dengan debug mati. Ulangi dengan keyboard, zoom, dan pembaca layar. Cek tabel dapat digulir secara horizontal di dalam panel. | Lulus |

## Finalisasi checkpoint

Suite finalisasi kembali lulus 187 tes dan 3.304 assertion di SQLite in-memory. Pint, build Vite, `git diff --check`, dan pemeriksaan route lulus. Karena finalisasi mengubah dokumentasi saja, bukti responsivitas tetap merujuk 234 render browser Tahap 13.

Audit MariaDB 10.4.32 memakai transaksi `READ ONLY` dan `ROLLBACK`. Status 14 migration tetap `Ran` hingga batch 10. Delapan tabel bisnis memakai InnoDB dan 17 pemeriksaan konsistensi mencatat nol penyimpangan. Data pengujian manual dipertahankan.

Kandidat dari `fe42cf7` mencakup 38 file tracked diubah, 22 file baru, dan nol penghapusan. Audit kandidat dan aturan ignore tidak menemukan kredensial, konfigurasi lokal, database, backup, desain privat, data pelanggan nyata, screenshot, artefak pengujian browser, atau aset build dalam kandidat. Staging kosong.

MySQL, PHP 8.4, deployment, HTTPS, dan performa skala besar tetap di luar bukti verifikasi. Akar kerusakan fisik MariaDB belum diketahui. Pemberian privilege terkait error historis `1030` belum diuji ulang. Tahap 14 Data Demo dan Dokumentasi menjadi target setelah checkpoint Tahap 13 berhasil.
