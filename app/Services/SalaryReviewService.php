<?php

namespace App\Services;

use App\Models\DataPegawai;
use App\Models\MasterData;
use App\Models\PayrollPeriod;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalaryReviewService
{
    public const STATUS_DRAFT = 'DRAFT';

    public const STATUS_DIAJUKAN = 'DIAJUKAN';

    public const STATUS_DISETUJUI = 'DISETUJUI';

    public const STATUS_DITOLAK = 'DITOLAK';

    public const STATUS_DITERAPKAN = 'DITERAPKAN';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_DIAJUKAN,
        self::STATUS_DISETUJUI,
        self::STATUS_DITOLAK,
        self::STATUS_DITERAPKAN,
    ];

    public const APPLYABLE_STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_DIAJUKAN,
        self::STATUS_DISETUJUI,
    ];

    public function __construct(
        private readonly PayrollCalculator $calculator,
        private readonly PegawaiWorkflow $workflow
    ) {}

    public function saveDraft(DataPegawai $pegawai, array $input, int $actorId): DataPegawai
    {
        $isDosen = $pegawai->jenis_pegawai === 'DOSEN';

        $gajiSaatIni = round((float) $pegawai->gaji_pokok, 2);
        $gajiUsulan = round((float) ($input['gaji_pokok_usulan'] ?? $gajiSaatIni), 2);

        $tunjSaatIni = [
            'tunjangan_jabatan' => round((float) $pegawai->tunj_struktural, 2),
            'tunjangan_fungsional' => round((float) $pegawai->tunj_fungsional, 2),
            'tunjangan_kos' => round((float) $pegawai->tunj_kos, 2),
            'tunjangan_kehadiran' => round((float) $pegawai->tunj_kehadiran, 2),
            'tunjangan_serdos' => $isDosen ? round((float) $pegawai->tunjangan_serdos, 2) : 0.0,
            'tunjangan_lainnya' => round((float) $pegawai->tunj_lain, 2),
        ];

        $tunjUsulan = [
            'tunjangan_jabatan' => round((float) ($input['tunjangan_jabatan_usulan'] ?? $tunjSaatIni['tunjangan_jabatan']), 2),
            'tunjangan_fungsional' => round((float) ($input['tunjangan_fungsional_usulan'] ?? $tunjSaatIni['tunjangan_fungsional']), 2),
            'tunjangan_kos' => round((float) ($input['tunjangan_kos_usulan'] ?? $tunjSaatIni['tunjangan_kos']), 2),
            'tunjangan_kehadiran' => round((float) ($input['tunjangan_kehadiran_usulan'] ?? $tunjSaatIni['tunjangan_kehadiran']), 2),
            'tunjangan_serdos' => $isDosen ? round((float) ($input['tunjangan_serdos_usulan'] ?? $tunjSaatIni['tunjangan_serdos']), 2) : 0.0,
            'tunjangan_lainnya' => round((float) ($input['tunjangan_lainnya_usulan'] ?? $tunjSaatIni['tunjangan_lainnya']), 2),
        ];

        $tunjanganTambahan = collect($input['tunjangan_tambahan'] ?? [])
            ->map(fn ($row) => [
                'keterangan' => trim((string) ($row['keterangan'] ?? '')),
                'nominal' => round(max(0, (float) ($row['nominal'] ?? 0)), 2),
            ])
            ->filter(fn ($row) => $row['keterangan'] !== '' || $row['nominal'] > 0)
            ->values()
            ->all();

        $totalTunjanganTambahan = round(array_sum(array_column($tunjanganTambahan, 'nominal')), 2);

        $honorSaatIni = $isDosen
            ? round((float) $pegawai->honor_kelebihan_mengajar + (float) $pegawai->honor_bimbingan_penguji, 2)
            : 0.0;

        $totalSaatIni = round($gajiSaatIni + array_sum($tunjSaatIni) + $honorSaatIni, 2);
        $totalUsulan = round($gajiUsulan + array_sum($tunjUsulan) + $totalTunjanganTambahan + $honorSaatIni, 2);
        $selisih = round($totalUsulan - $totalSaatIni, 2);
        $persentase = $totalSaatIni > 0 ? round(($selisih / $totalSaatIni) * 100, 2) : 0.0;

        $review = [
            'status' => self::STATUS_DIAJUKAN,
            'gaji_pokok_saat_ini' => $gajiSaatIni,
            'gaji_pokok_usulan' => $gajiUsulan,
            'tunjangan_saat_ini' => $tunjSaatIni,
            'tunjangan_usulan' => $tunjUsulan,
            'tunjangan_tambahan' => $tunjanganTambahan,
            'total_tunjangan_tambahan' => $totalTunjanganTambahan,
            'total_penghasilan_saat_ini' => $totalSaatIni,
            'total_penghasilan_usulan' => $totalUsulan,
            'selisih_penghasilan' => $selisih,
            'persentase_perubahan' => $persentase,
            'tanggal_berlaku' => $input['tanggal_berlaku'],
            'alasan_peninjauan' => trim((string) $input['alasan_peninjauan']),
            'catatan' => trim((string) ($input['catatan'] ?? '')),
            'tanggal_pengajuan' => now()->toDateTimeString(),
            'tanggal_persetujuan' => null,
            'tanggal_penerapan' => null,
        ];

        $pegawai->update([
            'rencana_peninjauan_gaji' => $review,
            'updated_by' => $actorId,
        ]);

        AuditLogger::record(
            "Menyimpan pengajuan peninjauan gaji: {$pegawai->nama} ({$pegawai->periode})",
            'peninjauan_gaji',
            $pegawai->id,
            'Usulan Total: Rp '.number_format($totalUsulan, 0, ',', '.')." ({$persentase}%) | Berlaku: {$review['tanggal_berlaku']}",
            $actorId
        );

        return $pegawai->fresh();
    }

    public function submit(DataPegawai $pegawai, int $actorId): DataPegawai
    {
        $review = $pegawai->rencana_peninjauan_gaji;
        if (! is_array($review) || ! in_array($review['status'] ?? null, [self::STATUS_DRAFT, self::STATUS_DIAJUKAN], true)) {
            throw ValidationException::withMessages([
                'status' => 'Hanya rencana berstatus DRAFT yang dapat diajukan.',
            ]);
        }

        $review['status'] = self::STATUS_DIAJUKAN;
        $review['tanggal_pengajuan'] = $review['tanggal_pengajuan'] ?? now()->toDateTimeString();

        $pegawai->update([
            'rencana_peninjauan_gaji' => $review,
            'updated_by' => $actorId,
        ]);

        AuditLogger::record(
            "Mengajukan rencana peninjauan gaji: {$pegawai->nama} ({$pegawai->periode})",
            'peninjauan_gaji',
            $pegawai->id,
            "Status: DIAJUKAN | Berlaku: {$review['tanggal_berlaku']}",
            $actorId
        );

        return $pegawai->fresh();
    }

    public function approve(DataPegawai $pegawai, int $actorId): DataPegawai
    {
        $review = $pegawai->rencana_peninjauan_gaji;
        if (! is_array($review) || ! in_array($review['status'] ?? null, [self::STATUS_DRAFT, self::STATUS_DIAJUKAN], true)) {
            throw ValidationException::withMessages([
                'status' => 'Hanya rencana berstatus DIAJUKAN yang dapat disetujui.',
            ]);
        }

        $review['status'] = self::STATUS_DISETUJUI;
        $review['tanggal_persetujuan'] = now()->toDateTimeString();

        $pegawai->update([
            'rencana_peninjauan_gaji' => $review,
            'updated_by' => $actorId,
        ]);

        AuditLogger::record(
            "Menyetujui rencana peninjauan gaji: {$pegawai->nama} ({$pegawai->periode})",
            'peninjauan_gaji',
            $pegawai->id,
            'Status: DIAJUKAN → DISETUJUI | Selisih: Rp '.number_format((float) $review['selisih_penghasilan'], 0, ',', '.'),
            $actorId
        );

        return $pegawai->fresh();
    }

    public function reject(DataPegawai $pegawai, ?string $alasanPenolakan, int $actorId): DataPegawai
    {
        $review = $pegawai->rencana_peninjauan_gaji;
        if (! is_array($review) || ! in_array($review['status'] ?? null, self::APPLYABLE_STATUSES, true)) {
            throw ValidationException::withMessages([
                'status' => 'Hanya pengajuan aktif yang dapat ditolak.',
            ]);
        }

        $review['status'] = self::STATUS_DITOLAK;
        if ($alasanPenolakan) {
            $review['catatan'] = trim(($review['catatan'] ? $review['catatan'].' | ' : '').'Alasan penolakan: '.$alasanPenolakan);
        }

        $pegawai->update([
            'rencana_peninjauan_gaji' => $review,
            'updated_by' => $actorId,
        ]);

        AuditLogger::record(
            "Menolak rencana peninjauan gaji: {$pegawai->nama} ({$pegawai->periode})",
            'peninjauan_gaji',
            $pegawai->id,
            'Status: DITOLAK | '.$alasanPenolakan,
            $actorId
        );

        return $pegawai->fresh();
    }

    public function apply(DataPegawai $pegawai, int $actorId): DataPegawai
    {
        $review = $pegawai->rencana_peninjauan_gaji;
        if (! is_array($review) || ! in_array($review['status'] ?? null, self::APPLYABLE_STATUSES, true)) {
            throw ValidationException::withMessages([
                'status' => 'Pengajuan ini sudah diterapkan atau ditolak sehingga tidak dapat diterapkan ulang.',
            ]);
        }

        return DB::transaction(function () use ($pegawai, $review, $actorId) {
            $pegawai->loadMissing('statusKepegawaianMaster');
            $targetPeriode = Carbon::parse($review['tanggal_berlaku'])->format('Y-m');
            $appliedAt = now()->toDateTimeString();

            $review['status'] = self::STATUS_DITERAPKAN;
            $review['tanggal_pengajuan'] = $review['tanggal_pengajuan'] ?? $appliedAt;
            $review['tanggal_persetujuan'] = $review['tanggal_persetujuan'] ?? $appliedAt;
            $review['tanggal_penerapan'] = $appliedAt;

            $historyEntry = [
                'tanggal_penerapan' => $appliedAt,
                'tanggal_berlaku' => $review['tanggal_berlaku'],
                'periode_berlaku' => $targetPeriode,
                'gaji_pokok_lama' => $review['gaji_pokok_saat_ini'],
                'gaji_pokok_baru' => $review['gaji_pokok_usulan'],
                'total_lama' => $review['total_penghasilan_saat_ini'],
                'total_baru' => $review['total_penghasilan_usulan'],
                'selisih' => $review['selisih_penghasilan'],
                'persentase' => $review['persentase_perubahan'],
                'alasan' => $review['alasan_peninjauan'],
            ];

            $isBpjsEligible = (bool) ($pegawai->statusKepegawaianMaster?->is_bpjs_eligible ?? false);
            $params = MasterData::getPayrollParameters();
            $tunjUsulan = $review['tunjangan_usulan'] ?? [];
            $extraTunjangan = round((float) ($review['total_tunjangan_tambahan'] ?? array_sum(array_column($review['tunjangan_tambahan'] ?? [], 'nominal'))), 2);
            $tunjLainFinal = round((float) ($tunjUsulan['tunjangan_lainnya'] ?? $pegawai->tunj_lain) + $extraTunjangan, 2);

            $newCalc = $this->calculator->calculate([
                'gaji_pokok' => $review['gaji_pokok_usulan'],
                'tunj_struktural' => $tunjUsulan['tunjangan_jabatan'] ?? $pegawai->tunj_struktural,
                'tunj_fungsional' => $tunjUsulan['tunjangan_fungsional'] ?? $pegawai->tunj_fungsional,
                'tunj_kos' => $tunjUsulan['tunjangan_kos'] ?? $pegawai->tunj_kos,
                'tunj_kehadiran' => $tunjUsulan['tunjangan_kehadiran'] ?? $pegawai->tunj_kehadiran,
                'honor_kelebihan_mengajar' => $pegawai->honor_kelebihan_mengajar,
                'honor_bimbingan_penguji' => $pegawai->honor_bimbingan_penguji,
                'tunj_lain' => $tunjLainFinal,
                'tunjangan_serdos' => $tunjUsulan['tunjangan_serdos'] ?? $pegawai->tunjangan_serdos,
                'pph21' => $pegawai->pph21,
                'koperasi' => $pegawai->koperasi,
                'pinjaman_kasbon' => $pegawai->pinjaman_kasbon,
                'potongan_absensi' => $pegawai->potongan_absensi,
                'potongan_lain' => $pegawai->potongan_lain,
            ], $isBpjsEligible, $params, $pegawai->jenis_pegawai);

            PayrollPeriod::firstOrCreate(
                ['periode' => $targetPeriode],
                [
                    'status_pembayaran' => PayrollPeriod::STATUS_BELUM,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ]
            );

            // SRS Historical Protection: periode lama tidak ditimpa jika periode berlaku berbeda
            if ($targetPeriode !== $pegawai->periode) {
                $pegawai->update([
                    'rencana_peninjauan_gaji' => $review,
                    'updated_by' => $actorId,
                ]);

                $existingTarget = DataPegawai::query()
                    ->where('periode', $targetPeriode)
                    ->where('nip_nik_yayasan', $pegawai->nip_nik_yayasan)
                    ->first();

                $tanggalAcuan = $pegawai->jenis_pegawai === 'DOSEN'
                    ? $pegawai->tgl_perolehan_nidn?->format('Y-m-d')
                    : $pegawai->tanggal_masuk?->format('Y-m-d');

                if ($existingTarget) {
                    $hist = $existingTarget->histori_kenaikan_gaji ?? [];
                    $hist[] = $historyEntry;

                    $existingTarget->update(array_merge($newCalc, [
                        'serdos' => ($newCalc['tunjangan_serdos'] > 0 && $pegawai->jenis_pegawai === 'DOSEN') ? 'Sudah' : $existingTarget->serdos,
                        'histori_kenaikan_gaji' => $hist,
                        'updated_by' => $actorId,
                    ]));
                    $targetRecord = $existingTarget->fresh();
                } else {
                    $hist = $pegawai->histori_kenaikan_gaji ?? [];
                    $hist[] = $historyEntry;

                    $clone = $pegawai->replicate([
                        'periode',
                        'masa_kerja',
                        'rencana_peninjauan_gaji',
                        'histori_kenaikan_gaji',
                        'created_by',
                        'updated_by',
                        'created_at',
                        'updated_at',
                        'deleted_at',
                    ]);
                    $clone->fill(array_merge([
                        'periode' => $targetPeriode,
                        'masa_kerja' => $tanggalAcuan ? $this->workflow->computeMasaKerja($tanggalAcuan, $targetPeriode) : '-',
                        'serdos' => ($newCalc['tunjangan_serdos'] > 0 && $pegawai->jenis_pegawai === 'DOSEN') ? 'Sudah' : $pegawai->serdos,
                        'rencana_peninjauan_gaji' => null,
                        'histori_kenaikan_gaji' => $hist,
                        'created_by' => $actorId,
                        'updated_by' => $actorId,
                    ], $newCalc));
                    $clone->save();
                    $targetRecord = $clone;
                }
            } else {
                $hist = $pegawai->histori_kenaikan_gaji ?? [];
                $hist[] = $historyEntry;

                $pegawai->update(array_merge($newCalc, [
                    'serdos' => ($newCalc['tunjangan_serdos'] > 0 && $pegawai->jenis_pegawai === 'DOSEN') ? 'Sudah' : $pegawai->serdos,
                    'rencana_peninjauan_gaji' => $review,
                    'histori_kenaikan_gaji' => $hist,
                    'updated_by' => $actorId,
                ]));
                $targetRecord = $pegawai->fresh();
            }

            AuditLogger::record(
                "Menerapkan peninjauan gaji: {$pegawai->nama} untuk periode {$targetPeriode}",
                'peninjauan_gaji',
                $targetRecord->id,
                'Total Penghasilan: Rp '.number_format((float) $review['total_penghasilan_saat_ini'], 0, ',', '.').' → Rp '.number_format((float) $review['total_penghasilan_usulan'], 0, ',', '.')." (+{$review['persentase_perubahan']}%)",
                $actorId
            );

            return $targetRecord;
        });
    }
}