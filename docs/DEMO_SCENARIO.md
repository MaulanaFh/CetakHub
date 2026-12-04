# Skenario presentasi CetakHub

Durasi sekitar 13 menit. Gunakan hanya [lingkungan demo](DEMO_SETUP.md) atau ruang uji terisolasi dengan data sintetis. Siapkan lima akun di profil browser yang berbeda dan satu PDF sintetis. Sebagai Designer, PDF dapat diambil lewat **Unduh versi 2** pada pesanan **Menu musiman versi 2 Demo**. Dataset awal memiliki 30 pesanan, 22 di antaranya aktif, enam selesai, dan dua dibatalkan. **Tinta Yellow** tersedia dengan saldo 0.000 liter.

| Menit | Role dan kegiatan | Input serta hasil yang diperlihatkan |
|---|---|---|
| 0–1 | Pengantar | Jelaskan pekerjaan yang sebelumnya tersebar di catatan pelanggan, desain, gudang, dan produksi. Tunjukkan bagaimana satu pesanan mempertahankan riwayat lintas tim. |
| 1–2 | Owner, **Dashboard** | Lihat jumlah aktif, selesai, tenggat, stok, dan prioritas. Buka daftar dari salah satu tautan. |
| 2–4 | Admin, **Pesanan** | Pilih **Tambah Pesanan**. Pelanggan **Kopi Nusantara Demo**, judul **Poster presentasi lintas role Demo**, deskripsi **Poster A4 ilustrasi sintetis**, jumlah **10**, tenggat **H+1**. Simpan dan catat kode yang diberikan aplikasi. |
| 4–5 | Designer, detail pesanan | Pilih **Mulai Desain** dan **Unggah desain** dengan PDF sintetis serta catatan **Versi presentasi**. Status menjadi **Menunggu persetujuan**. |
| 5–6 | Admin, **Desain dan revisi** | Unduh versi untuk review, lalu **Setujui desain**. Pesanan masuk **Menunggu bahan**. Untuk menjelaskan revisi tanpa menambah waktu, buka histori **Menu musiman versi 2 Demo** yang memuat versi sebelumnya. |
| 6–8 | Inventory, detail pesanan | Tambahkan **HVS A4 80 gsm 10 lembar** dan **Tinta Yellow 0.250 liter**. Pilih **Konfirmasi pengeluaran bahan**. Perlihatkan penolakan karena tinta habis dan saldo HVS tetap 520.000 lembar pada dataset yang belum dipakai. |
| 8–9 | Inventory, **Pergerakan Stok** | **Catat stok masuk** Tinta Yellow **1.500 liter**, alasan **Penerimaan demo presentasi**. Buka ulang pesanan dan konfirmasi pengeluaran. HVS menjadi 510.000 lembar dan tinta menjadi 1.250 liter jika dataset awal belum dipakai. Pesanan masuk antrean produksi. |
| 9–11 | Production, **Produksi** | Buka **Detail produksi** untuk kode yang dicatat. **Unduh desain final**, lalu **Mulai cetak**, **Mulai finishing**, dan **Selesaikan produksi**. Perlihatkan empat entri timeline termasuk antrean, beserta pelaku, waktu, dan catatan. |
| 11–12 | Owner, **Dashboard** dan **Laporan** | Cocokkan pesanan selesai bertambah satu, telusuri pengeluaran di laporan persediaan, dan lihat aktivitas serta pesanan unik di laporan produksi. |
| 12–13 | Designer dan Owner | Perlihatkan menu sesuai role. Sebagai Designer, buka URL daftar pengguna pada host demo dan lihat **Akses ditolak**. Owner dapat membaca pesanan tanpa kontrol transaksi bisnis. |

## Jalur cadangan

- **Katalog perlu revisi Demo** memperlihatkan desain perlu revisi. **Menu musiman versi 2 Demo** memperlihatkan dua versi dan keputusan yang masih menunggu.
- **Poster tinta kuning Demo** memiliki dua kebutuhan dan salah satunya habis. Gunakan untuk mendemonstrasikan penolakan selama Tinta Yellow belum diisi. **Spanduk bazar kampus Demo** memiliki kebutuhan yang mencukupi pada dataset awal.
- **Brosur seminar digital Demo** sudah siap produksi. **Flyer dalam finishing Demo** memiliki timeline sampai finishing. **Katalog arsip Demo** dapat dicari dari laporan sebagai pesanan selesai yang diarsipkan.
- Jika waktu terbatas, gunakan jalur cadangan dari langkah yang dibutuhkan. Sesuaikan angka yang disebutkan dengan saldo dan riwayat saat itu. [Bukti tangkapan layar](screenshots/README.md)

## Checklist acceptance Tahap 14

| ID | Langkah dan kriteria | Bukti finalisasi |
|---|---|---|
| DEMO-01 | Verifikasi `seed-demo --check --env=demo`, akun dan skema efektif, runtime privat, serta 14 migration. | **Lulus.** Pengguna mengonfirmasi pemeriksaan dari PowerShell biasa setelah perbaikan ACL. Audit ulang mengonfirmasi akun dan skema demo, akses lintas skema ditolak, serta 14 migration `Ran`. |
| DEMO-02 | Buat dataset dan masuk dengan kelima akun. Periksa hasil invariant, prompt kata sandi, menu, dan hak akses. | **Lulus menurut konfirmasi pengguna.** Audit baca-saja mengonfirmasi dataset aktual dan lima role aktif. |
| DEMO-03 | Buka daftar pesanan, persediaan, produksi dan tiga laporan. Coba filter periode serta unduh desain melalui route resmi. | **Lulus menurut konfirmasi pengguna.** Agregat tiga laporan cocok dengan snapshot 30 hari dan 23 PDF privat tersedia. |
| DEMO-04 | Jalankan skenario stok kurang, konfirmasi, dan replay. Cocokkan saldo dan tahap produksi. | **Lulus menurut konfirmasi pengguna.** Audit snapshot mengonfirmasi saldo, pengeluaran tunggal, dan urutan riwayat. |
| DEMO-05 | Pastikan generator menolak rerun pada target terisi dan mempertahankan baris serta file. | **Lulus menurut konfirmasi pengguna.** Pengujian SQLite juga mencakup penolakan rerun dan perlindungan data serta file. |
| DEMO-06 | Tinjau panduan, diagram, dan screenshot bersama presenter. | **Lulus menurut konfirmasi pengguna.** Audit kandidat mencakup empat diagram dan 16 gambar sintetis. |

Pengguna mengonfirmasi langsung telah menjalankan keenam skenario dan seluruhnya lulus. [Ringkasan pengujian](TESTING_SUMMARY.md)
