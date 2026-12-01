<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\DataPegawai;
use App\Models\MasterData;
use Illuminate\Support\Facades\DB;

class DashboardAnalyticsService
{
    public function build(string $selectedPeriode, array $filters = []): array
    {
        $availablePeriodes = DataPegawai::availablePeriodes();

        $previousPeriodeCode = DataPegawai::query()
            ->where('periode', '<', $selectedPeriode)
            ->orderByDesc('periode')
            ->value('periode');

        $currentAgg = $this->aggregateFinancials($selectedPeriode);
        $previousAgg = $previousPeriodeCode ? $this->aggregateFinancials($previousPeriodeCode) : null;

        $kpis = [
            'total_internal' => $this->kpiItem($currentAgg['total_internal'], $previousAgg['total_internal'] ?? null),
            'total_serdos' => $this->kpiItem($currentAgg['total_serdos'], $previousAgg['total_serdos'] ?? null),
            'total_bruto' => $this->kpiItem($currentAgg['total_bruto'], $previousAgg['total_bruto'] ?? null),
            'total_potongan' => $this->kpiItem($currentAgg['total_potongan'], $previousAgg['total_potongan'] ?? null),
            'total_thp' => $this->kpiItem($currentAgg['total_thp'], $previousAgg['total_thp'] ?? null),
            'total_iuran_yayasan' => $this->kpiItem($currentAgg['total_iuran_yayasan'], $previousAgg['total_iuran_yayasan'] ?? null),
            'total_biaya_pegawai' => $this->kpiItem($currentAgg['total_biaya_pegawai'], $previousAgg['total_biaya_pegawai'] ?? null),
            'total_pegawai' => $currentAgg['total_pegawai'],
            'total_dosen' => $currentAgg['total_dosen'],
            'total_tendik' => $currentAgg['total_tendik'],
        ];

        $byFakultas = DataPegawai::query()
            ->where('periode', $selectedPeriode)
            ->where('jenis_pegawai', 'DOSEN')
            ->select(
                DB::raw("COALESCE(fakultas, 'Belum Diatur') as label"),
                DB::raw('COUNT(*) as jumlah'),
                DB::raw('COALESCE(SUM(total_biaya_pegawai), 0) as total_biaya'),
                DB::raw('COALESCE(SUM(take_home_pay), 0) as total_thp')
            )
            ->groupBy('fakultas')
            ->orderByDesc('total_biaya')
            ->get();

        $byUnit = DataPegawai::query()
            ->where('periode', $selectedPeriode)
            ->where('jenis_pegawai', 'TENDIK')
            ->select(
                DB::raw("COALESCE(unit, 'Belum Diatur') as label"),
                DB::raw('COUNT(*) as jumlah'),
                DB::raw('COALESCE(SUM(total_biaya_pegawai), 0) as total_biaya')
            )
            ->groupBy('unit')
            ->orderByDesc('total_biaya')
            ->get();

        $byJenjang = DataPegawai::query()
            ->where('periode', $selectedPeriode)
            ->select(
                DB::raw("COALESCE(jenjang_pendidikan, 'Lainnya') as label"),
                DB::raw('COUNT(*) as jumlah')
            )
            ->groupBy('jenjang_pendidikan')
            ->orderByDesc('jumlah')
            ->get();

        $byStatusKepegawaian = DataPegawai::query()
            ->where('periode', $selectedPeriode)
            ->select(
                DB::raw("COALESCE(status_kepegawaian, 'Lainnya') as label"),
                DB::raw('COUNT(*) as jumlah')
            )
            ->groupBy('status_kepegawaian')
            ->orderByDesc('jumlah')
            ->get();

        // Ringkasan status Rencana Peninjauan Gaji (SRS Dashboard)
        $reviewSummary = [
            SalaryReviewService::STATUS_DRAFT => 0,
            SalaryReviewService::STATUS_DIAJUKAN => 0,
            SalaryReviewService::STATUS_DISETUJUI => 0,
            SalaryReviewService::STATUS_DITOLAK => 0,
            SalaryReviewService::STATUS_DITERAPKAN => 0,
        ];

        $withReviews = DataPegawai::query()
            ->whereNotNull('rencana_peninjauan_gaji')
            ->get(['id', 'nama', 'jenis_pegawai', 'periode', 'rencana_peninjauan_gaji']);

        foreach ($withReviews as $item) {
            $st = $item->rencana_peninjauan_gaji['status'] ?? null;
            if ($st && array_key_exists($st, $reviewSummary)) {
                $reviewSummary[$st]++;
            }
        }

        // Informasi Kenaikan Gaji Terakhir (SRS Dashboard)
        $recentRaises = collect();
        $raisedRows = DataPegawai::query()
            ->whereNotNull('histori_kenaikan_gaji')
            ->orderByDesc('updated_at')
            ->limit(20)
            ->get(['id', 'nama', 'jenis_pegawai', 'periode', 'histori_kenaikan_gaji']);

        foreach ($raisedRows as $row) {
            foreach ((array) $row->histori_kenaikan_gaji as $entry) {
                $recentRaises->push(array_merge($entry, [
                    'pegawai_id' => $row->id,
                    'nama' => $row->nama,
                    'jenis_pegawai' => $row->jenis_pegawai,
                ]));
            }
        }
        $recentRaises = $recentRaises->sortByDesc('tanggal_penerapan')->take(6)->values();

        // Daftar rincian payroll interaktif + masa kerja
        $search = trim((string) ($filters['search'] ?? ''));
        $fakultasFilter = $filters['fakultas_id'] ?? null;
        $prodiFilter = $filters['prodi_id'] ?? null;
        $unitFilter = $filters['unit_id'] ?? null;

        $dosenRows = DataPegawai::query()
            ->where('periode', $selectedPeriode)
            ->where('jenis_pegawai', 'DOSEN')
            ->when($fakultasFilter, fn ($q) => $q->where('fakultas_master_id', $fakultasFilter))
            ->when($prodiFilter, fn ($q) => $q->where('program_studi_master_id', $prodiFilter))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('nip_nik_yayasan', 'like', "%{$search}%")
                        ->orWhere('nidn_nidk_nuptk', 'like', "%{$search}%");
                });
            })
            ->orderBy('nama')
            ->get();

        $tendikRows = DataPegawai::query()
            ->where('periode', $selectedPeriode)
            ->where('jenis_pegawai', 'TENDIK')
            ->when($unitFilter, fn ($q) => $q->where('unit_master_id', $unitFilter))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('nip_nik_yayasan', 'like', "%{$search}%");
                });
            })
            ->orderBy('nama')
            ->get();

        $recentLogs = AuditLog::query()
            ->with('user:id,name')
            ->latest()
            ->limit(10)
            ->get();

        return [
            'availablePeriodes' => $availablePeriodes,
            'selectedPeriode' => $selectedPeriode,
            'previousPeriodeCode' => $previousPeriodeCode,
            'kpis' => $kpis,
            'byFakultas' => $byFakultas,
            'byUnit' => $byUnit,
            'byJenjang' => $byJenjang,
            'byStatusKepegawaian' => $byStatusKepegawaian,
            'reviewSummary' => $reviewSummary,
            'recentRaises' => $recentRaises,
            'dosenRows' => $dosenRows,
            'tendikRows' => $tendikRows,
            'recentLogs' => $recentLogs,
            'fakultasOptions' => MasterData::category('fakultas')->active()->orderBy('name')->get(),
            'prodiOptions' => MasterData::category('program_studi')->active()->orderBy('name')->get(),
            'unitOptions' => MasterData::category('unit')->active()->orderBy('name')->get(),
        ];
    }

    private function aggregateFinancials(string $periode): array
    {
        $row = DataPegawai::query()
            ->where('periode', $periode)
            ->selectRaw('COUNT(*) as total_pegawai')
            ->selectRaw("SUM(CASE WHEN jenis_pegawai = 'DOSEN' THEN 1 ELSE 0 END) as total_dosen")
            ->selectRaw("SUM(CASE WHEN jenis_pegawai = 'TENDIK' THEN 1 ELSE 0 END) as total_tendik")
            ->selectRaw('COALESCE(SUM(total_penghasilan_internal), 0) as total_internal')
            ->selectRaw('COALESCE(SUM(total_serdos), 0) as total_serdos')
            ->selectRaw('COALESCE(SUM(total_penghasilan), 0) as total_bruto')
            ->selectRaw('COALESCE(SUM(total_potongan), 0) as total_potongan')
            ->selectRaw('COALESCE(SUM(take_home_pay), 0) as total_thp')
            ->selectRaw('COALESCE(SUM(total_iuran_yayasan), 0) as total_iuran_yayasan')
            ->selectRaw('COALESCE(SUM(total_biaya_pegawai), 0) as total_biaya_pegawai')
            ->first();

        return [
            'total_pegawai' => (int) ($row->total_pegawai ?? 0),
            'total_dosen' => (int) ($row->total_dosen ?? 0),
            'total_tendik' => (int) ($row->total_tendik ?? 0),
            'total_internal' => (float) ($row->total_internal ?? 0),
            'total_serdos' => (float) ($row->total_serdos ?? 0),
            'total_bruto' => (float) ($row->total_bruto ?? 0),
            'total_potongan' => (float) ($row->total_potongan ?? 0),
            'total_thp' => (float) ($row->total_thp ?? 0),
            'total_iuran_yayasan' => (float) ($row->total_iuran_yayasan ?? 0),
            'total_biaya_pegawai' => (float) ($row->total_biaya_pegawai ?? 0),
        ];
    }

    private function kpiItem(float $current, ?float $previous): array
    {
        $delta = null;
        if ($previous !== null && $previous > 0) {
            $delta = round((($current - $previous) / $previous) * 100, 1);
        }

        return [
            'value' => $current,
            'previous' => $previous,
            'delta' => $delta,
        ];
    }
}