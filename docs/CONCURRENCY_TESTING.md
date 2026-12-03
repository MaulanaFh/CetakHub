# Pengujian konkurensi InnoDB CetakHub

Tahap 11, 3 Desember 2026. Ruang lingkup mengacu pada `PROGRESS.md` §6. Skenario perebutan stok dalam dua urutan dijalankan lebih dulu, lalu suite diperluas ke transaksi FR-02–FR-08.

## Setup lokal dengan persetujuan

1. Pastikan MariaDB/MySQL berjalan secara lokal dan aplikasi pengembangan tersedia sebagai baseline baca-saja. Gunakan akun administratif hanya untuk provisioning. Minta persetujuan sebelum membuat skema, membuat akun, memberi hak, atau menjalankan migrasi pengujian.
2. Di klien SQL lokal, periksa apakah `cetakhub_testing` dan `cetakhub_test_runner` sudah tersedia. Untuk setup baru, gunakan perintah berikut. Ganti placeholder dengan sandi acak unik dan jalankan hanya dalam sesi admin lokal. Jika nama sudah dipakai, periksa kepemilikan dan haknya sebelum mengambil tindakan.

   ```sql
   CREATE DATABASE `cetakhub_testing` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'cetakhub_test_runner'@'127.0.0.1' IDENTIFIED BY '<sandi-acak-lokal>';
   GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES
       ON `cetakhub\_testing`.* TO 'cetakhub_test_runner'@'127.0.0.1';
   ```

   Gunakan akun `@localhost` hanya bila server setempat menggunakannya untuk autentikasi koneksi loopback. DSN runner selalu memakai TCP `127.0.0.1`. Guard menerima kedua bentuk `CURRENT_USER()` tersebut. Karakter `\_` pada `GRANT` membuat garis bawah menjadi literal di pola nama skema, sehingga skema lain dengan nama mirip tidak ikut mendapat hak. [Dokumentasi MariaDB MaxScale](https://mariadb.com/docs/maxscale/maxscale-security/authentication-modules) · [Referensi MySQL](https://dev.mysql.com/doc/refman/8.4/en/request-access.html)

3. Salin contoh dengan `Copy-Item .env.example.innodb .env.innodb`. Contoh menggunakan port `33317` dan menyediakan `DB_PASSWORD` kosong. Isi sandi yang dibuat saat provisioning di `.env.innodb`. Sesuaikan port hanya bila instance pengujian memang memakai port lain. Untuk sandi dengan karakter khusus, gunakan nilai dotenv yang diapit tanda petik tunggal. Git mengabaikan `.env.innodb`.
4. Jalankan pemeriksaan baca-saja dari akar repository.

   ```powershell
   php tests/Concurrency/run.php --innodb check
   ```

   Runner berada di `tests/Concurrency` di luar document root `public`, tanpa route aplikasi. Guard PHP CLI mengembalikan HTTP 404 sebelum bootstrap jika file dijalankan lewat server web. Guard database mewajibkan `--innodb`, koneksi PDO `mysql`, host `127.0.0.1`, skema tepat `cetakhub_testing`, akun lokal khusus, dan `SELECT DATABASE()` yang cocok. Guard menolak `DB_URL`, cache konfigurasi Laravel, grant global, grant berlebih, role, dan grant skema dengan wildcard. Probe `SELECT 1 FROM cetakhub.users LIMIT 0` harus ditolak oleh server. Setiap worker membuka PDO sendiri dari `.env.innodb` dan memasang koneksi yang sudah diperiksa itu ke Laravel. Sesi putus atau konfigurasi hilang menghentikan proses tanpa fallback.

5. Setelah `check` lulus dan migrasi disetujui, jalankan migrasi maju dengan akun pengujian yang sama. Perintah ini memakai 13 migration aplikasi sesuai kebutuhan dan tanpa seeder. Jika setup terhenti setelah sebagian DDL diterapkan, periksa skema dan catatan `migrations` sebelum menjalankan ulang.

   ```powershell
   php tests/Concurrency/run.php --innodb migrate
   php tests/Concurrency/run.php --innodb stock
   php tests/Concurrency/run.php --innodb suite
   php tests/Concurrency/run.php --innodb audit
   ```

Mode `stock` dan `suite` memeriksa catatan migrasi dan engine semua delapan tabel bisnis. Runner menggunakan satu advisory lock supaya setup dan rangkaian yang menulis fixture dijalankan bergantian. Untuk pengujian terfokus, tambahkan awalan ID, misalnya `php tests/Concurrency/run.php --innodb suite production`. Mode `audit` menjalankan kueri agregat di dalam transaksi baca-saja. Keluaran JSON mencatat hasil, ID koneksi dan bukti overlap. Exit code `1` pada runner menandakan kegagalan pemeriksaan, skenario, atau proses worker. Worker yang sengaja mencapai batas timeout memiliki exit code `1` dan diperiksa sebagai hasil yang diharapkan oleh runner.

### Instance yang dipakai saat Tahap 11

MariaDB XAMPP pengembangan kembali dapat dibaca setelah restart yang disetujui. Pemberian hak pada server tersebut terputus dengan `2006`, lalu setelah pemulihan mengembalikan `1030`. Error `1030` tetap tercatat sebagai kendala infrastruktur yang belum diselesaikan. Penyebabnya belum terkonfirmasi. Skema kosong dan akun tanpa hak pengujian yang terbentuk pada server itu dipertahankan. Pengujian dijalankan pada instance MariaDB XAMPP `127.0.0.1:33317` dengan direktori data khusus yang diabaikan Git. `.env.innodb` lokal menunjuk port itu. Akun root sementara digunakan saat provisioning. Semua mode runner menggunakan akun pengujian terbatas. Log historis XAMPP memuat assertion InnoDB `slot`. [Laporan MariaDB tentang assertion yang sama](https://jira.mariadb.org/browse/MCOL-6062)

#### Menjalankan instance

Jalankan dari akar workspace setelah memastikan `netstat -ano -p tcp` tidak menampilkan listener di port `33317`. Gunakan direktori data yang sudah diprovisikan.

```powershell
$data = (Resolve-Path -LiteralPath 'storage/framework/testing/innodb-server-33317' -ErrorAction Stop).Path
Start-Process -FilePath 'C:/xampp/mysql/bin/mysqld.exe' `
    -ArgumentList '--no-defaults','--basedir=C:/xampp/mysql',"--datadir=`"$data`"",'--port=33317','--bind-address=127.0.0.1','--standalone','--log-error=phase11-mariadb.log' `
    -WorkingDirectory $data -WindowStyle Hidden
```

Setelah listener `127.0.0.1:33317` terlihat, periksa target dan akun runner.

```powershell
php tests/Concurrency/run.php --innodb check
```

#### Menghentikan instance

Tunggu semua suite dan worker selesai. Cocokkan PID dari direktori data pengujian dengan listener `127.0.0.1:33317` dan executable XAMPP sebelum mengirim sinyal shutdown MariaDB. Event `MySQLShutdown<PID>` berlaku untuk proses yang memiliki PID itu. Prosedur ini tidak memerlukan perubahan hak akun runner. [Kode sumber MariaDB 10.4.32 untuk Windows](https://github.com/MariaDB/server/blob/mariadb-10.4.32/sql/mysqld.cc#L5705-L5715)

```powershell
$data = (Resolve-Path -LiteralPath 'storage/framework/testing/innodb-server-33317' -ErrorAction Stop).Path
$pidFiles = @(Get-ChildItem -LiteralPath $data -Filter '*.pid' -File)
if ($pidFiles.Count -ne 1) { throw 'PID instance pengujian tidak dapat dipastikan.' }
$testId = [int](Get-Content -LiteralPath $pidFiles[0].FullName -Raw).Trim()
$listener = netstat -ano -p tcp | Where-Object {
    $_ -match "^\s*TCP\s+127\.0\.0\.1:33317\s+0\.0\.0\.0:0\s+\S+\s+$testId\s*$"
}
$server = Get-Process -Id $testId -ErrorAction Stop
$binary = (Resolve-Path -LiteralPath 'C:/xampp/mysql/bin/mysqld.exe' -ErrorAction Stop).Path
if (-not $listener -or $server.Path -ne $binary) { throw 'Listener dan proses pengujian tidak cocok.' }

$shutdown = [Threading.EventWaitHandle]::OpenExisting("MySQLShutdown$testId", [Security.AccessControl.EventWaitHandleRights]::Modify)
try {
    if (-not $shutdown.Set()) { throw 'Sinyal shutdown gagal dikirim.' }
} finally {
    $shutdown.Dispose()
}
if (-not $server.WaitForExit(30000)) { throw 'Shutdown belum selesai. Periksa log instance pengujian.' }
```

Periksa bahwa listener `33317` sudah hilang dan `phase11-mariadb.log` pada direktori data pengujian mencatat `Shutdown complete`. Jika PID, listener, atau event tidak sesuai, hentikan prosedur sebelum mengirim sinyal dan cek identitas proses. Pertahankan instance, skema, dan akun hasil setup parsial sampai ada persetujuan cleanup.

## Sinkronisasi dan pemeriksaan

- Proses induk membuat fixture sintetis menggunakan service aplikasi. Kebutuhan 80 lembar untuk masing-masing pesanan ditambahkan setelah Admin menyetujui desain terbaru. Stok masuk 100 dicatat melalui service jurnal. Semua fixture sudah di-commit ketika worker mulai.
- Worker `holder` dan `contender` adalah proses PHP CLI independen, ditambah koneksi pengamat di proses induk. Ketiga ID koneksi harus berbeda. Kedua worker memanggil `OrderMaterialManagement::confirm()` dengan actor Inventory dan snapshot yang dibuat saat setup fixture.
- Listener `QueryExecuted` menahan holder setelah `SELECT ... FROM materials ... FOR UPDATE` berhasil saat transaksi masih terbuka. Contender mulai setelah marker `material-locked`. Ia memakai `innodb_lock_wait_timeout = 1` hanya untuk sesinya dan harus menerima error server `1205` dari query lock bahan ketika holder masih hidup dan belum mendapat izin commit. Marker menandai timeout dan rollback Laravel. Induk melepaskan holder lalu menunggu sukses commit sebelum membuka barrier percobaan ulang contender. Polling hanya menunggu marker dan status proses.
- Contender harus memakai percobaan kedua dari batas tiga pada service. Setelah holder commit, penolakan stok kurang harus datang dari validasi bisnis. Runner mencatat nomor percobaan, SQLSTATE, kode MariaDB/MySQL, hasil, dan exit code. Kategori mencakup penolakan bisnis, `1205`, `1213`, dan kegagalan infrastruktur. Batas waktu marker 15 detik dan proses 35 detik. Parent menghentikan dan mengambil keluaran worker saat selesai atau gagal.
- Pada skenario yang mengecek kelanjutan dalam transaksi pertama, induk mengamati `SELECT ... FOR UPDATE` contender pada `SHOW FULL PROCESSLIST` saat holder masih berada di barrier. Akun terbatas melihat sesi miliknya sendiri. Induk kemudian melepas holder, sehingga contender membaca hasil setelah lock tanpa memulai transaksi baru. Skenario penurunan role Owner menerima retry pada `1213` dan tetap memeriksa otorisasi pelaku setelah lock. Batas proses suite lanjutan 40 detik.
- Skenario deadlock memakai dua pesanan dan dua bahan independen. Hook setelah penulisan jurnal dan riwayat menahan kedua transaksi, lalu masing-masing mencoba mengambil lock bahan transaksi lain. MariaDB memilih satu korban error `1213`. Setelah Laravel mengulang transaksi korban, kedua pesanan harus menyimpan tepat satu jurnal dan satu riwayat masing-masing. Skenario berbeda menahan holder sampai contender menghabiskan ketiga percobaan `1205`. Unggahan diuji dengan `1205` setelah file baru ditulis, diikuti percobaan ulang eksplisit serta pemeriksaan file lama dan file yatim.
- Pemeriksaan mencakup saldo akhir persis `20.000`, jurnal masuk S0→100 dan tepat satu `out` 100→20, serta token `order:<id>:<material_id>`. Pemenang harus `ready_production` dengan satu `waiting_queue` milik actor Inventory. Pesanan kedua tetap `waiting_material` tanpa jurnal atau riwayat. Kedua kebutuhan tetap 80 dan kedua transaksi harus tertutup. Variasi kedua membalik pesanan yang memegang lock lebih dulu.
- Disk desain memakai `storage/framework/testing/innodb-<id>/app/designs` yang sama di seluruh proses untuk satu run. Guard memeriksa path fisik dan direktori environment kosong. Laravel tetap melewati guard SQLite saat bootstrap, lalu runner khusus memasang PDO pengujian. `.env` utama, `phpunit.xml`, dan bootstrap aplikasi tetap memakai aturan masing-masing.

## Matriks dan hasil aktual

`Lulus` berarti skenario sudah dieksekusi pada lingkungan yang disebutkan. `Gagal` berarti skenario dieksekusi dan melanggar ekspektasi. `Dilewati` berarti skenario sengaja dikecualikan dari run, sedangkan `Belum diuji` mencakup skenario yang belum dapat dieksekusi.

| ID keluaran | Skenario | Hasil aktual |
|---|---|---|
| G-01–G-03 | Tolak konfigurasi dan pengalihan database, role, URL, cache, akses lintas skema, dan grant berlebih | Lulus, 21 kasus regresi guard. `check` juga lulus dengan akun terbatas MariaDB dan probe terhadap `cetakhub` ditolak. |
| `stock-first-a`, `stock-first-b` | Perebutan stok 100 untuk dua pesanan masing-masing 80 | Lulus 2/2. Contender menerima `1205`, lalu validasi stok kurang. Saldo akhir 20, satu pengeluaran dan satu `waiting_queue`. |
| `owners-deactivate`, `owners-demote` | Dua Owner saling menonaktifkan atau menurunkan role | Lulus 2/2. Satu Owner tetap aktif, actor yang perannya berubah atau telah nonaktif ditolak setelah lock. |
| `customer-archive-{first,second}` | Arsip pelanggan vs pembuatan pesanan | Lulus 2/2. Saat arsip lebih dulu, pembuatan ditolak. Saat pembuatan lebih dulu, arsip ditolak. |
| `orders-unique`, `order-move-{first,second}` | Dua pembuatan pada pelanggan sama dan pemindahan vs arsip pelanggan tujuan | Lulus 3/3. Kode `ORD-` unik. Pelanggan arsip tidak menjadi tujuan pesanan aktif. |
| `design-uploads`, `design-decisions` | Dua unggahan dan dua keputusan pada versi pending yang sama | Lulus 2/2. Tepat satu versi baru, file lama utuh, dan versi pending hanya diputuskan sekali. |
| `design-cancel-upload-{first,second}`, `design-cancel-review-{first,second}` | Pembatalan vs unggah atau review | Lulus 4/4. Jika pembatalan lebih dulu, aksi desain ditolak. Jika aksi desain lebih dulu, pembatalan tetap sah dan riwayat desain tersimpan. |
| `design-edit-{first,second}` | Edit spesifikasi vs unggahan pertama | Lulus 2/2. Edit berlaku jika lebih dulu dan ditolak setelah unggahan. |
| `design-rollback`, `design-upload-timeout` | Rollback file setelah exception dan timeout server | Lulus 2/2. File lama utuh dan unggahan gagal tidak meninggalkan file baru. Timeout membatasi unggah pada satu percobaan. Permintaan baru menyimpan versi berikutnya. |
| `material-archive-{need,stock,correction,issue}-{first,second}` | Arsip bahan vs kebutuhan, jurnal, koreksi, atau konfirmasi | Lulus 8/8. Bahan arsip tidak digunakan pada transaksi baru. Kebutuhan aktif dan saldo positif mencegah arsip. |
| `material-unit-{need,stock,issue}-{first,second}` | Perubahan satuan vs kebutuhan, stok atau konfirmasi | Lulus 6/6. Kebutuhan atau jurnal yang lebih dulu membekukan satuan. Perubahan ke lembar yang lebih dulu menyebabkan kuantitas pecahan ditolak. |
| `issue-duplicate`, `issue-multi-material` | Konfirmasi ganda dan beberapa bahan dengan input terbalik | Lulus 2/2. Replay tidak mengeluarkan bahan lagi. Lock bahan diurutkan menurut ID dan kekurangan bahan kedua mencegah perubahan parsial. |
| `stock-in-replay`, `stock-out-replay`, `stock-token-conflict` | Token stok manual sama, termasuk payload berbeda | Lulus 3/3. Satu entri jurnal dan satu perubahan saldo. Konflik payload ditolak. |
| `correction-same-token`, `correction-other-token` | Koreksi bersamaan dengan token sama dan berbeda | Lulus 2/2. Satu baris pembalik untuk transaksi asal. |
| `issue-cancel-{first,second}` | Pembatalan vs pengeluaran | Lulus 2/2. Persediaan dan antrean hanya tercatat jika konfirmasi lebih dulu. |
| `requirement-edit-{first,second}`, `requirement-delete-{first,second}` | Edit/hapus kebutuhan vs konfirmasi, dengan snapshot usang | Lulus 4/4. Snapshot lama ditolak jika kebutuhan berubah lebih dulu. Jika pengeluaran lebih dulu, kebutuhan tetap beku. |
| `production-advance`, `production-complete-{first,second}` | Dua operator memakai ID riwayat sama, penyelesaian vs arsip | Lulus 3/3. Tahap tercatat sekali, arsip hanya berlaku saat terminal, saldo dan jurnal tetap sama. |
| `retry-exhausted`, `retry-deadlock` | Tiga lock timeout berturut-turut dan deadlock terkontrol | Lulus 2/2. `1205` berhenti pada percobaan ketiga. Korban `1213` berhasil pada percobaan kedua tanpa jurnal atau antrean ganda. |

Pemeriksaan guard, 13 migrasi maju, dua skenario awal, dan 49 kasus lanjutan selesai pada MariaDB `10.4.32-MariaDB` dengan sesi `REPEATABLE-READ`. Hasil akhir InnoDB adalah **51 lulus, 0 gagal, 0 dilewati, dan 0 skenario yang diminta tertunda pada MariaDB**. MySQL tetap belum diuji. Pemeriksaan pengembangan setelah restart mengonfirmasi 13 migrasi hingga batch 9. Audit pengembangan baca-saja sebelum setup mengonfirmasi delapan tabel InnoDB.

Pada run stok `innodb-a5e9f5e18671a85bbe970242`, koneksi pengamat `148` mencatat pasangan worker `149/150` dan `151/152`. Pesanan `56` dan `59` masing-masing menang dan memiliki jurnal serta antrean awal. Pesanan `57` dan `58` tetap `waiting_material`. Kedua saldo final `20.000`. Pada run suite `innodb-444b2d07908865fe67dfd9ca`, observasi `production-advance` menunjukkan koneksi `247` menunggu lock pesanan dari koneksi `246`, lalu ditolak dalam percobaan pertamanya. Pada deadlock terkontrol, koneksi `205` menerima `1213/40001` sebelum sukses saat retry. Koneksi `203` menerima `1205` tiga kali pada uji batas retry. Pada uji timeout unggahan, koneksi `187` menerima `1205` sekali dan tidak menyisakan berkas baru.

Audit baca-saja terakhir menemukan nol penyimpangan pada 14 invariant transaksi dan relasi. Pemeriksaan meliputi rekonsiliasi saldo, kontinuitas dan aritmetika jurnal, koreksi, kecocokan kebutuhan/pengeluaran, prasyarat, antrean dan urutan produksi, urutan versi desain, dan arsip. Bukti JSON lokal ada di `storage/framework/testing/innodb-check-final.log`, `innodb-stock-final.log`, dan `innodb-suite-final.log`.

Pada eksekusi awal, harness belum menerima deadlock saat penurunan role Owner dan belum menginisialisasi format kegagalan asersi PHPUnit. Harness kemudian mencatat retry `1213` dan memeriksa otorisasi setelahnya. Satu ekspektasi pembatalan juga diselaraskan dengan penolakan validasi status aktual. Semua skenario diulang sesudah koreksi harness. Hasil pengujian tidak memerlukan perubahan service atau migration aplikasi.

Suite default `php artisan test --compact --do-not-cache-result` lulus 160 tes dan 3.012 assertion, termasuk 21 regresi guard dengan 52 assertion. Pint pada file terkait, `git diff --check`, dan `npm.cmd run build` lulus. Vite 6.4.6 membangun 61 modul dengan Rollup WebAssembly 4.69.2.

Pada finalisasi checkpoint, pengguna mengonfirmasi sembilan smoke test pengembangan lulus. Snapshot baca-saja `cetakhub` kembali menunjukkan 13 migration `Ran` hingga batch 9, delapan tabel bisnis InnoDB, satu Owner aktif dan nol penyimpangan pada 17 pemeriksaan agregat. Pada instance pengujian, `check` dan audit 14 invariant lulus ulang. Pemeriksaan 62 route menemukan nol route runner. Probe HTTP langsung lewat server PHP loopback menghasilkan 404 dengan body kosong. Prosedur shutdown diverifikasi sampai pengecekan PID, listener, executable, dan hak membuka event. Instance tetap berjalan.

## Audit transaksi, constraint, dan retry

`CustomerOrderLifecycle` mengunci pelanggan sebelum membuat pesanan atau memeriksa pesanan aktif saat arsip. `OrderManagement::update` mengambil lock pelanggan asal/tujuan berdasarkan ID sebelum pesanan. `OrderMaterialManagement` mengunci pesanan sebelum bahan dan konfirmasi mengurutkan bahan menurut ID. `MaterialManagement` memakai lock bahan dan query biasa untuk memeriksa kebutuhan/riwayat, sehingga tidak mengambil lock pesanan dengan urutan terbalik. `UserManagement` mengunci himpunan Owner aktif dan membaca ulang kedua akun dengan lock sebelum otorisasi.

Pada `REPEATABLE READ`, query biasa dapat memakai snapshot yang dibentuk query biasa sebelumnya di transaksi. Konfirmasi membaca actor, kebutuhan, dan desain setelah lock pesanan. Skenario multi-bahan menunjukkan bahwa contender yang sudah membaca kebutuhan tetap melihat saldo yang diperbarui melalui `FOR UPDATE`, dalam percobaan yang sama. Desain memakai locking read untuk versi terbaru dan actor dalam transaksi unggah/review. Produksi membaca riwayat setelah lock pesanan dan tes dua operator membuktikan bahwa ID riwayat lama ditolak. Jurnal manual mengambil lock bahan sebelum membaca token dan referensi koreksi. Tes replay serta koreksi ganda memperlihatkan efek transaksi pertama pada percobaan pertama contender.

Migration menyediakan FK riwayat, keunikan kode pesanan, pasangan versi desain, path desain, kebutuhan dan pengeluaran per bahan/pesanan, token jurnal dan referensi koreksi, serta pasangan tahap/pesanan. Konfirmasi mengandalkan lock dan token deterministik. Stok manual membedakan replay payload sama dari konflik token, dengan unique constraint sebagai perlindungan terhadap transaksi lintas bahan. Koreksi tunggal dilindungi pula oleh unique `reverses_id`.

Service transaksi yang diperiksa memakai batas tiga percobaan. Laravel me-rollback transaksi saat exception dan hanya mengulang concurrency error yang dideteksi di level transaksi terkait. `DesignManagement::upload` memakai satu percobaan karena penulisan file terjadi di dalam alur transaksi. Jika transaksi unggah gagal setelah penulisan file dicoba, service menghapus hanya path unggahan tersebut. Replay dan penolakan bisnis tetap diperiksa terpisah dari error database. Audit kode Tahap 11 belum membuktikan bug pada service atau membutuhkan perubahan pada skema.

## Cleanup

Runner mempertahankan fixture, file sintetis, dan marker per run untuk pemeriksaan. Setelah worker berhenti, catat ID `innodb-<id>` dan hasil JSON. Cleanup memerlukan persetujuan. Gunakan koneksi khusus pengujian setelah `check` lulus, periksa `SELECT DATABASE()` dan cocokkan tag run. Untuk cleanup per run, periksa relasi dan hapus hanya entitas run yang teridentifikasi dalam urutan FK, termasuk koreksi sebelum jurnal asli. Hapus direktori dengan ID yang sama hanya sesudah memeriksa bahwa path fisiknya berada di `storage/framework/testing`. Data yang terkait dengan skenario yang gagal bisa dipertahankan sampai penyebabnya ditemukan.
