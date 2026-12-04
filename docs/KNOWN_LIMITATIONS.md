# Batasan CetakHub

| Area | Status dan batas bukti |
|---|---|
| SEC-09 | Terbuka. Deployment, HTTPS, cookie Secure, proxy, document root, ACL storage privat, dan ukuran unggahan melalui SAPI server target belum diverifikasi. Bukti loopback tidak mewakili server publik. |
| Runtime target | PHP 8.2.12 dan Laravel 12.74.0 telah dipakai dalam verifikasi. PHP 8.4 merupakan target PRD yang belum diuji. |
| Basis data | Otorisasi, transaksi dan konkurensi telah diuji pada MariaDB 10.4.32 sesuai cakupan laporan. MySQL belum diuji. SQLite in-memory menguji fungsi dan invariant, sementara lock wait dan deadlock teruji pada MariaDB terisolasi. |
| SEC-11 | Terbuka. Probe SQLite pada volume sintetis memberi bukti awal. Performa skala besar, pencarian awalan wildcard, dan ukuran opsi form/filter belum dievaluasi di server target. |
| MariaDB XAMPP | Pemulihan tabel sistem dikonfirmasi pengguna. Pembacaan `mysql.db` dan pemberian hak skema demo berhasil. Percobaan historis `1030` untuk akun konkurensi tidak diulang. Akar kerusakan fisik belum diketahui. |
| Lingkungan demo | Provisioning, isolasi akun, 14 migration, serta integritas dataset aktual terverifikasi pada MariaDB lokal. Pengguna mengonfirmasi seluruh skenario `DEMO-01`–`DEMO-06` lulus di lingkungan demo. |
| Diagram | Empat sumber Mermaid cocok dengan blok Markdown dan telah ditinjau lokal. Hasil render di GitHub belum diverifikasi. |

MVP mencakup alur percetakan internal lima role. Portal dan registrasi pelanggan, pembayaran, pengiriman, integrasi mesin, notifikasi eksternal, akuntansi, multigudang, dan ekspor laporan berada di luar cakupan. Persediaan menggunakan kebutuhan manual tanpa reservasi. Produksi maju sesuai urutan yang tersedia, dan pembatalan berada sebelum pengeluaran bahan.

[PRD v1.1](../PRD.md) · [Review keamanan](SECURITY_REVIEW.md) · [Pengujian konkurensi](CONCURRENCY_TESTING.md)
