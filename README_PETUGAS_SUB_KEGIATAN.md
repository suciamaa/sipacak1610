# Update Alur Petugas: Kegiatan → Sub Kegiatan → Progress

Update ini menggunakan source `sipacak(2).zip` dan tidak menambahkan migration/database schema baru.

## Perubahan

1. Dashboard petugas memisahkan daftar berdasarkan kombinasi Kegiatan Utama dan role.
   - Contoh: `REVISIT 2026 — PPL` dan `REVISIT 2026 — PML` menjadi entri terpisah.
   - Jika kegiatan memiliki Sub Kegiatan, tombolnya adalah **Pilih Sub Kegiatan**.
   - Jika kegiatan tidak memiliki Sub Kegiatan, petugas tetap langsung membuka progress seperti alur lama.
2. Halaman pilih Sub Kegiatan hanya menampilkan Sub Kegiatan yang memang memiliki penugasan untuk akun dan role tersebut.
3. Setiap kartu Sub Kegiatan menampilkan periode, role, kecamatan, dan status; petugas harus memilihnya sebelum membuka riwayat/input progress.
4. Halaman progress menampilkan nama Sub Kegiatan dan tombol kembali ke daftar Sub Kegiatan.
5. Periode validasi tanggal progress mengikuti periode Sub Kegiatan. Jika tanggal Sub Kegiatan kosong, periode Kegiatan Utama digunakan sebagai fallback.
6. Jika Kegiatan Utama sudah memiliki Sub Kegiatan, penugasan lama yang tidak terhubung ke Sub Kegiatan tidak lagi ditampilkan sebagai akses langsung. Admin perlu memastikan penugasan dibuat pada Sub Kegiatan yang sesuai.
7. Endpoint perubahan progress memeriksa status Kegiatan Utama dan Sub Kegiatan. Jika salah satunya nonaktif, tambah/edit/hapus ditolak backend; halaman riwayat tetap dapat dilihat.

## File yang diubah/ditambahkan

- `app/Http/Controllers/Petugas/DashboardController.php`
- `app/Http/Controllers/Petugas/SubKegiatanController.php` (baru)
- `app/Http/Controllers/Petugas/ProgressController.php`
- `routes/web.php`
- `resources/views/petugas/dashboard.blade.php`
- `resources/views/petugas/sub-kegiatan/index.blade.php` (baru)
- `resources/views/petugas/progress/index.blade.php`
- `resources/views/petugas/progress/form.blade.php`

## Penerapan

1. Backup project terlebih dahulu.
2. Ekstrak ZIP ke folder project SIPACAK dan izinkan file update menimpa file yang sama.
3. Pertahankan `.env` milik project lokal/hosting (file ini tidak disertakan dalam ZIP).
4. Jalankan:

```bash
php artisan optimize:clear
```

5. Pastikan admin sudah mengassign petugas pada Sub Kegiatan yang sesuai. Penugasan harus memiliki `sub_kegiatan_id` yang benar.

## Status pemeriksaan

- PHP lint untuk controller dan route: lolos.
- Kompilasi Blade untuk view yang diubah: lolos.
- Pengujian browser/database end-to-end: belum dilakukan dalam lingkungan ini; lakukan uji login PPL/PML dan pastikan masing-masing hanya melihat Sub Kegiatan sesuai penugasannya.
