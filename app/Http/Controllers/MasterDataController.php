<?php

namespace App\Http\Controllers;

use App\Models\DataPegawai;
use App\Models\MasterData;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    public function index(Request $request): View
    {
        $categories = MasterData::CATEGORIES;
        $category = (string) $request->query('category', 'unit');

        if (! array_key_exists($category, $categories)) {
            $category = 'unit';
        }

        $search = trim((string) $request->query('search', ''));

        $items = MasterData::query()
            ->with('parent:id,name')
            ->where('category', $category)
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->ordered()
            ->paginate(15)
            ->withQueryString();

        $counts = MasterData::query()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        return view('master-data.index', compact('categories', 'category', 'items', 'search', 'counts'));
    }

    public function create(Request $request): View
    {
        $category = (string) $request->query('category', 'unit');
        if (! array_key_exists($category, MasterData::CATEGORIES)) {
            $category = 'unit';
        }

        $nextPriority = ((int) MasterData::where('category', $category)->max('priority')) + 1;

        return view('master-data.form', [
            'item' => new MasterData([
                'category' => $category,
                'priority' => max(1, $nextPriority),
                'is_active' => true,
                'peringatan_hari' => $category === 'jabatan_fungsional' ? 30 : null,
            ]),
            'category' => $category,
            'categoryLabel' => MasterData::CATEGORIES[$category],
            'fakultasList' => MasterData::category('fakultas')->active()->ordered()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $category = (string) $request->input('category');
        abort_unless(array_key_exists($category, MasterData::CATEGORIES), 404);

        $validated = $this->validatePayload($request, $category);
        $validated['category'] = $category;
        $validated['priority'] = isset($validated['priority']) && $validated['priority'] !== ''
            ? (int) $validated['priority']
            : 100;
        $validated['is_active'] = $category === 'parameter' ? true : $request->boolean('is_active', true);
        $validated['is_bpjs_eligible'] = $category === 'status_kepegawaian' ? $request->boolean('is_bpjs_eligible') : null;
        $validated['durasi_bulan'] = $category === 'jabatan_fungsional'
            ? ($validated['durasi_bulan'] !== null && $validated['durasi_bulan'] !== '' ? (int) $validated['durasi_bulan'] : null)
            : null;
        $validated['peringatan_hari'] = $category === 'jabatan_fungsional'
            ? ($validated['peringatan_hari'] !== null && $validated['peringatan_hari'] !== '' ? (int) $validated['peringatan_hari'] : 30)
            : null;
        $validated['created_by'] = $request->user()->id;
        $validated['updated_by'] = $request->user()->id;

        $item = MasterData::create($validated);

        AuditLogger::record(
            "Menambahkan master data [{$category}]: {$item->name}",
            'master_data',
            $item->id,
            "Kode: {$item->code} | Priority: {$item->priority} | Durasi: ".($item->durasi_bulan ? "{$item->durasi_bulan} bln" : '-').' | Pengingat: '.($item->peringatan_hari ? "H-{$item->peringatan_hari} hari" : '-')
        );

        return redirect()
            ->route('master-data.index', ['category' => $category])
            ->with('status', "Data {$item->name} berhasil ditambahkan.");
    }

    public function edit(MasterData $masterDatum): View
    {
        $category = $masterDatum->category;

        return view('master-data.form', [
            'item' => $masterDatum,
            'category' => $category,
            'categoryLabel' => MasterData::CATEGORIES[$category] ?? $category,
            'fakultasList' => MasterData::category('fakultas')->active()->ordered()->get(),
        ]);
    }

    public function update(Request $request, MasterData $masterDatum): RedirectResponse
    {
        $category = $masterDatum->category;
        $validated = $this->validatePayload($request, $category, $masterDatum);

        $oldSummary = "Kode: {$masterDatum->code}, Priority: {$masterDatum->priority}, Durasi: ".($masterDatum->durasi_bulan ?? '-').', Pengingat: '.($masterDatum->peringatan_hari ?? '-');

        $validated['priority'] = isset($validated['priority']) && $validated['priority'] !== ''
            ? (int) $validated['priority']
            : ($masterDatum->priority ?? 100);
        $validated['is_active'] = $category === 'parameter' ? true : $request->boolean('is_active', true);
        $validated['is_bpjs_eligible'] = $category === 'status_kepegawaian' ? $request->boolean('is_bpjs_eligible') : null;
        $validated['durasi_bulan'] = $category === 'jabatan_fungsional'
            ? ($validated['durasi_bulan'] !== null && $validated['durasi_bulan'] !== '' ? (int) $validated['durasi_bulan'] : null)
            : null;
        $validated['peringatan_hari'] = $category === 'jabatan_fungsional'
            ? ($validated['peringatan_hari'] !== null && $validated['peringatan_hari'] !== '' ? (int) $validated['peringatan_hari'] : 30)
            : null;
        $validated['updated_by'] = $request->user()->id;

        $masterDatum->update($validated);

        AuditLogger::record(
            "Memperbarui master data [{$category}]: {$masterDatum->name}",
            'master_data',
            $masterDatum->id,
            "Lama ({$oldSummary}) → Baru (Kode: {$masterDatum->code}, Priority: {$masterDatum->priority}, Durasi: ".($masterDatum->durasi_bulan ?? '-').', Pengingat: '.($masterDatum->peringatan_hari ?? '-').')'
        );

        return redirect()
            ->route('master-data.index', ['category' => $category])
            ->with('status', "Data {$masterDatum->name} berhasil diperbarui.");
    }

    public function destroy(MasterData $masterDatum): RedirectResponse
    {
        $category = $masterDatum->category;

        if ($category === 'parameter') {
            return redirect()
                ->route('master-data.index', ['category' => 'parameter'])
                ->withErrors(['master' => 'Parameter sistem tidak dapat dihapus agar riwayat kalkulasi tetap konsisten.']);
        }

        if ($masterDatum->children()->exists()) {
            return back()->withErrors([
                'master' => "Tidak dapat menghapus \"{$masterDatum->name}\" karena masih memiliki data turunan.",
            ]);
        }

        if ($this->isReferencedByPegawai($masterDatum)) {
            return back()->withErrors([
                'master' => "Tidak dapat menghapus \"{$masterDatum->name}\" karena masih digunakan pada data pegawai.",
            ]);
        }

        $id = $masterDatum->id;
        $name = $masterDatum->name;
        $code = $masterDatum->code;

        $masterDatum->delete();

        AuditLogger::record(
            "Menghapus master data [{$category}]: {$name}",
            'master_data',
            $id,
            "Kode: {$code}"
        );

        return redirect()
            ->route('master-data.index', ['category' => $category])
            ->with('status', "Data \"{$name}\" berhasil dihapus.");
    }

    private function validatePayload(Request $request, string $category, ?MasterData $existing = null): array
    {
        $codeRules = [
            Rule::unique('master_data', 'code')
                ->where(fn ($q) => $q->where('category', $category)->whereNull('deleted_at'))
                ->ignore($existing?->id),
        ];

        $descriptionRules = ['nullable', 'string', 'max:500'];

        if ($category === 'parameter') {
            array_unshift($codeRules, 'required', 'regex:/^[a-z][a-z0-9_]*$/');
            $paramCode = (string) $request->input('code', $existing?->code);

            if ($paramCode === 'periode_aktif') {
                $descriptionRules = ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'];
            } elseif ($paramCode === 'tarif_sks_kelebihan') {
                $descriptionRules = ['required', 'numeric', 'min:0', 'max:100000000'];
            } else {
                $descriptionRules = ['required', 'numeric', 'min:0', 'max:100'];
            }
        } else {
            array_unshift($codeRules, 'nullable', 'string', 'max:100');
        }

        $parentRules = $category === 'program_studi'
            ? [
                'required',
                'integer',
                Rule::exists('master_data', 'id')->where('category', 'fakultas')->where('is_active', true)->whereNull('deleted_at'),
            ]
            : ['nullable'];

        return $request->validate([
            'code' => $codeRules,
            'name' => ['required', 'string', 'max:150'],
            'priority' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'parent_id' => $parentRules,
            'description' => $descriptionRules,
            'durasi_bulan' => $category === 'jabatan_fungsional'
                ? ['nullable', 'integer', 'min:1', 'max:600']
                : ['nullable'],
            'peringatan_hari' => $category === 'jabatan_fungsional'
                ? ['nullable', 'integer', 'min:1', 'max:365']
                : ['nullable'],
        ], [
            'priority.integer' => 'Priority wajib berupa angka bulat (contoh: 1 untuk jenjang paling tinggi).',
            'priority.min' => 'Priority minimal bernilai 1.',
            'description.regex' => 'Nilai periode aktif wajib berformat YYYY-MM (contoh: 2026-12).',
            'parent_id.required' => 'Program Studi wajib memilih Fakultas induk yang aktif.',
            'durasi_bulan.integer' => 'Standar masa JAD wajib berupa angka bulan (contoh: 36).',
            'peringatan_hari.integer' => 'Batas pengingat wajib berupa angka hari (contoh: 30).',
        ]);
    }

    private function isReferencedByPegawai(MasterData $item): bool
    {
        return match ($item->category) {
            'unit' => DataPegawai::where('unit_master_id', $item->id)->exists(),
            'fakultas' => DataPegawai::where('fakultas_master_id', $item->id)->exists(),
            'program_studi' => DataPegawai::where('program_studi_master_id', $item->id)->exists(),
            'status_kepegawaian' => DataPegawai::where('status_kepegawaian_master_id', $item->id)->exists(),
            'status_keaktifan' => DataPegawai::where('status_keaktifan_master_id', $item->id)->exists(),
            'jenjang_pendidikan' => DataPegawai::where('jenjang_pendidikan_master_id', $item->id)->exists(),
            'jabatan_fungsional' => DataPegawai::where('jabatan_fungsional', $item->name)->exists(),
            'pangkat_golongan' => DataPegawai::where('pangkat_golongan', $item->name)->exists(),
            'jabatan_struktural' => DataPegawai::where('jabatan_struktural', 'like', "%{$item->name}%")->exists(),
            'jenis_sk' => DataPegawai::where('jenis_sk', $item->name)->exists(),
            default => false,
        };
    }
}