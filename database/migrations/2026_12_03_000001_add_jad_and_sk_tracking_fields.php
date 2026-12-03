<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_data', function (Blueprint $table) {
            // Standar acuan masa jabatan dalam satuan bulan (khusus kategori jabatan_fungsional / JAD)
            $table->unsignedSmallInteger('durasi_bulan')->nullable()->after('description');
        });

        Schema::table('data_pegawai', function (Blueprint $table) {
            // Tanggal masuk / TMT JAD & hasil hitung Masa JAD
            $table->date('tgl_masuk_jad')->nullable()->after('jabatan_fungsional');
            $table->string('masa_jad', 30)->nullable()->after('tgl_masuk_jad');

            // Tanggal berlaku & dokumen SK Jabatan Struktural + Histori
            $table->date('sk_mulai_tanggal')->nullable()->after('nomor_sk');
            $table->date('sk_selesai_tanggal')->nullable()->after('sk_mulai_tanggal');
            $table->string('sk_file_path', 255)->nullable()->after('sk_selesai_tanggal');
            $table->string('sk_file_name', 255)->nullable()->after('sk_file_path');
            $table->json('histori_sk_struktural')->nullable()->after('sk_file_name');
        });
    }

    public function down(): void
    {
        Schema::table('master_data', function (Blueprint $table) {
            $table->dropColumn('durasi_bulan');
        });

        Schema::table('data_pegawai', function (Blueprint $table) {
            $table->dropColumn([
                'tgl_masuk_jad',
                'masa_jad',
                'sk_mulai_tanggal',
                'sk_selesai_tanggal',
                'sk_file_path',
                'sk_file_name',
                'histori_sk_struktural',
            ]);
        });
    }
};