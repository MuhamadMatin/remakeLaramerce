# Laramerce (`remakeLaramerce`)

Aplikasi e-commerce multi-store berbasis **Laravel 13 + Inertia.js + Vue 3 + Tailwind CSS v4 + ApexCharts + MySQL 8.0** yang dirancang untuk menangani dataset berskala besar (500.000+ produk, 1.500.000+ varian produk, 3.750.000+ gambar produk, dan 1.000.000+ item transaksi checkout).

- **Repositori**: [https://github.com/MuhamadMatin/remakeLaramerce](https://github.com/MuhamadMatin/remakeLaramerce)
- **Skema DDL SQL (Tahap 1)**: [database/schema.sql](database/schema.sql)

---

## Arsitektur Sistem

Diagram berikut menggambarkan alur arsitektur antara **Frontend**, **Backend**, **MySQL 8.0**, dan **Tempat Backup**:

```mermaid
flowchart LR
    USR["Pengguna (Admin / Owner / Staff / Customer)"] -->|"HTTP :8000"| FE["Frontend: Vue 3 + Inertia.js + Tailwind CSS v4 + ApexCharts"]
    VITE["Vite Dev Server (node:22-alpine :5173)"] -.->|"HMR / Build Assets"| FE
    FE -->|"Inertia Requests / Forms"| BE["Backend: Laravel 13 + PHP 8.3 FPM + Nginx (:8080)"]

    subgraph BE_MOD["Modul Backend (MySQL Read/Write)"]
        AUTH["Auth & RBAC (Role + Permission)"]
        CRUD["CRUD Master & Katalog (9 Modul)"]
        SEARCH["Search FULLTEXT + Pagination"]
        TX["Checkout Transaction (DB::transaction + lockForUpdate)"]
        REPORT["Monthly Report Aggregation + Cache"]
    end

    BE --- BE_MOD
    BE_MOD -->|"PDO MySQL :3306 (Host :3307)"| DB["MySQL 8.0 (mymysqldb / remakelaramerce)"]
    DB <-->|"Persistent Storage"| VOL["Docker Volume (mysql_data)"]

    DB -->|"mysqldump Terjadwal (.sql.gz)"| BKP_LOCAL["Tempat Backup Lokal (databases/backups/)"]
    BKP_LOCAL -->|"Volume Terpisah"| BKP_VOL["Docker Backup Volume"]
    BKP_LOCAL -.->|"Sinkronisasi Off-site (Opsional)"| BKP_CLOUD["Cloud Backup (Google Drive / S3)"]
```

---

## Fitur Utama (Tahap 3)

Seluruh fitur utama membaca dan menulis langsung ke **MySQL 8.0**:

| Kriteria Tahap 3                                   | Implementasi di Aplikasi                                                                                                                                                                                                                                    | Route & Controller                                                                                                                                                                                                      | Tabel MySQL Terlibat                                                                                              |
| -------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------- |
| **Login pengguna dengan role berbeda**             | Autentikasi email/Google OAuth + sistem RBAC 4 role (`admin`, `owner`, `staff`, `customer`) berbasis middleware `permission:...` dan Policy                                                                                                                 | `/login`, `/oauth/google` ([AuthController.php](app/Http/Controllers/Auth/AuthController.php))                                                                                                                          | `users`, `roles`, `permissions`, `role_permissions`                                                               |
| **CRUD pada minimal 2 tabel**                      | Tersedia 9 modul CRUD lengkap (Create, Read, Update, Soft Delete, Bulk Delete, dan Hard Delete untuk admin)                                                                                                                                                 | `/dashboard/products`, `/dashboard/products/{slug}/variants`, `/dashboard/brands`, `/dashboard/categories`, `/dashboard/users`, `/dashboard/staff`, `/dashboard/roles`, `/dashboard/permissions`, `/dashboard/settings` | `products`, `product_variants`, `brands`, `categories`, `users`, `staffs`, `roles`, `permissions`, `settings`     |
| **Pencarian & filter tabel besar dengan paginasi** | Pencarian `FULLTEXT` (`whereFullText`) + filter kategori, brand, stok, rentang tanggal, dan sorting dengan `simplePaginate(24)` / paginasi dashboard (tidak pernah memuat 1 juta baris sekaligus)                                                           | `/products` ([DashboardController.php](app/Http/Controllers/DashboardController.php)), `/dashboard/products` ([ProductController.php](app/Http/Controllers/Dashboard/ProductController.php))                            | `products`, `product_variants`, `categories`, `brands`, `stores`                                                  |
| **Satu fitur transaksi mengubah > 1 tabel**        | Proses checkout atomik dalam `DB::transaction()` + `lockForUpdate()` memvalidasi stok & voucher, membuat order, mengurangi stok varian, mencatat penggunaan voucher, dan membersihkan item keranjang                                                        | `POST /checkout/store` ([CheckoutController.php](app/Http/Controllers/CheckoutController.php))                                                                                                                          | `checkouts`, `checkout_items`, `checkout_vouchers`, `product_variants`, `vouchers`, `cart_items`, `cart_vouchers` |
| **Satu halaman laporan / agregasi**                | Laporan Bulanan Jan–Des berbasis **ApexCharts** (4 KPI card, Combo Revenue & Orders, Donut Order Status, Bar Payment Methods, Tabel Rekap 12 Bulan + Total), terindeks, di-cache 5 menit, dan ter-scope per role (`admin` global; `owner`/`staff` per toko) | `GET /dashboard` ([HomeController.php](app/Http/Controllers/Dashboard/HomeController.php), [index.vue](resources/js/Pages/Dashboard/index.vue))                                                                         | `checkouts`, `checkout_items`, `stores`, `owners`, `staffs`                                                       |

### Akun Demo Default (RBAC)

Dibuat oleh `UserSeeder::seed_default_accounts()` & `StaffSeeder::seed_default_staff()`:

| Role         | Email                | Username   | Password           | Cakupan Akses                                                                      |
| ------------ | -------------------- | ---------- | ------------------ | ---------------------------------------------------------------------------------- |
| **Admin**    | `admin@gmail.com`    | `admin`    | `passwordadmin`    | Akses penuh sistem, hard delete, RBAC, laporan bulanan seluruh toko (`All Stores`) |
| **Owner**    | `owner@gmail.com`    | `owner`    | `passwordowner`    | Manajemen produk, varian, staff, dan laporan bulanan khusus toko milik sendiri     |
| **Staff**    | `staff@gmail.com`    | `staff`    | `passwordstaff`    | Operasional produk/varian dan laporan bulanan khusus toko tempat ditugaskan        |
| **Customer** | `customer@gmail.com` | `customer` | `passwordcustomer` | Katalog produk, keranjang (`cart`), transaksi `checkout`, dan riwayat pesanan      |

---

## Cara Menjalankan Aplikasi

### Opsi 1 Docker Compose (Satu Alur Perintah)

Prasyarat: **Docker** dan **Docker Compose** sudah terpasang.

1. **Clone repositori dan siapkan `.env`:**

   ```bash
   git clone https://github.com/MuhamadMatin/remakeLaramerce.git
   cd remakeLaramerce
   cp .env.example .env
   ```

   Pastikan variabel MySQL pada `.env` terisi agar dibaca oleh [docker-compose.yml](docker-compose.yml):

   ```dotenv
   APP_URL=http://localhost:8000
   DB_CONNECTION=mysql
   DB_HOST=db
   DB_PORT=3306
   DB_DATABASE=remakelaramerce
   DB_USERNAME=root
   DB_PASSWORD=
   ```

   _(Isi `APP_KEY` bila belum ada, atau jalankan `docker-compose exec app php artisan key:generate` setelah container berjalan.)_

2. **Jalankan seluruh service (App + Vite + MySQL 8.0) dengan satu perintah:**

   ```bash
   docker-compose up -d --build
   ```

   Konfigurasi `docker-compose.yml` otomatis mengaktifkan `AUTORUN_LARAVEL_MIGRATION=true` dan `AUTORUN_LARAVEL_MIGRATION_SEED=true` saat container `app` pertama kali menyala setelah `db` berstatus `healthy`.

3. **Akses layanan:**
   - **Aplikasi Web (Laravel + Inertia)**: [http://localhost:8000](http://localhost:8000)
   - **Dashboard Laporan Bulanan**: [http://localhost:8000/dashboard](http://localhost:8000/dashboard)
   - **Vite Dev Server**: [http://localhost:5173](http://localhost:5173)
   - **MySQL 8.0 (dari host)**: `127.0.0.1` port `3307`, database `remakelaramerce`

---

### Opsi 2 Menjalankan Secara Lokal (Tanpa Docker)

Prasyarat: **PHP >= 8.3**, **Composer**, **Node.js >= 20**, dan **MySQL 8.0** (mis. Laragon).

```bash
git clone https://github.com/MuhamadMatin/remakeLaramerce.git
cd remakeLaramerce
cp .env.example .env
composer install
npm install
php artisan key:generate
```

Sesuaikan koneksi MySQL pada `.env` (`DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=remakelaramerce`, `DB_USERNAME=root`, `DB_PASSWORD=`), lalu jalankan migrasi, build aset, dan server:

```bash
php artisan migrate
php artisan db:seed
npm run build
php artisan serve
```

Jika database sudah memiliki data katalog dan ingin melengkapi tabel seeder secara incremental tanpa reset:

```bash
php artisan db:seed --class=CategorySeeder
php artisan db:seed --class=BrandSeeder
php artisan db:seed --class=StaffSeeder
php artisan db:seed --class=ProductDiscountSeeder
php artisan db:seed --class=DiscountProductVariantSeeder
php artisan db:seed --class=VoucherSeeder
php artisan db:seed --class=VoucherCategorySeeder
php artisan db:seed --class=CartSeeder
php artisan db:seed --class=CheckoutSeeder
```

---

### Opsi 3 Deploy ke Heroku (Docker Container + Add-on MySQL)

Deployment ke Heroku menggunakan manifest [heroku.yml](heroku.yml) (nama file wajib `.yml` sesuai standar Heroku) dengan stack `container`. Manifest ini membangun stage `production` pada [Dockerfile](Dockerfile) (PHP 8.3 FPM + Nginx + build aset Vite), menjalankan `php artisan migrate --force` pada fase `release`, serta mendefinisikan add-on MySQL `jawsdb:kitefin` (`JAWSDB_URL`) di blok `setup`.

Prasyarat: **Heroku CLI** sudah terpasang dan akun Heroku sudah login (`heroku login`).

1. **Buat aplikasi Heroku dan ubah stack ke `container`:**

   ```bash
   heroku create nama-app-anda
   heroku stack:set container
   ```

2. **Pasang add-on database MySQL (`jawsdb:kitefin`):**

   ```bash
   heroku addons:create jawsdb:kitefin
   ```

   Add-on ini otomatis mengisi config var `JAWSDB_URL` yang dibaca oleh [config/database.php](config/database.php). Plan `jawsdb:kitefin` gratis dengan kuota penyimpanan sekitar 5 MB untuk demo. Jika ingin mengisi dataset penuh (500.000+ produk dan 1.000.000+ item transaksi), gunakan plan JawsDB berbayar atau hubungkan database MySQL 8.0 eksternal melalui config var `DB_URL`.

3. **Atur Config Vars produksi:**

   ```bash
   heroku config:set \
     APP_NAME="Laramerce" \
     APP_ENV=production \
     APP_DEBUG=false \
     APP_KEY="base64:$(openssl rand -base64 32)" \
     APP_URL="https://nama-app-anda.herokuapp.com" \
     DB_CONNECTION=mysql \
     SESSION_DRIVER=database \
     CACHE_STORE=database \
     QUEUE_CONNECTION=database \
     LOG_CHANNEL=stderr
   ```

   Jika menggunakan login Google OAuth, tambahkan `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, dan `GOOGLE_REDIRECT_URL="https://nama-app-anda.herokuapp.com/oauth/google/callback"`.

4. **Deploy ke Heroku lewat Git:**

   ```bash
   git push heroku hk-deploy:main
   ```

   Jika deploy langsung dari branch `main`, jalankan `git push heroku main`. Heroku akan membangun image Docker sesuai `heroku.yml` lalu menjalankan migrasi database sebelum trafik dialihkan ke release baru.

5. **Seed role & permission dasar (opsional):**

   ```bash
   heroku run php artisan db:seed --class=RolePermissionSeeder
   ```

   Jangan jalankan `php artisan db:seed` penuh pada plan gratis `jawsdb:kitefin` karena total data seeder penuh jauh melebihi kuota 5 MB.

6. **Buka aplikasi dan pantau log:**

   ```bash
   heroku open
   heroku logs --tail
   ```

---

## Strategi & Perintah Backup MySQL

Backup database disimpan secara lokal pada folder `databases/backups/` dalam format terkompresi (`.sql.gz`), terpisah dari volume data aktif MySQL (`mysql_data`), serta dapat disinkronkan ke penyimpanan off-site (Google Drive / Amazon S3).

### Membuat Backup Manual / Terjadwal (Docker)

```bash
mkdir -p databases/backups
docker exec mymysqldb mysqldump -u root --single-transaction --routines --triggers remakelaramerce | gzip > databases/backups/remakelaramerce_$(date +%Y%m%d_%H%M%S).sql.gz
```

### Membuat Backup Lokal (PowerShell / Laragon)

```powershell
New-Item -ItemType Directory -Force -Path databases\backups | Out-Null
mysqldump -h 127.0.0.1 -P 3306 -u root --single-transaction --routines --triggers remakelaramerce > "databases\backups\remakelaramerce_$(Get-Date -Format 'yyyyMMdd_HHmmss').sql"
```

### Restore dari Backup

```bash
gunzip -c databases/backups/remakelaramerce_YYYYMMDD_HHMMSS.sql.gz | docker exec -i mymysqldb mysql -u root remakelaramerce
```
