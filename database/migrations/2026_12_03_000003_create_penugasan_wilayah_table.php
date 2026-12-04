<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('penugasan_wilayah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penugasan_id')->constrained('penugasan')->cascadeOnDelete();
            $table->foreignId('desa_kelurahan_id')->constrained('master_desa_kelurahan')->cascadeOnDelete();
            $table->foreignId('sls_id')->constrained('master_sls')->cascadeOnDelete();
            $table->foreignId('sub_sls_id')->nullable()->constrained('master_sub_sls')->cascadeOnDelete();
            $table->timestamps();
            $table->index(['penugasan_id', 'desa_kelurahan_id'], 'idx_penugasan_wilayah_desa');
            $table->index(['penugasan_id', 'sls_id', 'sub_sls_id'], 'idx_penugasan_wilayah_sls');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penugasan_wilayah');
    }
};
