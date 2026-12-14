# SIPACAK — Periode Tahunan dan Import Petugas Terpisah

## Alur Super Admin
1. Buka Dashboard Super Admin → **Periode Tahunan**.
2. Buat periode, misalnya 2026.
3. Pada halaman periode, pilih import Mitra atau Organik BPS.
4. Unduh template sesuai jenis petugas, unggah Excel, periksa preview, lalu konfirmasi.
5. Ulangi import kapan saja untuk menambahkan atau memperbarui akun dalam periode yang sama.
6. Buat periode 2027 untuk daftar tahun berikutnya.

## Format Excel
- **Petugas Mitra:** `ID Sobat`, `Nama`, `Email`.
- **Petugas Organik:** `NIP`, `Nama`, `Email`.

Header kolom perlu dipertahankan. ID Sobat/NIP, Nama, dan Email wajib diisi.

## Aturan akun dan periode
- Satu orang memiliki satu akun SIPACAK global, bukan akun terpisah untuk setiap tahun.
- Pencocokan akun dilakukan berdasarkan email; jika email berubah, ID Sobat/NIP yang sama dapat dipakai untuk menemukan akun yang sudah ada.
- Import ulang memperbarui akun yang cocok dan menambahkan keanggotaan pada periode tersebut.
- Import tidak menghapus petugas lain yang tidak tercantum di file.
- Daftar keanggotaan tiap periode disimpan terpisah pada `periode_petugas`.
- Admin tetap memilih akun dari seluruh tabel petugas ketika membuat penugasan. Tidak ada filter tahun pada pemilihan petugas.
- Role penugasan PPL/PML tetap ditentukan pada setiap penugasan kegiatan, bukan dari import Mitra/Organik.

## Migration dan deployment
Migration baru: `2026_12_14_000001_create_periode_tahunan_petugas.php`.

Jalankan di hosting setelah backup database:

```bash
php artisan migrate --force
php artisan optimize:clear
```

Jangan menjalankan `migrate:fresh` atau menghapus data lama. `.env` tetap memakai `SIPACAK_PETUGAS_DEFAULT_PASSWORD` minimal 12 karakter untuk akun baru.

## Catatan kompatibilitas
Akun petugas yang sudah ada tetap berada di tabel `users` dan `petugas`. Import baru akan memakai akun tersebut jika email atau ID Sobat/NIP cocok. Data penugasan, progress, LPD, kwitansi, dan dokumentasi tidak dihapus atau dipindahkan.

## Informasi username dan password setelah import

Setelah import dikonfirmasi, halaman periode menampilkan ringkasan akun yang diproses, termasuk nama, email, username, dan status akun. Untuk akun baru, password default yang dikonfigurasi pada `SIPACAK_PETUGAS_DEFAULT_PASSWORD` ditampilkan satu kali pada ringkasan hasil import agar Super Admin dapat menyampaikannya kepada petugas secara aman. Akun yang sudah ada tidak di-reset password-nya saat import ulang; ringkasan menandai bahwa password lama tetap digunakan. Petugas akun baru tetap diwajibkan mengganti password saat login pertama kali.
