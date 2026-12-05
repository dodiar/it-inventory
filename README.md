# IT Inventory Management System

Sistem manajemen inventaris gudang dan siklus hidup aset IT terpadu berbasis **Laravel 13** (**Server-Rendered Blade Web UI** + **REST API `/api/v1`**) dengan database **MySQL 8.4**, **Tabler UI**, dan **SweetAlert2**.

Aplikasi ini dirancang untuk mencatat barang habis pakai (*consumables*) maupun perangkat keras ber-nomor seri (*serialized IT assets*) secara presisi, transaksional, tahan kondisi balapan (*concurrency-safe*), dan terdokumentasi penuh melalui jurnal mutasi serta *audit log* yang tidak dapat dimanipulasi (*append-only*).

---

## Daftar Isi

1. [Tentang Aplikasi & Fitur Utama](#1-tentang-aplikasi--fitur-utama)
2. [Technology Stack & Library](#2-technology-stack--library)
3. [Arsitektur, Struktur Folder & Konvensi Penamaan File](#3-arsitektur-struktur-folder--konvensi-penamaan-file)
4. [Arsitektur Frontend (Blade + Vite + Tabler UI + SweetAlert2)](#4-arsitektur-frontend-blade--vite--tabler-ui--sweetalert2)
5. [Skema Database (16 Tabel Domain)](#5-skema-database-16-tabel-domain)
6. [Dokumentasi REST API (`/api/v1`)](#6-dokumentasi-rest-api-apiv1)
7. [Cara Setup Project](#7-cara-setup-project)
8. [Cara Menjalankan Aplikasi](#8-cara-menjalankan-aplikasi)
9. [Cara Test Aplikasi & Code Quality](#9-cara-test-aplikasi--code-quality)

---

## 1. Tentang Aplikasi & Fitur Utama

Aplikasi mengelola seluruh operasional inventaris IT dalam satu basis kode terpadu dengan kapabilitas utama:

- **Dual Tracking Mode pada Katalog Barang (`items`):**
  - **`QUANTITY` (Stok Massal / Habis Pakai):** Dilacak berdasarkan saldo per lokasi gudang (`is_stock_location = true`) dengan ketelitian desimal `DECIMAL(18,3)` menggunakan ekstensi `bcmath`. Mendukung transaksi **Receipt (Barang Masuk)**, **Issue (Barang Keluar)**, **Transfer Antar-Gudang**, **Adjustment (Stok Opname IN/OUT)**, dan **Reversal (Jurnal Pembalik)** tanpa menghapus histori.
  - **`SERIALIZED` (Unit Aset Fisik Unik):** Dilacak per unit fisik menggunakan `asset_tag` dan `serial_number`. Mendukung siklus hidup penuh: **Registrasi Aset → Penugasan ke Pegawai (Assign) → Pengembalian (Return) → Mutasi Lokasi Fisik (Transfer) → Tiket Maintenance → Penghentian Permanen (Retirement)**.
- **Kontrol Akses Berbasis Peran (RBAC 3 Role):**
  - **`ADMIN`:** Akses penuh seluruh fitur operasional, pengelolaan pengguna/role/departemen, pemindahan ke *Trash* & *Restore*, keputusan *Asset Retirement*, dan peninjauan *Audit Logs*.
  - **`IT_STAFF`:** Akses tulis operasional harian (katalog master barang/kategori/satuan/lokasi/pegawai, transaksi stok, registrasi & penugasan aset, mutasi lokasi, serta tiket maintenance) dan seluruh laporan.
  - **`VIEWER`:** Akses baca (*read-only*) pada dashboard, daftar inventaris/aset, serta laporan & ekspor CSV.
- **Integritas Transaksi & Concurrency Safety:**
  - Seluruh mutasi stok dan aset dibungkus dalam transaksi database (`DB::transaction`) dengan *pessimistic row-level locking* (`SELECT ... FOR UPDATE` berurutan deterministik berdasarkan pasangan `(item_id, location_id)`) untuk mencegah saldo negatif, *double assignment*, *double return*, *double reversal*, dan *deadlock*.
- **Kebijakan Soft Delete Ketat & Jurnal Immutable:**
  - Data master, tiket maintenance yang belum diproses, dan aset yang belum pernah bertransaksi hanya dipindahkan ke **Trash (`deleted_at`)** serta dapat dipulihkan oleh Admin.
  - Enam tabel buku besar/histori bersifat **immutable** (tidak memiliki fitur edit maupun hapus; koreksi stok wajib melalui transaksi *Reversal*).
- **Laporan, Rekonsiliasi Buku Besar & Ekspor CSV Aman:**
  - Menyediakan Laporan Saldo Stok, Laporan Daftar Aset (beserta ringkasan status), dan Buku Besar Stok (*Stock Ledger*) lengkap dengan indikator **Rekonsiliasi Otomatis** (membandingkan akumulasi mutasi masuk/keluar terhadap `stock_balances`) serta ekspor CSV yang disanitasi terhadap *CSV Formula Injection*.

---

## 2. Technology Stack & Library

### Backend & Infrastruktur Utama
| Komponen | Versi | Keterangan |
| :--- | :--- | :--- |
| **PHP** | `^8.3` | Runtime utama dengan ekstensi `bcmath` untuk aritmetika stok presisi tinggi |
| **Laravel Framework** | `^13.0` | Kerangka kerja aplikasi Web SSR (Blade) sekaligus REST API (`/api/v1`) |
| **MySQL** | `8.4 LTS` | Mesin database relasional (`InnoDB`, `utf8mb4_unicode_ci`, FK & `CHECK` constraints) |
| **Composer** | `2.x` | Manajemen paket PHP & skrip otomasi project |
| **Node.js & NPM** | `20.18+` / `10+` | Toolchain kompilasi aset frontend |

### Library PHP (`backend/composer.json`)
| Paket | Tipe | Fungsi |
| :--- | :--- | :--- |
| `laravel/framework` (`^13.0`) | Production | Routing, Eloquent ORM, Blade templating, FormRequest validation, Policies/Gates |
| `laravel/sanctum` (`^4.0`) | Production | Autentikasi API berbasis Personal Access Token (Bearer) maupun Stateful SPA Session |
| `laravel/tinker` (`^3.0`) | Production | REPL interaktif untuk inspeksi model dan layanan Laravel |
| `phpunit/phpunit` (`^12.5.12`) | Dev / Test | Pengujian otomatis Unit, Feature, Integritas DB, Atomisitas, Concurrency, dan Web UI |
| `laravel/pint` (`^1.27`) | Dev / Linter | Pemeriksa dan pemformat standar gaya kode PHP (PSR-12 / Laravel preset) |
| `fakerphp/faker` (`^1.23`) | Dev / Test | Generator data uji pada Model Factories |
| `mockery/mockery` (`^1.6`) | Dev / Test | Mocking pada pengujian kegagalan transaksi & rollback |
| `laravel/pail` (`^1.2.5`) | Dev | Pemantauan log aplikasi secara *real-time* melalui CLI |
| `nunomaduro/collision` (`^8.6`) | Dev | Pelaporan error CLI & test runner yang informatif |

### Library Frontend & UI (`backend/package.json` & Bundled Assets)
| Paket / Aset | Versi | Fungsi |
| :--- | :--- | :--- |
| `vite` | `^6.2.0` | Bundler aset CSS & ES Module JavaScript (kompatibel penuh dengan Node `v20.18+`) |
| `laravel-vite-plugin` | `^1.2.0` | Integrasi manifest Vite dengan direktif `@vite(...)` di template Blade |
| **Tabler UI** (`tabler.min.css` & `tabler.min.js`) | `1.0.0-beta20` | Design system berbasis Bootstrap 5 untuk layout admin, tabel, badge, tab, dropdown, dan modal |
| `sweetalert2` | `^11.15.10` | Toast notifikasi sukses, modal peringatan error konflik bisnis, dan dialog konfirmasi aksi |

---

## 3. Arsitektur, Struktur Folder & Konvensi Penamaan File

### Arsitektur *Dual-Delivery, Single Domain Layer*
Aplikasi menyajikan dua jalur antarmuka (**Web Blade SSR** di `routes/web.php` dan **REST API JSON** di `routes/api.php`) yang berbagi satu lapisan aturan bisnis yang sama:

```text
[ Browser (Blade SSR) ]           [ API Client / Postman / Mobile ]
          │                                       │
   routes/web.php                          routes/api.php (/api/v1)
  (Session + CSRF)                      (Sanctum Bearer / Stateful)
          │                                       │
          ▼                                       ▼
Controllers/Web/*WebController      Controllers/Api/V1/*Controller
          │                                       │
          └───────────────┬───────────────────────┘
                          ▼
        FormRequests (Validasi) + Policies/Gates (RBAC)
                          │
                          ▼
       Services/{Master,Inventory,Assets,Reports}/*Service
         (DB Transaction + Row Locking + Business Guards)
                          │
                          ▼
          Eloquent Models + AuditLogger + MySQL 8.4
```

Penanganan konflik aturan bisnis (`App\Exceptions\BusinessConflictException`) dipusatkan di [`backend/bootstrap/app.php`](backend/bootstrap/app.php):
- Untuk request `/api/*` atau `Accept: application/json` → mengembalikan **HTTP `409 Conflict`** berformat JSON.
- Untuk request Web Blade → melakukan **redirect `back()->withInput()->with('error', ...)`** sehingga input pengguna tetap tersimpan, popup SweetAlert2 muncul, dan modal form terbuka kembali secara otomatis.

### Struktur Folder Repository

```text
it-inventory/
├── backend/                                  # Aplikasi utama Laravel 13 (Web Blade + REST API)
│   ├── app/
│   │   ├── Exceptions/
│   │   │   └── BusinessConflictException.php # Exception domain untuk pelanggaran aturan bisnis (409 / Flash Error)
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   │   ├── Api/V1/                   # 22 Controller REST API JSON (/api/v1/*)
│   │   │   │   └── Web/                      # 17 Controller halaman Blade SSR (*WebController.php)
│   │   │   ├── Middleware/
│   │   │   │   └── EnsureUserIsActive.php    # Memblokir & memutus sesi/token user nonaktif atau di-trash
│   │   │   ├── Requests/                     # FormRequest bersama untuk API & Web (Master, Inventory/, Assets/)
│   │   │   └── Resources/                    # API JSON Resources (*Resource.php) untuk serialisasi respons API
│   │   ├── Models/                           # 16 Eloquent Models sesuai tabel domain
│   │   ├── Policies/                         # Policy otorisasi RBAC berbasis BaseInventoryPolicy
│   │   └── Services/                         # Lapisan logika bisnis utama (Single Source of Truth)
│   │       ├── AuditLogger.php               # Pencatat audit_logs append-only (before_data & after_data)
│   │       ├── Master/                       # CRUD + guard soft-delete & restore 8 entitas master
│   │       ├── Inventory/                    # Receipt, Issue, Transfer, Adjustment, Reversal & StockBalanceLocker
│   │       ├── Assets/                       # Registrasi, Assign, Return, Transfer, Maintenance, Retire, SoftDelete
│   │       └── Reports/                      # InventoryReportQueryService (query laporan & rekonsiliasi bersama)
│   ├── bootstrap/app.php                     # Konfigurasi routing, middleware alias, dan dual exception rendering
│   ├── database/
│   │   ├── factories/                        # Factory Eloquent untuk pengujian otomatis
│   │   ├── migrations/                       # Definisi skema 16 tabel domain, FK, index, & CHECK constraints
│   │   └── seeders/MasterDataSeeder.php      # Seeder idempoten (3 Role, Admin awal, Kategori, Satuan, Lokasi, Dept)
│   ├── public/
│   │   ├── build/                            # Output hasil kompilasi `npm run build` (diabaikan di Git)
│   │   └── vendor/tabler/tabler.min.js       # Runtime komponen Bootstrap/Tabler (Modal, Collapse, Tabs, Dropdown)
│   ├── resources/
│   │   ├── css/
│   │   │   ├── app.css                       # Entrypoint CSS Vite (mengimpor Tabler & SweetAlert2 CSS)
│   │   │   └── tabler.min.css                # Stylesheet inti Tabler UI
│   │   ├── js/
│   │   │   └── app.js                        # Vanilla JS ringan (SweetAlert2, modal reopen, theme & password toggle)
│   │   └── views/                            # Seluruh template Laravel Blade (*.blade.php)
│   │       ├── layouts/                      # app.blade.php (authenticated) & guest.blade.php (login/error)
│   │       ├── partials/                     # sidebar, topbar, page-header, status-badge, pagination, empty-state
│   │       ├── auth/login.blade.php          # Halaman autentikasi pengguna
│   │       ├── dashboard/index.blade.php     # Ringkasan KPI aset, stok kritis, dan tiket maintenance terbuka
│   │       ├── errors/{403,404}.blade.php    # Halaman error kustom bergaya Tabler
│   │       └── <nama-modul>/                 # index.blade.php (& assets/show.blade.php untuk detail 4 tab aset)
│   ├── routes/
│   │   ├── web.php                           # Definisi route antarmuka Web Blade
│   │   └── api.php                           # Definisi route REST API /api/v1
│   ├── tests/
│   │   ├── Feature/                          # 17 suite pengujian fitur, keamanan, concurrency, & Blade UI
│   │   └── Unit/                             # Unit test dasar
│   └── phpunit.xml                           # Konfigurasi test runner menggunakan MySQL `it_inventory_test`
├── docs/
│   ├── openapi.yaml                          # Spesifikasi kontrak REST API OpenAPI 3.0
│   └── test-results.md                       # Dokumentasi ringkasan skenario & hasil pengujian kualitas
└── postman/
    ├── InventoryIT.postman_collection.json   # Koleksi request Postman siap pakai untuk seluruh endpoint API
    └── local.postman_environment.json        # Environment lokal Postman (`base_url`, `token`, dll.)
```

### Konvensi Penamaan File
- **API Controllers (`app/Http/Controllers/Api/V1/`):** `<Entity>Controller.php` (contoh: `ItemController.php`, `StockTransferController.php`).
- **Web Blade Controllers (`app/Http/Controllers/Web/`):** `<Entity>WebController.php` (contoh: `ItemWebController.php`, `AssetWebController.php`), kecuali `DashboardController.php` dan `WebAuthController.php`.
- **Form Requests (`app/Http/Requests/`):** `Store<Entity>Request.php` dan `Update<Entity>Request.php` (dikelompokkan ke subfolder `Inventory/` dan `Assets/` untuk transaksi domain).
- **Services (`app/Services/`):** `<ActionOrEntity>Service.php` di dalam namespace `Master`, `Inventory`, `Assets`, dan `Reports`.
- **Policies (`app/Policies/`):** `<Entity>Policy.php` menuruni `BaseInventoryPolicy.php`.
- **Blade Views (`resources/views/`):** Folder menggunakan `kebab-case` jamak sesuai URI route (`items/`, `stock-movements/`, `maintenance-tickets/`) dengan nama file standar `index.blade.php` dan `show.blade.php`.

---

## 4. Arsitektur Frontend (Blade + Vite + Tabler UI + SweetAlert2)

Antarmuka pengguna dibangun menggunakan **Laravel Blade Server-Side Rendering (SSR)** tanpa SPA framework berat (tanpa Vue/React/Alpine/Tailwind) agar ringan, konsisten, mudah dipelihara, dan bebas konflik CSS dengan **Tabler UI (Bootstrap 5)**:

1. **Layout & Komponen Modular (`resources/views/layouts/` & `partials/`):**
   - Navigasi vertikal gelap (`partials/sidebar.blade.php`) yang otomatis menyesuaikan menu berdasarkan role (`ADMIN` melihat grup Administrasi: *Audit Logs*, *Pengguna*, *Role*; aksi tulis disembunyikan untuk `VIEWER`).
   - Dukungan penuh **Light Mode & Dark Mode** (`data-bs-theme="light|dark"` disimpan pada `localStorage['ui_theme']` dan diinisialisasi di `<head>` sebelum CSS dimuat agar bebas kedipan/*FOUC*, tersedia di desktop maupun header mobile).
2. **Pola CRUD & Modal Tanpa JavaScript Per Halaman:**
   - Pencarian, filter, tab `Data Aktif` vs `Trash`, dan paginasi bekerja murni melalui query string HTTP `GET`.
   - Penambahan dan transaksi memakai modal Bootstrap/Tabler dengan penanda `<input type="hidden" name="_modal" value="...">` sehingga nilai `old(...)` terisolasi per modal.
   - Pengeditan data menggunakan parameter `?edit={id}` yang merender `#modal-edit` dari sisi server dan membukanya otomatis melalui atribut terpusat `data-open-modal` pada `<body>`.
3. **JavaScript Minimalis & Keamanan Anti-XSS (`resources/js/app.js`):**
   - **Flash Toast & Error Alert:** Membaca `data-flash-success` dan `data-flash-error` dari session Laravel, lalu menampilkannya menggunakan properti `titleText:` dan `text:` (bukan `html:` atau `title:`) pada SweetAlert2 untuk mencegah DOM XSS. Jika terdapat error pada form modal, modal otomatis dibuka kembali setelah pengguna menutup dialog peringatan SweetAlert2.
   - **Konfirmasi Deklaratif (`<form data-confirm="...">`):** Setiap tindakan sensitif (Hapus ke Trash, Pulihkan, Mutasi/Reversal Stok, Assign/Return/Transfer/Retire Aset, Logout) dicegat dengan dialog konfirmasi SweetAlert2 sebelum dikirim ke server.
   - **Anti Double-Submit:** Menonaktifkan tombol `submit` secara otomatis begitu form dikirim agar klik ganda tidak memicu pengiriman berulang.

---

## 5. Skema Database (16 Tabel Domain)

Skema database dirancang untuk **MySQL 8.4 (`InnoDB`, `utf8mb4`)** dengan **35 Foreign Key constraints**, `CHECK` constraints di level database, serta pemisahan tegas antara tabel **Soft Delete** dan tabel **Immutable**.

### A. Tabel dengan Soft Delete (`deleted_at`) — 10 Tabel
Data pada tabel ini tidak pernah dihapus permanen oleh aplikasi (`DELETE` memindahkan baris ke Trash setelah melewati validasi keterkaitan histori, dan `POST /{resource}/{id}/restore` memulihkannya):

| Nama Tabel | Kolom Utama & Aturan Penting |
| :--- | :--- |
| `roles` | `code` (unik: `ADMIN`, `IT_STAFF`, `VIEWER`), `name`, `description` |
| `users` | `role_id` (FK), `name`, `email` (unik), `password`, `is_active`, `last_login_at` |
| `departments` | `code` (unik), `name`, `description`, `is_active` |
| `employees` | `department_id` (FK), `home_location_id` (FK nullable), `user_id` (FK unik nullable), `employee_code` (unik), `name`, `email`, `phone`, `position`, `is_active` |
| `locations` | `parent_id` (self-FK hierarki lokasi), `code` (unik), `name`, `location_type` (`OFFICE`, `BUILDING`, `FLOOR`, `ROOM`, `WAREHOUSE`), `is_stock_location`, `address`, `is_active` |
| `categories` | `parent_id` (self-FK subkategori), `code` (unik), `name`, `description`, `is_active` |
| `units` | `code` (unik), `name`, `symbol`, `description`, `is_active` |
| `items` | `category_id` (FK), `unit_id` (FK), `sku` (unik termasuk saat di-trash), `name`, `brand`, `model`, `tracking_mode` (`SERIALIZED` \| `QUANTITY`), `min_stock`, `is_active` |
| `assets` | `item_id` (FK khusus item `SERIALIZED`), `current_location_id` (FK), `registered_by_user_id` (FK), `asset_tag` (unik), `serial_number` (unik per item), `status` (`AVAILABLE`, `IN_USE`, `MAINTENANCE`, `RETIRED`, `LOST`), `asset_condition` (`GOOD`, `FAIR`, `DAMAGED`), `acquisition_date`, `acquisition_cost`, `warranty_until`, `notes` |
| `maintenance_tickets` | `asset_id` (FK), `reported_by_user_id` (FK), `handled_by_user_id` (FK nullable), `ticket_no` (unik), `status` (`OPEN`, `IN_PROGRESS`, `RESOLVED`, `CANCELLED`), `issue_description`, `resolution_note`, `cost`, `reported_at`, `started_at`, `resolved_at` *(hanya tiket `OPEN` yang belum diproses yang dapat di-trash)* |

### B. Tabel Immutable / Append-Only (Tanpa `deleted_at`) — 6 Tabel
Tabel saldo aktual dan buku besar histori tidak memiliki kolom `deleted_at` serta tidak memiliki endpoint `PATCH`/`DELETE` untuk menjaga jejak audit:

| Nama Tabel | Peran & Penjaga Integritas Database |
| :--- | :--- |
| `stock_balances` | Saldo terkini barang `QUANTITY` per lokasi gudang. Unik pada `(item_id, location_id)`, tipe `DECIMAL(18,3)` (`quantity`, `min_quantity`), dilindungi `CHECK (quantity >= 0)` dan row-lock `FOR UPDATE`. |
| `stock_movements` | Buku besar mutasi stok (`RECEIVE`, `ISSUE`, `TRANSFER`, `ADJUST_IN`, `ADJUST_OUT`). Menyimpan `movement_no` (unik), `from_location_id`, `to_location_id`, `employee_id`, `reversal_of_movement_id` (unik self-FK anti *double reversal*), `quantity > 0`, `reference_no`, `occurred_at`. |
| `asset_assignments` | Riwayat peminjaman/penyerahan aset ke pegawai (`issued_at`, `returned_at`, `issue_condition`, `return_condition`, `handover_ref`). Memiliki **generated column unik** `active_asset_id` (`IF(returned_at IS NULL, asset_id, NULL)`) di MySQL sehingga mustahil satu aset dipinjam dua pegawai aktif sekaligus. |
| `asset_movements` | Jejak perpindahan fisik aset (`REGISTER`, `ASSIGN`, `RETURN`, `TRANSFER`, `MAINTENANCE_OUT`, `MAINTENANCE_IN`, `RETIRE`) beserta lokasi asal/tujuan dan referensi penugasan. |
| `asset_retirements` | Keputusan penghentian permanen aset (`asset_id` unik 1-ke-1, `approved_by_user_id`, `recorded_by_user_id`, `retirement_type`: `DISPOSED`, `SCRAPPED`, `DONATED`, `LOST`, `reason`, `effective_at`). |
| `audit_logs` | Jurnal audit sistem *append-only* (`actor_user_id`, `entity_type`, `entity_id`, `action`, `before_data` JSON, `after_data` JSON, `ip_address`, `user_agent`, `created_at`). |

---

## 6. Dokumentasi REST API (`/api/v1`)

Selain antarmuka Web Blade, seluruh fitur tersedia melalui REST API versi 1 dengan prefix `/api/v1`.
- **Spesifikasi OpenAPI 3.0 lengkap:** [`docs/openapi.yaml`](docs/openapi.yaml)
- **Koleksi & Environment Postman:** [`postman/InventoryIT.postman_collection.json`](postman/InventoryIT.postman_collection.json) & [`postman/local.postman_environment.json`](postman/local.postman_environment.json)

### Autentikasi & Kode Status API
- Kirim kredensial ke `POST /api/v1/auth/login` untuk memperoleh Bearer Token Sanctum, lalu sertakan header `Authorization: Bearer <token>` dan `Accept: application/json` pada seluruh endpoint privat.
- Kode respons standar: `200 OK`, `201 Created`, `401 Unauthenticated`, `403 Forbidden`, `404 Not Found`, `409 Conflict` (pelanggaran aturan bisnis), `422 Unprocessable Entity` (validasi input gagal), `429 Too Many Requests` (rate limit login).

### Ringkasan Endpoint `/api/v1`

| Grup | Method & Endpoint | Akses Role | Deskripsi |
| :--- | :--- | :--- | :--- |
| **Health & Auth** | `GET /api/v1/health` | Publik | Pemeriksaan status layanan API |
| | `POST /api/v1/auth/login` | Publik (`throttle:login`) | Login & penerbitan Bearer token / sesi |
| | `POST /api/v1/auth/logout` | Semua Role Aktif | Mencabut token aktif / mengakhiri sesi |
| | `GET /api/v1/me` | Semua Role Aktif | Profil pengguna beserta role aktif |
| **Master Data** | `GET /api/v1/{resource}` | Semua Role Aktif *(kecuali `users` & `roles`: Admin)* | Daftar berpaginasi & pencarian untuk `items`, `categories`, `units`, `locations`, `departments`, `employees`, `users`, `roles` |
| | `GET /api/v1/{resource}/{id}` | Sesuai Policy | Detail satu data master |
| | `POST /api/v1/{resource}` | `ADMIN`, `IT_STAFF` *(`departments`, `users`, `roles`: `ADMIN`)* | Membuat data master baru |
| | `PATCH /api/v1/{resource}/{id}` | Sama dengan `POST` | Memperbarui data master |
| | `DELETE /api/v1/{resource}/{id}` | `ADMIN` | Soft delete ke Trash (dengan validasi histori/relasi) |
| | `GET /api/v1/{resource}/trash` | `ADMIN` | Daftar data di dalam Trash |
| | `POST /api/v1/{resource}/{id}/restore` | `ADMIN` | Memulihkan data dari Trash |
| **Stok (`QUANTITY`)** | `GET /api/v1/stock-balances` | Semua Role Aktif | Daftar saldo stok per gudang (`?location_id=`, `?below_min=1`, `?search=`) |
| | `GET /api/v1/stock-movements` | Semua Role Aktif | Daftar jurnal mutasi stok beserta status reversal |
| | `GET /api/v1/stock-movements/{id}` | Semua Role Aktif | Detail satu transaksi mutasi stok |
| | `POST /api/v1/stock-receipts` | `ADMIN`, `IT_STAFF` | Mencatat penerimaan stok masuk gudang |
| | `POST /api/v1/stock-issues` | `ADMIN`, `IT_STAFF` | Mencatat pengeluaran stok dari gudang |
| | `POST /api/v1/stock-transfers` | `ADMIN`, `IT_STAFF` | Transfer stok atomik antar dua gudang |
| | `POST /api/v1/stock-adjustments` | `ADMIN`, `IT_STAFF` | Penyesuaian stok opname (`IN` / `OUT`) |
| | `POST /api/v1/stock-movements/{id}/reverse` | `ADMIN`, `IT_STAFF` | Membuat jurnal pembalik (*reversal*) atas transaksi stok |
| **Aset (`SERIALIZED`)** | `GET`, `POST`, `PATCH`, `DELETE`, `/trash`, `/restore` pada `/api/v1/assets` | Baca: Semua; Tulis: `ADMIN`/`IT_STAFF`; Trash/Restore: `ADMIN` | Registrasi unit aset fisik, update metadata, dan manajemen Trash aset tanpa histori |
| | `GET /api/v1/assets/{asset}/movements` | Semua Role Aktif | Riwayat perpindahan lokasi fisik suatu aset |
| | `GET`, `POST` `/api/v1/asset-assignments` | Baca: Semua; Tulis: `ADMIN`, `IT_STAFF` | Daftar penugasan & penyerahan aset `AVAILABLE` ke pegawai aktif |
| | `POST /api/v1/asset-assignments/{id}/return` | `ADMIN`, `IT_STAFF` | Pengembalian aset `IN_USE` ke lokasi tujuan |
| | `POST /api/v1/asset-transfers` | `ADMIN`, `IT_STAFF` | Mutasi lokasi fisik aset (`AVAILABLE` / `IN_USE`) |
| | `GET`, `POST`, `PATCH`, `DELETE`, `/trash`, `/restore` pada `/api/v1/maintenance-tickets` | Baca: Semua; Tulis: `ADMIN`/`IT_STAFF`; Trash/Restore: `ADMIN` | Pembukaan, pemrosesan (`IN_PROGRESS`, `RESOLVED`, `CANCELLED`), dan soft delete tiket `OPEN` |
| | `GET`, `POST` `/api/v1/asset-retirements` | Baca: Semua; `POST`: `ADMIN` | Daftar & pencatatan penghentian aset permanen (`RETIRED`) |
| **Laporan & Audit** | `GET /api/v1/reports/stock` | Semua Role Aktif | Laporan saldo stok (`?format=csv` untuk unduh CSV) |
| | `GET /api/v1/reports/assets` | Semua Role Aktif | Laporan daftar aset + summary status (`?format=csv` untuk unduh CSV) |
| | `GET /api/v1/reports/asset-history/{asset}` | Semua Role Aktif | Riwayat lengkap satu unit aset (penugasan, mutasi, maintenance, retirement) |
| | `GET /api/v1/reports/stock-ledger` | Semua Role Aktif | Buku besar mutasi stok + rekonsiliasi saldo (`?format=csv` untuk unduh CSV) |
| | `GET /api/v1/audit-logs` & `/{id}` | `ADMIN` | Daftar & detail log audit perubahan data |

---

## 7. Cara Setup Project

### Prasyarat Lingkungan
Pastikan perangkat Anda telah terpasang:
- **PHP `8.3+`** dengan ekstensi: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pcre`, `pdo`, `pdo_mysql`, `session`, `tokenizer`, `xml`, `zip`
- **Composer `2.x`**
- **MySQL `8.4 LTS`**
- **Node.js `20.18+`** dan **NPM `10+`**
- **Git**

> **Catatan Pengguna Windows (Laragon / XAMPP):**
> Jika perintah `php` di terminal masih mengarah ke PHP versi lama (misalnya PHP 8.2 bawaan XAMPP), arahkan `PATH` sesi PowerShell ke PHP 8.3 dan MySQL 8.4 terlebih dahulu:
> ```powershell
> $env:PATH = "C:\laragon\bin\php\php-8.3.16-Win32-vs16-x64;C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin;" + $env:PATH
> ```

### Langkah-Langkah Instalasi

1. **Clone repository:**
   ```powershell
   git clone https://github.com/dodiar/it-inventory.git
   cd it-inventory
   ```

2. **Buat database pengembangan & database pengujian di MySQL:**
   Jalankan query berikut pada klien MySQL Anda:
   ```sql
   CREATE DATABASE IF NOT EXISTS it_inventory_dev CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE IF NOT EXISTS it_inventory_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

   CREATE USER IF NOT EXISTS 'it_inventory_dev'@'127.0.0.1' IDENTIFIED BY 'CHANGE_ME_DEV_PASSWORD';
   CREATE USER IF NOT EXISTS 'it_inventory_dev'@'localhost' IDENTIFIED BY 'CHANGE_ME_DEV_PASSWORD';

   GRANT ALL PRIVILEGES ON it_inventory_dev.* TO 'it_inventory_dev'@'127.0.0.1';
   GRANT ALL PRIVILEGES ON it_inventory_dev.* TO 'it_inventory_dev'@'localhost';
   GRANT ALL PRIVILEGES ON it_inventory_test.* TO 'it_inventory_dev'@'127.0.0.1';
   GRANT ALL PRIVILEGES ON it_inventory_test.* TO 'it_inventory_dev'@'localhost';
   FLUSH PRIVILEGES;
   ```

3. **Install dependency PHP & Node.js serta siapkan `.env`:**
   ```powershell
   cd backend
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   npm install
   ```

4. **Konfigurasi koneksi database di `backend/.env`:**
   Sesuaikan bagian database pada file `backend/.env` *(jangan pernah meng-commit `.env` ke Git)*:
   ```env
   APP_URL=http://127.0.0.1:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=it_inventory_dev
   DB_USERNAME=it_inventory_dev
   DB_PASSWORD=CHANGE_ME_DEV_PASSWORD
   ```

5. **Build aset frontend Vite (Tabler CSS + SweetAlert2 JS):**
   ```powershell
   npm run build
   ```

6. **Jalankan migrasi skema & seeder data awal:**
   ```powershell
   php artisan config:clear
   php artisan migrate
   php artisan db:seed --class=MasterDataSeeder
   ```

---

## 8. Cara Menjalankan Aplikasi

### Mode Standar (Menggunakan Bundle Hasil `npm run build`)
Dari dalam direktori `backend/`:
```powershell
cd backend
php artisan serve --host=127.0.0.1 --port=8000
```

### Mode Pengembangan Frontend (Hot-Reload CSS/JS)
Jika Anda sedang mengubah file di `resources/views/`, `resources/css/`, atau `resources/js/`, jalankan Vite dev server di terminal kedua:
```powershell
# Terminal 1
cd backend
php artisan serve --host=127.0.0.1 --port=8000

# Terminal 2
cd backend
npm run dev
```

### Cara Mengakses & Akun Default
- **Web UI (Blade + Tabler):** Buka **http://127.0.0.1:8000** di browser.
  - **Email Admin Default:** `admin@itinventory.local`
  - **Password Default:** `password` *(dapat dikustomisasi sebelum seeding melalui variabel `SEED_ADMIN_PASSWORD` di `.env`)*
- **Health Check Aplikasi:** `GET http://127.0.0.1:8000/up`
- **Health Check REST API v1:** `GET http://127.0.0.1:8000/api/v1/health`

---

## 9. Cara Test Aplikasi & Code Quality

Seluruh pengujian otomatis dikonfigurasi pada [`backend/phpunit.xml`](backend/phpunit.xml) untuk berjalan di atas **MySQL `it_inventory_test`** (bukan SQLite in-memory) guna memvalidasi perilaku nyata `FOREIGN KEY`, `CHECK` constraints, *generated columns*, dan *row-level locking* `SELECT ... FOR UPDATE`.

### 1. Menjalankan Seluruh Test Suite (122 Test)
```powershell
cd backend
php artisan test
```

Cakupan suite pengujian di `backend/tests/Feature/`:
- `DatabaseSchemaTest` — Memvalidasi 16 tabel domain, 35 FK, pemisahan tabel soft-delete vs immutable, `CHECK` constraints, dan generated column anti *double assignment*.
- `AuthTest` & `SpaAuthTest` — Login/logout token & sesi, proteksi CSRF (`419`), rate limiting (`429`), dan pencabutan akses saat akun dinonaktifkan/di-trash.
- `PolicyAuthorizationTest` & `UserManagementTest` — Matriks hak akses `ADMIN`, `IT_STAFF`, `VIEWER`, proteksi hapus diri sendiri, dan larangan menghapus admin aktif terakhir.
- `MasterDataCrudTest`, `ItemSoftDeleteTest`, `LocationHierarchyTest`, `ModelRelationshipTest` — CRUD 8 modul master, hierarki lokasi/kategori, pencegahan siklus parent-child, dan guard soft-delete/restore.
- `StockTransactionTest` — Penerimaan, pengeluaran, transfer atomik, adjustment, reversal, dan penolakan saldo negatif (`409`).
- `AssetLifecycleTest` & `MaintenanceAndReportTest` — Siklus hidup unit aset `SERIALIZED`, tiket maintenance, retirement permanen, laporan rekonsiliasi ledger, dan sanitasi ekspor CSV.
- `TransactionAtomicityTest` & `ConcurrencyTest` — Rollback penuh saat terjadi kegagalan di tengah transaksi, ketiadaan N+1 query pada laporan, serta simulasi transaksi paralel di MySQL.
- `ApiContractAndSecurityTest` & `ApiSmokeTest` — Ketahanan parameter pencarian terhadap payload SQL injection, proteksi mass-assignment, ketiadaan kebocoran field sensitif, dan keutuhan 6 tabel immutable.
- `BladeWebUiTest` — Alur end-to-end antarmuka Web Blade (login/logout sesi, dashboard, CRUD + Trash/Restore, auto-reopen modal saat konflik bisnis, RBAC tampilan `VIEWER` vs `ADMIN`, serta laporan & unduh CSV).

### 2. Menjalankan Test Spesifik per Modul
```powershell
cd backend

# Contoh menjalankan test antarmuka Web Blade saja
php artisan test --filter=BladeWebUiTest

# Contoh menjalankan test transaksi stok atau concurrency saja
php artisan test --filter=StockTransactionTest
php artisan test --filter=ConcurrencyTest
```

### 3. Memeriksa Standar Gaya Kode PHP (Laravel Pint)
```powershell
cd backend
.\vendor\bin\pint --test
```
*(Gunakan `.\vendor\bin\pint` tanpa `--test` untuk merapikan format kode secara otomatis.)*

### 4. Menguji REST API Secara Manual dengan Postman
1. Buka aplikasi **Postman**.
2. Impor file [`postman/InventoryIT.postman_collection.json`](postman/InventoryIT.postman_collection.json) dan [`postman/local.postman_environment.json`](postman/local.postman_environment.json).
3. Pilih environment **Local**, pastikan server berjalan di `http://127.0.0.1:8000`, lalu jalankan request **Auth → Login** (token otomatis tersimpan ke variabel environment Postman untuk dipakai request berikutnya).
