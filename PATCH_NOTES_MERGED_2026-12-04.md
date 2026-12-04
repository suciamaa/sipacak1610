# SIPACAK — Paket gabungan 4 Desember 2026

Paket ini memakai `sipacak_updated_2026-12-03.zip` sebagai baseline agar seluruh perbaikan Admin, Assign Petugas, cakupan wilayah penugasan, Kelola LPD, template PDF LPD, aturan penghapusan kegiatan/penugasan, sub-kegiatan, dan styling sebelumnya tetap dipertahankan.

Tambahan gabungan:
- Assign Petugas: pilih Kecamatan, lalu pilih Desa/Kelurahan melalui dropdown; daftar SLS/Sub-SLS baru muncul setelah desa dipilih.
- Progress petugas: Koordinasi Penguasa Wilayah opsional dan dapat ditambah beberapa entri; setiap entri punya waktu, pihak yang ditemui, dan uraian minimal 150 karakter.
- Detail koordinasi disimpan dalam `koordinasi_rincian` dan ikut dirangkum ke narasi LPD.
- Migrasi tambahan: `2026_12_04_000001_add_coordination_details_to_detail_progress.php` (nama unik, tidak menimpa migrasi penugasan wilayah/LPD).

Aturan penting sebelumnya tetap dipertahankan: seluruh uraian wajib minimal 150 karakter; label output Listing di UI tetap ditampilkan sebagai Pemutakhiran; cakupan wilayah penugasan tetap divalidasi pada endpoint dan penyimpanan progress; template LPD dan layout version dari paket 3 Desember tidak diturunkan.

Jangan menimpa `.env` atau menghapus `storage/app` saat deployment. Jalankan `php artisan migrate --force` lalu `php artisan optimize:clear`.
