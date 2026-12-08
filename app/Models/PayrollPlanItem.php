<?php

namespace App\Models;

use App\Services\PayrollCalculator;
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
        'payroll_component_schedule',
        'baseline_snapshot',
        'gaji_pokok',
        'tunj_fungsional',
        'tunj_struktural',
        'tunj_kos',
        'tunj_kehadiran',
        'kelebihan_mengajar_sks',
        'honor_kelebihan_mengajar',
        'honor_bimbingan_penguji',
        'tunj_lain',
        'tunjangan_tambahan',
        'tunjangan_serdos',
        'total_penghasilan_internal',
        'total_serdos',
        'total_penghasilan',
        'total_payroll_reguler',
        'total_payroll_tambahan',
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
        'thp_reguler',
        'thp_tambahan',
        'iuran_bpjs_kesehatan_4',
        'iuran_jht_37',
        'iuran_jp_2',
        'iuran_jkk_024',
        'iuran_jkm_03',
        'total_iuran_yayasan',
        'total_biaya_pegawai',
        'catatan',
        'has_changes',
        'alasan_perubahan',
        'change_details',
        'is_applied',
        'applied_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_bpjs_eligible' => 'boolean',
        'payroll_component_schedule' => 'array',
        'baseline_snapshot' => 'array',
        'tunjangan_tambahan' => 'array',
        'has_changes' => 'boolean',
        'change_details' => 'array',
        'is_applied' => 'boolean',
        'applied_at' => 'datetime',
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
        'total_payroll_reguler' => 'float',
        'total_payroll_tambahan' => 'float',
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
        'thp_reguler' => 'float',
        'thp_tambahan' => 'float',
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

    public function getEffectivePayrollScheduleAttribute(): array
    {
        return PayrollCalculator::normalizeSchedule($this->payroll_component_schedule);
    }

    public function getTotalTunjanganTambahanAttribute(): float
    {
        return round((float) array_sum(array_column($this->tunjangan_tambahan ?? [], 'nominal')), 2);
    }

    public function getTunjLainManualAttribute(): float
    {
        return round(max(0, (float) $this->tunj_lain - $this->total_tunjangan_tambahan), 2);
    }

    public function getBaselineTakeHomePayAttribute(): float
    {
        return (float) ($this->baseline_snapshot['take_home_pay'] ?? $this->take_home_pay);
    }

    public function getBaselineTotalPenghasilanAttribute(): float
    {
        return (float) ($this->baseline_snapshot['total_penghasilan'] ?? $this->total_penghasilan);
    }

    public function getSelisihPenghasilanAttribute(): float
    {
        return round((float) $this->total_penghasilan - $this->baseline_total_penghasilan, 2);
    }

    public function getSelisihThpAttribute(): float
    {
        return round((float) $this->take_home_pay - $this->baseline_take_home_pay, 2);
    }

    public function toBaselineArray(): array
    {
        return [
            'gaji_pokok' => (float) $this->gaji_pokok,
            'tunj_fungsional' => (float) $this->tunj_fungsional,
            'tunj_struktural' => (float) $this->tunj_struktural,
            'tunj_kos' => (float) $this->tunj_kos,
            'tunj_kehadiran' => (float) $this->tunj_kehadiran,
            'honor_kelebihan_mengajar' => (float) $this->honor_kelebihan_mengajar,
            'honor_bimbingan_penguji' => (float) $this->honor_bimbingan_penguji,
            'tunjangan_serdos' => (float) $this->tunjangan_serdos,
            'tunj_lain' => (float) $this->tunj_lain,
            'pph21' => (float) $this->pph21,
            'koperasi' => (float) $this->koperasi,
            'pinjaman_kasbon' => (float) $this->pinjaman_kasbon,
            'potongan_absensi' => (float) $this->potongan_absensi,
            'potongan_lain' => (float) $this->potongan_lain,
            'total_penghasilan' => (float) $this->total_penghasilan,
            'total_potongan' => (float) $this->total_potongan,
            'take_home_pay' => (float) $this->take_home_pay,
            'thp_reguler' => (float) $this->thp_reguler,
            'thp_tambahan' => (float) $this->thp_tambahan,
        ];
    }
}