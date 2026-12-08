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

        $activeTab = in_array($request->query('tab'), ['periods', 'changes'], true)
            ? (string) $request->query('tab')
            : 'periods';
        $filterPeriode = trim((string) $request->query('periode', ''));
        $filterApplied = trim((string) $request->query('applied', ''));

        $allChangedItems = PayrollPlanItem::query()
            ->with('period')
            ->where('has_changes', true)
            ->when($filterPeriode !== '', fn ($q) => $q->where('periode', $filterPeriode))
            ->when($filterApplied === 'pending', fn ($q) => $q->where('is_applied', false))
            ->when($filterApplied === 'applied', fn ($q) => $q->where('is_applied', true))
            ->orderByDesc('periode')
            ->orderBy('is_applied')
            ->orderBy('nama')
            ->get();

        $totalPendingChanges = PayrollPlanItem::query()
            ->where('has_changes', true)
            ->where('is_applied', false)
            ->count();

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
            'activeTab',
            'filterPeriode',
            'filterApplied',
            'allChangedItems',
            'totalPendingChanges',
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
        $activeTab = in_array($request->query('tab'), ['daftar', 'perubahan'], true)
            ? (string) $request->query('tab')
            : 'daftar';
        $onlyChanged = $request->boolean('only_changed');
        $jenis = (string) $request->query('jenis_pegawai', '');
        $search = trim((string) $request->query('search', ''));

        $items = $payrollPeriod->items()
            ->when($onlyChanged, fn ($q) => $q->where('has_changes', true))
            ->when(in_array($jenis, ['DOSEN', 'TENDIK'], true), fn ($q) => $q->where('jenis_pegawai', $jenis))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('nip_nik_yayasan', 'like', "%{$search}%")
                        ->orWhere('fakultas', 'like', "%{$search}%")
                        ->orWhere('unit', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('has_changes')
            ->orderByRaw("CASE WHEN jenis_pegawai = 'DOSEN' THEN 0 ELSE 1 END")
            ->orderBy('nama')
            ->get();

        $allItems = $payrollPeriod->items()->get();
        $changedItems = $allItems
            ->filter(fn (PayrollPlanItem $item) => $item->has_changes)
            ->sortBy([['is_applied', 'asc'], ['nama', 'asc']])
            ->values();

        $summary = [
            'total_pegawai' => $allItems->count(),
            'total_dosen' => $allItems->where('jenis_pegawai', 'DOSEN')->count(),
            'total_tendik' => $allItems->where('jenis_pegawai', 'TENDIK')->count(),
            'total_changed' => $changedItems->count(),
            'total_pending_apply' => $changedItems->where('is_applied', false)->count(),
            'total_selisih_penghasilan' => (float) $changedItems->sum(fn (PayrollPlanItem $i) => $i->selisih_penghasilan),
            'total_penghasilan' => (float) $allItems->sum('total_penghasilan'),
            'total_potongan' => (float) $allItems->sum('total_potongan'),
            'total_thp' => (float) $allItems->sum('take_home_pay'),
            'total_thp_reguler' => (float) $allItems->sum('thp_reguler'),
            'total_thp_tambahan' => (float) $allItems->sum('thp_tambahan'),
            'total_biaya' => (float) $allItems->sum('total_biaya_pegawai'),
        ];

        $allPeriods = PayrollPeriod::query()->orderByDesc('periode')->get();
        $otherPeriods = $allPeriods->where('id', '!=', $payrollPeriod->id)->values();

        return view('perencanaan-penggajian.show', compact(
            'payrollPeriod',
            'activeTab',
            'onlyChanged',
            'items',
            'changedItems',
            'summary',
            'allPeriods',
            'otherPeriods',
            'jenis',
            'search'
        ));
    }

    public function updateStatus(Request $request, PayrollPeriod $payrollPeriod): RedirectResponse
    {
        $validated = $request->validate([
            'payment_type' => ['nullable', Rule::in([PayrollPeriod::PAYMENT_REGULER, PayrollPeriod::PAYMENT_TAMBAHAN, 'all'])],
            'status_pembayaran' => ['required', Rule::in([PayrollPeriod::STATUS_BELUM, PayrollPeriod::STATUS_SUDAH])],
        ]);

        $paymentType = $validated['payment_type'] ?? null;

        $this->service->updatePaymentStatus(
            $payrollPeriod,
            $validated['status_pembayaran'],
            (int) $request->user()->id,
            $paymentType === 'all' ? null : $paymentType
        );

        $statusLabel = $validated['status_pembayaran'] === PayrollPeriod::STATUS_SUDAH
            ? 'Sudah Dibayarkan'
            : 'Belum Dibayarkan';

        $typeLabel = match ($paymentType) {
            PayrollPeriod::PAYMENT_REGULER => 'Payroll Reguler (Akhir Bulan)',
            PayrollPeriod::PAYMENT_TAMBAHAN => 'Payroll Tambahan (Tgl 5)',
            default => 'Payroll Reguler & Tambahan',
        };

        return back()->with('status', "Status {$typeLabel} periode {$payrollPeriod->label_periode} diperbarui menjadi {$statusLabel}.");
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
            'tunjangan_tambahan' => ['nullable', 'array'],
            'tunjangan_tambahan.*.keterangan' => ['nullable', 'string', 'max:150'],
            'tunjangan_tambahan.*.nominal' => ['nullable', 'numeric', 'min:0'],
            'pph21' => ['nullable', 'numeric', 'min:0'],
            'koperasi' => ['nullable', 'numeric', 'min:0'],
            'pinjaman_kasbon' => ['nullable', 'numeric', 'min:0'],
            'potongan_absensi' => ['nullable', 'numeric', 'min:0'],
            'potongan_lain' => ['nullable', 'numeric', 'min:0'],
            'alasan_perubahan' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = $this->service->updatePlanItem($item, $validated, (int) $request->user()->id);

        $msg = $updated->has_changes
            ? "Rencana perubahan gaji {$updated->nama} ({$payrollPeriod->label_periode}) tersimpan. Master Data Pegawai aman hingga Anda klik Terapkan."
            : "Data perencanaan gaji {$updated->nama} ({$payrollPeriod->label_periode}) tersimpan (tidak ada selisih dari gaji dasar).";

        return back()->with('status', $msg);
    }

    public function resetItem(PayrollPeriod $payrollPeriod, PayrollPlanItem $item): RedirectResponse
    {
        abort_if($item->payroll_period_id !== $payrollPeriod->id, 404);

        $this->service->resetPlanItem($item, (int) request()->user()->id);

        return back()->with('status', "Rencana perubahan gaji {$item->nama} dibatalkan dan dikembalikan ke gaji dasar.");
    }

    public function applyItem(
        Request $request,
        PayrollPeriod $payrollPeriod,
        PayrollPlanItem $item
    ): RedirectResponse {
        abort_if($item->payroll_period_id !== $payrollPeriod->id, 404);

        $applied = $this->service->applyPlanItem($item, (int) $request->user()->id);

        if (! $applied) {
            return back()->withErrors(['apply' => "Data master pegawai {$item->nama} tidak ditemukan untuk diterapkan."]);
        }

        return back()->with('status', "Perubahan gaji {$item->nama} periode {$payrollPeriod->label_periode} berhasil diterapkan ke Data Pegawai & tercatat di histori.");
    }

    public function applyAllChanges(Request $request, PayrollPeriod $payrollPeriod): RedirectResponse
    {
        $appliedCount = $this->service->applyAllChanges($payrollPeriod, (int) $request->user()->id);

        if ($appliedCount === 0) {
            return back()->with('status', "Tidak ada perubahan gaji baru yang perlu diterapkan pada periode {$payrollPeriod->label_periode}.");
        }

        return back()->with('status', "Berhasil menerapkan {$appliedCount} perubahan gaji periode {$payrollPeriod->label_periode} ke Data Pegawai sekaligus.");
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