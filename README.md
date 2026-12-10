# SIAP PKL - DISPERKIM
Sistem Informasi Administrasi Praktik Kerja Lapangan (PKL) - Dinas Perumahan dan Kawasan Permukiman Kota Samarinda adalah aplikasi yang dikembangkan untuk memudahkan proses administrasi Praktik Kerja Lapangan (PKL) atau Magang. Mulai dari pengajuan peserta, pengelolaan bidang dan kuota, hingga proses persetujuan pengajuan oleh pihak instansi Dinas Perumahan dan Kawasan Permukiman Kota Samarinda.

## Requirement Utama
```
- Backend: Laravel 13
- Bahasa Pemrograman: PHP 8.5.8
- Database: Laragon/MySQL/phpMyAdmin
- Composer
- Node.js dan NPM (jika diperlukan untuk pengembangan asset frotend)
- Git
```

## Langkah Instalasi Proyek
1. Clone Repository
   `git clone https://github.com/LutfiZkn/siap-pkl-lutfi`
2. Masuk ke Direktori Proyek
   `cd siap-pkl-lutfi`
3. Install Depedency Laravel
   `composer install`
4. Salin File Konfigurasi
   `cp .env.example .env`
5. Generate Application Key
   `php artisan key:generate`
   
## Konfigurasi Database
Buat database baru di MySQL/phpMyAdmin. Kemudian sesuaikan konfigurasi database di file .env:
```
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=siap_pkl
    DB_USERNAME=root
    DB_PASSWORD=
```

## Konfigurasi Google OAuth
Buat OAuth Client ID melalui Google Cloud Console. Kemudian isi konfigurasi berikut di .env:
```
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=
```
Sesuaikan URL callback dengan konfigurasi Google OAuth dan Aplikasi.

## Migrasi Database dan Seeder
Jalankan:
`php artisan migrate:fresh --seed`
Perintah ini akan membuat ulang seluruh table database dan menjalankan seeder, termasuk membuat akun awal Super Admin
> [!WARNING]
> Perintah `migrate:fresh --seed` akan menghapus seluruh table serta datanya, dan akan membuat ulang table, lalu menjalankan seeder.

## Storage Link
`php artisan storage:link`

## Jalankan Aplikasi
`php artisan serve`
Buka Aplikasi Melalui
`127.0.0.1:8000`

## Akun Super Admin Awal
Akun Super Admin awal dibuat melalui seeder SuperAdminSeeder.
Gunakan kredensial awal yang dikonfigurasi pada seeder, kemudian segera ubah password setelah login pertama
### Akun Super Admin
- Username: superadmin
- Password: admin123456
- Role: Super Admin
