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
        private readonly PayrollCalculator $calculator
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
                COALESCE(SUM(total_penghasilan), 0) as total_penghasilan,
                COALESCE(SUM(total_potongan), 0) as total_potongan,
                COALESCE(SUM(take_home_pay), 0) as total_thp,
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
            $period->setAttribute('total_penghasilan', (float) ($agg->total_penghasilan ?? 0));
            $period->setAttribute('total_potongan', (float) ($agg->total_potongan ?? 0));
            $period->setAttribute('total_thp', (float) ($agg->total_thp ?? 0));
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

    /**
     * Ambil default snapshot pegawai aktif + informasi gaji dari tabel data_pegawai
     * ke tabel terpisah payroll_plan_items (tidak mengubah data_pegawai).
     */
    public function importFromDataPegawai(PayrollPeriod $targetPeriod, ?int $userId): array
    {
        $bpjsMap = MasterData::category('status_kepegawaian')
            ->pluck('is_bpjs_eligible', 'id');

        // Ambil record terbaru per NIP dari data_pegawai, lewati pegawai Nonaktif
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

            PayrollPlanItem::create([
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
                'gaji_pokok' => $emp->gaji_pokok,
                'tunj_fungsional' => $emp->tunj_fungsional,
                'tunj_struktural' => $emp->tunj_struktural,
                'tunj_kos' => $emp->tunj_kos,
                'tunj_kehadiran' => $emp->tunj_kehadiran,
                'kelebihan_mengajar_sks' => $emp->kelebihan_mengajar_sks ?? 0,
                'honor_kelebihan_mengajar' => $emp->honor_kelebihan_mengajar,
                'honor_bimbingan_penguji' => $emp->honor_bimbingan_penguji,
                'tunj_lain' => $emp->tunj_lain,
                'tunjangan_serdos' => $emp->tunjangan_serdos,
                'total_penghasilan_internal' => $emp->total_penghasilan_internal,
                'total_serdos' => $emp->total_serdos,
                'total_penghasilan' => $emp->total_penghasilan,
                'bpjs_kesehatan_1' => $emp->bpjs_kesehatan_1,
                'bpjs_jht_2' => $emp->bpjs_jht_2,
                'bpjs_jp_1' => $emp->bpjs_jp_1,
                'pph21' => $emp->pph21,
                'koperasi' => $emp->koperasi,
                'pinjaman_kasbon' => $emp->pinjaman_kasbon,
                'potongan_absensi' => $emp->potongan_absensi,
                'potongan_lain' => $emp->potongan_lain,
                'total_potongan' => $emp->total_potongan,
                'take_home_pay' => $emp->take_home_pay,
                'iuran_bpjs_kesehatan_4' => $emp->iuran_bpjs_kesehatan_4,
                'iuran_jht_37' => $emp->iuran_jht_37,
                'iuran_jp_2' => $emp->iuran_jp_2,
                'iuran_jkk_024' => $emp->iuran_jkk_024,
                'iuran_jkm_03' => $emp->iuran_jkm_03,
                'total_iuran_yayasan' => $emp->total_iuran_yayasan,
                'total_biaya_pegawai' => $emp->total_biaya_pegawai,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            $existingNips[] = $emp->nip_nik_yayasan;
            $copied++;
        }

        return ['copied' => $copied, 'skipped' => $skipped];
    }

    /**
     * Salin data perencanaan dari periode perencanaan lain (antar tabel payroll_plan_items).
     */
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
            $clone->created_by = $userId;
            $clone->updated_by = $userId;
            $clone->save();

            $existingNips[] = $item->nip_nik_yayasan;
            $copied++;
        }

        return ['copied' => $copied, 'skipped' => $skipped];
    }

    public function updatePaymentStatus(PayrollPeriod $period, string $status, ?int $userId): PayrollPeriod
    {
        $oldStatus = $period->status_pembayaran;

        $period->update([
            'status_pembayaran' => $status,
            'paid_at' => $status === PayrollPeriod::STATUS_SUDAH ? now() : null,
            'updated_by' => $userId,
        ]);

        AuditLogger::record(
            "Mengubah status pembayaran perencanaan {$period->periode}",
            'perencanaan_penggajian',
            $period->id,
            "Status diubah dari {$oldStatus} menjadi {$status}."
        );

        return $period->fresh();
    }

    public function updatePlanItem(PayrollPlanItem $item, array $input, ?int $userId): PayrollPlanItem
    {
        $params = MasterData::getPayrollParameters();
        $isDosen = $item->jenis_pegawai === 'DOSEN';

        $payload = [
            'gaji_pokok' => (float) ($input['gaji_pokok'] ?? 0),
            'tunj_fungsional' => (float) ($input['tunj_fungsional'] ?? 0),
            'tunj_struktural' => (float) ($input['tunj_struktural'] ?? 0),
            'tunj_kos' => (float) ($input['tunj_kos'] ?? 0),
            'tunj_kehadiran' => (float) ($input['tunj_kehadiran'] ?? 0),
            'honor_kelebihan_mengajar' => $isDosen ? (float) ($input['honor_kelebihan_mengajar'] ?? 0) : 0.0,
            'honor_bimbingan_penguji' => $isDosen ? (float) ($input['honor_bimbingan_penguji'] ?? 0) : 0.0,
            'tunj_lain' => (float) ($input['tunj_lain'] ?? 0),
            'tunjangan_serdos' => $isDosen ? (float) ($input['tunjangan_serdos'] ?? 0) : 0.0,
            'pph21' => (float) ($input['pph21'] ?? 0),
            'koperasi' => (float) ($input['koperasi'] ?? 0),
            'pinjaman_kasbon' => (float) ($input['pinjaman_kasbon'] ?? 0),
            'potongan_absensi' => (float) ($input['potongan_absensi'] ?? 0),
            'potongan_lain' => (float) ($input['potongan_lain'] ?? 0),
        ];

        $calc = $this->calculator->calculate($payload, (bool) $item->is_bpjs_eligible, $params, $item->jenis_pegawai);

        $item->update(array_merge($payload, $calc, [
            'serdos' => ($isDosen && $payload['tunjangan_serdos'] > 0) ? 'Sudah' : $item->serdos,
            'kelebihan_mengajar_sks' => $isDosen ? (int) ($input['kelebihan_mengajar_sks'] ?? $item->kelebihan_mengajar_sks) : 0,
            'updated_by' => $userId,
        ]));

        AuditLogger::record(
            "Mengubah item perencanaan gaji {$item->nama} ({$item->periode})",
            'perencanaan_penggajian',
            $item->id,
            'THP perencanaan terbaru: Rp '.number_format((float) $item->take_home_pay, 0, ',', '.')
        );

        return $item->fresh();
    }

    public function deletePeriod(PayrollPeriod $period): int
    {
        return DB::transaction(function () use ($period) {
            $periodeCode = $period->periode;
            $periodId = $period->id;
            $deletedItems = $period->items()->count();

            // Cascade hanya menghapus payroll_plan_items, TIDAK menyentuh data_pegawai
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
}