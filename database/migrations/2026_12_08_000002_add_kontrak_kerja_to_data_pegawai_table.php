<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_pegawai', function (Blueprint $table) {
            $table->date('kontrak_mulai_tanggal')->nullable()->after('sk_file_name');
            $table->date('kontrak_selesai_tanggal')->nullable()->after('kontrak_mulai_tanggal');
            $table->string('kontrak_file_path')->nullable()->after('kontrak_selesai_tanggal');
            $table->string('kontrak_file_name')->nullable()->after('kontrak_file_path');
        });
    }

    public function down(): void
    {
        Schema::table('data_pegawai', function (Blueprint $table) {
            $table->dropColumn([
                'kontrak_mulai_tanggal',
                'kontrak_selesai_tanggal',
                'kontrak_file_path',
                'kontrak_file_name',
            ]);
        });
    }
};