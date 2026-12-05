<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollPlanItem extends Model
{
    protected $fillable = [
        'payroll_period_id',
        'data_pegawai_id',
        'periode',
        'jenis_pegawai',
        'nama',
        'nip_nik_yayasan',
        'nidn_nidk_nuptk',
        'fakultas_master_id',
        'fakultas',
        'program_studi_master_id',
        'program_studi',
        'unit_master_id',
        'unit',
        'status_kepegawaian',
        'status_keaktifan',
        'jenjang_pendidikan',
        'serdos',
        'is_bpjs_eligible',
        'gaji_pokok',
        'tunj_fungsional',
        'tunj_struktural',
        'tunj_kos',
        'tunj_kehadiran',
        'kelebihan_mengajar_sks',
        'honor_kelebihan_mengajar',
        'honor_bimbingan_penguji',
        'tunj_lain',
        'tunjangan_serdos',
        'total_penghasilan_internal',
        'total_serdos',
        'total_penghasilan',
        'bpjs_kesehatan_1',
        'bpjs_jht_2',
        'bpjs_jp_1',
        'pph21',
        'koperasi',
        'pinjaman_kasbon',
        'potongan_absensi',
        'potongan_lain',
        'total_potongan',
        'take_home_pay',
        'iuran_bpjs_kesehatan_4',
        'iuran_jht_37',
        'iuran_jp_2',
        'iuran_jkk_024',
        'iuran_jkm_03',
        'total_iuran_yayasan',
        'total_biaya_pegawai',
        'catatan',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_bpjs_eligible' => 'boolean',
        'kelebihan_mengajar_sks' => 'integer',
        'gaji_pokok' => 'float',
        'tunj_fungsional' => 'float',
        'tunj_struktural' => 'float',
        'tunj_kos' => 'float',
        'tunj_kehadiran' => 'float',
        'honor_kelebihan_mengajar' => 'float',
        'honor_bimbingan_penguji' => 'float',
        'tunj_lain' => 'float',
        'tunjangan_serdos' => 'float',
        'total_penghasilan_internal' => 'float',
        'total_serdos' => 'float',
        'total_penghasilan' => 'float',
        'bpjs_kesehatan_1' => 'float',
        'bpjs_jht_2' => 'float',
        'bpjs_jp_1' => 'float',
        'pph21' => 'float',
        'koperasi' => 'float',
        'pinjaman_kasbon' => 'float',
        'potongan_absensi' => 'float',
        'potongan_lain' => 'float',
        'total_potongan' => 'float',
        'take_home_pay' => 'float',
        'iuran_bpjs_kesehatan_4' => 'float',
        'iuran_jht_37' => 'float',
        'iuran_jp_2' => 'float',
        'iuran_jkk_024' => 'float',
        'iuran_jkm_03' => 'float',
        'total_iuran_yayasan' => 'float',
        'total_biaya_pegawai' => 'float',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'payroll_period_id');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(DataPegawai::class, 'data_pegawai_id');
    }
}