<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('kegiatan', function (Blueprint $table) {
            $table->boolean('has_sub_kegiatan')->default(false)->after('status');
        });

        Schema::create('sub_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_id')->constrained('kegiatan')->cascadeOnDelete();
            $table->string('nama_sub_kegiatan', 150);
            $table->string('kode_sub_kegiatan', 100)->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->text('deskripsi')->nullable();
            $table->timestamps();
            $table->index(['kegiatan_id', 'status']);
        });

        Schema::table('penugasan', function (Blueprint $table) {
            $table->foreignId('sub_kegiatan_id')->nullable()->after('kegiatan_id')
                ->constrained('sub_kegiatan')->nullOnDelete();
            // Existing unique key includes only kegiatan_id, preventing assignment
            // of the same officer/area to separate sub-activities.
            $table->dropUnique('uq_penugasan_kegiatan_petugas_kecamatan');
            $table->index(['kegiatan_id', 'sub_kegiatan_id', 'role'], 'idx_penugasan_context_role');
            $table->index(['sub_kegiatan_id', 'petugas_id', 'kecamatan_id'], 'idx_penugasan_sub_petugas_area');
        });

        Schema::table('administrasi_kwitansi', function (Blueprint $table) {
            $table->foreignId('sub_kegiatan_id')->nullable()->after('kegiatan_id')
                ->constrained('sub_kegiatan')->cascadeOnDelete();
            $table->index(['kegiatan_id', 'sub_kegiatan_id'], 'idx_admin_kwitansi_context');
        });
    }

    public function down(): void
    {
        Schema::table('administrasi_kwitansi', function (Blueprint $table) {
            $table->dropIndex('idx_admin_kwitansi_context');
            $table->dropConstrainedForeignId('sub_kegiatan_id');
        });
        Schema::table('penugasan', function (Blueprint $table) {
            $table->dropIndex('idx_penugasan_context_role');
            $table->dropIndex('idx_penugasan_sub_petugas_area');
            $table->dropConstrainedForeignId('sub_kegiatan_id');
            $table->unique(['kegiatan_id', 'petugas_id', 'kecamatan_id'], 'uq_penugasan_kegiatan_petugas_kecamatan');
        });
        Schema::dropIfExists('sub_kegiatan');
        Schema::table('kegiatan', fn (Blueprint $table) => $table->dropColumn('has_sub_kegiatan'));
    }
};
