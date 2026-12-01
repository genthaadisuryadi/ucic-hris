@extends('layouts.app')

@section('title', ($item->exists ? 'Edit' : 'Tambah') . ' ' . $categoryLabel)
@section('page_title', ($item->exists ? 'Edit ' : 'Tambah ') . $categoryLabel)
@section('page_subtitle', 'Perubahan master data tercatat otomatis pada Audit Log')

@section('header_actions')
    <a href="{{ route('master-data.index', ['category' => $category]) }}"
       class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700">
        ← Kembali
    </a>
@endsection

@section('content')
<div class="max-w-2xl bg-white rounded-2xl border border-slate-200/90 p-6 sm:p-8 shadow-2xs">
    <form method="POST" action="{{ $item->exists ? route('master-data.update', $item) : route('master-data.store') }}" class="space-y-5">
        @csrf
        @if($item->exists)
            @method('PUT')
        @endif
        <input type="hidden" name="category" value="{{ $category }}">

        @if($category === 'program_studi')
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Fakultas Induk <span class="text-rose-500">*</span></label>
                <select name="parent_id" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-[#0B2A5B] outline-none">
                    <option value="">-- Pilih Fakultas --</option>
                    @foreach($fakultasList as $f)
                        <option value="{{ $f->id }}" @selected(old('parent_id', $item->parent_id) == $f->id)>{{ $f->name }} ({{ $f->code }})</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                    Kode {{ $category === 'parameter' ? '(snake_case)' : '' }}
                    @if($category === 'parameter') <span class="text-rose-500">*</span> @endif
                </label>
                <input type="text" name="code" value="{{ old('code', $item->code) }}"
                       @if($category === 'parameter' && $item->exists) readonly class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-100 text-sm font-mono text-slate-600" @else class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm font-mono focus:border-[#0B2A5B] outline-none" @endif
                       placeholder="{{ $category === 'parameter' ? 'contoh_parameter' : 'Kode singkat' }}">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Nama / Label <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $item->name) }}" required
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-[#0B2A5B] outline-none"
                       placeholder="Nama referensi">
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                @if($category === 'parameter')
                    Nilai Parameter <span class="text-rose-500">*</span>
                @else
                    Keterangan
                @endif
            </label>
            @if($category === 'parameter' && old('code', $item->code) === 'periode_aktif')
                <input type="month" name="description" value="{{ old('description', $item->description) }}" required
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm font-bold text-[#0B2A5B] focus:border-[#0B2A5B] outline-none">
                <p class="text-[11px] text-slate-500 mt-1">Pilih bulan & tahun aktif default sistem (format YYYY-MM).</p>
            @elseif($category === 'parameter')
                <input type="number" step="0.01" name="description" value="{{ old('description', $item->description) }}" required
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm tabular-nums focus:border-[#0B2A5B] outline-none">
                <p class="text-[11px] text-slate-500 mt-1">Isi persentase (0–100) untuk iuran BPJS, atau nominal Rupiah untuk <code>tarif_sks_kelebihan</code>.</p>
            @else
                <textarea name="description" rows="3" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-[#0B2A5B] outline-none" placeholder="Catatan opsional...">{{ old('description', $item->description) }}</textarea>
            @endif
        </div>

        @if($category === 'status_kepegawaian')
            <div class="p-4 rounded-xl bg-blue-50/70 border border-blue-100">
                <label class="inline-flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" name="is_bpjs_eligible" value="1" @checked(old('is_bpjs_eligible', $item->is_bpjs_eligible ?? true))
                           class="mt-0.5 rounded border-slate-300 text-[#0B2A5B] focus:ring-[#0B2A5B]">
                    <div>
                        <span class="block text-sm font-bold text-[#0B2A5B]">Wajib Iuran BPJS Otomatis</span>
                        <span class="block text-xs text-slate-600">Jika dicentang, potongan BPJS Karyawan dan Iuran BPJS Yayasan akan dihitung otomatis saat input payroll.</span>
                    </div>
                </label>
            </div>
        @endif

        @if($category !== 'parameter')
            <div>
                <label class="inline-flex items-center gap-2.5 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active ?? true))
                           class="rounded border-slate-300 text-[#0B2A5B] focus:ring-[#0B2A5B]">
                    <span class="text-sm font-semibold text-slate-700">Status Aktif (tampil pada pilihan form pegawai)</span>
                </label>
            </div>
        @endif

        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="{{ route('master-data.index', ['category' => $category]) }}"
               class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50">Batal</a>
            <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-[#0B2A5B] hover:bg-blue-900 text-white text-xs font-bold shadow-sm cursor-pointer">
                Simpan Master Data
            </button>
        </div>
    </form>
</div>
@endsection