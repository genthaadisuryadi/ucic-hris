<?php

namespace App\Http\Controllers;

use App\Exports\PayrollRekapExport;
use App\Models\DataPegawai;
use App\Models\MasterData;
use App\Models\PayrollPeriod;
use App\Models\PayrollPlanItem;
use App\Services\AuditLogger;
use App\Services\DashboardAnalyticsService;
use App\Services\PegawaiWorkflow;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class PegawaiController extends Controller
{
    public function __construct(
        private readonly PegawaiWorkflow $workflow,
        private readonly DashboardAnalyticsService $analytics
    ) {}

    public function index(Request $request): View
    {
        $defaultPeriode = (string) MasterData::getParameterValue('periode_aktif', now()->format('Y-m'));
        $periode = $request->has('periode') ? (string) $request->query('periode') : $defaultPeriode;
        $jenis = (string) $request->query('jenis_pegawai', '');
        $search = trim((string) $request->query('search', ''));

        $pegawais = DataPegawai::query()
            ->when($periode !== '', fn ($q) => $q->where('periode', $periode))
            ->when(in_array($jenis, ['DOSEN', 'TENDIK'], true), fn ($q) => $q->where('jenis_pegawai', $jenis))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('nip_nik_yayasan', 'like', "%{$search}%")
                        ->orWhere('nidn_nidk_nuptk', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('periode')
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        $availablePeriodes = DataPegawai::availablePeriodes();

        return view('pegawai.index', compact('pegawais', 'availablePeriodes', 'periode', 'jenis', 'search'));
    }

    public function create(): View
    {
        return view('pegawai.form', array_merge(
            ['pegawai' => new DataPegawai()],
            $this->formReferenceData()
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $pegawai = $this->workflow->validateAndSave($request);

        return redirect()
            ->route('pegawai.show', $pegawai)
            ->with('status', "Data payroll {$pegawai->nama} ({$pegawai->periode}) berhasil disimpan.");
    }

    public function show(DataPegawai $pegawai): View
    {
        $pegawai->load([
            'statusKepegawaianMaster',
            'statusKeaktifanMaster',
            'creator:id,name',
            'updater:id,name',
        ]);

        $jadStandards = MasterData::category('jabatan_fungsional')
            ->get(['name', 'code', 'durasi_bulan', 'peringatan_hari', 'description'])
            ->keyBy('name');

        $referenceDate = Carbon::createFromFormat('Y-m', $pegawai->periode)->endOfMonth()->startOfDay();
        $this->analytics->enrichEmployeeRow($pegawai, $jadStandards, $referenceDate, now()->startOfDay());

        $strukturalList = MasterData::category('jabatan_struktural')->active()->ordered()->get();
        $jenisSkList = MasterData::category('jenis_sk')->active()->ordered()->get();

        $periodsByCode = PayrollPeriod::query()->get()->keyBy('periode');
        $historyMap = collect();

        DataPegawai::query()
            ->where('nip_nik_yayasan', $pegawai->nip_nik_yayasan)
            ->orderByDesc('periode')
            ->get([
                'id', 'periode', 'gaji_pokok', 'total_penghasilan',
                'total_potongan', 'take_home_pay', 'total_biaya_pegawai',
            ])
            ->each(function (DataPegawai $row) use ($historyMap, $periodsByCode, $pegawai) {
                $periodRec = $periodsByCode->get($row->periode);
                try {
                    $label = Carbon::createFromFormat('Y-m', $row->periode)->translatedFormat('F Y');
                } catch (\Throwable) {
                    $label = (string) $row->periode;
                }

                $historyMap->put($row->periode, (object) [
                    'periode' => $row->periode,
                    'periode_label' => $label,
                    'source_type' => 'pegawai',
                    'period_id' => $periodRec?->id,
                    'pegawai_record_id' => $row->id,
                    'is_current' => $row->id === $pegawai->id,
                    'is_paid' => (bool) ($periodRec?->isPaid() ?? false),
                    'gaji_pokok' => (float) $row->gaji_pokok,
                    'total_penghasilan' => (float) $row->total_penghasilan,
                    'total_potongan' => (float) $row->total_potongan,
                    'take_home_pay' => (float) $row->take_home_pay,
                ]);
            });

        PayrollPlanItem::query()
            ->where('nip_nik_yayasan', $pegawai->nip_nik_yayasan)
            ->orderByDesc('periode')
            ->get()
            ->each(function (PayrollPlanItem $item) use ($historyMap, $periodsByCode, $pegawai) {
                $periodRec = $periodsByCode->get($item->periode);
                try {
                    $label = Carbon::createFromFormat('Y-m', $item->periode)->translatedFormat('F Y');
                } catch (\Throwable) {
                    $label = (string) $item->periode;
                }

                $historyMap->put($item->periode, (object) [
                    'periode' => $item->periode,
                    'periode_label' => $label,
                    'source_type' => 'plan',
                    'period_id' => $item->payroll_period_id,
                    'pegawai_record_id' => $item->data_pegawai_id ?? $pegawai->id,
                    'is_current' => false,
                    'is_paid' => (bool) ($periodRec?->isPaid() ?? false),
                    'gaji_pokok' => (float) $item->gaji_pokok,
                    'total_penghasilan' => (float) $item->total_penghasilan,
                    'total_potongan' => (float) $item->total_potongan,
                    'take_home_pay' => (float) $item->take_home_pay,
                ]);
            });

        $payrollHistory = $historyMap->sortByDesc('periode')->values();

        return view('pegawai.show', compact('pegawai', 'strukturalList', 'jenisSkList', 'payrollHistory'));
    }

    public function edit(DataPegawai $pegawai): View
    {
        return view('pegawai.form', array_merge(
            ['pegawai' => $pegawai],
            $this->formReferenceData()
        ));
    }

    public function update(Request $request, DataPegawai $pegawai): RedirectResponse
    {
        $updated = $this->workflow->validateAndSave($request, $pegawai);

        return redirect()
            ->route('pegawai.show', $updated)
            ->with('status', "Perubahan data payroll {$updated->nama} ({$updated->periode}) berhasil disimpan.");
    }

    public function updateJabatanStruktural(Request $request, DataPegawai $pegawai): RedirectResponse
    {
        $updated = $this->workflow->updateJabatanStruktural($request, $pegawai);

        return back()->with(
            'status',
            "Jabatan struktural {$updated->nama} berhasil diperbarui menjadi \"{$updated->jabatan_struktural}\" dengan SK terbaru."
        );
    }

    public function downloadSkFile(Request $request, DataPegawai $pegawai): BinaryFileResponse
    {
        $path = $pegawai->sk_file_path;
        $name = $pegawai->sk_file_name;

        if ($request->filled('index')) {
            $idx = (int) $request->query('index');
            $entry = $pegawai->active_sk_list[$idx] ?? null;
            abort_unless($entry && ! empty($entry['sk_file_path']), 404, 'File SK untuk jabatan tersebut tidak ditemukan.');
            $path = $entry['sk_file_path'];
            $name = $entry['sk_file_name'] ?? basename($path);
        } elseif (! $path && ! empty($pegawai->active_sk_list[0]['sk_file_path'])) {
            $path = $pegawai->active_sk_list[0]['sk_file_path'];
            $name = $pegawai->active_sk_list[0]['sk_file_name'] ?? basename($path);
        }

        abort_unless($path && Storage::disk('public')->exists($path), 404, 'File SK tidak ditemukan.');

        $fullPath = Storage::disk('public')->path($path);

        return response()->file($fullPath, [
            'Content-Disposition' => 'inline; filename="'.($name ?: basename($fullPath)).'"',
        ]);
    }

    public function downloadKontrakFile(DataPegawai $pegawai): BinaryFileResponse
    {
        abort_unless($pegawai->kontrak_file_path && Storage::disk('public')->exists($pegawai->kontrak_file_path), 404, 'File Kontrak Kerja tidak ditemukan.');

        $fullPath = Storage::disk('public')->path($pegawai->kontrak_file_path);

        return response()->file($fullPath, [
            'Content-Disposition' => 'inline; filename="'.($pegawai->kontrak_file_name ?: basename($fullPath)).'"',
        ]);
    }

    public function destroy(DataPegawai $pegawai): RedirectResponse
    {
        $nama = $pegawai->nama;
        $nip = $pegawai->nip_nik_yayasan;
        $periode = $pegawai->periode;
        $id = $pegawai->id;

        $pegawai->delete();

        AuditLogger::record(
            "Menghapus data pegawai & payroll: {$nama} ({$periode})",
            'pegawai',
            $id,
            "NIP: {$nip} | Soft Delete"
        );

        return redirect()
            ->route('pegawai.index', ['periode' => $periode])
            ->with('status', "Data {$nama} berhasil dihapus.");
    }

    public function clonePeriod(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'source_periode' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'target_periode' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ], [
            'source_periode.regex' => 'Periode sumber wajib berformat YYYY-MM.',
            'target_periode.regex' => 'Periode tujuan wajib berformat YYYY-MM.',
        ]);

        $result = $this->workflow->clonePeriod(
            $validated['source_periode'],
            $validated['target_periode'],
            (int) $request->user()->id
        );

        return redirect()
            ->route('pegawai.index', ['periode' => $result['target']])
            ->with('status', "Salin periode selesai ({$result['source']} → {$result['target']}): {$result['copied']} data disalin, {$result['skipped']} dilewati.");
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $periode = $request->query('periode') ?: null;
        $jenis = $request->query('jenis_pegawai') ?: null;
        $search = $request->query('search') ?: null;

        $labelPeriode = $periode ?: 'semua-periode';
        $filename = "rekap-payroll-ucic-{$labelPeriode}.xlsx";

        AuditLogger::record(
            "Mengekspor laporan rekap payroll Excel ({$labelPeriode})",
            'laporan',
            null,
            'Filter jenis: '.($jenis ?: 'Semua')
        );

        return Excel::download(new PayrollRekapExport($periode, $jenis, $search), $filename);
    }

    public function slipPdf(DataPegawai $pegawai): Response
    {
        $pegawai->load(['statusKepegawaianMaster']);

        AuditLogger::record(
            "Mencetak slip gaji PDF: {$pegawai->nama} ({$pegawai->periode})",
            'pegawai',
            $pegawai->id,
            "NIP: {$pegawai->nip_nik_yayasan}"
        );

        $pdf = Pdf::loadView('pegawai.slip-pdf', [
            'pegawai' => $pegawai,
            'printedAt' => now()->translatedFormat('d F Y H:i').' WIB',
        ])->setPaper('a4', 'portrait');

        $slugNama = Str::slug($pegawai->nama);

        return $pdf->stream("slip-gaji-{$pegawai->periode}-{$slugNama}.pdf");
    }

    private function formReferenceData(): array
    {
        return [
            'defaultPeriode' => (string) MasterData::getParameterValue('periode_aktif', now()->format('Y-m')),
            'units' => MasterData::category('unit')->active()->ordered()->get(),
            'fakultasList' => MasterData::category('fakultas')->active()->ordered()->get(),
            'prodiList' => MasterData::category('program_studi')->active()->ordered()->get(['id', 'parent_id', 'name']),
            'statusKepegawaianList' => MasterData::category('status_kepegawaian')->active()->ordered()->get(),
            'statusKeaktifanList' => MasterData::category('status_keaktifan')->active()->ordered()->get(),
            'jenjangList' => MasterData::category('jenjang_pendidikan')->active()->ordered()->get(),
            'jafungList' => MasterData::category('jabatan_fungsional')->active()->ordered()->get(),
            'pangkatList' => MasterData::category('pangkat_golongan')->active()->ordered()->get(),
            'strukturalList' => MasterData::category('jabatan_struktural')->active()->ordered()->get(),
            'tugasTambahanList' => MasterData::category('tugas_tambahan_fungsional')->active()->ordered()->get(),
            'jenisSkList' => MasterData::category('jenis_sk')->active()->ordered()->get(),
            'payrollParameters' => MasterData::getPayrollParameters(),
        ];
    }
}