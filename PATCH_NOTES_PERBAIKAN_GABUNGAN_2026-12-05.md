# SIPACAK — Perbaikan gabungan 5 Desember 2026

Paket ini dibangun dari paket gabungan SIPACAK sebelumnya agar alur satu SLS/BS satu form, Assign Multi-SLS, dokumentasi tiga kategori, serta perbaikan UI yang sudah ada tetap dipertahankan.

## Perbaikan

1. Progress satu wilayah per form
   - Form SLS/BS hanya menerima satu scope yang dipilih.
   - Validasi tidak lagi mewajibkan seluruh SLS penugasan dikirim dalam satu form.
   - Edit dan simpan menjaga detail, foto, serta kategori dokumentasi SLS lain.
   - Breadcrumb Edit membawa kembali `scope_id`, sehingga tombol Input Progress tetap tampil pada scope yang sama.
   - Halaman progress tanpa scope pada sub-kegiatan mengarahkan petugas kembali ke daftar wilayah penugasan.

2. Dokumentasi LPD
   - Caption Kepala Desa/Lurah hanya menampilkan Desa dan Kecamatan, tanpa SLS.
   - Foto Responden diberi nomor berurutan: Responden 1, Responden 2, dan seterusnya.
   - Versi layout LPD dinaikkan agar PDF lama dibuat ulang dengan caption terbaru.

3. Form PML dan Supervisor
   - Memakai layout dokumentasi responsif yang sama pada form progress bersama PPL.
   - Output LPD PML/Supervisor hanya mencetak jenis output yang dipilih dan angka yang diinput pada form.

4. Assign Petugas untuk Blok Sensus
   - Dropdown wilayah menampilkan SLS ketika kegiatan memakai mode SLS.
   - Dropdown wilayah menampilkan Blok Sensus ketika kegiatan memakai mode Blok Sensus.
   - Penugasan wilayah menyimpan jenis wilayah dan kode Blok Sensus secara eksplisit.

## Migration

Ada satu migration baru:
`2026_12_05_000001_add_block_sensus_assignment_scopes.php`

Jalankan di hosting:

```bash
php artisan migrate --force
php artisan optimize:clear
```

Pertahankan `.env` dan `storage/app` yang sudah ada. ZIP ini tidak membawa konfigurasi `.env` hosting.
