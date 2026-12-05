<?php

namespace App\Http\Controllers;

use App\Models\DataPegawai;
use App\Models\PayrollPeriod;
use App\Models\PayrollPlanItem;
use App\Services\AuditLogger;
use App\Services\PayrollPeriodService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PayrollPeriodController extends Controller
{
    public function __construct(
        private readonly PayrollPeriodService $service
    ) {}

    public function index(Request $request): View
    {
        $periods = $this->service->listWithSummary((int) $request->user()->id);

        $defaultNextPeriode = $periods->isNotEmpty()
            ? Carbon::createFromFormat('Y-m', $periods->first()->periode)->addMonth()->format('Y-m')
            : now()->format('Y-m');

        $defaultSourcePeriodId = $periods->first()?->id ?? '';
        $activeEmployeeCount = DataPegawai::query()
            ->orderByDesc('periode')
            ->get(['nip_nik_yayasan', 'status_keaktifan'])
            ->unique('nip_nik_yayasan')
            ->filter(fn ($row) => strtolower((string) $row->status_keaktifan) !== 'nonaktif')
            ->count();

        return view('perencanaan-penggajian.index', compact(
            'periods',
            'defaultNextPeriode',
            'defaultSourcePeriodId',
            'activeEmployeeCount'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'periode' => ['required', 'regex:/^\d{4}-\d{2}$/', Rule::unique('payroll_periods', 'periode')],
            'source_mode' => ['required', Rule::in(['data_pegawai', 'previous_plan', 'empty'])],
            'source_period_id' => ['nullable', 'integer', 'exists:payroll_periods,id'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'periode.unique' => 'Perencanaan untuk bulan dan tahun tersebut sudah ada.',
        ]);

        $result = $this->service->createPeriod(
            $validated['periode'],
            $validated['source_mode'],
            $validated['source_period_id'] ?? null,
            $validated['catatan'] ?? null,
            (int) $request->user()->id
        );

        $msg = "Perencanaan penggajian periode {$validated['periode']} berhasil dibuat di tabel perencanaan terpisah.";
        if ($result['copied'] > 0) {
            $msg .= " {$result['copied']} data pegawai beserta informasi gajinya berhasil dimuat.";
        }

        return redirect()
            ->route('perencanaan-penggajian.show', $result['period'])
            ->with('status', $msg);
    }

    public function show(Request $request, PayrollPeriod $payrollPeriod): View
    {
        $jenis = (string) $request->query('jenis_pegawai', '');
        $search = trim((string) $request->query('search', ''));

        $items = $payrollPeriod->items()
            ->when(in_array($jenis, ['DOSEN', 'TENDIK'], true), fn ($q) => $q->where('jenis_pegawai', $jenis))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('nip_nik_yayasan', 'like', "%{$search}%")
                        ->orWhere('fakultas', 'like', "%{$search}%")
                        ->orWhere('unit', 'like', "%{$search}%");
                });
            })
            ->orderByRaw("CASE WHEN jenis_pegawai = 'DOSEN' THEN 0 ELSE 1 END")
            ->orderBy('nama')
            ->get();

        $allItems = $payrollPeriod->items()->get();
        $summary = [
            'total_pegawai' => $allItems->count(),
            'total_dosen' => $allItems->where('jenis_pegawai', 'DOSEN')->count(),
            'total_tendik' => $allItems->where('jenis_pegawai', 'TENDIK')->count(),
            'total_penghasilan' => (float) $allItems->sum('total_penghasilan'),
            'total_potongan' => (float) $allItems->sum('total_potongan'),
            'total_thp' => (float) $allItems->sum('take_home_pay'),
            'total_biaya' => (float) $allItems->sum('total_biaya_pegawai'),
        ];

        $otherPeriods = PayrollPeriod::query()
            ->where('id', '!=', $payrollPeriod->id)
            ->orderByDesc('periode')
            ->get();

        return view('perencanaan-penggajian.show', compact(
            'payrollPeriod',
            'items',
            'summary',
            'otherPeriods',
            'jenis',
            'search'
        ));
    }

    public function updateStatus(Request $request, PayrollPeriod $payrollPeriod): RedirectResponse
    {
        $validated = $request->validate([
            'status_pembayaran' => ['required', Rule::in([PayrollPeriod::STATUS_BELUM, PayrollPeriod::STATUS_SUDAH])],
        ]);

        $this->service->updatePaymentStatus(
            $payrollPeriod,
            $validated['status_pembayaran'],
            (int) $request->user()->id
        );

        $label = $validated['status_pembayaran'] === PayrollPeriod::STATUS_SUDAH
            ? 'Sudah Dibayarkan'
            : 'Belum Dibayarkan';

        return back()->with('status', "Status pembayaran periode {$payrollPeriod->label_periode} diperbarui menjadi {$label}.");
    }

    public function copyFrom(Request $request, PayrollPeriod $payrollPeriod): RedirectResponse
    {
        $validated = $request->validate([
            'source_mode' => ['required', Rule::in(['data_pegawai', 'previous_plan'])],
            'source_period_id' => ['nullable', 'integer', 'exists:payroll_periods,id'],
        ]);

        if ($validated['source_mode'] === 'data_pegawai') {
            $result = $this->service->importFromDataPegawai($payrollPeriod, (int) $request->user()->id);
            $sourceLabel = 'tabel Data Pegawai';
        } else {
            $sourcePeriod = PayrollPeriod::findOrFail($validated['source_period_id']);
            if ($sourcePeriod->id === $payrollPeriod->id) {
                return back()->withErrors(['source_period_id' => 'Periode sumber tidak boleh sama dengan periode tujuan.']);
            }
            $result = $this->service->copyFromPlanPeriod($sourcePeriod, $payrollPeriod, (int) $request->user()->id);
            $sourceLabel = "perencanaan {$sourcePeriod->label_periode}";
        }

        AuditLogger::record(
            "Menarik data ke perencanaan {$payrollPeriod->periode}",
            'perencanaan_penggajian',
            $payrollPeriod->id,
            "Sumber {$sourceLabel}: {$result['copied']} pegawai ditambahkan, {$result['skipped']} dilewati."
        );

        return back()->with('status', "Berhasil menarik {$result['copied']} pegawai dari {$sourceLabel} ({$result['skipped']} dilewati karena sudah ada).");
    }

    public function updateItem(
        Request $request,
        PayrollPeriod $payrollPeriod,
        PayrollPlanItem $item
    ): RedirectResponse {
        abort_if($item->payroll_period_id !== $payrollPeriod->id, 404);

        $validated = $request->validate([
            'gaji_pokok' => ['required', 'numeric', 'min:0'],
            'tunj_fungsional' => ['nullable', 'numeric', 'min:0'],
            'tunj_struktural' => ['nullable', 'numeric', 'min:0'],
            'tunj_kos' => ['nullable', 'numeric', 'min:0'],
            'tunj_kehadiran' => ['nullable', 'numeric', 'min:0'],
            'kelebihan_mengajar_sks' => ['nullable', 'integer', 'min:0'],
            'honor_kelebihan_mengajar' => ['nullable', 'numeric', 'min:0'],
            'honor_bimbingan_penguji' => ['nullable', 'numeric', 'min:0'],
            'tunjangan_serdos' => ['nullable', 'numeric', 'min:0'],
            'tunj_lain' => ['nullable', 'numeric', 'min:0'],
            'pph21' => ['nullable', 'numeric', 'min:0'],
            'koperasi' => ['nullable', 'numeric', 'min:0'],
            'pinjaman_kasbon' => ['nullable', 'numeric', 'min:0'],
            'potongan_absensi' => ['nullable', 'numeric', 'min:0'],
            'potongan_lain' => ['nullable', 'numeric', 'min:0'],
        ]);

        $this->service->updatePlanItem($item, $validated, (int) $request->user()->id);

        return back()->with('status', "Data perencanaan gaji {$item->nama} ({$payrollPeriod->label_periode}) berhasil diperbarui tanpa mengubah master Data Pegawai.");
    }

    public function destroyItem(PayrollPeriod $payrollPeriod, PayrollPlanItem $item): RedirectResponse
    {
        abort_if($item->payroll_period_id !== $payrollPeriod->id, 404);

        $nama = $item->nama;
        $id = $item->id;
        $item->delete();

        AuditLogger::record(
            "Menghapus {$nama} dari perencanaan periode {$payrollPeriod->periode}",
            'perencanaan_penggajian',
            $id,
            "Dihapus hanya dari tabel perencanaan periode {$payrollPeriod->periode} (Data Pegawai tetap aman)."
        );

        return back()->with('status', "Data {$nama} dihapus dari perencanaan {$payrollPeriod->label_periode}. Data Pegawai utama tetap aman.");
    }

    public function destroy(PayrollPeriod $payrollPeriod): RedirectResponse
    {
        $label = $payrollPeriod->label_periode;
        $deletedItems = $this->service->deletePeriod($payrollPeriod);

        return redirect()
            ->route('perencanaan-penggajian.index')
            ->with('status', "Perencanaan periode {$label} ({$deletedItems} item) berhasil dihapus. Data Pegawai utama tetap aman.");
    }
}