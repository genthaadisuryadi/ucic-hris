<?php

namespace App\Http\Controllers;

use App\Exports\PayrollRekapExport;
use App\Models\DataPegawai;
use App\Models\MasterData;
use App\Models\PayrollPeriod;
use App\Services\AuditLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $defaultPeriode = (string) MasterData::getParameterValue('periode_aktif', now()->format('Y-m'));
        $periode = (string) $request->query('periode', $defaultPeriode);
        $jenis = (string) $request->query('jenis_pegawai', 'DOSEN');
        $search = trim((string) $request->query('search', ''));

        if (! in_array($jenis, ['DOSEN', 'TENDIK'], true)) {
            $jenis = 'DOSEN';
        }

        $rows = DataPegawai::query()
            ->where('periode', $periode)
            ->where('jenis_pegawai', $jenis)
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('nip_nik_yayasan', 'like', "%{$search}%")
                        ->orWhere('nidn_nidk_nuptk', 'like', "%{$search}%");
                });
            })
            ->orderBy('nama')
            ->get();

        $totals = [
            'gaji_pokok' => $rows->sum('gaji_pokok'),
            'total_internal' => $rows->sum('total_penghasilan_internal'),
            'total_serdos' => $rows->sum('total_serdos'),
            'total_penghasilan' => $rows->sum('total_penghasilan'),
            'total_potongan' => $rows->sum('total_potongan'),
            'take_home_pay' => $rows->sum('take_home_pay'),
            'total_iuran_yayasan' => $rows->sum('total_iuran_yayasan'),
            'total_biaya_pegawai' => $rows->sum('total_biaya_pegawai'),
        ];

        $availablePeriodes = DataPegawai::availablePeriodes();

        return view('laporan.index', compact('rows', 'totals', 'periode', 'jenis', 'search', 'availablePeriodes'));
    }

    public function printPdf(Request $request): Response
    {
        $defaultPeriode = (string) MasterData::getParameterValue('periode_aktif', now()->format('Y-m'));
        $periode = (string) $request->query('periode', $defaultPeriode);
        $jenis = (string) $request->query('jenis_pegawai', 'DOSEN');
        if (! in_array($jenis, ['DOSEN', 'TENDIK'], true)) {
            $jenis = 'DOSEN';
        }

        $rows = DataPegawai::query()
            ->where('periode', $periode)
            ->where('jenis_pegawai', $jenis)
            ->orderBy('nama')
            ->get();

        AuditLogger::record(
            "Mencetak laporan PDF Gaji & Tunjangan {$jenis} ({$periode})",
            'laporan',
            null,
            'Jumlah baris: '.$rows->count()
        );

        $pdf = Pdf::loadView('laporan.pdf', [
            'rows' => $rows,
            'periode' => $periode,
            'jenis' => $jenis,
            'printedAt' => now()->translatedFormat('d F Y H:i').' WIB',
        ])->setPaper('a4', 'landscape');

        return $pdf->stream("laporan-gaji-{$jenis}-{$periode}.pdf");
    }

    /**
     * Export Payroll PDF ringkas: Nama Pegawai, Nomor Rekening, dan Total (Take-Home Pay).
     */
    public function exportPayrollPdf(Request $request): Response
    {
        $defaultPeriode = (string) MasterData::getParameterValue('periode_aktif', now()->format('Y-m'));
        $jenis = strtoupper(trim((string) $request->query('jenis_pegawai', '')));
        $search = trim((string) $request->query('search', ''));
        $payrollPeriodId = $request->query('payroll_period_id');

        $periodRecord = $payrollPeriodId
            ? PayrollPeriod::findOrFail((int) $payrollPeriodId)
            : PayrollPeriod::where('periode', (string) $request->query('periode', $defaultPeriode))->first();

        $periode = $periodRecord?->periode ?? (string) $request->query('periode', $defaultPeriode);

        try {
            $periodeLabel = Carbon::createFromFormat('Y-m', $periode)->translatedFormat('F Y');
        } catch (\Throwable) {
            $periodeLabel = $periode;
        }

        $usePlanTable = $periodRecord !== null && $periodRecord->items()->exists();

        if ($usePlanTable) {
            $planItems = $periodRecord->items()
                ->with('pegawai:id,nip_nik_yayasan,nama_bank,no_rekening,atas_nama_rekening')
                ->when(in_array($jenis, ['DOSEN', 'TENDIK'], true), fn ($q) => $q->where('jenis_pegawai', $jenis))
                ->when($search !== '', function ($q) use ($search) {
                    $q->where(function ($sub) use ($search) {
                        $sub->where('nama', 'like', "%{$search}%")
                            ->orWhere('nip_nik_yayasan', 'like', "%{$search}%");
                    });
                })
                ->orderBy('nama')
                ->get();

            // Fallback lookup nomor rekening berdasarkan NIP jika data_pegawai_id kosong
            $missingNips = $planItems
                ->filter(fn ($item) => empty($item->pegawai?->no_rekening))
                ->pluck('nip_nik_yayasan')
                ->unique()
                ->values();

            $rekeningByNip = $missingNips->isNotEmpty()
                ? DataPegawai::query()
                    ->whereIn('nip_nik_yayasan', $missingNips)
                    ->orderByDesc('periode')
                    ->orderByDesc('id')
                    ->get(['nip_nik_yayasan', 'nama_bank', 'no_rekening'])
                    ->unique('nip_nik_yayasan')
                    ->keyBy('nip_nik_yayasan')
                : collect();

            $rows = $planItems->map(function ($item) use ($rekeningByNip) {
                $bankRef = $item->pegawai ?? $rekeningByNip->get($item->nip_nik_yayasan);

                return (object) [
                    'nama' => $item->nama,
                    'nama_bank' => $bankRef?->nama_bank,
                    'no_rekening' => $bankRef?->no_rekening,
                    'take_home_pay' => (float) $item->take_home_pay,
                ];
            });
            $sourceLabel = 'Perencanaan Penggajian';
        } else {
            $rows = DataPegawai::query()
                ->where('periode', $periode)
                ->when(in_array($jenis, ['DOSEN', 'TENDIK'], true), fn ($q) => $q->where('jenis_pegawai', $jenis))
                ->when($search !== '', function ($q) use ($search) {
                    $q->where(function ($sub) use ($search) {
                        $sub->where('nama', 'like', "%{$search}%")
                            ->orWhere('nip_nik_yayasan', 'like', "%{$search}%")
                            ->orWhere('nidn_nidk_nuptk', 'like', "%{$search}%");
                    });
                })
                ->orderBy('nama')
                ->get(['nama', 'nama_bank', 'no_rekening', 'take_home_pay'])
                ->map(fn (DataPegawai $row) => (object) [
                    'nama' => $row->nama,
                    'nama_bank' => $row->nama_bank,
                    'no_rekening' => $row->no_rekening,
                    'take_home_pay' => (float) $row->take_home_pay,
                ]);
            $sourceLabel = 'Data Pegawai';
        }

        $grandTotal = (float) $rows->sum('take_home_pay');
        $jenisLabel = in_array($jenis, ['DOSEN', 'TENDIK'], true) ? $jenis : 'Semua Pegawai';

        AuditLogger::record(
            "Export Payroll PDF ({$periode} — {$jenisLabel})",
            'laporan',
            $periodRecord?->id,
            "Sumber: {$sourceLabel} | Pegawai: {$rows->count()} | Grand Total THP: Rp ".number_format($grandTotal, 0, ',', '.')
        );

        $pdf = Pdf::loadView('laporan.payroll-pdf', [
            'rows' => $rows,
            'periode' => $periode,
            'periodeLabel' => $periodeLabel,
            'jenisLabel' => $jenisLabel,
            'sourceLabel' => $sourceLabel,
            'grandTotal' => $grandTotal,
            'printedAt' => now()->translatedFormat('d F Y H:i').' WIB',
        ])->setPaper('a4', 'portrait');

        $suffix = in_array($jenis, ['DOSEN', 'TENDIK'], true) ? '-'.strtolower($jenis) : '';

        return $pdf->stream("payroll-transfer-ucic-{$periode}{$suffix}.pdf");
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $periode = $request->query('periode') ?: null;
        $jenis = $request->query('jenis_pegawai') ?: null;
        $search = $request->query('search') ?: null;
        $label = $periode ?: 'semua-periode';

        AuditLogger::record(
            "Mengekspor laporan Excel Gaji & Tunjangan ({$label})",
            'laporan',
            null,
            'Jenis: '.($jenis ?: 'Semua')
        );

        return Excel::download(
            new PayrollRekapExport($periode, $jenis, $search),
            "laporan-gaji-ucic-{$label}.xlsx"
        );
    }
}