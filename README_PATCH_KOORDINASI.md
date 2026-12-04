PATCH SIPACAK - KOORDINASI PENGUASA WILAYAH

Perubahan:
- Form koordinasi petugas mendukung beberapa pihak/penguasa wilayah dalam satu detail SLS/BS.
- Setiap entri memiliki nama pihak, jam mulai, jam selesai, dan uraian.
- Entri tambahan dapat dibuat/dihapus melalui tombol Tambah Penguasa Wilayah.
- Jika satu entri koordinasi diisi, seluruh kolom wajib dilengkapi dan uraian minimal 150 karakter.
- Data rincian disimpan pada kolom JSON koordinasi_rincian; kolom koordinasi lama tetap diisi sebagai kompatibilitas untuk monitoring dan dokumen.
- Narasi LPD menggabungkan seluruh koordinasi yang diisi.

Setelah upload ke server, jalankan:
php artisan migrate --force
php artisan optimize:clear

Jangan timpa .env dan jangan hapus storage/app/private.
