<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('petugas', 'jenis_petugas')) {
            return;
        }

        Schema::table('petugas', function (Blueprint $table) {
            $table->enum('jenis_petugas', ['mitra', 'organik_bps'])
                ->nullable()
                ->after('nomor_whatsapp');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('petugas', 'jenis_petugas')) {
            return;
        }

        Schema::table('petugas', function (Blueprint $table) {
            $table->dropColumn('jenis_petugas');
        });
    }
};
