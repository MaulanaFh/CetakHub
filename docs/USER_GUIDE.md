# Panduan pengguna CetakHub

## Masuk dan bekerja

Buka halaman **Masuk ke CetakHub**, isi email dan kata sandi, lalu pilih **Masuk**. Gunakan **Keluar** di topbar saat selesai. Untuk mengganti kata sandi, buka **Ganti kata sandi**, masukkan kata sandi saat ini dan konfirmasi kata sandi baru, lalu pilih **Simpan kata sandi**. Kata sandi baru minimal delapan karakter dan maksimal 72 byte. Penggantian kata sandi mencabut sesi lain yang memakai kata sandi lama. Akun nonaktif dan sesi yang telah dicabut akan diminta kembali ke login.

Sidebar menampilkan modul sesuai role. Pada layar kecil, gunakan tombol **Buka navigasi** dan tutup dengan **Tutup navigasi** atau Escape. Gunakan kolom pencarian dan **Terapkan filter** pada daftar. Pada laporan, gunakan **Terapkan Filter** dan **Reset Filter**. Pagination mempertahankan filter. Tabel lebar bisa digulir di dalam panel, dan panel tabel bisa dipilih dengan Tab.

Dashboard menampilkan pekerjaan yang relevan dengan role. Warna dan teks badge menunjukkan tahap, misalnya **Menunggu bahan**, **Siap produksi**, atau **Selesai**. Teks validasi di dekat field menjelaskan data yang perlu diperbaiki. Saat halaman menyatakan formulir sudah usang, muat ulang halaman sebelum mengulangi tindakan.

## Owner

- Buka **Dashboard** untuk melihat pesanan aktif dan selesai, tenggat, peringatan persediaan, progres produksi, dan aktivitas terbaru. Buka daftar atau detail dari tautan yang tersedia.
- Gunakan **Pengguna** untuk membuat dan mengubah akun serta mengatur status aktif. Akun sendiri dan Owner aktif terakhir dilindungi dari penonaktifan atau perubahan role yang melanggar aturan.
- Di **Laporan**, pilih tab **Pesanan**, **Persediaan**, atau **Produksi** dan atur periode atau filter. Ringkasan meliputi seluruh hasil filter. Daftar pesanan, bahan, dan produksi digunakan dalam mode pemantauan.

## Admin

1. Di **Pelanggan**, pilih **Tambah Pelanggan**, isi nama dan telepon, lalu simpan. Email dan alamat opsional. Pelanggan arsip dapat dipulihkan. Pesanan aktif mencegah pengarsipan dan menampilkan pesan **Pelanggan masih memiliki pesanan aktif.**
2. Di **Pesanan**, pilih **Tambah Pesanan**. Pilih pelanggan aktif, isi judul, deskripsi, jumlah positif, dan tenggat, lalu pilih **Simpan Pesanan**. Kode pesanan diberikan sistem. **Edit Pesanan** menerima perubahan spesifikasi sebelum unggahan pertama, sesuai tahap. Setelah ada desain, gunakan perubahan tenggat dan catatan yang tersedia.
3. Pada **Desain dan revisi**, unduh versi yang perlu ditinjau. Pada versi terbaru yang menunggu persetujuan, tulis catatan untuk **Minta revisi** atau pilih **Setujui desain**. Permintaan revisi mengembalikan pesanan ke **Proses desain**. Persetujuan memindahkannya ke **Menunggu bahan**.
4. Gunakan **Batalkan Pesanan** dengan alasan sebelum bahan dikeluarkan. Pesanan terminal dapat **Arsipkan** dan **Pulihkan**. Pesanan selesai atau dibatalkan tetap memiliki status terminal saat dipulihkan.
5. Kelola akun Designer, Inventory, dan Production melalui **Pengguna**. Aturan akun Owner dan Admin ditegakkan oleh policy.

## Designer

Buka **Pesanan** dari sidebar atau tautan dashboard. Pilih pekerjaan baru dan tekan **Mulai Desain**. Pada **Desain dan revisi**, pilih PDF, PNG, JPG, atau JPEG maksimal 20 MiB, isi catatan bila diperlukan, lalu pilih **Unggah desain**. Baca catatan peninjau pada riwayat versi ketika revisi diminta, lalu unggah versi berikutnya. Riwayat file lama tetap tersedia sesuai izin. Keputusan desain dibuat oleh Admin.

## Inventory

- Di **Persediaan**, buat atau edit bahan beserta satuan dan batas minimum. Saldo hanya berubah melalui jurnal. Bahan bersaldo nol yang tidak dipakai pesanan aktif dapat diarsipkan.
- Di **Pergerakan Stok**, gunakan **Catat stok masuk** atau **Catat stok keluar**, isi bahan, jumlah, dan alasan. Gunakan titik untuk pecahan hingga tiga desimal. Satuan lembar dan buah menggunakan bilangan bulat. Gunakan **Koreksi** pada jurnal manual yang memenuhi syarat. Sistem membuat pembalikan dengan referensi transaksi asal.
- Buka pesanan **Menunggu bahan**. Di **Kebutuhan bahan**, pilih bahan dan jumlah lalu tekan **Tambah kebutuhan**. Bandingkan kebutuhan, stok tersedia, dan kekurangan. **Konfirmasi pengeluaran bahan** memeriksa seluruh bahan secara atomik. Jika stok tidak cukup, pesanan tetap menunggu dan jurnal pengeluaran belum terbentuk.
- Jika muncul **Kebutuhan atau desain berubah. Muat ulang halaman sebelum mengonfirmasi pengeluaran.**, buka data terkini sebelum mengulang. Setelah konfirmasi berhasil, pesanan menjadi **Siap produksi** dan kebutuhan terkunci. Gunakan **Laporan** untuk laporan persediaan.

## Production

Buka **Produksi** dan filter tahap atau tenggat. Pilih **Detail produksi** dan **Unduh desain final**. Gunakan **Mulai cetak**, **Mulai finishing**, dan **Selesaikan produksi** sesuai urutan, dengan catatan opsional. Timeline mencatat pelaku, waktu, dan catatan. Jika tab lama menampilkan pesan **Tahap produksi telah berubah. Muat ulang halaman sebelum melanjutkan.**, segarkan sebelum melanjutkan. Laporan produksi memisahkan jumlah aktivitas dan pesanan unik.

## Batas akses

Halaman **Akses ditolak** muncul jika akun mencoba membuka tindakan atau data di luar izinnya. Gunakan **Kembali ke beranda** bila membuka alamat yang keliru. Unggahan desain disimpan privat dan diunduh melalui tautan dalam aplikasi. [Matriks role dan tampilan](UI_UX_REVIEW.md)
