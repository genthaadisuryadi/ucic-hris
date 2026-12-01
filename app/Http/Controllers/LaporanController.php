<?php

namespace App\Http\Controllers;

use App\Exports\PayrollRekapExport;
use App\Models\DataPegawai;
use App\Models\MasterData;
use App\Services\AuditLogger;
use Barryvdh\DomPDF\Facade\Pdf;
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