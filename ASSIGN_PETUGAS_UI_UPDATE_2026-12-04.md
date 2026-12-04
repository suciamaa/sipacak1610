# Update UI Assign Petugas — 4 Desember 2026

Perubahan hanya pada tampilan halaman Admin > Assign Petugas (`resources/views/admin/penugasan/create.blade.php`).

- Alur dibuat berurutan dan diberi penanda tahap: kecamatan/role, cakupan desa-SLS, lalu petugas.
- Pemilihan desa tetap dilakukan sebelum daftar SLS/Sub-SLS ditampilkan.
- Daftar cakupan tidak lagi dibatasi panel scroll pendek; jarak, hierarki, dan kartu SLS diperjelas.
- Panel pencarian petugas dibuka di alur halaman (bukan dropdown mengambang), dengan daftar dua kolom di desktop dan satu kolom di ponsel.
- Warna, padding, jarak, border, dan ukuran kontrol diselaraskan.
- Logika input, nama field, validasi, dan penyimpanan penugasan yang sudah ada dipertahankan.
