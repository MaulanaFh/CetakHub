# Dokumentasi database CetakHub

Skema mengikuti [migration aktual](../database/migrations) dan [model Eloquent](../app/Models). Pada MariaDB, kolom `id` adalah `BIGINT UNSIGNED` auto-increment dan PK. FK memakai `BIGINT UNSIGNED`. `timestamps()` menambah `created_at` dan `updated_at` bertipe timestamp nullable tanpa default eksplisit. Eloquent mengisi keduanya pada penulisan standar. `deleted_at` pada soft delete adalah timestamp nullable dengan kondisi awal kosong. Keterangan `VARCHAR` tanpa panjang berarti 255 karakter. Kolom wajib tidak memiliki default eksplisit kecuali disebutkan. FK bisnis membatasi penghapusan fisik dari parent yang masih direferensikan.

## Tabel bisnis

| Tabel dan tujuan | Kolom utama | Constraint, indeks, dan integritas |
|---|---|---|
| `users` menyimpan akun | `id`, `name VARCHAR`, `email VARCHAR`, `password VARCHAR`, `email_verified_at TIMESTAMP` nullable, `remember_token VARCHAR(100)` nullable, `role VARCHAR(30)` default `admin`, `is_active BOOLEAN` default true, `session_version BIGINT UNSIGNED` default 0, timestamps | Email unik dan role berindeks. Password disimpan sebagai hash. Penonaktifan menaikkan versi sesi. Status aktif menggantikan penghapusan melalui UI. |
| `customers` menyimpan kontak | `id`, `name VARCHAR`, `phone VARCHAR(20)`, `email VARCHAR` nullable, `address TEXT` nullable, timestamps, `deleted_at` | Soft delete. Telepon dan email pelanggan dapat berulang. Layanan menolak arsip jika masih memiliki pesanan aktif. |
| `orders` menyimpan pekerjaan | `id`, `order_code VARCHAR`, `customer_id`, `user_id`, `title VARCHAR`, `description TEXT`, `size VARCHAR` nullable, `requested_material VARCHAR` nullable, `finishing VARCHAR` nullable, `quantity INT UNSIGNED`, `deadline DATE`, `notes TEXT` nullable, `status VARCHAR(30)` default `pending`, `cancelled_by` nullable, `cancelled_at TIMESTAMP` nullable, `cancellation_reason TEXT` nullable, timestamps, `deleted_at` | Kode unik. Indeks pelanggan, pembuat, pembatal, status, dan tenggat. FK pembuat dan pembatal menuju users. Kuantitas positif divalidasi layanan. Soft delete untuk status terminal. |
| `design_revisions` menyimpan versi dan review | `id`, `order_id`, `user_id`, `version INT UNSIGNED`, `file_path VARCHAR`, `original_filename VARCHAR`, `notes TEXT` nullable, `approval_status VARCHAR(30)` default `pending`, `reviewed_by` nullable, `reviewed_at TIMESTAMP` nullable, `review_notes TEXT` nullable, timestamps | `(order_id, version)` dan `file_path` unik. Indeks pengunggah dan peninjau. FK keduanya menuju users. Nama path privat dihasilkan sistem. |
| `materials` menyimpan master dan saldo | `id`, `name VARCHAR`, `unit VARCHAR`, `current_stock DECIMAL(14,3) UNSIGNED` default 0, `minimum_stock DECIMAL(14,3) UNSIGNED` default 0, timestamps, `deleted_at` | Nama unik dan `deleted_at` berindeks. Saldo hanya berubah bersama jurnal. Soft delete mensyaratkan saldo nol dan ketiadaan kebutuhan pesanan aktif. |
| `order_materials` menyimpan kebutuhan | `id`, `order_id`, `material_id`, `quantity DECIMAL(14,3) UNSIGNED`, timestamps | Pasangan pesanan dan bahan unik. `material_id` berindeks. Kuantitas positif memakai CHECK. Kebutuhan dibekukan setelah pengeluaran. |
| `stock_movements` menyimpan jurnal | `id`, `material_id`, `order_id` nullable, `user_id`, `reverses_id` nullable, `type ENUM(in,out)`, `quantity`, `stock_before`, dan `stock_after` bertipe `DECIMAL(14,3) UNSIGNED`, `notes TEXT`, `idempotency_key VARCHAR(80)`, timestamps | Kuantitas positif memakai CHECK. `idempotency_key`, pasangan `(order_id, material_id)`, dan `reverses_id` unik. `reverses_id` menunjuk jurnal asal. Indeks waktu, pelaku, dan `(material_id, created_at)`. Transaksi manual boleh tanpa order. |
| `production_histories` menyimpan tahap | `id`, `order_id`, `user_id`, `status VARCHAR`, `notes TEXT` nullable, timestamps | Pasangan `(order_id,status)` unik. Indeks pelaku dan waktu. Urutan tahap ditentukan layanan. |

Constraint numerik SQLite memakai CHECK yang meniru batas dan presisi kuantitas pada tabel terkait. Eloquent memodelkan pelanggan ke banyak pesanan, pesanan ke banyak revisi, pergerakan atau tahap, dan bahan ke banyak jurnal. Pesanan dan bahan memiliki hubungan banyak ke banyak melalui `order_materials`, dengan kuantitas pada setiap baris. Relasi historis memuat arsip bila diperlukan.

## ERD

Sumber dapat diedit di [erd.mmd](diagrams/erd.mmd). Kombinasi unik dan detail nullable tercantum pada tabel skema. [Sintaks ER Mermaid](https://mermaid.js.org/syntax/entityRelationshipDiagram.html)

```mermaid
erDiagram
    users ||--o{ orders : mencatat
    users |o--o{ orders : membatalkan
    customers ||--o{ orders : memesan
    orders ||--o{ design_revisions : memiliki
    users ||--o{ design_revisions : mengunggah
    users |o--o{ design_revisions : meninjau
    orders ||--o{ order_materials : membutuhkan
    materials ||--o{ order_materials : dipakai
    materials ||--o{ stock_movements : dijurnal
    orders |o--o{ stock_movements : terkait
    users ||--o{ stock_movements : mencatat
    stock_movements |o--o| stock_movements : membalik
    orders ||--o{ production_histories : memiliki
    users ||--o{ production_histories : menjalankan

    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar remember_token
        varchar role
        boolean is_active
        bigint session_version
        timestamp created_at
        timestamp updated_at
    }
    customers {
        bigint id PK
        varchar name
        varchar phone
        varchar email
        text address
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }
    orders {
        bigint id PK
        varchar order_code UK
        bigint customer_id FK
        bigint user_id FK
        varchar title
        text description
        varchar size
        varchar requested_material
        varchar finishing
        int quantity
        date deadline
        text notes
        varchar status
        bigint cancelled_by FK
        timestamp cancelled_at
        text cancellation_reason
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }
    design_revisions {
        bigint id PK
        bigint order_id FK
        bigint user_id FK
        int version
        varchar file_path UK
        varchar original_filename
        text notes
        varchar approval_status
        bigint reviewed_by FK
        timestamp reviewed_at
        text review_notes
        timestamp created_at
        timestamp updated_at
    }
    materials {
        bigint id PK
        varchar name UK
        varchar unit
        decimal current_stock "14,3"
        decimal minimum_stock "14,3"
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }
    order_materials {
        bigint id PK
        bigint order_id FK
        bigint material_id FK
        decimal quantity "14,3"
        timestamp created_at
        timestamp updated_at
    }
    stock_movements {
        bigint id PK
        bigint material_id FK
        bigint order_id FK
        bigint user_id FK
        bigint reverses_id FK, UK
        enum type
        decimal quantity "14,3"
        decimal stock_before "14,3"
        decimal stock_after "14,3"
        text notes
        varchar idempotency_key UK
        timestamp created_at
        timestamp updated_at
    }
    production_histories {
        bigint id PK
        bigint order_id FK
        bigint user_id FK
        varchar status
        text notes
        timestamp created_at
        timestamp updated_at
    }
```

## Infrastruktur Laravel

| Tabel | Kolom dan fungsi |
|---|---|
| `migrations` | `id`, nama `migration`, dan nomor `batch` untuk riwayat migration. |
| `password_reset_tokens` | Email PK, token, dan `created_at` nullable. MVP menyediakan penggantian kata sandi untuk akun yang sudah masuk. |
| `sessions` | ID string PK, `user_id` nullable berindeks, `ip_address` nullable, `user_agent` nullable, payload, dan `last_activity` berindeks. Migration sesi tidak memasang FK pada `user_id`. Demo memakai session file. |
| `cache` dan `cache_locks` | Key string PK, nilai atau pemilik lock, dan expiration. Demo memakai cache file. |
| `jobs` | ID PK, antrean berindeks, payload, jumlah percobaan, waktu reservasi nullable, waktu tersedia, dan waktu dibuat. |
| `job_batches` | ID string PK, nama, jumlah job/tertunda/gagal, ID job gagal, options nullable, serta waktu dibuat, batal, dan selesai. |
| `failed_jobs` | ID PK, UUID unik, koneksi, antrean, payload, exception, dan `failed_at` default waktu saat ini. |

Status migration pengembangan terbaca 14 `Ran` hingga batch 10 pada MariaDB 10.4.32. Hasil tersebut berlaku untuk target development yang diperiksa secara baca-saja.
