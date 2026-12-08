<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MasterData extends Model
{
    use SoftDeletes;

    protected $table = 'master_data';

    public const CATEGORIES = [
        'unit' => 'Unit Kerja',
        'fakultas' => 'Fakultas',
        'program_studi' => 'Program Studi',
        'status_kepegawaian' => 'Status Kepegawaian',
        'status_keaktifan' => 'Status Keaktifan',
        'jenjang_pendidikan' => 'Jenjang Pendidikan',
        'jabatan_fungsional' => 'Jabatan Akademik (JAD)',
        'pangkat_golongan' => 'Pangkat / Golongan',
        'jabatan_struktural' => 'Jabatan Struktural',
        'tugas_tambahan_fungsional' => 'Tugas Tambahan Fungsional',
        'komponen_penggajian' => 'Komponen Penggajian',
        'jenis_sk' => 'Jenis SK',
        'parameter' => 'Parameter Tarif & Sistem',
    ];

    protected $fillable = [
        'category',
        'parent_id',
        'code',
        'name',
        'priority',
        'description',
        'durasi_bulan',
        'peringatan_hari',
        'is_active',
        'is_bpjs_eligible',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'priority' => 'integer',
            'durasi_bulan' => 'integer',
            'peringatan_hari' => 'integer',
            'is_active' => 'boolean',
            'is_bpjs_eligible' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category)->orderBy('priority');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('priority')->orderBy('name');
    }

    public static function getParameterValue(string $code, mixed $default = null): mixed
    {
        $param = self::query()
            ->where('category', 'parameter')
            ->where('code', $code)
            ->first();

        return $param?->description ?? $default;
    }

    public static function getPayrollParameters(): array
    {
        $rows = self::query()
            ->where('category', 'parameter')
            ->pluck('description', 'code')
            ->all();

        return [
            'periode_aktif' => (string) ($rows['periode_aktif'] ?? now()->format('Y-m')),
            'bpjs_kes_karyawan' => (float) ($rows['bpjs_kes_karyawan'] ?? 1.0),
            'bpjs_kes_yayasan' => (float) ($rows['bpjs_kes_yayasan'] ?? 4.0),
            'jht_karyawan' => (float) ($rows['jht_karyawan'] ?? 2.0),
            'jht_yayasan' => (float) ($rows['jht_yayasan'] ?? 3.7),
            'jp_karyawan' => (float) ($rows['jp_karyawan'] ?? 1.0),
            'jp_yayasan' => (float) ($rows['jp_yayasan'] ?? 2.0),
            'jkk_yayasan' => (float) ($rows['jkk_yayasan'] ?? 0.24),
            'jkm_yayasan' => (float) ($rows['jkm_yayasan'] ?? 0.3),
            'tarif_sks_kelebihan' => (float) ($rows['tarif_sks_kelebihan'] ?? 150000),
        ];
    }
}