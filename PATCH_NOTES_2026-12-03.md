# Patch SIPACAK — 3 Desember 2026

## Perubahan
- Penugasan petugas kini memiliki cakupan Desa/Kelurahan, SLS, atau Sub-SLS di dalam satu Kecamatan.
- Pilihan wilayah pada form progress petugas dibatasi sesuai cakupan penugasannya.
- Daftar penugasan admin tetap dikelompokkan per Kecamatan dan menampilkan rincian cakupan SLS/Sub-SLS.
- Kelola LPD admin menyediakan aksi Lihat, Edit Progress, Download, dan Hapus dokumen.
- Penghapusan LPD tidak menghapus data progress sumber. LPD akan dibuat kembali ketika progress diedit/disimpan.
- Seluruh uraian progress wajib minimal 150 karakter (termasuk Perjalanan, Koordinasi, Jenis Kegiatan, Permasalahan, dan Solusi).
- Label tampilan “Listing” diganti menjadi “Pemutakhiran”; nilai internal database tetap memakai key `listing` agar data lama kompatibel.
- Template PDF LPD diperbarui memakai `LPD_template.pdf` yang diberikan. Versi layout LPD dinaikkan agar dokumen lama dibuat ulang sesuai template baru.

## Langkah setelah upload ke Hostinger
1. Jangan timpa file `.env` yang sudah ada di hosting.
2. Upload dan timpa file aplikasi sesuai struktur project, tetapi pertahankan folder `storage/app/private` yang berisi dokumentasi/foto dan file administrasi yang sudah diunggah.
3. Jalankan:
   ```bash
   php artisan migrate --force
   php artisan optimize:clear
   ```
4. Pastikan master Desa/Kelurahan, SLS, dan Sub-SLS sudah tersedia. Daftar pilihan cakupan assignment diambil dari tabel master tersebut.
5. Coba buat penugasan baru, pilih Kecamatan, cakupan SLS/Sub-SLS, role, dan petugas. Lalu uji input progress dan unduh LPD.

## Catatan
- Dua migration baru menambahkan tabel `penugasan_wilayah` dan flag penghapusan dokumen LPD.
- File `.env` lokal sengaja tidak disertakan dalam arsip patch agar kredensial tidak tertimpa saat deploy.
