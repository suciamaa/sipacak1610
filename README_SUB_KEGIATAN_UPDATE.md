# Update Dashboard Operasional Sub Kegiatan

Basis source: `sipacak(1).zip` yang dikirim pengguna.

## Perubahan pada paket ini
- Menambahkan dashboard detail untuk setiap Sub Kegiatan.
- Menambahkan ringkasan penugasan, progress, LPD, dan kwitansi per Sub Kegiatan.
- Menambahkan navigasi dari daftar Sub Kegiatan pada detail Kegiatan Utama ke dashboard Sub Kegiatan.
- Menambahkan tautan modul Assign Petugas, Monitoring, LPD, dan Kwitansi dengan konteks `sub_kegiatan_id`.
- Memisahkan query penugasan, monitoring, daftar LPD, daftar kwitansi, dan proses pencocokan import kwitansi berdasarkan Sub Kegiatan.
- Memisahkan data administrasi kwitansi berdasarkan pasangan `kegiatan_id` dan `sub_kegiatan_id`.
- Merapikan dashboard Sub Kegiatan agar responsif dan konsisten dengan palet SIPACAK.

## File utama yang berubah
- `app/Http/Controllers/Admin/SubKegiatanDashboardController.php` (baru)
- `resources/views/admin/sub-kegiatan/show.blade.php` (baru)
- `app/Http/Controllers/Admin/PenugasanController.php`
- `app/Http/Controllers/Admin/MonitoringController.php`
- `app/Http/Controllers/Admin/LpdController.php`
- `app/Http/Controllers/Admin/KwitansiController.php`
- `resources/views/admin/kegiatan/show.blade.php`
- `resources/views/admin/penugasan/create.blade.php`
- `routes/web.php`

## Penerapan
1. Backup project dan database terlebih dahulu.
2. Ekstrak isi paket ke root project Laravel, timpa file yang sama.
3. Jangan timpa `.env` atau `vendor`.
4. Pastikan migration hierarki Sub Kegiatan dari paket fondasi sebelumnya sudah dijalankan. Jika belum, backup database lalu jalankan `php artisan migrate`.
5. Jalankan `php artisan optimize:clear`.

## Pemeriksaan yang dilakukan
- `php -l` berhasil untuk controller Sub Kegiatan, Penugasan, Monitoring, LPD, dan Kwitansi.
- `php artisan route:list` belum dapat diselesaikan di lingkungan pemeriksaan karena ekstensi PHP `mbstring` tidak tersedia (`mb_split()` tidak ditemukan).
- Pengujian browser, migrasi pada database pengguna, serta alur end-to-end LPD/kwitansi belum dilakukan.

## Catatan batasan
Paket ini menambahkan dashboard dan pemisahan konteks query pada modul admin utama. Sebelum dipakai produksi, alur edit/hapus penugasan, koreksi monitoring, download/generate LPD, dan template/import/download kwitansi perlu diuji menyeluruh dengan data uji terpisah. Pembatasan backend read-only untuk seluruh endpoint ketika Kegiatan/Sub Kegiatan nonaktif juga masih perlu audit endpoint per endpoint.
