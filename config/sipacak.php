<?php

return [
    // Batas akurasi GPS dokumentasi kamera dalam meter.
    'gps_max_accuracy' => (float) env('SIPACAK_GPS_MAX_ACCURACY', 50),

    // Wajib diatur melalui .env sebelum import akun petugas.
    'petugas_default_password' => env('SIPACAK_PETUGAS_DEFAULT_PASSWORD'),
];
