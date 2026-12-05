# IT Inventory Management System

Sistem manajemen inventaris dan aset IT berbasis Laravel 13 (**Web Blade UI + REST API `/api/v1`**) dengan database MySQL 8.4, Tabler UI, dan SweetAlert2.

## Struktur Repository

- `backend/` — Aplikasi Laravel 13 terpadu (Blade Web UI, Vite assets, REST API `/api/v1`, migrations, tests)
- `docs/` — Dokumentasi spesifikasi, kontrak OpenAPI (`openapi.yaml`), dan laporan hasil uji
- `postman/` — Collection & environment Postman untuk pengujian API

## Prasyarat Environment

- **PHP** `8.3+` dengan ekstensi: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pcre`, `pdo`, `pdo_mysql`, `session`, `tokenizer`, `xml`, `zip`
- **Composer** `2.x`
- **MySQL** `8.4 LTS` (InnoDB, `utf8mb4`)
- **Node.js** `20.18+` & **NPM** `10+`
- **Git**

> **Catatan Windows (Laragon / XAMPP):**
> Jika `php` default pada `PATH` masih versi lama (misalnya PHP 8.2 dari XAMPP), pastikan terminal mengarah ke PHP `8.3+` dan MySQL `8.4` terlebih dahulu:
> ```powershell
> $env:PATH = "C:\laragon\bin\php\php-8.3.16-Win32-vs16-x64;C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin;" + $env:PATH
> ```

## Setup Lokal

1. **Siapkan database & user MySQL non-root:**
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

2. **Install dependency PHP & Node, lalu konfigurasi `.env`:**
   ```powershell
   cd backend
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   npm install
   npm run build
   ```

3. **Sesuaikan koneksi database di `backend/.env`:**
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=it_inventory_dev
   DB_USERNAME=it_inventory_dev
   DB_PASSWORD=CHANGE_ME_DEV_PASSWORD
   ```
   *(Jangan pernah commit file `backend/.env` ke Git.)*

4. **Jalankan migrasi & seeder awal:**
   ```powershell
   php artisan config:clear
   php artisan migrate
   php artisan db:seed --class=MasterDataSeeder
   ```

## Menjalankan Aplikasi

```powershell
cd backend
php artisan serve --host=127.0.0.1 --port=8000
```

- Buka **http://127.0.0.1:8000** di browser untuk mengakses **Blade Web UI**.
- Akun default hasil `MasterDataSeeder`:
  - **Email:** `admin@itinventory.local`
  - **Password:** `password` *(atau nilai `SEED_ADMIN_PASSWORD` di `.env`)*
- Untuk mode pengembangan CSS/JS dengan hot-reload: jalankan `npm run dev` di terminal terpisah di dalam `backend/`.

## Testing & Code Style

```powershell
cd backend
npm run build
php artisan route:list
php artisan test
.\vendor\bin\pint --test
```
