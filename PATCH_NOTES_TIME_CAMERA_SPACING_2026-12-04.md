# SIPACAK — Perbaikan waktu, watermark kamera, dan spacing (4 Desember 2026)

Paket ini melanjutkan baseline gabungan `sipacak_gabungan_semua_perbaikan_2026-12-04.zip` dan mempertahankan seluruh perbaikan sebelumnya.

## Perubahan
- Form Input/Edit Progress: validasi rentang waktu antar-aktivitas dalam setiap detail wilayah. Perjalanan, setiap entri Koordinasi, dan setiap entri Jenis Kegiatan tidak boleh memiliki rentang yang saling bertumpuk.
- Contoh: Perjalanan 07:00–08:00 membuat Koordinasi/Kegiatan yang mengambil waktu di antara 07:00–08:00 ditolak. Rentang yang tepat bersambungan (08:00–09:00) tetap boleh.
- Validasi overlap diterapkan di browser untuk umpan balik langsung dan di backend agar tidak dapat dilewati dengan mengirim request manual.
- Teks watermark foto dari kamera menggunakan warna kuning terang untuk seluruh baris teks, dengan outline/shadow gelap agar tetap terbaca di latar foto.
- Spacing form progress dirapikan: padding panel/kartu, jarak antar-section, grid field, entri kegiatan/koordinasi, dokumentasi, dan tombol aksi. Aturan mobile tetap responsif.

## Catatan
- Pemeriksaan sintaks PHP berhasil untuk `ProgressController.php` dan `resources/views/petugas/progress/form.blade.php`.
- Pengujian integrasi dengan database/browser/Hostinger belum dilakukan.
- Saat deployment, jangan menimpa `.env` dan jangan menghapus `storage/app`.
- Jalankan `php artisan optimize:clear`; tidak ada migration baru pada patch ini.
