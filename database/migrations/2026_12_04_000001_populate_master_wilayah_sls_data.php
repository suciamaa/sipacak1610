<?php

use Illuminate\Database\Migrations\Migration;
use Database\Seeders\MasterWilayahSlsSeeder;

return new class extends Migration
{
    /**
     * Pastikan master Desa/Kelurahan, SLS, dan Sub-SLS tersedia juga pada
     * instalasi hosting yang sebelumnya hanya menjalankan migrate.
     */
    public function up(): void
    {
        app(MasterWilayahSlsSeeder::class)->run();
    }

    public function down(): void
    {
        // Data master wilayah tidak dihapus saat rollback agar tidak
        // menghilangkan referensi penugasan maupun progress yang sudah ada.
    }
};
