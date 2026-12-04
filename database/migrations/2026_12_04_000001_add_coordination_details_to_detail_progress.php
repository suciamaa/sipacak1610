<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('detail_progress', 'koordinasi_rincian')) {
            Schema::table('detail_progress', function (Blueprint $table) {
                $table->json('koordinasi_rincian')->nullable()->after('koordinasi_uraian');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('detail_progress', 'koordinasi_rincian')) {
            Schema::table('detail_progress', function (Blueprint $table) {
                $table->dropColumn('koordinasi_rincian');
            });
        }
    }
};
