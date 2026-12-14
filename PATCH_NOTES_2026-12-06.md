# SIPACAK – Pembaruan Form Progress dan LPD (6 Desember 2026)

## Implementasi
- Form progress mengikuti jenis wilayah kegiatan: SLS/Sub-SLS atau Blok Sensus, termasuk label wilayah dan pertanyaan status pemutakhiran.
- Koordinasi penguasa wilayah menggunakan jabatan dropdown dan empat jenis uraian terpisah yang aktif berdasarkan checkbox. Setiap item memiliki jam dan tersimpan pada `koordinasi_rincian`.
- Jenis kegiatan menggunakan checkbox Pemutakhiran/Pendataan, uraian terpisah, prefix otomatis yang dikunci, serta jam masing-masing item. Data tersimpan pada `kegiatan_rincian`.
- Output PPL menggunakan jumlah Rumah Tangga, status Belum/Sudah, dan jumlah Responden pada `output_rincian`. Output PML dan Supervisor dipertahankan.
- Dokumentasi foto disederhanakan menjadi satu daftar umum dengan pilihan galeri/kamera, preview, hapus, dan tambah foto. Alur metadata GPS, timestamp, akurasi, dan watermark kamera dipertahankan; kategori dokumentasi lama tetap dapat dibaca.
- Builder LPD membaca struktur koordinasi, kegiatan, dan output baru; menjaga kompatibilitas struktur lama, timeline lintas wilayah, urutan waktu, ISHOMA, dan halaman foto. Versi layout dokumen dinaikkan menjadi `20261206-v38` agar LPD lama digenerate ulang saat dibuka melalui alur yang memeriksa versi.
- Detail progress admin dan monitoring menampilkan struktur data baru tanpa menampilkan narasi JSON ganda.

## Penyimpanan dan migration
- Menggunakan kolom JSON yang telah tersedia: `koordinasi_rincian`, `kegiatan_rincian`, dan `output_rincian`.
- Tidak ada migration baru dan tidak ada perubahan destruktif terhadap kolom/data lama.

## Catatan pengujian
- PHP lint untuk seluruh file PHP pada `app` dan `database/migrations` berhasil.
- Kompilasi Blade dan lint hasil kompilasi untuk seluruh view yang diubah berhasil.
- Pemeriksaan sintaks JavaScript form berhasil.
- `artisan route:list` berhasil (67 route).
- Uji builder LPD menggunakan data simulasi berhasil untuk dua koordinasi dengan waktu berbeda, kegiatan Pemutakhiran+Pendataan dalam satu rentang waktu, output PPL, status Belum/Sudah, serta jenis wilayah SLS/Blok Sensus.
- PDF end-to-end belum dapat diverifikasi secara andal pada lingkungan pemeriksaan ini karena ekstensi PHP native yang dibutuhkan (terutama mbstring dan cURL) tidak tersedia. Uji builder/timeline berhasil, tetapi hasil PDF dari polyfill lingkungan tidak dijadikan bukti validitas PDF. Jalankan generate/preview/download LPD di server SIPACAK dengan ekstensi PHP lengkap; perilaku browser/perangkat kamera juga perlu diuji di perangkat nyata.
