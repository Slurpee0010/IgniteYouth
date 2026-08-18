# Igniteyouth

Igniteyouth adalah platform admin berbasis Laravel + React untuk mengelola data master komunitas Blesscomn, laporan kehadiran, riwayat split, analitik, pengguna, dan log audit.

## Teknologi

- Backend: Laravel 10, Sanctum, MySQL
- Frontend: React 19, Vite 5, TypeScript, Tailwind CSS
- Autentikasi: API berbasis token dengan kemampuan berbasis peran
- Pelaporan: Analitik yang dihitung dari backend dengan ambang aktivitas yang dapat dikonfigurasi

## Fitur Utama

- Autentikasi berbasis peran untuk `super_admin`, `admin_pusat`, `admin_wilayah`, `operator_input`, dan `viewer`
- Data master Blesscomn dengan hapus sementara, relasi induk-anak, dan `id_blesscomn` yang dibuat otomatis
- Pelaporan kehadiran dengan pemilihan Blesscomn, wilayah terisi otomatis, pencegahan duplikasi, dan total yang dihitung backend
- Alur split Blesscomn yang membuat Blesscomn baru secara transaksional
- Laporan untuk frekuensi aktivitas, hasil split, rata-rata kehadiran, orang baru, kelompok tidak aktif, Blesscomn terhapus, dan Blesscomn baru
- Manajemen pengguna dan log audit

## Setup Lokal

1. Salin nilai environment jika diperlukan:

   ```bash
   cp .env.example .env
   ```

2. Buat database MySQL:

   ```sql
   CREATE DATABASE igniteyouth CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

3. Install dependensi:

   ```bash
   composer install
   npm install
   ```

4. Generate key aplikasi jika diperlukan:

   ```bash
   php artisan key:generate
   ```

5. Jalankan migrasi dan seed data demo:

   ```bash
   php artisan migrate:fresh --seed
   ```

6. Jalankan backend dan frontend:

   ```bash
   php artisan serve
   npm run dev
   ```

7. Opsional build aset produksi:

   ```bash
   npm run build
   ```

## Akun Demo

Semua akun demo hasil seed menggunakan kata sandi `password`.

- `superadmin@igniteyouth.test`
- `adminpusat@igniteyouth.test`
- `adminwilayah@igniteyouth.test`
- `operator@igniteyouth.test`
- `viewer@igniteyouth.test`

## Nilai Environment Penting

`APP_NAME=Igniteyouth`

`APP_LOCALE=id`

`APP_FALLBACK_LOCALE=id`

`APP_FAKER_LOCALE=id_ID`

`DB_CONNECTION=mysql`

`DB_DATABASE=igniteyouth`

`BLESSCOMN_ID_PREFIX=BLC`

`BLESSCOMN_LESS_ACTIVE_MIN_DAYS=30`

`BLESSCOMN_LESS_ACTIVE_MAX_DAYS=60`

`BLESSCOMN_INACTIVE_DAYS=60`

## Ringkasan API

- `POST /api/login`
- `POST /api/logout`
- `GET /api/me`
- `GET /api/dashboard`
- `GET|POST|PUT|DELETE /api/blesscomns`
- `GET /api/blesscomns/deleted`
- `POST /api/blesscomns/{id}/restore`
- `GET|POST|PUT|DELETE /api/attendance`
- `GET|POST /api/splits`
- `GET /api/reports/activity`
- `GET /api/reports/splits`
- `GET /api/reports/average-attendance`
- `GET /api/reports/newcomers`
- `GET /api/reports/inactive`
- `GET /api/reports/deleted`
- `GET /api/reports/new-blesscomn`
- `GET|POST|PUT|DELETE /api/users`
- `GET /api/audit-logs`

## Verifikasi yang Sudah Dijalankan

- `php artisan migrate:fresh --seed`
- `php artisan test`
- `npm run build`

## Catatan

- Kode referensi Blesscomn dibuat setelah data tersimpan dengan memakai primary key numerik.
- Total kehadiran dihitung di frontend dan backend, dengan backend sebagai sumber kebenaran.
- Pembuatan split menulis riwayat split dan Blesscomn baru dalam satu transaksi.
- Blesscomn yang dihapus tetap bisa dipulihkan melalui mekanisme pemulihan hapus sementara.
