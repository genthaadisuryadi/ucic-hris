<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\DataPegawai;
use App\Models\MasterData;
use App\Models\PayrollPeriod;
use App\Models\PayrollPlanItem;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardAnalyticsService
{
    public const JAD_NEXT_LEVEL = [
        'Tenaga Pengajar' => 'Asisten Ahli',
        'Asisten Ahli' => 'Lektor',
        'Lektor' => 'Lektor Kepala',
        'Lektor Kepala' => 'Guru Besar',
        'Guru Besar' => null,
    ];

    public function build(string $selectedPeriode, array $filters = []): array
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $selectedPeriode)) {
            $selectedPeriode = now()->format('Y-m');
        }

        $scope = in_array($filters['scope'] ?? 'all', ['all', 'DOSEN', 'TENDIK'], true)
            ? (string) ($filters['scope'] ?? 'all')
            : 'all';
        $fakultasId = $scope === 'DOSEN' ? ($filters['fakultas_id'] ?: null) : null;
        $prodiId = $scope === 'DOSEN' ? ($filters['prodi_id'] ?: null) : null;
        $unitId = $scope === 'TENDIK' ? ($filters['unit_id'] ?: null) : null;
        $search = trim((string) ($filters['search'] ?? ''));

        $planningPeriodes = PayrollPeriod::query()->pluck('periode');
        $availablePeriodes = collect(DataPegawai::availablePeriodes())
            ->merge($planningPeriodes)
            ->push($selectedPeriode)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $selectedPeriodRecord = PayrollPeriod::where('periode', $selectedPeriode)->first();
        $usePlanTable = $selectedPeriodRecord !== null && $selectedPeriodRecord->items()->exists();

        try {
            $selectedPeriodeLabel = Carbon::createFromFormat('Y-m', $selectedPeriode)->translatedFormat('F Y');
        } catch (\Throwable) {
            $selectedPeriodeLabel = $selectedPeriode;
        }

        $previousPeriodeCode = collect([
            PayrollPlanItem::query()->where('periode', '<', $selectedPeriode)->orderByDesc('periode')->value('periode'),
            DataPegawai::query()->where('periode', '<', $selectedPeriode)->orderByDesc('periode')->value('periode'),
        ])->filter()->sortDesc()->first();

        $scopeClosure = function (Builder $q) use ($scope, $fakultasId, $prodiId, $unitId) {
            if ($scope === 'DOSEN') {
                $q->where('jenis_pegawai', 'DOSEN')
                    ->when($fakultasId, fn ($sub) => $sub->where('fakultas_master_id', $fakultasId))
                    ->when($prodiId, fn ($sub) => $sub->where('program_studi_master_id', $prodiId));
            } elseif ($scope === 'TENDIK') {
                $q->where('jenis_pegawai', 'TENDIK')
                    ->when($unitId, fn ($sub) => $sub->where('unit_master_id', $unitId));
            }
        };

        $currentAgg = $this->aggregateFinancials($selectedPeriode, $scopeClosure, $usePlanTable);
        $previousAgg = null;
        if ($previousPeriodeCode) {
            $prevUsesPlan = PayrollPlanItem::where('periode', $previousPeriodeCode)->exists();
            $previousAgg = $this->aggregateFinancials($previousPeriodeCode, $scopeClosure, $prevUsesPlan);
        }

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

        $baseQuery = fn () => $usePlanTable
            ? PayrollPlanItem::query()->where('payroll_period_id', $selectedPeriodRecord->id)
            : DataPegawai::query()->where('periode', $selectedPeriode);

        $byFakultas = $scope === 'TENDIK'
            ? collect()
            : $baseQuery()
                ->where('jenis_pegawai', 'DOSEN')
                ->tap($scopeClosure)
                ->select(
                    DB::raw($fakultasId ? "COALESCE(program_studi, 'Belum Diatur') as label" : "COALESCE(fakultas, 'Belum Diatur') as label"),
                    DB::raw('COUNT(*) as jumlah'),
                    DB::raw('COALESCE(SUM(total_biaya_pegawai), 0) as total_biaya'),
                    DB::raw('COALESCE(SUM(take_home_pay), 0) as total_thp')
                )
                ->groupBy($fakultasId ? 'program_studi' : 'fakultas')
                ->orderByDesc('total_biaya')
                ->get();

        $byUnit = $scope === 'DOSEN'
            ? collect()
            : $baseQuery()
                ->where('jenis_pegawai', 'TENDIK')
                ->tap($scopeClosure)
                ->select(
                    DB::raw("COALESCE(unit, 'Belum Diatur') as label"),
                    DB::raw('COUNT(*) as jumlah'),
                    DB::raw('COALESCE(SUM(total_biaya_pegawai), 0) as total_biaya')
                )
                ->groupBy('unit')
                ->orderByDesc('total_biaya')
                ->get();

        $byJenjang = $baseQuery()
            ->tap($scopeClosure)
            ->select(
                DB::raw("COALESCE(jenjang_pendidikan, 'Lainnya') as label"),
                DB::raw('COUNT(*) as jumlah')
            )
            ->groupBy('jenjang_pendidikan')
            ->orderByDesc('jumlah')
            ->get();

        $byStatusKepegawaian = $baseQuery()
            ->tap($scopeClosure)
            ->select(
                DB::raw("COALESCE(status_kepegawaian, 'Lainnya') as label"),
                DB::raw('COUNT(*) as jumlah')
            )
            ->groupBy('status_kepegawaian')
            ->orderByDesc('jumlah')
            ->get();

        $jadStandards = MasterData::query()
            ->where('category', 'jabatan_fungsional')
            ->get(['name', 'code', 'durasi_bulan', 'peringatan_hari', 'description'])
            ->keyBy('name');

        $referenceDate = Carbon::createFromFormat('Y-m', $selectedPeriode)->endOfMonth()->startOfDay();
        $today = now()->startOfDay();

        $reviewSummary = [
            SalaryReviewService::STATUS_DRAFT => 0,
            SalaryReviewService::STATUS_DIAJUKAN => 0,
            SalaryReviewService::STATUS_DISETUJUI => 0,
            SalaryReviewService::STATUS_DITOLAK => 0,
            SalaryReviewService::STATUS_DITERAPKAN => 0,
        ];

        $withReviews = DataPegawai::query()
            ->whereNotNull('rencana_peninjauan_gaji')
            ->tap($scopeClosure)
            ->get(['rencana_peninjauan_gaji']);

        foreach ($withReviews as $item) {
            $st = $item->rencana_peninjauan_gaji['status'] ?? null;
            if ($st && array_key_exists($st, $reviewSummary)) {
                $reviewSummary[$st]++;
            }
        }

        $recentRaises = collect();
        $raisedRows = DataPegawai::query()
            ->whereNotNull('histori_kenaikan_gaji')
            ->tap($scopeClosure)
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

        if ($usePlanTable) {
            $dosenRows = $scope === 'TENDIK'
                ? collect()
                : PayrollPlanItem::query()
                    ->with('pegawai')
                    ->where('payroll_period_id', $selectedPeriodRecord->id)
                    ->where('jenis_pegawai', 'DOSEN')
                    ->tap($scopeClosure)
                    ->when($search !== '', function ($q) use ($search) {
                        $q->where(function ($sub) use ($search) {
                            $sub->where('nama', 'like', "%{$search}%")
                                ->orWhere('nip_nik_yayasan', 'like', "%{$search}%")
                                ->orWhere('nidn_nidk_nuptk', 'like', "%{$search}%");
                        });
                    })
                    ->orderBy('nama')
                    ->get()
                    ->map(fn (PayrollPlanItem $item) => $this->enrichEmployeeRow($this->hydrateFromPlanItem($item), $jadStandards, $referenceDate, $today));

            $tendikRows = $scope === 'DOSEN'
                ? collect()
                : PayrollPlanItem::query()
                    ->with('pegawai')
                    ->where('payroll_period_id', $selectedPeriodRecord->id)
                    ->where('jenis_pegawai', 'TENDIK')
                    ->tap($scopeClosure)
                    ->when($search !== '', function ($q) use ($search) {
                        $q->where(function ($sub) use ($search) {
                            $sub->where('nama', 'like', "%{$search}%")
                                ->orWhere('nip_nik_yayasan', 'like', "%{$search}%");
                        });
                    })
                    ->orderBy('nama')
                    ->get()
                    ->map(fn (PayrollPlanItem $item) => $this->enrichEmployeeRow($this->hydrateFromPlanItem($item), $jadStandards, $referenceDate, $today));
        } else {
            $dosenRows = $scope === 'TENDIK'
                ? collect()
                : DataPegawai::query()
                    ->where('periode', $selectedPeriode)
                    ->where('jenis_pegawai', 'DOSEN')
                    ->tap($scopeClosure)
                    ->when($search !== '', function ($q) use ($search) {
                        $q->where(function ($sub) use ($search) {
                            $sub->where('nama', 'like', "%{$search}%")
                                ->orWhere('nip_nik_yayasan', 'like', "%{$search}%")
                                ->orWhere('nidn_nidk_nuptk', 'like', "%{$search}%");
                        });
                    })
                    ->orderBy('nama')
                    ->get()
                    ->map(fn (DataPegawai $row) => $this->enrichEmployeeRow($row, $jadStandards, $referenceDate, $today));

            $tendikRows = $scope === 'DOSEN'
                ? collect()
                : DataPegawai::query()
                    ->where('periode', $selectedPeriode)
                    ->where('jenis_pegawai', 'TENDIK')
                    ->tap($scopeClosure)
                    ->when($search !== '', function ($q) use ($search) {
                        $q->where(function ($sub) use ($search) {
                            $sub->where('nama', 'like', "%{$search}%")
                                ->orWhere('nip_nik_yayasan', 'like', "%{$search}%");
                        });
                    })
                    ->orderBy('nama')
                    ->get()
                    ->map(fn (DataPegawai $row) => $this->enrichEmployeeRow($row, $jadStandards, $referenceDate, $today));
        }

        $jadAlerts = $dosenRows
            ->filter(fn (DataPegawai $row) => (bool) $row->jad_is_alert)
            ->sortBy('jad_sisa_hari')
            ->values();

        $allPeriodEmployees = $dosenRows->merge($tendikRows);
        $skExpiringRows = $allPeriodEmployees
            ->filter(fn (DataPegawai $row) => ! empty($row->jabatan_struktural) && $row->sk_sisa_hari !== null && $row->sk_sisa_hari <= 90)
            ->sortBy('sk_sisa_hari')
            ->values();

        $recentLogs = AuditLog::query()
            ->with('user:id,name')
            ->latest()
            ->limit(10)
            ->get();

        return [
            'availablePeriodes' => $availablePeriodes,
            'selectedPeriode' => $selectedPeriode,
            'selectedPeriodeLabel' => $selectedPeriodeLabel,
            'selectedPeriodRecord' => $selectedPeriodRecord,
            'previousPeriodeCode' => $previousPeriodeCode,
            'scope' => $scope,
            'selectedFakultasId' => $fakultasId,
            'selectedProdiId' => $prodiId,
            'selectedUnitId' => $unitId,
            'kpis' => $kpis,
            'byFakultas' => $byFakultas,
            'byUnit' => $byUnit,
            'byJenjang' => $byJenjang,
            'byStatusKepegawaian' => $byStatusKepegawaian,
            'reviewSummary' => $reviewSummary,
            'recentRaises' => $recentRaises,
            'dosenRows' => $dosenRows,
            'tendikRows' => $tendikRows,
            'jadAlerts' => $jadAlerts,
            'skExpiringRows' => $skExpiringRows,
            'recentLogs' => $recentLogs,
            'fakultasOptions' => MasterData::category('fakultas')->active()->ordered()->get(['id', 'name', 'code']),
            'prodiOptions' => MasterData::category('program_studi')->active()->ordered()->get(['id', 'parent_id', 'name', 'code']),
            'unitOptions' => MasterData::category('unit')->active()->ordered()->get(['id', 'name', 'code']),
            'strukturalOptions' => MasterData::category('jabatan_struktural')->active()->ordered()->get(['id', 'name']),
            'jenisSkOptions' => MasterData::category('jenis_sk')->active()->ordered()->get(['id', 'name']),
        ];
    }

    public function enrichEmployeeRow(
        DataPegawai $row,
        Collection $jadStandards,
        Carbon $referenceDate,
        Carbon $today
    ): DataPegawai {
        $jadName = $row->jabatan_fungsional;
        $jadMaster = $jadName ? $jadStandards->get($jadName) : null;
        $durasiBulan = $jadMaster?->durasi_bulan ? (int) $jadMaster->durasi_bulan : null;
        $peringatanHari = $jadMaster?->peringatan_hari ? (int) $jadMaster->peringatan_hari : 30;
        $nextLevel = $jadName ? (self::JAD_NEXT_LEVEL[$jadName] ?? null) : null;

        $masaJadBulan = null;
        $masaJadLabel = $row->masa_jad ?: '-';
        $jadSisaHari = null;
        $jadTargetDate = null;
        $jadStatus = null;
        $jadStatusTone = 'slate';
        $jadIsAlert = false;

        if ($row->jenis_pegawai === 'DOSEN' && $row->tgl_masuk_jad) {
            $startJad = $row->tgl_masuk_jad->copy()->startOfDay();
            if ($startJad->lte($referenceDate)) {
                $diff = $startJad->diff($referenceDate);
                $masaJadBulan = ($diff->y * 12) + $diff->m;
                $masaJadLabel = "{$diff->y} thn {$diff->m} bln ({$masaJadBulan} bln)";
            } else {
                $masaJadBulan = 0;
                $masaJadLabel = 'Belum mulai';
            }

            if ($durasiBulan && $durasiBulan > 0) {
                $targetDateObj = $startJad->copy()->addMonths($durasiBulan)->startOfDay();
                $jadTargetDate = $targetDateObj->format('d M Y');
                $jadSisaHari = (int) $today->diffInDays($targetDateObj, false);

                if ($jadSisaHari <= 0) {
                    $jadIsAlert = true;
                    $jadStatus = $nextLevel ? "Seharusnya Naik ke {$nextLevel}" : 'Seharusnya Naik Jenjang';
                    $jadStatusTone = 'emerald';
                } elseif ($jadSisaHari <= $peringatanHari) {
                    $jadIsAlert = true;
                    $jadStatus = "H-{$jadSisaHari} hari menuju ".($nextLevel ?: 'target');
                    $jadStatusTone = 'amber';
                } else {
                    $jadStatus = "Berjalan ({$jadSisaHari} hari lagi)";
                    $jadStatusTone = 'blue';
                }
            } else {
                $jadStatus = 'Jabatan Puncak';
                $jadStatusTone = 'slate';
            }
        }

        $row->setAttribute('jad_durasi_bulan', $durasiBulan);
        $row->setAttribute('jad_peringatan_hari', $peringatanHari);
        $row->setAttribute('jad_masa_bulan', $masaJadBulan);
        $row->setAttribute('jad_masa_label', $masaJadLabel);
        $row->setAttribute('jad_sisa_hari', $jadSisaHari);
        $row->setAttribute('jad_target_date', $jadTargetDate);
        $row->setAttribute('jad_next_level', $nextLevel);
        $row->setAttribute('jad_status', $jadStatus);
        $row->setAttribute('jad_status_tone', $jadStatusTone);
        $row->setAttribute('jad_is_alert', $jadIsAlert);
        $row->setAttribute('tgl_masuk_jad_formatted', $row->tgl_masuk_jad?->format('d M Y'));

        // Enrich Multi-SK per Jabatan Struktural
        $activeSkList = $row->active_sk_list;
        $enrichedSkItems = [];
        $mostUrgent = null;

        foreach ($activeSkList as $idx => $entry) {
            $mulaiObj = ! empty($entry['sk_mulai_tanggal']) ? Carbon::parse($entry['sk_mulai_tanggal'])->startOfDay() : null;
            $selesaiObj = ! empty($entry['sk_selesai_tanggal']) ? Carbon::parse($entry['sk_selesai_tanggal'])->startOfDay() : null;

            $itemSisaHari = null;
            $itemStatus = null;
            $itemTone = 'slate';

            if ($selesaiObj) {
                $itemSisaHari = (int) $today->diffInDays($selesaiObj, false);
                if ($itemSisaHari < 0) {
                    $itemStatus = 'Sudah Habis ('.abs($itemSisaHari).' hari lalu)';
                    $itemTone = 'rose';
                } elseif ($itemSisaHari <= 30) {
                    $itemStatus = "Kritis (H-{$itemSisaHari} hari)";
                    $itemTone = 'rose';
                } elseif ($itemSisaHari <= 90) {
                    $itemStatus = "Akan Habis (H-{$itemSisaHari} hari)";
                    $itemTone = 'amber';
                } else {
                    $itemStatus = 'Aktif';
                    $itemTone = 'emerald';
                }
            }

            $enriched = [
                'index' => $idx,
                'jabatan' => $entry['jabatan'] ?? '-',
                'jenis_sk' => $entry['jenis_sk'] ?? 'SK Jabatan Struktural',
                'nomor_sk' => $entry['nomor_sk'] ?? null,
                'sk_mulai_tanggal' => $mulaiObj?->format('Y-m-d'),
                'sk_selesai_tanggal' => $selesaiObj?->format('Y-m-d'),
                'sk_mulai_formatted' => $mulaiObj?->format('d M Y'),
                'sk_selesai_formatted' => $selesaiObj?->format('d M Y'),
                'sk_file_path' => $entry['sk_file_path'] ?? null,
                'sk_file_name' => $entry['sk_file_name'] ?? null,
                'sk_file_url' => ($row->id && ! empty($entry['sk_file_path']))
                    ? route('pegawai.sk-file', ['pegawai' => $row->id, 'index' => $idx])
                    : null,
                'sk_sisa_hari' => $itemSisaHari,
                'sk_status' => $itemStatus,
                'sk_status_tone' => $itemTone,
            ];

            $enrichedSkItems[] = $enriched;

            if ($itemSisaHari !== null && ($mostUrgent === null || $itemSisaHari < $mostUrgent['sk_sisa_hari'])) {
                $mostUrgent = $enriched;
            }
        }

        $row->setAttribute('sk_items_enriched', $enrichedSkItems);
        $row->setAttribute('sk_sisa_hari', $mostUrgent['sk_sisa_hari'] ?? null);
        $row->setAttribute('sk_status', $mostUrgent['sk_status'] ?? null);
        $row->setAttribute('sk_status_tone', $mostUrgent['sk_status_tone'] ?? 'slate');
        $row->setAttribute('sk_mulai_formatted', $mostUrgent['sk_mulai_formatted'] ?? $row->sk_mulai_tanggal?->format('d M Y'));
        $row->setAttribute('sk_selesai_formatted', $mostUrgent['sk_selesai_formatted'] ?? $row->sk_selesai_tanggal?->format('d M Y'));
        $row->setAttribute('sk_file_url', $mostUrgent['sk_file_url'] ?? (($row->id && $row->sk_file_path) ? route('pegawai.sk-file', $row) : null));

        return $row;
    }

    private function hydrateFromPlanItem(PayrollPlanItem $item): DataPegawai
    {
        $source = $item->pegawai;
        $row = $source ? clone $source : new DataPegawai();

        if ($item->data_pegawai_id) {
            $row->id = $item->data_pegawai_id;
            $row->exists = true;
        }

        $row->fill([
            'periode' => $item->periode,
            'jenis_pegawai' => $item->jenis_pegawai,
            'nama' => $item->nama,
            'nip_nik_yayasan' => $item->nip_nik_yayasan,
            'nidn_nidk_nuptk' => $item->nidn_nidk_nuptk,
            'fakultas_master_id' => $item->fakultas_master_id,
            'fakultas' => $item->fakultas,
            'program_studi_master_id' => $item->program_studi_master_id,
            'program_studi' => $item->program_studi,
            'unit_master_id' => $item->unit_master_id,
            'unit' => $item->unit,
            'status_kepegawaian' => $item->status_kepegawaian,
            'status_keaktifan' => $item->status_keaktifan,
            'jenjang_pendidikan' => $item->jenjang_pendidikan,
            'serdos' => $item->serdos,
            'gaji_pokok' => $item->gaji_pokok,
            'tunj_fungsional' => $item->tunj_fungsional,
            'tunj_struktural' => $item->tunj_struktural,
            'tunj_kos' => $item->tunj_kos,
            'tunj_kehadiran' => $item->tunj_kehadiran,
            'kelebihan_mengajar_sks' => $item->kelebihan_mengajar_sks,
            'honor_kelebihan_mengajar' => $item->honor_kelebihan_mengajar,
            'honor_bimbingan_penguji' => $item->honor_bimbingan_penguji,
            'tunj_lain' => $item->tunj_lain,
            'tunjangan_serdos' => $item->tunjangan_serdos,
            'total_penghasilan_internal' => $item->total_penghasilan_internal,
            'total_serdos' => $item->total_serdos,
            'total_penghasilan' => $item->total_penghasilan,
            'bpjs_kesehatan_1' => $item->bpjs_kesehatan_1,
            'bpjs_jht_2' => $item->bpjs_jht_2,
            'bpjs_jp_1' => $item->bpjs_jp_1,
            'pph21' => $item->pph21,
            'koperasi' => $item->koperasi,
            'pinjaman_kasbon' => $item->pinjaman_kasbon,
            'potongan_absensi' => $item->potongan_absensi,
            'potongan_lain' => $item->potongan_lain,
            'total_potongan' => $item->total_potongan,
            'take_home_pay' => $item->take_home_pay,
            'iuran_bpjs_kesehatan_4' => $item->iuran_bpjs_kesehatan_4,
            'iuran_jht_37' => $item->iuran_jht_37,
            'iuran_jp_2' => $item->iuran_jp_2,
            'iuran_jkk_024' => $item->iuran_jkk_024,
            'iuran_jkm_03' => $item->iuran_jkm_03,
            'total_iuran_yayasan' => $item->total_iuran_yayasan,
            'total_biaya_pegawai' => $item->total_biaya_pegawai,
        ]);

        return $row;
    }

    private function aggregateFinancials(string $periode, callable $scopeClosure, bool $usePlanTable = false): array
    {
        $query = $usePlanTable
            ? PayrollPlanItem::query()->where('periode', $periode)
            : DataPegawai::query()->where('periode', $periode);

        $row = $query
            ->tap($scopeClosure)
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