# Product Requirements Document (PRD): CetakHub

**Versi:** 1.1  
**Status:** Baseline final MVP untuk implementasi  
**Nama Produk:** CetakHub  
**Jenis Produk:** Aplikasi web manajemen operasional percetakan  
**Tanggal:** 2 Desember 2026  
**Repositori:** https://github.com/MaulanaFh/CetakHub

---

## 1. Ringkasan Produk

### 1.1 Deskripsi

CetakHub adalah aplikasi berbasis web untuk membantu usaha percetakan mengelola kegiatan operasional secara terpusat dan terintegrasi. Sistem mencakup pencatatan pesanan pelanggan, pengelolaan desain dan revisi, pencatatan persediaan bahan, pemantauan progres produksi, serta dashboard operasional.

Aplikasi dikembangkan menggunakan Laravel, PHP, Blade, HTML, CSS, JavaScript, dan MySQL. Pengguna mengakses aplikasi melalui peramban web.

### 1.2 Latar Belakang Masalah

Operasional percetakan melibatkan beberapa proses yang saling berkaitan. Jika informasi pesanan, desain, persediaan, dan produksi dicatat secara terpisah, staf dapat mengalami kesulitan untuk:

- Menelusuri data dan status pesanan pelanggan.
- Mengetahui versi desain terbaru dan riwayat revisinya.
- Memantau ketersediaan bahan serta stok yang mencapai batas minimum.
- Mengetahui perkembangan pekerjaan sampai pesanan selesai.
- Berkoordinasi antarbagian berdasarkan informasi yang sama.

CetakHub ditujukan untuk menyatukan informasi tersebut dalam satu sistem.

### 1.3 Tujuan Produk

1. Menyediakan tempat terpusat untuk mengelola data pelanggan dan pesanan.
2. Menyimpan berkas desain, versi revisi, dan status persetujuannya.
3. Mencatat jumlah persediaan dan setiap pergerakan stok bahan.
4. Menampilkan dan memperbarui progres produksi pesanan.
5. Menyediakan dashboard untuk membantu pemantauan operasional.
6. Membatasi akses dan tindakan berdasarkan peran pengguna.

### 1.4 Ruang Lingkup

**Termasuk dalam versi awal (MVP):**

- Login dan manajemen pengguna.
- Dashboard operasional.
- Manajemen pelanggan dan pesanan.
- Manajemen desain dan riwayat revisi.
- Manajemen bahan dan pergerakan stok.
- Pemantauan produksi dan riwayat status.
- Laporan operasional berbasis tabel dan filter.

**Tidak termasuk dalam MVP:**

- Portal pelanggan untuk membuat pesanan sendiri.
- Pembayaran online dan pencatatan akuntansi lengkap.
- Integrasi dengan mesin cetak.
- Notifikasi WhatsApp, email, atau SMS otomatis.
- Perhitungan harga/quotation otomatis yang kompleks.
- Multi-cabang dan multi-gudang.
- Ekspor PDF/Excel, reservasi stok, dan estimasi konsumsi bahan otomatis.
- Pesanan tanpa desain, alur pengerjaan ulang setelah produksi dimulai, dan pengiriman/pembayaran sebagai modul tersendiri.

MVP merupakan prototipe fungsional proyek akhir mata kuliah Pengembangan Aplikasi Web, mengikuti proses bisnis percetakan nyata tetapi belum diklaim siap digunakan dalam operasional produksi tanpa evaluasi lanjutan.

---

## 2. Pengguna dan Hak Akses

Lima role tetap: `owner`, `admin`, `designer`, `inventory`, `production`. Tidak ada portal pelanggan atau pendaftaran publik. Owner memantau data operasional tanpa mengubahnya; kewenangan tulis operasional didelegasikan kepada staf.

| Modul / tindakan | Owner | Admin | Designer | Inventory | Production |
|---|---|---|---|---|---|
| Dashboard | Semua ringkasan | Operasional | Desain | Persediaan | Produksi |
| Akun pengguna | Kelola akun dan role | Kelola staf Designer, Inventory, Production | — | — | — |
| Pelanggan | Lihat | Kelola/arsip | Nama pada detail pesanan terkait | — | — |
| Pesanan | Lihat semua | Buat, lihat, ubah, batalkan, arsip sesuai status | Lihat antrean desain dan riwayat terkait | Lihat kebutuhan bahan dan status terkait | Lihat pesanan siap produksi dan riwayat produksi |
| Desain/revisi | Lihat/unduh | Lihat/unduh dan catat keputusan pelanggan | Unggah dan lihat/unduh riwayat | Lihat status persetujuan | Lihat/unduh desain final |
| Master bahan | Lihat | Lihat | — | Kelola/arsip | Lihat ketersediaan |
| Kebutuhan bahan pesanan | Lihat | Lihat | — | Isi, ubah, cek, konfirmasi pengeluaran | Lihat kebutuhan yang telah dikonfirmasi |
| Pergerakan stok | Lihat | Lihat | — | Catat dan lihat | Lihat terkait pekerjaan produksi |
| Progres produksi | Lihat | Lihat | Lihat status | Lihat status | Lihat dan perbarui |
| Laporan | Semua | Semua operasional | — | Persediaan | Produksi |

`—` berarti akses ditolak. Tidak ada penugasan Designer/Operator individual pada MVP; anggota satu role berbagi antrean kerja yang relevan. Designer dapat melihat pesanan `pending`, `in_design`, `waiting_approval` dan riwayat desainnya; Inventory dapat melihat pesanan setelah desain disetujui serta riwayat bahan terkait; Production dapat melihat `ready_production`, `in_production`, dan `completed`. Informasi pelanggan selain nama tidak ditampilkan untuk role selain Owner/Admin. Pembatasan berlaku juga pada query, detail, endpoint dan unduhan, bukan sekadar menu.

- Owner dapat membuat dan mengelola akun seluruh role. Admin tidak boleh mengelola akun Owner/Admin, memberikan role tersebut, atau mengubah role sendiri. Tidak ada penghapusan permanen akun; gunakan penonaktifan.
- Sistem mencegah penonaktifan/penurunan role Owner aktif terakhir, serta penonaktifan atau perubahan role sendiri melalui manajemen akun. Akun nonaktif ditolak saat login maupun pada sesi aktif berikutnya.
- Akun awal Owner disediakan melalui seeder/prosedur lokal yang aman, tanpa kredensial tetap di repository. Pengguna aktif dapat mengubah password sendiri dengan verifikasi password saat ini.

---

## 3. Alur Kerja Bisnis

1. Admin memilih/membuat pelanggan dan mencatat pesanan. Status `pending`.
2. Designer memulai pekerjaan (`in_design`), mengunggah desain versi 1 atau revisi baru, lalu pesanan menjadi `waiting_approval`.
3. Admin berkomunikasi dengan pelanggan di luar aplikasi dan mencatat keputusan atas versi terbaru. Permintaan revisi mengembalikan pesanan ke `in_design`; persetujuan meneruskan ke `waiting_material`.
4. Inventory mengisi daftar kebutuhan bahan dan kuantitas secara manual. Sistem membandingkan stok dengan kebutuhan; bila kurang, pesanan tetap `waiting_material`.
5. Inventory mengonfirmasi pengeluaran seluruh bahan setelah stok mencukupi. Sistem mengurangi stok, mencatat riwayat, dan mengubah status menjadi `ready_production` secara atomik. Tidak ada reservasi stok terpisah; pemeriksaan awal bukan jaminan ketersediaan.
6. Production memulai pencetakan, melakukan finishing, lalu menyelesaikan pesanan. Sistem mencatat seluruh tahap dan menyelaraskan status pesanan.
7. Owner dan staf memantau data sesuai role pada dashboard, detail pesanan dan laporan.

### 3.1 Status dan transisi pesanan

| Status kode | Label UI | Aksi yang sah menuju status berikutnya | Pelaku |
|---|---|---|---|
| `pending` | Pesanan baru | Mulai desain → `in_design` | Designer |
| `in_design` | Proses desain | Unggah versi baru → `waiting_approval` | Designer |
| `waiting_approval` | Menunggu persetujuan | Minta revisi → `in_design`; setujui → `waiting_material` | Admin |
| `waiting_material` | Menunggu bahan | Konfirmasi pengeluaran bahan → `ready_production` | Inventory |
| `ready_production` | Siap produksi | Mulai cetak → `in_production` | Production |
| `in_production` | Dalam produksi | Finishing (tetap `in_production`), selesai → `completed` | Production |
| `completed` | Selesai | Terminal | — |
| `cancelled` | Dibatalkan | Terminal | — |

Admin dapat membatalkan pesanan berstatus `pending`, `in_design`, `waiting_approval`, atau `waiting_material` dengan alasan wajib. Pembatalan tidak boleh dilakukan setelah bahan dikeluarkan (`ready_production` atau setelahnya); pengembalian bahan akibat pembatalan dan pengerjaan ulang di luar MVP. Status tidak dapat diubah bebas melalui CRUD; gunakan tindakan bisnis eksplisit yang memeriksa role, status awal, dan prasyarat. Permintaan usang/berulang tidak boleh mengulangi efek bisnis.

---

## 4. Kebutuhan Fungsional

### FR-01 — Autentikasi

- Login email dan password; hanya akun aktif yang boleh masuk dan mengakses route internal. Kredensial salah menghasilkan pesan umum yang aman.
- Password di-hash menggunakan Laravel. Regenerasi sesi saat login, invalidasi sesi dan regenerasi token CSRF saat logout. Batasi percobaan login.
- Pengguna diarahkan ke dashboard sesuai role. Tidak ada route pendaftaran publik. Logout melalui POST dengan CSRF.
- Pengguna aktif dapat mengganti password sendiri setelah memasukkan password saat ini; password baru minimal 8 karakter dan konfirmasi cocok.
- Akses tanpa login diarahkan ke login; role tanpa izin mendapat 403, objek tidak ditemukan 404.

### FR-02 — Manajemen Pengguna

- Owner dan Admin sesuai matriks dapat melihat, membuat, mengubah akun dan menonaktifkan/mengaktifkannya. Admin hanya menangani tiga role staf.
- Data: nama, email unik, password, role tervalidasi, `is_active`. Password wajib saat membuat akun dan opsional saat edit; tidak pernah tampil dalam daftar/detail.
- Pencarian nama/email dan filter role/status aktif. Pertahankan relasi historis akun nonaktif.
- Uji akses langsung dan manipulasi input role; pembatasan Owner terakhir dan perubahan diri sendiri berlaku di server.

### FR-03 — Manajemen Pelanggan

- Admin dapat menambah, melihat, mengubah dan mengarsip pelanggan; Owner dapat membaca. Designer hanya melihat nama pelanggan pada pesanan relevan.
- Nama dan telepon wajib; email dan alamat opsional. Nama maksimal 255 karakter, telepon maksimal 20 karakter (string, dapat memuat +, spasi, tanda kurung, dan tanda hubung; minimal satu digit), email valid maksimal 255, alamat maksimal 1.000 karakter. Nomor telepon/email pelanggan tidak harus unik.
- Pencarian nama atau telepon, daftar terpaginasikan. Pelanggan yang memiliki pesanan aktif tidak dapat diarsipkan. Data arsip tidak dapat dipilih saat membuat pesanan baru; relasi historis tetap tampil. Admin dapat memulihkan arsip.
- Tidak ada penghapusan permanen melalui UI. Validasi dan otorisasi server wajib.

### FR-04 — Manajemen Pesanan

- Admin memilih pelanggan aktif, mencatat judul pekerjaan, deskripsi/spesifikasi cetak, ukuran (opsional), jenis bahan yang diminta (teks opsional), finishing (opsional), kuantitas (bilangan bulat positif), tenggat (tanggal wajib, saat dibuat tidak lebih awal dari tanggal hari ini), dan catatan tambahan opsional. Jenis bahan yang diminta bukan kebutuhan stok aktual.
- Sistem membuat `order_code` unik dan tidak dapat diubah (format yang digunakan: `ORD-` diikuti pengenal unik yang stabil). Pembuat berasal dari sesi pengguna, bukan input form. Status awal `pending`.
- Admin dapat mengubah pelanggan/spesifikasi/kuantitas hanya sebelum desain pertama diunggah dan pada `pending` atau `in_design`. Sesudah itu hanya tenggat dan catatan yang dapat diubah sampai sebelum status terminal; perubahan tenggat harus hari ini atau setelahnya. Status, kode dan pembuat bukan input CRUD bebas.
- Daftar dengan pencarian kode/pelanggan/judul dan filter status/tenggat; detail menampilkan desain, kebutuhan bahan dan produksi sesuai izin.
- Pembatalan mengikuti §3.1, menyimpan pelaku, waktu, dan alasan. Arsip hanya untuk status terminal (`completed`/`cancelled`); riwayat dan laporan tetap memuat pesanan arsip, daftar kerja aktif mengecualikannya. Admin dapat memulihkan arsip untuk keterlihatan, bukan membuka kembali status terminal.
- Satu pesanan mewakili satu pekerjaan cetak; beberapa jenis bahan didukung melalui FR-07. Pesanan tanpa desain atau multi-item terpisah tidak termasuk MVP.

### FR-05 — Manajemen Desain dan Revisi

- Designer memulai desain pada `pending`. Unggah hanya ketika `in_design`. Setiap unggahan membuat nomor versi berurutan mulai 1 dalam satu pesanan, status persetujuan `pending`, catatan, file privat, identitas pengunggah dan timestamp. Status pesanan menjadi `waiting_approval`.
- File PDF, PNG, JPG/JPEG maksimal 20 MiB (20.480 KiB). Validasi jenis file berdasarkan isi/MIME dan ekstensi yang diizinkan; nama penyimpanan unik dan aman. Nama asli hanya metadata tampilan. Batas PHP/web server harus mendukung unggahan tersebut.
- Admin mencatat persetujuan pelanggan (di luar aplikasi) hanya pada versi terbaru yang masih pending. Pilihan `revision_needed` (catatan alasan wajib) atau `approved` (catatan opsional). Simpan pelaku keputusan, waktu, dan catatan keputusan terpisah dari catatan Designer.
- Versi lama tetap utuh, tidak ditimpa/dihapus. Hanya versi terbaru berstatus `approved` menjadi acuan produksi. Setelah disetujui tidak ada revisi baru pada MVP. Perubahan status desain dan pesanan atomik; kegagalan penyimpanan DB setelah unggah harus membersihkan file baru tanpa menghapus file lama.
- Unduhan melalui controller/policy dan Laravel Storage privat. Owner/Admin/Designer sesuai cakupan dapat mengakses riwayat; Production hanya desain yang disetujui untuk pesanan produksi; Inventory hanya status.

### FR-06 — Manajemen Persediaan Bahan

- Inventory menambah, melihat, mengubah nama/satuan/batas minimum dan mengarsip master bahan. Nama wajib dan unik, satuan wajib, batas minimum >= 0. Saldo awal 0; pengisian dilakukan melalui stok masuk.
- Kuantitas stok menggunakan desimal dengan hingga tiga angka pecahan; bahan bersatuan lembar/buah harus bernilai bulat. Satuan tidak boleh diubah setelah bahan memiliki kebutuhan atau pergerakan stok.
- Stok rendah bila `current_stock <= minimum_stock`. Tampilkan saldo, satuan, batas minimum, pencarian, dan filter stok rendah.
- Arsip hanya ketika stok nol dan tidak ada kebutuhan pada pesanan aktif; arsip tidak dapat dipilih pada transaksi baru. Inventory dapat memulihkan arsip. Riwayat tetap dapat dibaca. Saldo tidak diedit langsung melalui CRUD master.

### FR-07 — Kebutuhan Bahan dan Pergerakan Stok

- Pada `waiting_material`, Inventory menambah/mengubah/menghapus baris kebutuhan: bahan aktif, jumlah positif sesuai satuan. Satu baris per jenis bahan dalam satu pesanan. Minimal satu baris sebelum konfirmasi.
- Sistem menunjukkan cukup/kurang per bahan dan status kecukupan keseluruhan. Tidak ada pengurangan ketika hanya memeriksa stok atau menyimpan kebutuhan.
- Konfirmasi pengeluaran: kunci baris pesanan dan seluruh bahan terkait dalam transaksi DB (urutan ID konsisten), periksa status/versi approved, kebutuhan lengkap, bahan aktif dan saldo terkini. Jika semua cukup, buat satu pergerakan `out` per bahan sesuai kebutuhan, kurangi saldo, set status `ready_production`, dan buat riwayat produksi awal `waiting_queue` dengan pelaku Inventory. Semua berhasil atau rollback seluruhnya. Setelah konfirmasi, kebutuhan tidak dapat diubah. Hanya satu konfirmasi yang berhasil per pesanan.
- Inventory juga mencatat `in` (penerimaan/koreksi masuk) dan `out` (penggunaan umum/koreksi keluar) manual tanpa pesanan. Pengeluaran untuk pesanan hanya melalui konfirmasi di atas, bukan form manual. Kuantitas selalu positif; stok keluar tidak boleh melebihi saldo.
- Setiap pergerakan menyimpan bahan, pesanan terkait jika ada, user, jenis, kuantitas, alasan/catatan dan waktu. Perubahan saldo dan pencatatan riwayat atomik; gunakan penguncian baris dan token/idempotency key unik agar pengiriman ulang tidak menduplikasi transaksi.
- Riwayat tidak dapat diedit/dihapus; koreksi stok umum menggunakan pergerakan pembalik dengan catatan referensi. Koreksi tidak membuka kembali alur pesanan. Filter bahan, jenis, periode, pesanan.

### FR-08 — Pemantauan Produksi

| Tahap produksi | Status pesanan | Pelaku |
|---|---|---|
| `waiting_queue` (Menunggu antrean) | `ready_production` | Dibuat sistem saat Inventory mengeluarkan bahan |
| `printing` (Proses cetak) | `in_production` | Production |
| `finishing` (Finishing) | `in_production` | Production |
| `completed` (Selesai) | `completed` | Production |

- Production hanya dapat maju satu tahap dalam urutan tersebut; tidak melompati, kembali, atau mengulang tahap. Produksi hanya dimulai bila desain final disetujui dan bahan telah dikeluarkan.
- Setiap perubahan mencatat status, pesanan, pelaku, catatan opsional dan waktu; status pesanan dan riwayat diperbarui atomik. Status produksi terkini berasal dari riwayat terakhir (ID urut), tidak perlu kolom status produksi terpisah.
- Riwayat tidak dapat diubah/dihapus. Tampilkan antrean dan detail desain final serta kebutuhan bahan yang sudah dikonfirmasi. Tahap completed berarti pekerjaan cetak selesai, bukan bukti pembayaran atau serah terima.

### FR-09 — Dashboard Operasional

- Owner/Admin: jumlah pesanan aktif, jumlah mendekati tenggat, terlambat, stok rendah, ringkasan status pesanan/produksi, aktivitas terbaru.
- Designer: antrean desain, menunggu persetujuan, perlu revisi, tenggat terkait. Inventory: stok rendah, pesanan menunggu bahan, stok masuk/keluar terbaru. Production: antrean siap produksi, pencetakan, finishing dan pekerjaan selesai.
- Pesanan aktif: selain `completed` dan `cancelled`. Mendekati tenggat: tanggal deadline dari hari ini sampai H+3 inklusif, hanya pesanan aktif. Terlambat: deadline sebelum hari ini dan masih aktif. Zona waktu bisnis Asia/Jakarta. Batas 3 hari dapat dikonfigurasi dengan default tersebut.
- Semua metrik dihitung dari DB dan mengikuti cakupan role; tautan detail hanya jika berizin. Tidak ada angka contoh statis pada aplikasi.

### FR-10 — Laporan Operasional

- Owner/Admin: laporan pesanan (tanggal dibuat, status), stok (tanggal transaksi, bahan, jenis), produksi (tanggal riwayat, status). Inventory hanya stok, Production hanya produksi.
- Filter rentang tanggal inklusif (zona waktu bisnis), status/jenis/bahan sesuai laporan; tampilkan tabel terpaginasikan dan ringkasan relevan. Pesanan arsip tetap masuk laporan historis. Tidak ada ekspor PDF/Excel, laporan akuntansi, atau pendapatan pada MVP.

---

## 5. Rancangan Basis Data Final MVP

Delapan tabel bisnis di bawah, di luar tabel infrastruktur Laravel (misalnya sessions, cache, jobs, migrations). `id` menggunakan tipe PK konvensi Laravel; `timestamps` berarti `created_at`, `updated_at`. Nama kolom berikut adalah baseline; audit migration lama sebelum perubahan dan gunakan migration tambahan untuk skema yang sudah diterapkan.

| Tabel | Kolom utama | Aturan |
|---|---|---|
| `users` | `id`, `name`, `email`, `password`, `role`, `is_active`, `remember_token`, timestamps | Email unik, role string tervalidasi lima nilai, aktif default true; pertahankan kolom bawaan Laravel |
| `customers` | `id`, `name`, `phone`, `email` nullable, `address` nullable, timestamps, `deleted_at` | Soft delete/restore |
| `orders` | `id`, `order_code`, `customer_id`, `user_id`, `title`, `description`, `size` nullable, `requested_material` nullable, `finishing` nullable, `quantity`, `deadline`, `notes` nullable, `status`, `cancelled_by` nullable, `cancelled_at` nullable, `cancellation_reason` nullable, timestamps, `deleted_at` | Kode unik, quantity integer positif, deadline DATE, status default pending; arsip terminal |
| `design_revisions` | `id`, `order_id`, `user_id`, `version`, `file_path`, `original_filename`, `notes` nullable, `approval_status`, `reviewed_by` nullable, `reviewed_at` nullable, `review_notes` nullable, timestamps | Unik (`order_id`, `version`), path unik, status default pending |
| `materials` | `id`, `name`, `unit`, `current_stock`, `minimum_stock`, timestamps, `deleted_at` | Nama unik, stok/minimum DECIMAL(14,3) nonnegatif, stok awal 0 |
| `order_materials` | `id`, `order_id`, `material_id`, `quantity`, timestamps | Unik (`order_id`, `material_id`), quantity DECIMAL(14,3) positif |
| `stock_movements` | `id`, `material_id`, `order_id` nullable, `user_id`, `type`, `quantity`, `notes`, `idempotency_key`, timestamps | `in`/`out`, quantity DECIMAL(14,3) positif, idempotency_key unik; order_id hanya pada pengeluaran pesanan |
| `production_histories` | `id`, `order_id`, `user_id`, `status`, `notes` nullable, timestamps | Unik (`order_id`, `status`) untuk alur maju satu kali |

### 5.1 Relasi utama

- Customer 1:N Order; User 1:N Order (pembuat) dan 1:N Order (pembatal, opsional).
- Order 1:N DesignRevision; User 1:N DesignRevision sebagai pengunggah dan sebagai pencatat keputusan (opsional).
- Order N:M Material melalui OrderMaterial; setiap baris kebutuhan merujuk satu pesanan dan satu bahan.
- Material 1:N StockMovement; Order 1:N StockMovement (opsional pada sisi movement); User 1:N StockMovement.
- Order 1:N ProductionHistory; User 1:N ProductionHistory (pelaku tahap).

### 5.2 Constraint dan penyimpanan

- Foreign key pada semua referensi; gunakan restrict/no action untuk penghapusan fisik entitas dengan riwayat. Tidak ada cascade delete untuk data historis. Relasi yang membaca pelanggan/bahan/pesanan arsip harus tetap dapat mengakses data tersebut (`withTrashed` bila sesuai).
- Index kolom filter umum: status/deadline pesanan, customer_id, material_id, created_at pada pergerakan/riwayat, serta foreign key. Unique constraints sebagaimana tabel.
- Gunakan nilai string tervalidasi untuk role dan status, dengan konstanta atau backed enum PHP yang konsisten. Tidak perlu tabel permission dinamis.
- Nama/judul maksimal 255; spesifikasi/deskripsi wajib, field teks panjang gunakan TEXT dan validasi panjang yang wajar (maks 5.000 karakter untuk deskripsi/catatan; maks 255 untuk ukuran/finishing/jenis bahan yang diminta). Gunakan tipe tanggal dan timestamp konsisten dengan zona bisnis.
- Kuantitas DECIMAL tidak boleh dihitung dengan float yang menyebabkan selisih; gunakan perhitungan desimal/SQL presisi tetap dan validasi rentang. Semua perubahan saldo memakai transaksi dan row lock.
- Akun dinonaktifkan, pelanggan/bahan/pesanan diarsip dengan soft delete; riwayat tetap dipertahankan. Tidak ada hard delete dari antarmuka.

---

## 6. Aturan Bisnis dan Integritas Data

1. Pesanan mengikuti state machine §3.1; role, objek, status awal, dan prasyarat dicek ulang pada server untuk setiap tindakan.
2. Versi desain unik, meningkat berurutan, dan file lama tidak ditimpa; hanya versi terbaru yang dapat diputuskan Admin.
3. Produksi tidak dapat dimulai tanpa desain approved dan pengeluaran bahan sukses. Kebutuhan bahan dibekukan setelah konfirmasi.
4. Stok tidak negatif; setiap perubahan saldo memiliki pergerakan yang sesuai. Cek stok terakhir dilakukan dalam transaksi, bukan mengandalkan tampilan sebelumnya.
5. Konfirmasi bahan, perubahan status desain, dan perubahan tahap produksi atomik pada bagian DB terkait. Gunakan penguncian pesanan untuk mencegah race condition antartindakan.
6. Riwayat desain, stok, dan produksi tidak dihapus; simpan pelaku dan waktu setiap tindakan penting.
7. Status terminal tidak dibuka kembali. Pembatalan setelah pengeluaran bahan dan pengembalian khusus pesanan tidak masuk MVP.
8. Data dari form tidak boleh menentukan role pengguna aktif, pembuat, saldo, atau status yang tidak berwenang. Akses file juga tunduk pada policy.

---

## 7. Kebutuhan Nonfungsional

### 7.1 Keamanan

Hash password Laravel, CSRF pada form perubahan data, validasi sisi server, escaping Blade, otorisasi per tindakan dan cakupan data, private storage untuk desain, pembatasan percobaan login, serta pesan error aman. Secret dan berkas `.env` tidak masuk Git. Akun nonaktif tidak dapat meneruskan akses melalui sesi lama. Gunakan HTTPS dan nonaktifkan debug jika aplikasi dideploy untuk akses publik.

### 7.2 Integritas dan keandalan

Gunakan foreign key, unique constraint, database transaction, locking, validasi saldo dan idempotensi sesuai §5–6. Pertahankan riwayat dan jangan mengklaim operasi sukses sebelum DB berhasil. Sediakan data demo sintetis dan pengujian pada database terisolasi.

### 7.3 UI/UX

- Bahasa Indonesia, dashboard internal desktop-first dan responsif untuk tablet/mobile. Sidebar berdasarkan role, topbar identitas/logout, judul halaman, breadcrumb bila diperlukan.
- Layout Blade bersama; gunakan komponen untuk kartu statistik, tabel, form, badge status, pagination, flash message dan error. Gunakan warna status konsisten disertai label teks.
- Form memakai label, nilai lama setelah gagal validasi, pesan kesalahan per field dan konfirmasi aksi sensitif. Tabel memiliki empty state dan filter/pencarian sesuai modul.
- Tampilan: latar netral, aksen biru/indigo, kontras yang cukup, spacing konsisten; prioritaskan navigasi dan keterbacaan. Gunakan CSS stack yang sudah tersedia dalam repo jika sesuai; jika tidak ada, gunakan CSS biasa melalui Vite tanpa menambah framework frontend.

### 7.4 Pemeliharaan dan kompatibilitas

Ikuti MVC Laravel dan PSR-12. Blade tidak memuat logika bisnis utama; komponen/service khusus hanya jika membantu keterbacaan, misalnya transaksi pengeluaran stok. Gunakan browser modern; target lokal Windows/PowerShell. Deployment publik bukan syarat kelulusan implementasi MVP.

---

## 8. Arsitektur dan Halaman Aplikasi

| Komponen | Teknologi |
|---|---|
| Backend | PHP, Laravel 12 (target; verifikasi versi aktual) |
| Frontend | Blade, HTML, CSS, JavaScript, Vite |
| DB | MySQL, database pengembangan `cetakhub` sebagai target (verifikasi konfigurasi lokal) |
| Autentikasi | Session Laravel dengan Blade; pertahankan starter kit kompatibel jika sudah ada, jika belum gunakan autentikasi session bawaan dengan form Blade; tanpa registrasi publik |
| Version control | Git/GitHub |

PHP 8.4 merupakan target lingkungan yang sebelumnya disiapkan; versi PHP, Laravel, MySQL, dependency dan kondisi starter kit harus diperiksa dari lingkungan aktual. Tidak perlu upgrade/downgrade hanya untuk mengejar angka versi; jika tidak kompatibel, laporkan dan minta persetujuan sebelum mengganti stack.

Struktur: `app/Models`, `app/Http/Controllers`, `app/Http/Requests`, `app/Http/Middleware`, `app/Policies`, `database/migrations`, `database/seeders`, `database/factories`, `resources/views`, `routes/web.php`, `tests/Feature`, `tests/Unit`. Berkas desain pada disk privat Laravel (misalnya `storage/app/private/designs` sesuai konfigurasi). Gunakan named routes dan route model binding bila sesuai.

| Halaman / kelompok route | Isi |
|---|---|
| Login, profil | Login, ganti password, logout |
| Dashboard | Ringkasan berdasarkan role |
| Users | Daftar, tambah, edit, aktif/nonaktif |
| Customers | Daftar, tambah, edit, detail, arsip/pulihkan |
| Orders | Daftar, tambah, detail, edit, batal, arsip/pulihkan |
| Designs | Antrean, detail pesanan, unggah revisi, keputusan, unduh privat |
| Materials | Daftar, tambah/edit, arsip/pulihkan, stok rendah |
| Order materials / stock movements | Kebutuhan, pemeriksaan, konfirmasi pengeluaran, transaksi manual, riwayat |
| Productions | Antrean, detail, tahap produksi, riwayat |
| Reports | Pesanan, persediaan, produksi sesuai role |

---

## 9. Strategi Pengujian

Gunakan black-box dan automated feature tests Laravel. Database pengujian harus terisolasi dari data pengembangan. Uji jalur sukses, validasi gagal, dan akses terlarang.

| Area | Skenario minimum |
|---|---|
| FR-01 | Login valid/salah, rate limit, logout, akses guest, akun nonaktif dengan sesi lama, registrasi publik tidak tersedia |
| FR-02 | Email duplikat, role tidak valid, Admin mencoba membuat Owner/Admin, perubahan diri sendiri dan Owner aktif terakhir ditolak |
| FR-03 | CRUD/arsip/pulihkan, validasi telepon/email, pencarian, pelanggan dengan pesanan aktif tidak dapat diarsipkan, akses role |
| FR-04 | Kode unik, validasi deadline/quantity, pembatalan sesuai status, perubahan spesifikasi setelah unggah ditolak, arsip terminal |
| FR-05 | Versi berurutan, file lama utuh, unggahan tidak valid/terlalu besar, unduhan privat, persetujuan hanya Admin atas versi terbaru, penolakan kembali ke desain |
| FR-06 | Saldo awal nol, stok rendah termasuk nilai sama dengan minimum, arsip hanya jika memenuhi syarat, saldo tidak bisa diubah lewat master |
| FR-07 | Stok masuk/keluar, stok tidak cukup dan rollback batch, kebutuhan multi-bahan, konfirmasi ganda tidak mengurangi stok dua kali, perubahan kebutuhan setelah konfirmasi ditolak |
| FR-08 | Produksi sebelum siap ditolak, tahap lompat ditolak, status dan riwayat konsisten, status selesai terminal |
| FR-09 | Metrik berubah sesuai data, H+3 inklusif, overdue terpisah, scope role |
| FR-10 | Filter tanggal/status/bahan, pesanan arsip tetap masuk riwayat, akses terlarang ditolak |

Skenario integrasi wajib: login Admin → pelanggan → pesanan → Designer unggah → Admin minta revisi → Designer unggah ulang → Admin setujui → Inventory cek stok kurang → stok masuk → konfirmasi bahan → Production cetak → finishing → selesai → Owner lihat dashboard/laporan. Uji konkurensi stok dengan MySQL terisolasi jika tersedia; bila hanya menggunakan SQLite, jangan mengklaim row locking MySQL sudah teruji.

---

## 10. Prioritas dan Tahapan Implementasi

1. Audit repository, PHP/Laravel, dependency, migration, autentikasi, dan kondisi database tanpa membuka secret. Sinkronkan `PROGRESS.md`.
2. Fondasi autentikasi, otorisasi, akun awal dan manajemen pengguna; pertahankan kode pelanggan yang sudah ada.
3. Selesaikan Customer Management termasuk pengujian role dan arsip.
4. Order Management dan state machine.
5. Design Management dan persetujuan.
6. Material, kebutuhan bahan, pergerakan stok dan konfirmasi.
7. Production dan riwayat.
8. Dashboard, laporan, layout dan penyempurnaan UI.
9. Pengujian integrasi, data demo, dokumentasi dan kesiapan demonstrasi.

Implementasi per modul secara vertikal (migration → model → request/policy → controller/route → Blade → test). Kerjakan langkah yang dapat diuji tanpa menunggu seluruh tabel dibuat. Jika constraint antar modul memerlukan migration lebih awal, buat sesuai desain ini tanpa menduplikasi migration yang sudah ada. Aturan kerja AI berada di `AGENTS.md`.

---

## 11. Definisi Selesai (Definition of Done)

Fitur selesai apabila kebutuhan dan hak akses sesuai PRD; validasi dan otorisasi diuji termasuk akses langsung; data dan relasi benar; UI menangani sukses, gagal dan data kosong; automated test relevan lulus; tidak ada regresi yang belum dijelaskan; dan perubahan dicatat di `PROGRESS.md`. Pengerjaan tanpa tes sukses tetap berstatus `IMPLEMENTED` atau `BLOCKED`, bukan `VERIFIED`.

---

## 12. Ringkasan Keputusan Final dan Referensi

Seluruh 11 keputusan terbuka dari v1.0 ditutup sebagai baseline MVP: (1) Laravel 12/PHP 8.4 sebagai target yang wajib diverifikasi; (2) autentikasi session Blade, gunakan instalasi kompatibel yang ada; (3) Owner read-only operasional dan mengelola akun; (4) Admin mengelola pesanan dengan aturan status/arsip; (5) state machine §3; (6) deadline tiga hari kalender; (7) PDF/PNG/JPEG 20 MiB; (8) multi-bahan melalui `order_materials`; (9) kebutuhan manual, cek dan pengurangan stok semiotomatis melalui konfirmasi Inventory; (10) tanpa ekspor; (11) prototipe fungsional proyek kuliah. Versi aktual, starter kit aktual, skema lama dan hasil test merupakan fakta lingkungan yang diperiksa saat audit, bukan keputusan bisnis terbuka.

Keputusan tambahan untuk menutup celah implementasi: Admin mencatat keputusan pelanggan; hanya versi terbaru dapat disetujui; soft delete entitas bisnis; role string tetap; pembatalan hanya sebelum pengeluaran bahan; tidak ada pemrosesan tanpa desain; batas visibilitas role; layout bersama; aturan konkurensi dan idempotensi. Detail ini merupakan keputusan desain MVP dari review PRD, bukan klaim bahwa percetakan nyata telah memvalidasinya.

Acuan: PRD CetakHub v1.0 (30 November 2026), Proposal Perancangan Aplikasi Berbasis Web — CetakHub, Laporan Tugas Akhir Pengembangan Aplikasi Web — CetakHub. Dokumen proposal/laporan disebut sebagai referensi dalam v1.0; versi ini merevisi PRD yang tersedia dan tidak mengklaim telah memeriksa ulang kedua dokumen asli. Perubahan kebutuhan setelah baseline harus disetujui pengguna dan dicatat dalam revisi PRD.
