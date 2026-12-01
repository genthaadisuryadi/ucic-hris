<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_pegawai', function (Blueprint $table) {
            $table->id();

            // Identitas & Periode
            $table->enum('jenis_pegawai', ['DOSEN', 'TENDIK']);
            $table->char('periode', 7);
            $table->string('nama', 150)->index();
            $table->string('nip_nik_yayasan', 30)->index();
            $table->string('nidn_nidk_nuptk', 30)->nullable()->index();
            $table->date('tanggal_masuk')->nullable();
            $table->string('masa_kerja', 20)->nullable();

            // Relasi Master Data
            $table->foreignId('periode_master_id')->nullable()->constrained('master_data')->nullOnDelete();
            $table->foreignId('unit_master_id')->nullable()->constrained('master_data')->nullOnDelete();
            $table->foreignId('fakultas_master_id')->nullable()->constrained('master_data')->nullOnDelete();
            $table->foreignId('program_studi_master_id')->nullable()->constrained('master_data')->nullOnDelete();
            $table->foreignId('status_kepegawaian_master_id')->nullable()->constrained('master_data')->nullOnDelete();
            $table->foreignId('status_keaktifan_master_id')->nullable()->constrained('master_data')->nullOnDelete();
            $table->foreignId('jenjang_pendidikan_master_id')->nullable()->constrained('master_data')->nullOnDelete();

            // Snapshot Teks Historis
            $table->string('unit', 150)->nullable();
            $table->string('fakultas', 150)->nullable();
            $table->string('program_studi', 150)->nullable();
            $table->string('status_kepegawaian', 100)->nullable();
            $table->string('status_keaktifan', 100)->nullable();
            $table->string('jenjang_pendidikan', 100)->nullable();

            // Akademik & Pajak
            $table->string('jabatan_fungsional', 40)->nullable();
            $table->string('pangkat_golongan', 50)->nullable();
            $table->string('jabatan_struktural', 50)->nullable();
            $table->string('serdos', 10)->nullable();
            $table->date('tgl_perolehan_nidn')->nullable();
            $table->string('status_ptkp', 10)->nullable();
            $table->string('npwp_nik', 30)->nullable();

            // Komponen Penghasilan Bruto
            $table->decimal('gaji_pokok', 15, 2)->default(0);
            $table->decimal('tunj_fungsional', 15, 2)->default(0);
            $table->decimal('tunj_struktural', 15, 2)->default(0);
            $table->decimal('tunj_kos', 15, 2)->default(0);
            $table->decimal('tunj_kehadiran', 15, 2)->default(0);
            $table->decimal('kelebihan_mengajar_sks', 5, 2)->default(0);
            $table->decimal('honor_kelebihan_mengajar', 15, 2)->default(0);
            $table->decimal('honor_bimbingan_penguji', 15, 2)->default(0);
            $table->decimal('tunj_lain', 15, 2)->default(0);
            $table->decimal('total_penghasilan_bruto', 15, 2)->default(0);

            // 6 Kolom Rincian Dinamis JSON
            $table->json('tunj_fungsional_rincian')->nullable();
            $table->json('tunj_struktural_rincian')->nullable();
            $table->json('kelebihan_mengajar_rincian')->nullable();
            $table->json('honor_kelebihan_rincian')->nullable();
            $table->json('honor_bimbingan_rincian')->nullable();
            $table->json('tunj_lain_rincian')->nullable();

            // Potongan & Take-Home Pay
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

            // Iuran Tanggungan Yayasan & Total Biaya Pegawai
            $table->decimal('iuran_bpjs_kesehatan_4', 15, 2)->default(0);
            $table->decimal('iuran_jht_37', 15, 2)->default(0);
            $table->decimal('iuran_jp_2', 15, 2)->default(0);
            $table->decimal('iuran_jkk_024', 15, 2)->default(0);
            $table->decimal('iuran_jkm_03', 15, 2)->default(0);
            $table->decimal('total_iuran_yayasan', 15, 2)->default(0);
            $table->decimal('total_biaya_pegawai', 15, 2)->default(0);

            // Pembayaran & Audit
            $table->string('nama_bank', 50)->nullable();
            $table->string('no_rekening', 30)->nullable();
            $table->string('atas_nama_rekening', 150)->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['periode', 'jenis_pegawai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_pegawai');
    }
};