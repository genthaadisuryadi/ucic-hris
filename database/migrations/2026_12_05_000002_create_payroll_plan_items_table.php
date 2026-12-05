<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_period_id')->constrained('payroll_periods')->cascadeOnDelete();
            $table->foreignId('data_pegawai_id')->nullable()->constrained('data_pegawai')->nullOnDelete();
            $table->string('periode', 7)->index();

            // Snapshot Identitas & Penempatan Pegawai (Terpisah dari data_pegawai)
            $table->string('jenis_pegawai', 20)->default('DOSEN')->index();
            $table->string('nama');
            $table->string('nip_nik_yayasan', 100);
            $table->string('nidn_nidk_nuptk', 100)->nullable();
            $table->unsignedBigInteger('fakultas_master_id')->nullable();
            $table->string('fakultas')->nullable();
            $table->unsignedBigInteger('program_studi_master_id')->nullable();
            $table->string('program_studi')->nullable();
            $table->unsignedBigInteger('unit_master_id')->nullable();
            $table->string('unit')->nullable();
            $table->string('status_kepegawaian')->nullable();
            $table->string('status_keaktifan')->nullable();
            $table->string('jenjang_pendidikan')->nullable();
            $table->string('serdos', 20)->default('Belum');
            $table->boolean('is_bpjs_eligible')->default(true);

            // Snapshot Komponen Penghasilan
            $table->decimal('gaji_pokok', 15, 2)->default(0);
            $table->decimal('tunj_fungsional', 15, 2)->default(0);
            $table->decimal('tunj_struktural', 15, 2)->default(0);
            $table->decimal('tunj_kos', 15, 2)->default(0);
            $table->decimal('tunj_kehadiran', 15, 2)->default(0);
            $table->integer('kelebihan_mengajar_sks')->default(0);
            $table->decimal('honor_kelebihan_mengajar', 15, 2)->default(0);
            $table->decimal('honor_bimbingan_penguji', 15, 2)->default(0);
            $table->decimal('tunj_lain', 15, 2)->default(0);
            $table->decimal('tunjangan_serdos', 15, 2)->default(0);
            $table->decimal('total_penghasilan_internal', 15, 2)->default(0);
            $table->decimal('total_serdos', 15, 2)->default(0);
            $table->decimal('total_penghasilan', 15, 2)->default(0);

            // Snapshot Potongan & BPJS Karyawan
            $table->decimal('bpjs_kesehatan_1', 15, 2)->default(0);
            $table->decimal('bpjs_jht_2', 15, 2)->default(0);
            $table->decimal('bpjs_jp_1', 15, 2)->default(0);
            $table->decimal('pph21', 15, 2)->default(0);
            $table->decimal('koperasi', 15, 2)->default(0);
            $table->decimal('pinjaman_kasbon', 15, 2)->default(0);
            $table->decimal('potongan_absensi', 15, 2)->default(0);
            $table->decimal('potongan_lain', 15, 2)->default(0);
            $table->decimal('total_potongan', 15, 2)->default(0);
            $table->decimal('take_home_pay', 15, 2)->default(0);

            // Snapshot Iuran Yayasan & Total Biaya
            $table->decimal('iuran_bpjs_kesehatan_4', 15, 2)->default(0);
            $table->decimal('iuran_jht_37', 15, 2)->default(0);
            $table->decimal('iuran_jp_2', 15, 2)->default(0);
            $table->decimal('iuran_jkk_024', 15, 2)->default(0);
            $table->decimal('iuran_jkm_03', 15, 2)->default(0);
            $table->decimal('total_iuran_yayasan', 15, 2)->default(0);
            $table->decimal('total_biaya_pegawai', 15, 2)->default(0);

            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['payroll_period_id', 'nip_nik_yayasan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_plan_items');
    }
};