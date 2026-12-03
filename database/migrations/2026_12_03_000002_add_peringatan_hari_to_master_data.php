<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_data', function (Blueprint $table) {
            $table->unsignedSmallInteger('peringatan_hari')->nullable()->after('durasi_bulan');
        });
    }

    public function down(): void
    {
        Schema::table('master_data', function (Blueprint $table) {
            $table->dropColumn('peringatan_hari');
        });
    }
};