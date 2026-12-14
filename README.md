# SIPACAK — Laravel 12 (Adaptasi Progress, LPD, dan Kwitansi SE2026)

Project ini adalah **aplikasi Laravel 12**. Seluruh fitur aplikasi dijalankan melalui Laravel: route, controller, model Eloquent, migration, service, middleware, Blade, Laravel Storage, dan DomPDF.

Tidak ada modul PHP Native, halaman `.php` mandiri, koneksi `mysqli`, atau query database manual yang menjadi bagian aplikasi ini. Project PHP Native lama hanya digunakan sebagai referensi analisis di luar paket aplikasi.

## Stack
- PHP 8.2+
- Laravel 12
- MySQL / MariaDB melalui konfigurasi Laravel
- Blade
- Eloquent ORM
- Laravel Storage
- DomPDF (`barryvdh/laravel-dompdf`)
- Laravel Excel (`maatwebsite/excel`)

## Modul utama
- Autentikasi, verifikasi email, reset password, role Admin dan Petugas.
- Manajemen Kegiatan dan Penugasan.
- Input Progress Harian dengan banyak detail lokasi/SLS dalam satu tanggal.
- Assignment keluarga, usaha (BKU), dan usaha dalam keluarga.
- Uraian aktivitas dan permasalahan per detail.
- Dokumentasi foto melalui Laravel Storage.
- Pembentukan LPD otomatis melalui Laravel Service dan Blade PDF.
- Pembentukan Kwitansi berdasarkan progress yang sama dan administrasi hasil import Excel.
- Monitoring dan pengelolaan dokumen melalui controller Laravel.

## Setup lokal
1. Gunakan PHP 8.2+ beserta ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `xml`, `zip`, `ctype`.
2. Install Composer 2.
3. Jalankan `composer install` untuk memasang seluruh dependensi Laravel dari `composer.lock`.
4. Salin `.env.example` menjadi `.env`.
5. Atur `APP_URL`, koneksi MySQL (`DB_*`), dan konfigurasi mail pada `.env`.
6. Buat database kosong sesuai nama pada `DB_DATABASE`.
7. Jalankan:

   ```bash
   php artisan key:generate
   php artisan migrate --seed
   php artisan sipacak:make-admin admin@domain.id "Nama Admin"
   php artisan optimize:clear
   ```

8. Jalankan aplikasi:

   ```bash
   php artisan serve
   ```

9. Untuk hosting Apache/Nginx, arahkan document root ke folder `public/` Laravel. Jangan arahkan document root ke file PHP Native lama.

## Adaptasi SE2026
- Input assignment keluarga, usaha (BKU), dan usaha dalam keluarga per detail progress.
- Pembentukan uraian LPD berdasarkan aktivitas, lokasi, dan nilai assignment.
- Penyusunan timeline aktivitas dan penyisipan ISHOMA pada rentang yang dikonfigurasi di service LPD.
- Kwitansi tetap memakai sumber Progress Harian yang sama, dengan pencocokan data administrasi Excel.
- Perubahan progress menandai dokumen terkait agar perlu dibuat ulang sesuai implementasi service.

Migration adaptasi: `database/migrations/2026_11_11_000007_add_se2026_assignment_fields_to_detail_progress.php`.

## Struktur penting
- `app/Http/Controllers/` — controller Admin dan Petugas.
- `app/Models/` — model Eloquent.
- `app/Services/` — logika pembentukan dokumen dan uraian LPD.
- `resources/views/` — Blade UI dan template PDF.
- `routes/web.php` — seluruh route aplikasi.
- `database/migrations/` — skema database Laravel.
- `database/data/` — referensi wilayah yang dipakai oleh seeder/controller.
- `public/` — entry point dan asset publik Laravel.
- `storage/` — penyimpanan privat dokumen dan dokumentasi.

## Catatan keamanan dan pengujian
- File `.env` asli tidak disertakan. Buat `.env` sendiri dari `.env.example`.
- Jangan jalankan `migrate:fresh` pada database berisi data.
- Jalankan migration pada database development terlebih dahulu dan verifikasi hasil PDF serta matching Excel sebelum dipakai operasional.
- Pengujian sintaks PHP dilakukan pada file aplikasi, migration, seeder, dan route. Pengujian integrasi database dan render PDF perlu dijalankan pada lingkungan lokal dengan ekstensi PHP lengkap dan database tersedia.


## Role Operator Admin — pemeriksaan LPD

Role `operator_admin` ditambahkan untuk pemeriksaan LPD secara read-only.

- Jalankan `php artisan migrate` untuk menambahkan role pada ENUM `users.role`.
- Super Admin dapat membuat akun melalui **Dashboard Super Admin → Akun Operator Admin**.
- Login Operator Admin diarahkan langsung ke `/operator-admin/dashboard`.
- Operator Admin hanya memiliki route GET untuk daftar kegiatan, daftar LPD, detail progress, foto, dan unduhan LPD.
- Daftar Operator Admin membaca progress dan dokumen yang telah tersimpan. Halaman ini tidak menjalankan service generate LPD dan tidak membuat/memperbarui dokumen.
- Unduhan hanya melayani file PDF yang sudah ada, belum dihapus, dan terhubung ke penugasan pada kegiatan/sub kegiatan yang diminta.
- Route Admin, Super Admin, dan Petugas tetap dilindungi middleware role masing-masing.

Migration baru: `database/migrations/2026_12_14_000002_add_operator_admin_role.php`.

Untuk deployment, backup database terlebih dahulu lalu jalankan `php artisan migrate` pada lingkungan aplikasi. Jangan menggunakan `migrate:fresh` pada database berisi data.


## Pembaruan Role Operator Admin (14 Desember 2026)

### Penerapan pada hosting

1. Backup database dan source code SIPACAK terlebih dahulu.
2. Unggah dan ekstrak source code pembaruan, tanpa menimpa file `.env` hosting.
3. Pastikan konfigurasi database pada `.env` tetap mengarah ke database SIPACAK yang benar.
4. Jalankan migration dari direktori project Laravel:

   ```bash
   php artisan migrate --force
   ```

5. Jika aplikasi menggunakan cache route/config/view, bersihkan cache setelah deployment:

   ```bash
   php artisan optimize:clear
   ```

6. Buka halaman login dan masuk menggunakan akun Operator Admin di bawah.

### Akun bawaan Operator Admin

- Nama: `Operator Admin`
- Username: `operatoradmin`
- Email: `operator.admin@sipacak.local`
- Password awal: `SIPACAK#Operator2026!`
- Role: `operator_admin`

Migration provisioning hanya membuat akun jika **username dan email tersebut sama-sama belum digunakan**. Jika salah satunya sudah digunakan akun yang ada tidak diubah dan akun bawaan tidak dibuat. Migration tidak membuat akun duplikat dan tidak menghapus akun saat rollback.

### Batasan akses

Operator Admin hanya memperoleh route GET untuk dashboard, daftar LPD, detail progress, foto dokumentasi, dan unduhan PDF LPD. Route pengelolaan Super Admin untuk membuat akun Operator Admin telah dihapus; akun bawaan diprovisikan melalui migration. Seluruh route Admin, Super Admin, dan Petugas tetap dilindungi middleware role masing-masing.

**Keamanan:** batasi distribusi ZIP dan README karena keduanya memuat kredensial awal. Simpan kredensial tersebut hanya untuk petugas yang berwenang.
