<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DataPegawai extends Model
{
    use SoftDeletes;

    protected $table = 'data_pegawai';

    protected $fillable = [
        'jenis_pegawai',
        'periode',
        'nama',
        'nip_nik_yayasan',
        'nidn_nidk_nuptk',
        'tanggal_masuk',
        'masa_kerja',
        'periode_master_id',
        'unit_master_id',
        'fakultas_master_id',
        'program_studi_master_id',
        'status_kepegawaian_master_id',
        'status_keaktifan_master_id',
        'jenjang_pendidikan_master_id',
        'unit',
        'fakultas',
        'program_studi',
        'status_kepegawaian',
        'status_keaktifan',
        'jenjang_pendidikan',
        'jabatan_fungsional',
        'tgl_masuk_jad',
        'masa_jad',
        'pangkat_golongan',
        'jabatan_struktural',
        'tugas_tambahan_fungsional',
        'jenis_sk',
        'nomor_sk',
        'sk_mulai_tanggal',
        'sk_selesai_tanggal',
        'sk_file_path',
        'sk_file_name',
        'histori_sk_struktural',
        'serdos',
        'tunjangan_serdos',
        'tgl_perolehan_nidn',
        'status_ptkp',
        'npwp_nik',
        'gaji_pokok',
        'tunj_fungsional',
        'tunj_struktural',
        'tunj_kos',
        'tunj_kehadiran',
        'kelebihan_mengajar_sks',
        'honor_kelebihan_mengajar',
        'honor_bimbingan_penguji',
        'tunj_lain',
        'total_penghasilan_internal',
        'total_serdos',
        'total_penghasilan',
        'total_penghasilan_bruto',
        'tunj_fungsional_rincian',
        'tunj_struktural_rincian',
        'kelebihan_mengajar_rincian',
        'honor_kelebihan_rincian',
        'honor_bimbingan_rincian',
        'tunj_lain_rincian',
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
        'nama_bank',
        'no_rekening',
        'atas_nama_rekening',
        'rencana_peninjauan_gaji',
        'histori_kenaikan_gaji',
        'keterangan',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'date',
            'tgl_perolehan_nidn' => 'date',
            'tgl_masuk_jad' => 'date',
            'sk_mulai_tanggal' => 'date',
            'sk_selesai_tanggal' => 'date',
            'histori_sk_struktural' => 'array',
            'tunjangan_serdos' => 'decimal:2',
            'gaji_pokok' => 'decimal:2',
            'tunj_fungsional' => 'decimal:2',
            'tunj_struktural' => 'decimal:2',
            'tunj_kos' => 'decimal:2',
            'tunj_kehadiran' => 'decimal:2',
            'kelebihan_mengajar_sks' => 'decimal:2',
            'honor_kelebihan_mengajar' => 'decimal:2',
            'honor_bimbingan_penguji' => 'decimal:2',
            'tunj_lain' => 'decimal:2',
            'total_penghasilan_internal' => 'decimal:2',
            'total_serdos' => 'decimal:2',
            'total_penghasilan' => 'decimal:2',
            'total_penghasilan_bruto' => 'decimal:2',
            'tunj_fungsional_rincian' => 'array',
            'tunj_struktural_rincian' => 'array',
            'kelebihan_mengajar_rincian' => 'array',
            'honor_kelebihan_rincian' => 'array',
            'honor_bimbingan_rincian' => 'array',
            'tunj_lain_rincian' => 'array',
            'bpjs_kesehatan_1' => 'decimal:2',
            'bpjs_jht_2' => 'decimal:2',
            'bpjs_jp_1' => 'decimal:2',
            'pph21' => 'decimal:2',
            'koperasi' => 'decimal:2',
            'pinjaman_kasbon' => 'decimal:2',
            'potongan_absensi' => 'decimal:2',
            'potongan_lain' => 'decimal:2',
            'total_potongan' => 'decimal:2',
            'take_home_pay' => 'decimal:2',
            'iuran_bpjs_kesehatan_4' => 'decimal:2',
            'iuran_jht_37' => 'decimal:2',
            'iuran_jp_2' => 'decimal:2',
            'iuran_jkk_024' => 'decimal:2',
            'iuran_jkm_03' => 'decimal:2',
            'total_iuran_yayasan' => 'decimal:2',
            'total_biaya_pegawai' => 'decimal:2',
            'rencana_peninjauan_gaji' => 'array',
            'histori_kenaikan_gaji' => 'array',
        ];
    }

    public function unitMaster(): BelongsTo
    {
        return $this->belongsTo(MasterData::class, 'unit_master_id');
    }

    public function fakultasMaster(): BelongsTo
    {
        return $this->belongsTo(MasterData::class, 'fakultas_master_id');
    }

    public function programStudiMaster(): BelongsTo
    {
        return $this->belongsTo(MasterData::class, 'program_studi_master_id');
    }

    public function statusKepegawaianMaster(): BelongsTo
    {
        return $this->belongsTo(MasterData::class, 'status_kepegawaian_master_id');
    }

    public function statusKeaktifanMaster(): BelongsTo
    {
        return $this->belongsTo(MasterData::class, 'status_keaktifan_master_id');
    }

    public function jenjangPendidikanMaster(): BelongsTo
    {
        return $this->belongsTo(MasterData::class, 'jenjang_pendidikan_master_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getReviewStatusAttribute(): ?string
    {
        return $this->rencana_peninjauan_gaji['status'] ?? null;
    }

    public static function availablePeriodes(): array
    {
        $fromData = self::query()
            ->select('periode')
            ->distinct()
            ->orderByDesc('periode')
            ->pluck('periode')
            ->all();

        $active = (string) MasterData::getParameterValue('periode_aktif', now()->format('Y-m'));

        $merged = array_unique(array_merge([$active], $fromData));
        rsort($merged);

        return array_values($merged);
    }
}