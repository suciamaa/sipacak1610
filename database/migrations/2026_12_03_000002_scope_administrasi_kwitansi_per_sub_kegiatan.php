<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('administrasi_kwitansi', function (Blueprint $table) {
            // Satu kegiatan dapat memiliki administrasi kwitansi terpisah untuk
            // setiap sub-kegiatan. Unique lama hanya pada kegiatan_id sehingga
            // record sub-kegiatan kedua ditolak oleh database.
            $table->dropUnique('administrasi_kwitansi_kegiatan_id_unique');
            $table->unique(['kegiatan_id', 'sub_kegiatan_id'], 'uq_administrasi_kwitansi_kegiatan_sub');
        });
    }

    public function down(): void
    {
        Schema::table('administrasi_kwitansi', function (Blueprint $table) {
            $table->dropUnique('uq_administrasi_kwitansi_kegiatan_sub');
            $table->unique('kegiatan_id', 'administrasi_kwitansi_kegiatan_id_unique');
        });
    }
};
