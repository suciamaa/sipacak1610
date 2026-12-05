<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('penugasan_wilayah', function (Blueprint $table) {
            $table->dropForeign(['sls_id']);
            $table->unsignedBigInteger('sls_id')->nullable()->change();
            $table->string('jenis_data_wilayah', 20)->default('sls')->after('desa_kelurahan_id');
            $table->string('blok_sensus', 20)->nullable()->after('jenis_data_wilayah');
            $table->foreign('sls_id')->references('id')->on('master_sls')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        DB::table('penugasan_wilayah')->where('jenis_data_wilayah', 'blok_sensus')->delete();

        Schema::table('penugasan_wilayah', function (Blueprint $table) {
            $table->dropForeign(['sls_id']);
            $table->dropColumn(['jenis_data_wilayah', 'blok_sensus']);
            $table->unsignedBigInteger('sls_id')->nullable(false)->change();
            $table->foreign('sls_id')->references('id')->on('master_sls')->cascadeOnDelete();
        });
    }
};
