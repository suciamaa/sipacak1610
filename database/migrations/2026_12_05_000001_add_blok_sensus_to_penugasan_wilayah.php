<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Aman dijalankan ulang jika migrasi sebelumnya sempat gagal di tengah proses.
        // Kolom blok_sensus mungkin sudah ada meskipun baris migrasi belum tercatat.
        DB::statement('ALTER TABLE `penugasan_wilayah` MODIFY `sls_id` BIGINT UNSIGNED NULL');

        if (! Schema::hasColumn('penugasan_wilayah', 'blok_sensus')) {
            Schema::table('penugasan_wilayah', function (Blueprint $table) {
                $table->string('blok_sensus', 20)->nullable()->after('sub_sls_id');
            });
        }

        $indexExists = DB::table('information_schema.statistics')
            ->where('table_schema', DB::getDatabaseName())
            ->where('table_name', 'penugasan_wilayah')
            ->where('index_name', 'idx_penugasan_wilayah_bs')
            ->exists();

        if (! $indexExists) {
            Schema::table('penugasan_wilayah', function (Blueprint $table) {
                $table->index(
                    ['penugasan_id', 'desa_kelurahan_id', 'blok_sensus'],
                    'idx_penugasan_wilayah_bs'
                );
            });
        }

        // Migrasi sebelumnya mungkin sudah terlanjur menghapus FK sebelum gagal
        // saat menambahkan kolom duplikat. Pulihkan FK hanya jika memang belum ada.
        $foreignKeyExists = DB::table('information_schema.key_column_usage')
            ->where('constraint_schema', DB::getDatabaseName())
            ->where('table_name', 'penugasan_wilayah')
            ->where('column_name', 'sls_id')
            ->where('referenced_table_name', 'master_sls')
            ->where('referenced_column_name', 'id')
            ->exists();

        if (! $foreignKeyExists) {
            Schema::table('penugasan_wilayah', function (Blueprint $table) {
                $table->foreign('sls_id', 'penugasan_wilayah_sls_id_foreign')
                    ->references('id')
                    ->on('master_sls')
                    ->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Jangan menghapus data blok_sensus atau mengubah sls_id menjadi NOT NULL
        // secara otomatis saat rollback karena baris penugasan BS mungkin sudah ada.
        if (DB::table('information_schema.statistics')
            ->where('table_schema', DB::getDatabaseName())
            ->where('table_name', 'penugasan_wilayah')
            ->where('index_name', 'idx_penugasan_wilayah_bs')
            ->exists()) {
            Schema::table('penugasan_wilayah', function (Blueprint $table) {
                $table->dropIndex('idx_penugasan_wilayah_bs');
            });
        }

        // Kolom sengaja dipertahankan agar data BS tidak hilang.
    }
};
