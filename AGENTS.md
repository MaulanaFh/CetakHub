# AGENTS.md — CetakHub

**Versi:** 1.1 | **Baseline:** PRD.md v1.1 | **Tanggal:** 2026-12-02

Instruksi ini berlaku untuk seluruh repository CetakHub. Tujuan: menghasilkan MVP Laravel yang berfungsi, aman, teruji, dan dapat dijelaskan mahasiswa saat demonstrasi. Implementasikan langsung di workspace; jangan hanya menjawab dengan potongan kode.

## 1. Sumber kebenaran

- `PRD.md`: spesifikasi kebutuhan, role, state machine, skema, kriteria penerimaan, serta prioritas MVP.
- `AGENTS.md`: aturan kerja coding agent (dokumen ini).
- `PROGRESS.md`: status implementasi, bukti pengujian, kendala, dan tugas berikutnya.
- Source code, migrations, konfigurasi dan hasil test: fakta aktual implementasi, bukan alasan mengubah kebutuhan PRD secara diam-diam.

Baca ketiganya dan periksa source code terkait sebelum mengedit. Bila kode bertentangan dengan PRD, laporkan dan perbaiki dalam cakupan tugas; bila keputusan bisnis baru diperlukan, minta keputusan pengguna sebelum mengimplementasikannya. Jangan mengubah PRD.md atau AGENTS.md tanpa persetujuan eksplisit. PROGRESS.md boleh dan wajib diperbarui sesuai fakta.

## 2. Lingkungan dan audit awal

Target: Laravel 12, PHP 8.4, MySQL, Blade, HTML/CSS/JavaScript, Vite; Windows/PowerShell. Gunakan dependency aktual. Jangan mengganti stack atau memasang dependency baru yang tidak diperlukan. Pertahankan starter kit kompatibel bila sudah terpasang, tanpa registrasi publik.

Awali dengan `git status --short --branch`, baca `composer.json`, `composer.lock`, `package.json`, migrations, routes, model dan tests yang ada. Periksa versi dengan `php -v`, `php artisan --version`, `composer --version` dan `npm -v` (gunakan `npm.cmd` bila PowerShell memblokir npm.ps1). Jalankan `php artisan route:list` dan `php artisan migrate:status` jika lingkungan memungkinkan. Verifikasi konfigurasi DB tanpa mencetak `.env`, password, token atau secret. Jangan mengasumsikan konfigurasi pengembangan adalah DB testing. Catat versi aktual dan ketidaktersediaan alat di PROGRESS.md.

## 3. Arsitektur dan konvensi

- Ikuti MVC dan PSR-12; identifier bahasa Inggris, UI dan laporan kepada pengguna bahasa Indonesia.
- Gunakan Eloquent, named routes, route model binding, Form Request saat sesuai, middleware/policy, Blade layout dan komponen yang dapat dipakai ulang.
- Model dan relasi di `app/Models`; controller di `app/Http/Controllers`; validasi di `app/Http/Requests`; otorisasi di `app/Policies`/middleware; schema di `database/migrations`; view di `resources/views`; route web di `routes/web.php`; tests di `tests/Feature` dan `tests/Unit`.
- Gunakan service kecil untuk alur transaksi yang memang kompleks, seperti pengeluaran bahan. Hindari repository pattern, microservices, API terpisah, SPA, dan abstraksi yang tidak diperlukan.
- Jangan menduplikasi model, migration atau route yang sudah ada. Jangan mengedit `vendor/`, `node_modules/`, build output, atau migration yang sudah diterapkan untuk menyiasati skema; gunakan migration tambahan.
- Gunakan satu sumber nilai role/status (konstanta atau backed enum sesuai gaya proyek); jangan menyebarkan string status tidak tervalidasi. Label Indonesia terpisah dari kode status DB.

## 4. Aturan keamanan dan bisnis yang wajib

- Ikuti matriks RBAC, cakupan query, akses objek, dan state machine PRD §2–3. Jangan sekadar menyembunyikan menu/tombol. Lindungi route dari guest, akun nonaktif, role tidak sah, manipulasi ID dan mass assignment. Gunakan allowlist input tervalidasi, CSRF, hashing dan regenerasi sesi. Jangan menyediakan registrasi publik. Admin tidak dapat mengelola Owner/Admin atau meningkatkan role dirinya.
- Owner read-only untuk operasi bisnis. Akun dinonaktifkan, bukan dihapus; cegah perubahan role/penonaktifan diri sendiri serta hilangnya Owner aktif terakhir.
- Desain privat dengan validasi isi/MIME dan ekstensi, batas 20 MiB, nama file unik, unduh melalui otorisasi. Jangan mengekspos file melalui URL publik atau storage:link. Hanya Admin memutuskan versi desain terbaru; riwayat tidak ditimpa.
- Delapan tabel bisnis: `users`, `customers`, `orders`, `design_revisions`, `materials`, `order_materials`, `stock_movements`, `production_histories`. Pertahankan tabel infrastruktur Laravel. Gunakan FK, unique constraints, soft delete sesuai PRD, dan akses relasi historis yang benar.
- Stok hanya berubah melalui pergerakan tercatat. Kebutuhan bahan dimasukkan manual; konfirmasi Inventory memeriksa saldo terkini dan mengurangi seluruh kebutuhan secara atomik. Gunakan transaksi, lockForUpdate pada pesanan dan bahan dengan urutan ID konsisten, perhitungan presisi tetap, serta idempotensi. Jangan membuat reservasi atau rumus konsumsi otomatis.
- Produksi hanya setelah desain approved dan pengeluaran bahan sukses. Setiap tahap tercatat; status tidak bisa diset bebas melalui form CRUD. Pembatalan hanya sebelum pengeluaran bahan. Jangan memperkenalkan alur pengembalian/pengerjaan ulang di luar PRD.
- Jangan mengekspos atau commit `.env`, secret, file desain nyata, kredensial akun demo, atau data pribadi pelanggan. Seeder/factory menggunakan data sintetis dan tidak mereset data pengguna.

## 5. UI/UX

Gunakan layout Blade bersama, sidebar sesuai role, topbar/logout, kartu statistik, tabel, pencarian/filter, pagination, empty state, label form dan error/flash message. UI berbahasa Indonesia, responsif, latar netral dengan aksen biru/indigo. Status selalu memiliki label teks, bukan warna saja. Pertahankan CSS yang tersedia; bila tidak ada gunakan CSS biasa melalui Vite. Jangan menambah framework frontend tanpa persetujuan. Tombol melakukan aksi nyata, bukan placeholder. Hindari angka dashboard hardcoded.

## 6. Workflow implementasi

1. Baca dokumen dan periksa Git serta kondisi aktual modul. Untuk sesi pertama lakukan audit awal §2 dan sinkronkan PROGRESS.md.
2. Buat rencana ringkas sesuai tugas dan PRD, sebutkan file/modul terdampak. Lanjutkan implementasi langsung jika tindakan rutin dalam cakupan yang disetujui; tidak perlu menunggu persetujuan setiap file.
3. Kerjakan satu modul atau satu irisan fungsional lengkap (migration → model → request/policy → controller/route → view → test). Pertahankan perubahan pengguna yang tidak terkait; jangan timpa file tanpa memeriksa isinya.
4. Jalankan pengujian terisolasi yang relevan, perbaiki regresi yang berasal dari perubahan. Jangan menonaktifkan test atau mekanisme keamanan hanya agar lulus.
5. Review diff dan `git status`. Perbarui PROGRESS.md dengan status dan bukti nyata, kendala, perubahan skema serta satu target berikutnya. Jangan menandai VERIFIED bila belum diuji.
6. Laporkan ringkas fitur, file yang dibuat/diubah, migration, hasil perintah/test (termasuk kegagalan), hal yang belum selesai, dan langkah pengguna yang diperlukan. Jelaskan keputusan teknis penting secara sederhana agar bisa dipresentasikan.

Prioritas: audit → autentikasi/RBAC/manajemen akun → selesaikan customer CRUD yang ada → order → desain → persediaan/kebutuhan → produksi → dashboard/laporan/UI → integrasi/demo. Jika pengguna meminta modul tertentu, kerjakan dalam cakupan itu tanpa mengabaikan prasyarat keamanan. Jangan mengembangkan seluruh aplikasi dalam satu perubahan besar.

## 7. Testing dan database

- Periksa environment testing efektif (`phpunit.xml`, `.env.testing` bila ada, config cache dan variabel environment) sebelum menjalankan test yang dapat menulis/reset database. Gunakan SQLite in-memory bila kompatibel atau MySQL testing khusus, misalnya `cetakhub_test`, yang telah dipastikan berbeda dari DB pengembangan. Jika tidak dapat memastikan isolasi, jangan jalankan test DB; tandai BLOCKED dan laporkan.
- `RefreshDatabase` dan sejenisnya hanya boleh pada DB testing terisolasi. Dilarang `migrate:fresh`, `migrate:reset`, `db:wipe`, `migrate:rollback`, `DROP`, `TRUNCATE`, atau penghapusan massal pada DB pengembangan tanpa persetujuan eksplisit. Migration maju non-destruktif sesuai PRD diperbolehkan setelah memeriksa target dan dampak.
- Jalankan perintah sesuai perubahan: `php artisan route:list`, `php artisan migrate:status`, `php artisan test` atau filter test, `npm run build`, dan formatter yang sudah tersedia (misalnya Pint). Jangan mengklaim perintah berjalan jika tidak dijalankan.
- Uji success, validation failure, forbidden/guest, relasi, transisi status, kegagalan transaksi dan idempotensi. Uji alur integrasi §9 PRD sebelum demo. SQLite tidak membuktikan locking MySQL; gunakan MySQL terisolasi untuk pengujian konkurensi bila tersedia dan catat batasannya.
- Jangan menjalankan seeder pada database berisi data nyata kecuali telah dipastikan non-destruktif dan disetujui. Jangan hardcode password akun awal; sediakan metode lokal yang aman.

## 8. Batas kewenangan

Boleh langsung dalam cakupan tugas: membaca repository, membuat folder/file, mengedit kode dan test, menjalankan Artisan non-destruktif, migration maju yang aman, menjalankan build/test terisolasi, memperbaiki bug terkait, memperbarui PROGRESS.md.

Wajib persetujuan pengguna: perubahan PRD/AGENTS, scope/role/state machine atau desain schema di luar baseline, mengganti stack atau dependency besar, operasi yang berisiko kehilangan data, penghapusan file penting/perubahan pengguna, seeding data nyata, deployment publik, commit/push, atau akses di luar workspace. Hormati batas sandbox dan approval tool; jangan menyiasatinya.

## 9. Git dan kerahasiaan

Periksa status dan diff sebelum/sesudah kerja. Jangan `git reset --hard`, `git clean -fd`, force push, rewrite history, checkout yang menimpa perubahan pengguna, atau commit/push tanpa persetujuan. Jangan menghapus file untracked yang bukan hasil tugas sendiri. Pertahankan `.gitignore`. Jangan membaca, mengirim, atau menampilkan secret kecuali benar-benar diperlukan dan diizinkan; gunakan pemeriksaan konfigurasi yang menyembunyikan nilai sensitif.

## 10. Definisi selesai dan laporan

Gunakan Definition of Done PRD §11. Status PROGRESS: `UNKNOWN`, `NOT_STARTED`, `IN_PROGRESS`, `IMPLEMENTED`, `VERIFIED`, `BLOCKED`. Hanya `VERIFIED` jika bukti pengujian relevan tersedia. Jika sebagian teruji, jelaskan cakupannya; jangan menyatakan seluruh modul VERIFIED jika syaratnya belum terpenuhi.

Laporan akhir setiap tugas: tujuan; perubahan dan alasan; file/schema; test/perintah dan hasil aktual; risiko/hal yang belum teruji; status PROGRESS; target selanjutnya. Jangan mengarang hasil, versi, data, atau tampilan localhost. Tidak perlu commit/push otomatis.
