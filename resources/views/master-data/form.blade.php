@extends('layouts.app')

@section('title', ($item->exists ? 'Edit' : 'Tambah') . ' ' . $categoryLabel)
@section('page_title', ($item->exists ? 'Edit ' : 'Tambah ') . $categoryLabel)
@section('page_subtitle', 'Perubahan master data tercatat otomatis pada Audit Log')

@section('header_actions')
    <a href="{{ route('master-data.index', ['category' => $category]) }}"
       class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition">
        ← Kembali
    </a>
@endsection

@section('content')
<div class="max-w-2xl bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
    <div class="px-6 py-4 bg-[#F8FAFC] border-b border-slate-200/70">
        <h2 class="text-sm font-extrabold text-[#0B2A5B]">Formulir {{ $categoryLabel }}</h2>
        <p class="text-xs text-slate-500 mt-0.5">Lengkapi detail data referensi beserta angka Priority untuk pengurutan tampilan.</p>
    </div>

    <form method="POST" action="{{ $item->exists ? route('master-data.update', $item) : route('master-data.store') }}" class="p-6 sm:p-7 space-y-5">
        @csrf
        @if($item->exists)
            @method('PUT')
        @endif
        <input type="hidden" name="category" value="{{ $category }}">

        @if($category === 'program_studi')
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Fakultas Induk <span class="text-rose-500">*</span></label>
                <select name="parent_id" required
                        class="w-full h-10 px-3.5 rounded-xl border border-slate-300 bg-white text-sm text-slate-900 focus:border-[#004B9B] focus:ring-2 focus:ring-blue-500/15 outline-none transition">
                    <option value="">-- Pilih Fakultas --</option>
                    @foreach($fakultasList as $f)
                        <option value="{{ $f->id }}" @selected(old('parent_id', $item->parent_id) == $f->id)>{{ $f->name }} ({{ $f->code }})</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-start">
            <div class="sm:col-span-4">
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                    Kode {{ $category === 'parameter' ? '(snake_case)' : '' }}
                    @if($category === 'parameter') <span class="text-rose-500">*</span> @endif
                </label>
                <input type="text" name="code" value="{{ old('code', $item->code) }}"
                       @if($category === 'parameter' && $item->exists)
                           readonly
                           class="w-full h-10 px-3.5 rounded-xl border border-slate-200 bg-slate-100 text-sm font-mono text-slate-500 cursor-not-allowed"
                       @else
                           class="w-full h-10 px-3.5 rounded-xl border border-slate-300 bg-white text-sm font-mono text-slate-900 focus:border-[#004B9B] focus:ring-2 focus:ring-blue-500/15 outline-none transition"
                       @endif
                       placeholder="{{ $category === 'parameter' ? 'contoh_parameter' : 'Contoh: GB' }}">
            </div>

            <div class="sm:col-span-5">
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama / Label <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $item->name) }}" required
                       class="w-full h-10 px-3.5 rounded-xl border border-slate-300 bg-white text-sm text-slate-900 focus:border-[#004B9B] focus:ring-2 focus:ring-blue-500/15 outline-none transition"
                       placeholder="Masukkan nama referensi">
            </div>

            <div class="sm:col-span-3">
                <label for="priority" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Priority <span class="text-rose-500">*</span>
                </label>
                <input id="priority" type="number" name="priority" min="1" max="9999" required
                       value="{{ old('priority', $item->priority ?? 100) }}"
                       class="w-full h-10 px-3.5 rounded-xl border border-slate-300 bg-white text-sm font-extrabold text-[#0B2A5B] tabular-nums focus:border-[#004B9B] focus:ring-2 focus:ring-blue-500/15 outline-none transition"
                       placeholder="1">
            </div>
        </div>
        <p class="text-[11px] text-slate-500 -mt-3">
            Angka <strong>Priority</strong> lebih kecil akan tampil lebih atas pada tabel & dropdown (contoh: <strong>1</strong> untuk jenjang paling tinggi seperti Guru Besar, Rektor, atau S3).
        </p>

        {{-- Khusus Jabatan Akademik (JAD): 2 Kolom Sejajar Sempurna --}}
        @if($category === 'jabatan_fungsional')
            <div class="p-4 sm:p-5 rounded-2xl bg-blue-50/50 border border-blue-200/80 space-y-4">
                <div>
                    <h3 class="text-xs font-extrabold text-[#0B2A5B]">Standar Acuan & Pengingat Kenaikan JAD</h3>
                    <p class="text-[11px] text-slate-600 mt-0.5">Digunakan sistem untuk menghitung kelayakan kenaikan JAD dan memunculkan notifikasi di Dashboard.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                    <div>
                        <label for="durasi_bulan" class="block text-xs font-bold text-[#0B2A5B] mb-1.5">
                            Standar Masa Jabatan
                        </label>
                        <div class="flex items-center h-10 rounded-xl border border-slate-300 bg-white overflow-hidden focus-within:border-[#004B9B] focus-within:ring-2 focus-within:ring-blue-500/15 transition">
                            <input id="durasi_bulan" type="number" min="1" max="600" name="durasi_bulan"
                                   value="{{ old('durasi_bulan', $item->durasi_bulan) }}"
                                   placeholder="36"
                                   class="flex-1 min-w-0 h-full px-3.5 bg-transparent border-0 text-sm font-bold text-slate-900 tabular-nums focus:outline-none focus:ring-0">
                            <span class="px-3 h-full flex items-center bg-slate-50 border-l border-slate-200 text-xs font-semibold text-slate-500 shrink-0">
                                bulan
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1.5 leading-relaxed">Misal: AA = 36 bln, Lektor = 36 bln, LK = 48 bln. Kosongkan jika Guru Besar.</p>
                    </div>

                    <div>
                        <label for="peringatan_hari" class="block text-xs font-bold text-[#0B2A5B] mb-1.5">
                            Pengingat Dashboard
                        </label>
                        <div class="flex items-center h-10 rounded-xl border border-slate-300 bg-white overflow-hidden focus-within:border-[#004B9B] focus-within:ring-2 focus-within:ring-blue-500/15 transition">
                            <input id="peringatan_hari" type="number" min="1" max="365" name="peringatan_hari"
                                   value="{{ old('peringatan_hari', $item->peringatan_hari ?? 30) }}"
                                   placeholder="30"
                                   class="flex-1 min-w-0 h-full px-3.5 bg-transparent border-0 text-sm font-bold text-slate-900 tabular-nums focus:outline-none focus:ring-0">
                            <span class="px-3 h-full flex items-center bg-slate-50 border-l border-slate-200 text-xs font-semibold text-slate-500 shrink-0">
                                hari sebelum
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1.5 leading-relaxed">Misal: 30 hari agar dosen yang 1 bulan lagi naik jabatan otomatis tampil di Dashboard.</p>
                    </div>
                </div>
            </div>
        @endif

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">
                @if($category === 'parameter')
                    Nilai Parameter <span class="text-rose-500">*</span>
                @else
                    Keterangan
                @endif
            </label>
            @if($category === 'parameter' && old('code', $item->code) === 'periode_aktif')
                <input type="month" name="description" value="{{ old('description', $item->description) }}" required
                       class="w-full h-10 px-3.5 rounded-xl border border-slate-300 bg-white text-sm font-bold text-[#0B2A5B] focus:border-[#004B9B] focus:ring-2 focus:ring-blue-500/15 outline-none transition">
                <p class="text-[11px] text-slate-500 mt-1.5">Pilih bulan & tahun aktif default sistem (format YYYY-MM).</p>
            @elseif($category === 'parameter')
                <input type="number" step="0.01" name="description" value="{{ old('description', $item->description) }}" required
                       class="w-full h-10 px-3.5 rounded-xl border border-slate-300 bg-white text-sm font-bold text-slate-900 tabular-nums focus:border-[#004B9B] focus:ring-2 focus:ring-blue-500/15 outline-none transition">
                <p class="text-[11px] text-slate-500 mt-1.5">Isi persentase (0–100) untuk BPJS, atau nominal Rupiah untuk <code>tarif_sks_kelebihan</code>.</p>
            @else
                <textarea name="description" rows="3"
                          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm text-slate-900 focus:border-[#004B9B] focus:ring-2 focus:ring-blue-500/15 outline-none transition"
                          placeholder="Tambahkan keterangan atau catatan opsional...">{{ old('description', $item->description) }}</textarea>
            @endif
        </div>

        @if($category === 'status_kepegawaian')
            <div class="p-4 rounded-xl bg-blue-50/60 border border-blue-200/70">
                <label class="inline-flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" name="is_bpjs_eligible" value="1" @checked(old('is_bpjs_eligible', $item->is_bpjs_eligible ?? true))
                           class="mt-0.5 rounded border-slate-300 text-[#004B9B] focus:ring-[#004B9B]">
                    <div>
                        <span class="block text-xs font-extrabold text-[#0B2A5B]">Wajib Iuran BPJS Otomatis</span>
                        <span class="block text-[11px] text-slate-600 mt-0.5">Jika dicentang, potongan BPJS Karyawan dan Iuran BPJS Yayasan akan dihitung otomatis saat input payroll.</span>
                    </div>
                </label>
            </div>
        @endif

        @if($category !== 'parameter')
            <div class="pt-1">
                <label class="inline-flex items-center gap-2.5 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active ?? true))
                           class="rounded border-slate-300 text-[#004B9B] focus:ring-[#004B9B]">
                    <span class="text-xs font-semibold text-slate-700">Status Aktif (tampil pada pilihan form pegawai)</span>
                </label>
            </div>
        @endif

        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
            <a href="{{ route('master-data.index', ['category' => $category]) }}"
               class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-600 transition">
                Batal
            </a>
            <button type="submit"
                    style="background-color: #004B9B; color: #FFFFFF;"
                    class="px-5 py-2.5 rounded-xl text-xs font-bold shadow-xs hover:opacity-95 transition cursor-pointer">
                Simpan Master Data
            </button>
        </div>
    </form>
</div>
@endsection