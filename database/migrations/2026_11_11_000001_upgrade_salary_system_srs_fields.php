<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_pegawai', function (Blueprint $table) {
            // Memperlebar jabatan_struktural untuk rangkap jabatan + tugas tambahan & dokumen SK
            $table->string('jabatan_struktural', 255)->nullable()->change();
            $table->text('tugas_tambahan_fungsional')->nullable()->after('jabatan_struktural');
            $table->string('jenis_sk', 100)->nullable()->after('tugas_tambahan_fungsional');
            $table->string('nomor_sk', 100)->nullable()->after('jenis_sk');

            // Komponen SERDOS & pemisahan Penghasilan Internal vs SERDOS (khusus Dosen)
            $table->decimal('tunjangan_serdos', 15, 2)->default(0)->after('serdos');
            $table->decimal('total_penghasilan_internal', 15, 2)->default(0)->after('tunj_lain');
            $table->decimal('total_serdos', 15, 2)->default(0)->after('total_penghasilan_internal');
            $table->decimal('total_penghasilan', 15, 2)->default(0)->after('total_serdos');

            // Rencana Peninjauan Gaji & Histori Kenaikan Gaji (JSON terpisah dari gaji aktif)
            $table->json('rencana_peninjauan_gaji')->nullable()->after('atas_nama_rekening');
            $table->json('histori_kenaikan_gaji')->nullable()->after('rencana_peninjauan_gaji');
        });
    }

    public function down(): void
    {
        Schema::table('data_pegawai', function (Blueprint $table) {
            $table->string('jabatan_struktural', 50)->nullable()->change();
            $table->dropColumn([
                'tugas_tambahan_fungsional',
                'jenis_sk',
                'nomor_sk',
                'tunjangan_serdos',
                'total_penghasilan_internal',
                'total_serdos',
                'total_penghasilan',
                'rencana_peninjauan_gaji',
                'histori_kenaikan_gaji',
            ]);
        });
    }
};