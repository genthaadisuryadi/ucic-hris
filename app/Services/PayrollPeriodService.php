<?php

namespace App\Services;

use App\Models\DataPegawai;
use App\Models\MasterData;
use App\Models\PayrollPeriod;
use App\Models\PayrollPlanItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PayrollPeriodService
{
    public function __construct(
        private readonly PayrollCalculator $calculator,
        private readonly PegawaiWorkflow $workflow
    ) {}

    public function listWithSummary(?int $userId = null): Collection
    {
        $periods = PayrollPeriod::query()
            ->orderByDesc('periode')
            ->get();

        $aggregates = PayrollPlanItem::query()
            ->selectRaw("
                payroll_period_id,
                COUNT(*) as total_pegawai,
                SUM(CASE WHEN jenis_pegawai = 'DOSEN' THEN 1 ELSE 0 END) as total_dosen,
                SUM(CASE WHEN jenis_pegawai = 'TENDIK' THEN 1 ELSE 0 END) as total_tendik,
                SUM(CASE WHEN has_changes = 1 THEN 1 ELSE 0 END) as total_changed,
                SUM(CASE WHEN has_changes = 1 AND is_applied = 0 THEN 1 ELSE 0 END) as total_pending_apply,
                COALESCE(SUM(total_penghasilan), 0) as total_penghasilan,
                COALESCE(SUM(total_potongan), 0) as total_potongan,
                COALESCE(SUM(take_home_pay), 0) as total_thp,
                COALESCE(SUM(thp_reguler), 0) as total_thp_reguler,
                COALESCE(SUM(thp_tambahan), 0) as total_thp_tambahan,
                COALESCE(SUM(total_biaya_pegawai), 0) as total_biaya
            ")
            ->groupBy('payroll_period_id')
            ->get()
            ->keyBy('payroll_period_id');

        return $periods->map(function (PayrollPeriod $period) use ($aggregates) {
            $agg = $aggregates->get($period->id);

            $period->setAttribute('total_pegawai', (int) ($agg->total_pegawai ?? 0));
            $period->setAttribute('total_dosen', (int) ($agg->total_dosen ?? 0));
            $period->setAttribute('total_tendik', (int) ($agg->total_tendik ?? 0));
            $period->setAttribute('total_changed', (int) ($agg->total_changed ?? 0));
            $period->setAttribute('total_pending_apply', (int) ($agg->total_pending_apply ?? 0));
            $period->setAttribute('total_penghasilan', (float) ($agg->total_penghasilan ?? 0));
            $period->setAttribute('total_potongan', (float) ($agg->total_potongan ?? 0));
            $period->setAttribute('total_thp', (float) ($agg->total_thp ?? 0));
            $period->setAttribute('total_thp_reguler', (float) ($agg->total_thp_reguler ?? 0));
            $period->setAttribute('total_thp_tambahan', (float) ($agg->total_thp_tambahan ?? 0));
            $period->setAttribute('total_biaya', (float) ($agg->total_biaya ?? 0));

            return $period;
        });
    }

    public function createPeriod(
        string $periode,
        string $sourceMode,
        ?int $sourcePeriodId,
        ?string $catatan,
        ?int $userId
    ): array {
        return DB::transaction(function () use ($periode, $sourceMode, $sourcePeriodId, $catatan, $userId) {
            $period = PayrollPeriod::create([
                'periode' => $periode,
                'status_pembayaran' => PayrollPeriod::STATUS_BELUM,
                'status_pembayaran_reguler' => PayrollPeriod::STATUS_BELUM,
                'status_pembayaran_tambahan' => PayrollPeriod::STATUS_BELUM,
                'catatan' => $catatan,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            $result = ['copied' => 0, 'skipped' => 0];
            $sourceDesc = 'Periode kosong tanpa data awal.';

            if ($sourceMode === 'previous_plan' && $sourcePeriodId) {
                $sourcePeriod = PayrollPeriod::find($sourcePeriodId);
                if ($sourcePeriod && $sourcePeriod->id !== $period->id) {
                    $result = $this->copyFromPlanPeriod($sourcePeriod, $period, $userId);
                    $sourceDesc = "Tarik dari perencanaan {$sourcePeriod->periode}: {$result['copied']} pegawai disalin, {$result['skipped']} dilewati.";
                }
            } elseif ($sourceMode === 'data_pegawai') {
                $result = $this->importFromDataPegawai($period, $userId);
                $sourceDesc = "Default tarik dari tabel Data Pegawai: {$result['copied']} pegawai disalin ke tabel perencanaan.";
            }

            AuditLogger::record(
                "Membuat perencanaan penggajian periode {$periode}",
                'perencanaan_penggajian',
                $period->id,
                $sourceDesc
            );

            return [
                'period' => $period,
                'copied' => $result['copied'],
                'skipped' => $result['skipped'],
            ];
        });
    }

    public function importFromDataPegawai(PayrollPeriod $targetPeriod, ?int $userId): array
    {
        $params = MasterData::getPayrollParameters();
        $bpjsMap = MasterData::category('status_kepegawaian')
            ->pluck('is_bpjs_eligible', 'id');

        $latestEmployees = DataPegawai::query()
            ->orderByDesc('periode')
            ->orderByDesc('id')
            ->get()
            ->unique('nip_nik_yayasan')
            ->filter(fn (DataPegawai $row) => strtolower((string) $row->status_keaktifan) !== 'nonaktif');

        $existingNips = $targetPeriod->items()->pluck('nip_nik_yayasan')->all();
        $copied = 0;
        $skipped = 0;

        foreach ($latestEmployees as $emp) {
            if (in_array($emp->nip_nik_yayasan, $existingNips, true)) {
                $skipped++;
                continue;
            }

            $isBpjsEligible = $emp->status_kepegawaian_master_id
                ? (bool) ($bpjsMap[$emp->status_kepegawaian_master_id] ?? true)
                : ((float) $emp->total_iuran_yayasan > 0);

            $schedule = PayrollCalculator::normalizeSchedule($emp->payroll_component_schedule);
            $calc = $this->calculator->calculate([
                'payroll_component_schedule' => $schedule,
                'gaji_pokok' => $emp->gaji_pokok,
                'tunj_fungsional' => $emp->tunj_fungsional,
                'tunj_struktural' => $emp->tunj_struktural,
                'tunj_kos' => $emp->tunj_kos,
                'tunj_kehadiran' => $emp->tunj_kehadiran,
                'honor_kelebihan_mengajar' => $emp->honor_kelebihan_mengajar,
                'honor_bimbingan_penguji' => $emp->honor_bimbingan_penguji,
                'tunj_lain' => $emp->tunj_lain,
                'tunjangan_serdos' => $emp->tunjangan_serdos,
                'pph21' => $emp->pph21,
                'koperasi' => $emp->koperasi,
                'pinjaman_kasbon' => $emp->pinjaman_kasbon,
                'potongan_absensi' => $emp->potongan_absensi,
                'potongan_lain' => $emp->potongan_lain,
            ], $isBpjsEligible, $params, $emp->jenis_pegawai);

            $baseline = $this->buildBaselineFromCalc($calc);

            PayrollPlanItem::create(array_merge([
                'payroll_period_id' => $targetPeriod->id,
                'data_pegawai_id' => $emp->id,
                'periode' => $targetPeriod->periode,
                'jenis_pegawai' => $emp->jenis_pegawai,
                'nama' => $emp->nama,
                'nip_nik_yayasan' => $emp->nip_nik_yayasan,
                'nidn_nidk_nuptk' => $emp->nidn_nidk_nuptk,
                'fakultas_master_id' => $emp->fakultas_master_id,
                'fakultas' => $emp->fakultas,
                'program_studi_master_id' => $emp->program_studi_master_id,
                'program_studi' => $emp->program_studi,
                'unit_master_id' => $emp->unit_master_id,
                'unit' => $emp->unit,
                'status_kepegawaian' => $emp->status_kepegawaian,
                'status_keaktifan' => $emp->status_keaktifan,
                'jenjang_pendidikan' => $emp->jenjang_pendidikan,
                'serdos' => $emp->serdos ?? 'Belum',
                'is_bpjs_eligible' => $isBpjsEligible,
                'baseline_snapshot' => $baseline,
                'kelebihan_mengajar_sks' => $emp->kelebihan_mengajar_sks ?? 0,
                'has_changes' => false,
                'is_applied' => false,
                'created_by' => $userId,
                'updated_by' => $userId,
            ], $calc));

            $existingNips[] = $emp->nip_nik_yayasan;
            $copied++;
        }

        return ['copied' => $copied, 'skipped' => $skipped];
    }

    public function copyFromPlanPeriod(
        PayrollPeriod $sourcePeriod,
        PayrollPeriod $targetPeriod,
        ?int $userId
    ): array {
        $sourceItems = $sourcePeriod->items()->get();
        $existingNips = $targetPeriod->items()->pluck('nip_nik_yayasan')->all();

        $copied = 0;
        $skipped = 0;

        foreach ($sourceItems as $item) {
            if (in_array($item->nip_nik_yayasan, $existingNips, true)) {
                $skipped++;
                continue;
            }

            $clone = $item->replicate();
            $clone->payroll_period_id = $targetPeriod->id;
            $clone->periode = $targetPeriod->periode;
            $clone->baseline_snapshot = $item->toBaselineArray();
            $clone->tunjangan_tambahan = null;
            $clone->has_changes = false;
            $clone->alasan_perubahan = null;
            $clone->change_details = null;
            $clone->is_applied = false;
            $clone->applied_at = null;
            $clone->created_by = $userId;
            $clone->updated_by = $userId;
            $clone->save();

            $existingNips[] = $item->nip_nik_yayasan;
            $copied++;
        }

        return ['copied' => $copied, 'skipped' => $skipped];
    }

    public function updatePaymentStatus(
        PayrollPeriod $period,
        string $status,
        ?int $userId,
        ?string $paymentType = null
    ): PayrollPeriod {
        $now = now();
        $regulerStatus = $period->status_pembayaran_reguler ?: PayrollPeriod::STATUS_BELUM;
        $regulerPaidAt = $period->paid_reguler_at;
        $tambahanStatus = $period->status_pembayaran_tambahan ?: PayrollPeriod::STATUS_BELUM;
        $tambahanPaidAt = $period->paid_tambahan_at;

        if ($paymentType === PayrollPeriod::PAYMENT_REGULER) {
            $oldStatus = $regulerStatus;
            $regulerStatus = $status;
            $regulerPaidAt = $status === PayrollPeriod::STATUS_SUDAH ? $now : null;
            $scopeLabel = 'Payroll Reguler (Akhir Bulan)';
        } elseif ($paymentType === PayrollPeriod::PAYMENT_TAMBAHAN) {
            $oldStatus = $tambahanStatus;
            $tambahanStatus = $status;
            $tambahanPaidAt = $status === PayrollPeriod::STATUS_SUDAH ? $now : null;
            $scopeLabel = 'Payroll Tambahan (Tgl 5)';
        } else {
            $oldStatus = $period->status_pembayaran;
            $regulerStatus = $status;
            $regulerPaidAt = $status === PayrollPeriod::STATUS_SUDAH ? $now : null;
            $tambahanStatus = $status;
            $tambahanPaidAt = $status === PayrollPeriod::STATUS_SUDAH ? $now : null;
            $scopeLabel = 'Payroll Reguler & Tambahan';
        }

        $allPaid = $regulerStatus === PayrollPeriod::STATUS_SUDAH
            && $tambahanStatus === PayrollPeriod::STATUS_SUDAH;

        $period->update([
            'status_pembayaran_reguler' => $regulerStatus,
            'paid_reguler_at' => $regulerPaidAt,
            'status_pembayaran_tambahan' => $tambahanStatus,
            'paid_tambahan_at' => $tambahanPaidAt,
            'status_pembayaran' => $allPaid ? PayrollPeriod::STATUS_SUDAH : PayrollPeriod::STATUS_BELUM,
            'paid_at' => $allPaid ? ($period->paid_at ?? $now) : null,
            'updated_by' => $userId,
        ]);

        AuditLogger::record(
            "Mengubah status {$scopeLabel} periode {$period->periode}",
            'perencanaan_penggajian',
            $period->id,
            "{$scopeLabel} diubah dari {$oldStatus} menjadi {$status}."
        );

        return $period->fresh();
    }

    public function updatePlanItem(PayrollPlanItem $item, array $input, ?int $userId): PayrollPlanItem
    {
        $params = MasterData::getPayrollParameters();
        $isDosen = $item->jenis_pegawai === 'DOSEN';
        $schedule = PayrollCalculator::normalizeSchedule(
            $input['payroll_component_schedule'] ?? $item->payroll_component_schedule
        );

        $baseline = is_array($item->baseline_snapshot) && ! empty($item->baseline_snapshot)
            ? $item->baseline_snapshot
            : $item->toBaselineArray();

        $tunjanganTambahan = collect($input['tunjangan_tambahan'] ?? [])
            ->map(fn ($row) => [
                'keterangan' => trim((string) ($row['keterangan'] ?? '')),
                'nominal' => round(max(0, (float) ($row['nominal'] ?? 0)), 2),
            ])
            ->filter(fn ($row) => $row['keterangan'] !== '' || $row['nominal'] > 0)
            ->values()
            ->all();

        $extraTotal = round((float) array_sum(array_column($tunjanganTambahan, 'nominal')), 2);
        $tunjLainManual = round(max(0, (float) ($input['tunj_lain'] ?? 0)), 2);
        $tunjLainTotal = round($tunjLainManual + $extraTotal, 2);

        $payload = [
            'payroll_component_schedule' => $schedule,
            'gaji_pokok' => round((float) ($input['gaji_pokok'] ?? 0), 2),
            'tunj_fungsional' => round((float) ($input['tunj_fungsional'] ?? 0), 2),
            'tunj_struktural' => round((float) ($input['tunj_struktural'] ?? 0), 2),
            'tunj_kos' => round((float) ($input['tunj_kos'] ?? 0), 2),
            'tunj_kehadiran' => round((float) ($input['tunj_kehadiran'] ?? 0), 2),
            'honor_kelebihan_mengajar' => $isDosen ? round((float) ($input['honor_kelebihan_mengajar'] ?? 0), 2) : 0.0,
            'honor_bimbingan_penguji' => $isDosen ? round((float) ($input['honor_bimbingan_penguji'] ?? 0), 2) : 0.0,
            'tunj_lain' => $tunjLainTotal,
            'tunjangan_serdos' => $isDosen ? round((float) ($input['tunjangan_serdos'] ?? 0), 2) : 0.0,
            'pph21' => round((float) ($input['pph21'] ?? 0), 2),
            'koperasi' => round((float) ($input['koperasi'] ?? 0), 2),
            'pinjaman_kasbon' => round((float) ($input['pinjaman_kasbon'] ?? 0), 2),
            'potongan_absensi' => round((float) ($input['potongan_absensi'] ?? 0), 2),
            'potongan_lain' => round((float) ($input['potongan_lain'] ?? 0), 2),
        ];

        $calc = $this->calculator->calculate($payload, (bool) $item->is_bpjs_eligible, $params, $item->jenis_pegawai);
        $changeDetails = $this->buildChangeDetails($baseline, $payload, $tunjLainManual, $tunjanganTambahan, $isDosen);
        $hasChanges = count($changeDetails) > 0;
        $alasan = trim((string) ($input['alasan_perubahan'] ?? ''));

        $item->update(array_merge($payload, $calc, [
            'baseline_snapshot' => $baseline,
            'tunjangan_tambahan' => $tunjanganTambahan ?: null,
            'serdos' => ($isDosen && $payload['tunjangan_serdos'] > 0) ? 'Sudah' : $item->serdos,
            'kelebihan_mengajar_sks' => $isDosen ? (int) ($input['kelebihan_mengajar_sks'] ?? $item->kelebihan_mengajar_sks) : 0,
            'has_changes' => $hasChanges,
            'alasan_perubahan' => $hasChanges ? ($alasan !== '' ? $alasan : $item->alasan_perubahan) : null,
            'change_details' => $hasChanges ? $changeDetails : null,
            'is_applied' => false,
            'applied_at' => null,
            'updated_by' => $userId,
        ]));

        AuditLogger::record(
            "Merencanakan perubahan gaji {$item->nama} ({$item->periode})",
            'perencanaan_penggajian',
            $item->id,
            'THP: Rp '.number_format((float) ($baseline['take_home_pay'] ?? 0), 0, ',', '.').' → Rp '.number_format((float) $item->take_home_pay, 0, ',', '.').($alasan !== '' ? " | Alasan: {$alasan}" : '')
        );

        return $item->fresh();
    }

    public function resetPlanItem(PayrollPlanItem $item, ?int $userId): PayrollPlanItem
    {
        $baseline = is_array($item->baseline_snapshot) && ! empty($item->baseline_snapshot)
            ? $item->baseline_snapshot
            : null;

        if (! $baseline) {
            return $item;
        }

        $params = MasterData::getPayrollParameters();
        $isDosen = $item->jenis_pegawai === 'DOSEN';
        $payload = [
            'payroll_component_schedule' => PayrollCalculator::normalizeSchedule($item->payroll_component_schedule),
            'gaji_pokok' => (float) ($baseline['gaji_pokok'] ?? 0),
            'tunj_fungsional' => (float) ($baseline['tunj_fungsional'] ?? 0),
            'tunj_struktural' => (float) ($baseline['tunj_struktural'] ?? 0),
            'tunj_kos' => (float) ($baseline['tunj_kos'] ?? 0),
            'tunj_kehadiran' => (float) ($baseline['tunj_kehadiran'] ?? 0),
            'honor_kelebihan_mengajar' => $isDosen ? (float) ($baseline['honor_kelebihan_mengajar'] ?? 0) : 0.0,
            'honor_bimbingan_penguji' => $isDosen ? (float) ($baseline['honor_bimbingan_penguji'] ?? 0) : 0.0,
            'tunj_lain' => (float) ($baseline['tunj_lain'] ?? 0),
            'tunjangan_serdos' => $isDosen ? (float) ($baseline['tunjangan_serdos'] ?? 0) : 0.0,
            'pph21' => (float) ($baseline['pph21'] ?? 0),
            'koperasi' => (float) ($baseline['koperasi'] ?? 0),
            'pinjaman_kasbon' => (float) ($baseline['pinjaman_kasbon'] ?? 0),
            'potongan_absensi' => (float) ($baseline['potongan_absensi'] ?? 0),
            'potongan_lain' => (float) ($baseline['potongan_lain'] ?? 0),
        ];

        $calc = $this->calculator->calculate($payload, (bool) $item->is_bpjs_eligible, $params, $item->jenis_pegawai);

        $item->update(array_merge($payload, $calc, [
            'tunjangan_tambahan' => null,
            'has_changes' => false,
            'alasan_perubahan' => null,
            'change_details' => null,
            'is_applied' => false,
            'applied_at' => null,
            'updated_by' => $userId,
        ]));

        AuditLogger::record(
            "Membatalkan rencana perubahan gaji {$item->nama} ({$item->periode})",
            'perencanaan_penggajian',
            $item->id,
            'Dikembalikan ke nilai gaji dasar periode tersebut.'
        );

        return $item->fresh();
    }

    public function applyPlanItem(PayrollPlanItem $item, ?int $userId): ?DataPegawai
    {
        return DB::transaction(function () use ($item, $userId) {
            $source = $item->data_pegawai_id
                ? DataPegawai::with('statusKepegawaianMaster')->find($item->data_pegawai_id)
                : null;

            if (! $source) {
                $source = DataPegawai::with('statusKepegawaianMaster')
                    ->where('nip_nik_yayasan', $item->nip_nik_yayasan)
                    ->orderByDesc('periode')
                    ->orderByDesc('id')
                    ->first();
            }

            if (! $source) {
                return null;
            }

            $params = MasterData::getPayrollParameters();
            $isBpjsEligible = $source->statusKepegawaianMaster
                ? (bool) $source->statusKepegawaianMaster->is_bpjs_eligible
                : (bool) $item->is_bpjs_eligible;

            $calc = $this->calculator->calculate([
                'payroll_component_schedule' => PayrollCalculator::normalizeSchedule($item->payroll_component_schedule),
                'gaji_pokok' => $item->gaji_pokok,
                'tunj_fungsional' => $item->tunj_fungsional,
                'tunj_struktural' => $item->tunj_struktural,
                'tunj_kos' => $item->tunj_kos,
                'tunj_kehadiran' => $item->tunj_kehadiran,
                'honor_kelebihan_mengajar' => $item->honor_kelebihan_mengajar,
                'honor_bimbingan_penguji' => $item->honor_bimbingan_penguji,
                'tunj_lain' => $item->tunj_lain,
                'tunjangan_serdos' => $item->tunjangan_serdos,
                'pph21' => $item->pph21,
                'koperasi' => $item->koperasi,
                'pinjaman_kasbon' => $item->pinjaman_kasbon,
                'potongan_absensi' => $item->potongan_absensi,
                'potongan_lain' => $item->potongan_lain,
            ], $isBpjsEligible, $params, $item->jenis_pegawai);

            $baseline = is_array($item->baseline_snapshot) && ! empty($item->baseline_snapshot)
                ? $item->baseline_snapshot
                : $item->toBaselineArray();

            $totalLama = (float) ($baseline['total_penghasilan'] ?? $source->total_penghasilan);
            $totalBaru = (float) $calc['total_penghasilan'];
            $selisih = round($totalBaru - $totalLama, 2);
            $persentase = $totalLama > 0 ? round(($selisih / $totalLama) * 100, 2) : 0.0;
            $appliedAt = now();

            $historyEntry = [
                'tanggal_penerapan' => $appliedAt->toDateTimeString(),
                'tanggal_berlaku' => $item->periode.'-01',
                'periode_berlaku' => $item->periode,
                'gaji_pokok_lama' => (float) ($baseline['gaji_pokok'] ?? $source->gaji_pokok),
                'gaji_pokok_baru' => (float) $calc['gaji_pokok'],
                'total_lama' => $totalLama,
                'total_baru' => $totalBaru,
                'selisih' => $selisih,
                'persentase' => $persentase,
                'alasan' => $item->alasan_perubahan ?: "Perubahan gaji perencanaan periode {$item->periode}",
                'rincian_perubahan' => $item->change_details ?? [],
            ];

            $existingTarget = DataPegawai::query()
                ->where('periode', $item->periode)
                ->where('nip_nik_yayasan', $item->nip_nik_yayasan)
                ->first();

            $serdosFlag = ($calc['tunjangan_serdos'] > 0 && $item->jenis_pegawai === 'DOSEN')
                ? 'Sudah'
                : $source->serdos;

            if ($existingTarget) {
                $hist = $existingTarget->histori_kenaikan_gaji ?? [];
                $hist[] = $historyEntry;

                $existingTarget->update(array_merge($calc, [
                    'serdos' => $serdosFlag,
                    'histori_kenaikan_gaji' => $hist,
                    'updated_by' => $userId,
                ]));

                $targetRecord = $existingTarget->fresh();
            } else {
                $tanggalAcuan = $source->jenis_pegawai === 'DOSEN'
                    ? $source->tgl_perolehan_nidn?->format('Y-m-d')
                    : $source->tanggal_masuk?->format('Y-m-d');

                $tglMasukJad = $source->jenis_pegawai === 'DOSEN'
                    ? $source->tgl_masuk_jad?->format('Y-m-d')
                    : null;

                $hist = $source->histori_kenaikan_gaji ?? [];
                $hist[] = $historyEntry;

                $clone = $source->replicate([
                    'periode',
                    'masa_kerja',
                    'masa_jad',
                    'rencana_peninjauan_gaji',
                    'histori_kenaikan_gaji',
                    'created_by',
                    'updated_by',
                    'created_at',
                    'updated_at',
                    'deleted_at',
                ]);

                $clone->fill(array_merge([
                    'periode' => $item->periode,
                    'masa_kerja' => $tanggalAcuan ? $this->workflow->computeMasaKerja($tanggalAcuan, $item->periode) : '-',
                    'masa_jad' => $tglMasukJad ? $this->workflow->computeMasaKerja($tglMasukJad, $item->periode) : null,
                    'serdos' => $serdosFlag,
                    'rencana_peninjauan_gaji' => null,
                    'histori_kenaikan_gaji' => $hist,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ], $calc));

                $clone->save();
                $targetRecord = $clone;
            }

            // Sinkronkan histori ke record sumber juga jika periode berbeda agar mudah dicek dari record lama
            if ($source->id !== $targetRecord->id) {
                $sourceHist = $source->histori_kenaikan_gaji ?? [];
                $sourceHist[] = $historyEntry;
                $source->update([
                    'histori_kenaikan_gaji' => $sourceHist,
                    'updated_by' => $userId,
                ]);
            }

            $item->update([
                'data_pegawai_id' => $targetRecord->id,
                'is_applied' => true,
                'applied_at' => $appliedAt,
                'updated_by' => $userId,
            ]);

            AuditLogger::record(
                "Menerapkan rencana perubahan gaji {$item->nama} ({$item->periode}) ke Data Pegawai",
                'perencanaan_penggajian',
                $targetRecord->id,
                'Total Penghasilan: Rp '.number_format($totalLama, 0, ',', '.').' → Rp '.number_format($totalBaru, 0, ',', '.')." ({$persentase}%)"
            );

            return $targetRecord;
        });
    }

    public function applyAllChanges(PayrollPeriod $period, ?int $userId): int
    {
        return DB::transaction(function () use ($period, $userId) {
            $pendingItems = $period->items()
                ->where('has_changes', true)
                ->where('is_applied', false)
                ->get();

            $appliedCount = 0;

            foreach ($pendingItems as $item) {
                $applied = $this->applyPlanItem($item, $userId);
                if ($applied !== null) {
                    $appliedCount++;
                }
            }

            if ($appliedCount > 0) {
                AuditLogger::record(
                    "Menerapkan semua perubahan gaji periode {$period->periode} ke Data Pegawai",
                    'perencanaan_penggajian',
                    $period->id,
                    "Total diterapkan: {$appliedCount} pegawai."
                );
            }

            return $appliedCount;
        });
    }

    public function deletePeriod(PayrollPeriod $period): int
    {
        return DB::transaction(function () use ($period) {
            $periodeCode = $period->periode;
            $periodId = $period->id;
            $deletedItems = $period->items()->count();

            $period->delete();

            AuditLogger::record(
                "Menghapus perencanaan penggajian periode {$periodeCode}",
                'perencanaan_penggajian',
                $periodId,
                "{$deletedItems} item perencanaan dihapus (tabel Data Pegawai tetap utuh)."
            );

            return $deletedItems;
        });
    }

    private function buildBaselineFromCalc(array $calc): array
    {
        return [
            'gaji_pokok' => (float) ($calc['gaji_pokok'] ?? 0),
            'tunj_fungsional' => (float) ($calc['tunj_fungsional'] ?? 0),
            'tunj_struktural' => (float) ($calc['tunj_struktural'] ?? 0),
            'tunj_kos' => (float) ($calc['tunj_kos'] ?? 0),
            'tunj_kehadiran' => (float) ($calc['tunj_kehadiran'] ?? 0),
            'honor_kelebihan_mengajar' => (float) ($calc['honor_kelebihan_mengajar'] ?? 0),
            'honor_bimbingan_penguji' => (float) ($calc['honor_bimbingan_penguji'] ?? 0),
            'tunjangan_serdos' => (float) ($calc['tunjangan_serdos'] ?? 0),
            'tunj_lain' => (float) ($calc['tunj_lain'] ?? 0),
            'pph21' => (float) ($calc['pph21'] ?? 0),
            'koperasi' => (float) ($calc['koperasi'] ?? 0),
            'pinjaman_kasbon' => (float) ($calc['pinjaman_kasbon'] ?? 0),
            'potongan_absensi' => (float) ($calc['potongan_absensi'] ?? 0),
            'potongan_lain' => (float) ($calc['potongan_lain'] ?? 0),
            'total_penghasilan' => (float) ($calc['total_penghasilan'] ?? 0),
            'total_potongan' => (float) ($calc['total_potongan'] ?? 0),
            'take_home_pay' => (float) ($calc['take_home_pay'] ?? 0),
            'thp_reguler' => (float) ($calc['thp_reguler'] ?? 0),
            'thp_tambahan' => (float) ($calc['thp_tambahan'] ?? 0),
        ];
    }

    private function buildChangeDetails(
        array $baseline,
        array $payload,
        float $tunjLainManual,
        array $tunjanganTambahan,
        bool $isDosen
    ): array {
        $fields = [
            ['Gaji Pokok', 'gaji_pokok', $payload['gaji_pokok']],
            ['Tunjangan Fungsional', 'tunj_fungsional', $payload['tunj_fungsional']],
            ['Tunjangan Struktural', 'tunj_struktural', $payload['tunj_struktural']],
            ['Tunjangan Kos', 'tunj_kos', $payload['tunj_kos']],
            ['Tunjangan Kehadiran', 'tunj_kehadiran', $payload['tunj_kehadiran']],
            ['Tunjangan Lainnya', 'tunj_lain', $tunjLainManual],
        ];

        if ($isDosen) {
            $fields[] = ['Honor Kelebihan Mengajar', 'honor_kelebihan_mengajar', $payload['honor_kelebihan_mengajar']];
            $fields[] = ['Honor Bimbingan & Penguji', 'honor_bimbingan_penguji', $payload['honor_bimbingan_penguji']];
            $fields[] = ['Tunjangan SERDOS', 'tunjangan_serdos', $payload['tunjangan_serdos']];
        }

        $fields[] = ['Potongan PPh 21', 'pph21', $payload['pph21']];
        $fields[] = ['Potongan Koperasi', 'koperasi', $payload['koperasi']];
        $fields[] = ['Pinjaman / Kasbon', 'pinjaman_kasbon', $payload['pinjaman_kasbon']];
        $fields[] = ['Potongan Absensi', 'potongan_absensi', $payload['potongan_absensi']];
        $fields[] = ['Potongan Lainnya', 'potongan_lain', $payload['potongan_lain']];

        $details = [];

        foreach ($fields as [$label, $key, $newVal]) {
            $oldVal = round((float) ($baseline[$key] ?? 0), 2);
            $currVal = round((float) $newVal, 2);

            if (abs($currVal - $oldVal) >= 0.01) {
                $details[] = [
                    'komponen' => $label,
                    'lama' => $oldVal,
                    'baru' => $currVal,
                    'selisih' => round($currVal - $oldVal, 2),
                ];
            }
        }

        foreach ($tunjanganTambahan as $extra) {
            $nom = round((float) ($extra['nominal'] ?? 0), 2);
            $ket = trim((string) ($extra['keterangan'] ?? 'Tunjangan Baru'));
            if ($nom > 0 || $ket !== '') {
                $details[] = [
                    'komponen' => '+ Tambahan: '.($ket !== '' ? $ket : 'Tunjangan Baru'),
                    'lama' => 0.0,
                    'baru' => $nom,
                    'selisih' => $nom,
                ];
            }
        }

        return $details;
    }
}