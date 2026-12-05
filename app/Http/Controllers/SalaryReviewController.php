<?php

namespace App\Http\Controllers;

use App\Models\DataPegawai;
use App\Services\AuditLogger;
use App\Services\SalaryReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SalaryReviewController extends Controller
{
    public function __construct(
        private readonly SalaryReviewService $reviewService
    ) {}

    public function index(Request $request): View
    {
        $statusFilter = (string) $request->query('status', '');
        $jenisFilter = (string) $request->query('jenis_pegawai', '');
        $search = trim((string) $request->query('search', ''));

        $allReviews = DataPegawai::query()
            ->whereNotNull('rencana_peninjauan_gaji')
            ->when(in_array($jenisFilter, ['DOSEN', 'TENDIK'], true), fn ($q) => $q->where('jenis_pegawai', $jenisFilter))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('nip_nik_yayasan', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('updated_at')
            ->get();

        $counts = [
            'ALL' => $allReviews->count(),
            'PENGAJUAN' => 0,
            SalaryReviewService::STATUS_DITERAPKAN => 0,
            SalaryReviewService::STATUS_DITOLAK => 0,
        ];

        foreach ($allReviews as $item) {
            $st = $item->rencana_peninjauan_gaji['status'] ?? null;
            if (in_array($st, SalaryReviewService::APPLYABLE_STATUSES, true)) {
                $counts['PENGAJUAN']++;
            } elseif ($st && isset($counts[$st])) {
                $counts[$st]++;
            }
        }

        $reviews = match ($statusFilter) {
            'PENGAJUAN', 'DIAJUKAN', 'DRAFT', 'DISETUJUI' => $allReviews->filter(
                fn ($r) => in_array($r->rencana_peninjauan_gaji['status'] ?? null, SalaryReviewService::APPLYABLE_STATUSES, true)
            )->values(),
            'DITERAPKAN', 'DITOLAK' => $allReviews->filter(
                fn ($r) => ($r->rencana_peninjauan_gaji['status'] ?? null) === $statusFilter
            )->values(),
            default => $allReviews,
        };

        $pegawaiOptions = DataPegawai::query()
            ->orderByDesc('periode')
            ->orderBy('nama')
            ->get([
                'id',
                'nama',
                'nip_nik_yayasan',
                'nidn_nidk_nuptk',
                'jenis_pegawai',
                'fakultas',
                'program_studi',
                'unit',
                'periode',
                'gaji_pokok',
                'tunj_struktural',
                'tunj_fungsional',
                'tunj_kos',
                'tunj_kehadiran',
                'honor_kelebihan_mengajar',
                'honor_bimbingan_penguji',
                'tunjangan_serdos',
                'tunj_lain',
                'total_penghasilan',
            ]);

        return view('peninjauan-gaji.index', compact(
            'reviews',
            'counts',
            'statusFilter',
            'jenisFilter',
            'search',
            'pegawaiOptions'
        ));
    }

    public function save(Request $request, DataPegawai $pegawai): RedirectResponse
    {
        $validated = $request->validate([
            'gaji_pokok_usulan' => ['required', 'numeric', 'min:0'],
            'tunjangan_jabatan_usulan' => ['nullable', 'numeric', 'min:0'],
            'tunjangan_fungsional_usulan' => ['nullable', 'numeric', 'min:0'],
            'tunjangan_kos_usulan' => ['nullable', 'numeric', 'min:0'],
            'tunjangan_kehadiran_usulan' => ['nullable', 'numeric', 'min:0'],
            'tunjangan_serdos_usulan' => ['nullable', 'numeric', 'min:0'],
            'tunjangan_lainnya_usulan' => ['nullable', 'numeric', 'min:0'],
            'tunjangan_tambahan' => ['nullable', 'array'],
            'tunjangan_tambahan.*.keterangan' => ['nullable', 'string', 'max:150'],
            'tunjangan_tambahan.*.nominal' => ['nullable', 'numeric', 'min:0'],
            'tanggal_berlaku' => ['required', 'date'],
            'alasan_peninjauan' => ['required', 'string', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->reviewService->saveDraft($pegawai, $validated, (int) $request->user()->id);

        return back()->with('status', "Pengajuan peninjauan gaji {$pegawai->nama} berhasil disimpan dan siap diterapkan.");
    }

    public function submit(Request $request, DataPegawai $pegawai): RedirectResponse
    {
        $this->reviewService->submit($pegawai, (int) $request->user()->id);

        return back()->with('status', "Pengajuan peninjauan gaji {$pegawai->nama} telah DIAJUKAN.");
    }

    public function approve(Request $request, DataPegawai $pegawai): RedirectResponse
    {
        $this->reviewService->approve($pegawai, (int) $request->user()->id);

        return back()->with('status', "Pengajuan peninjauan gaji {$pegawai->nama} telah DISETUJUI.");
    }

    public function reject(Request $request, DataPegawai $pegawai): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_penolakan' => ['nullable', 'string', 'max:500'],
        ]);

        $this->reviewService->reject($pegawai, $validated['alasan_penolakan'] ?? null, (int) $request->user()->id);

        return back()->with('status', "Pengajuan peninjauan gaji {$pegawai->nama} ditandai DITOLAK.");
    }

    public function apply(Request $request, DataPegawai $pegawai): RedirectResponse
    {
        $target = $this->reviewService->apply($pegawai, (int) $request->user()->id);

        return redirect()
            ->route('pegawai.show', $target)
            ->with('status', "Pengajuan peninjauan gaji berhasil DITERAPKAN pada periode {$target->periode} tanpa menimpa data historis sebelumnya.");
    }

    public function destroy(Request $request, DataPegawai $pegawai): RedirectResponse
    {
        $review = $pegawai->rencana_peninjauan_gaji;

        if (empty($review)) {
            return back()->withErrors([
                'review' => "Tidak ditemukan pengajuan peninjauan gaji untuk {$pegawai->nama}.",
            ]);
        }

        $status = $review['status'] ?? 'DIAJUKAN';

        if ($status === SalaryReviewService::STATUS_DITERAPKAN) {
            return back()->withErrors([
                'review' => "Peninjauan gaji {$pegawai->nama} yang sudah DITERAPKAN tidak dapat dihapus demi menjaga integritas audit.",
            ]);
        }

        $alasan = $review['alasan_peninjauan'] ?? '-';

        $pegawai->update([
            'rencana_peninjauan_gaji' => null,
            'updated_by' => $request->user()?->id,
        ]);

        AuditLogger::record(
            "Menghapus pengajuan peninjauan gaji: {$pegawai->nama} ({$pegawai->periode})",
            'peninjauan_gaji',
            $pegawai->id,
            "Status sebelum dihapus: {$status} | Alasan usulan: {$alasan}"
        );

        return back()->with('status', "Pengajuan peninjauan gaji {$pegawai->nama} berhasil dihapus.");
    }
}