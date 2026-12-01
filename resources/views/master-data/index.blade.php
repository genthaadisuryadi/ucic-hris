@extends('layouts.app')

@section('title', 'Master Data — ' . ($categories[$category] ?? $category))
@section('page_title', 'Master Data Referensi')
@section('page_subtitle', 'Kelola struktur organisasi, kepegawaian, komponen penggajian, dan parameter tarif secara terstruktur')

@section('header_actions')
    <a href="{{ route('master-data.create', ['category' => $category]) }}"
       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#0B2A5B] hover:bg-blue-900 text-white text-xs font-bold shadow-xs transition">
        <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
        <span>Tambah {{ $categories[$category] ?? 'Data' }}</span>
    </a>
@endsection

@section('content')
@php
    $counts = \App\Models\MasterData::query()
        ->selectRaw('category, COUNT(*) as total')
        ->groupBy('category')
        ->pluck('total', 'category');

    $clusters = [
        [
            'title' => 'Organisasi & Akademik',
            'desc' => 'Struktur kampus & pendidikan',
            'keys' => ['fakultas', 'program_studi', 'unit', 'jenjang_pendidikan'],
        ],
        [
            'title' => 'Kepegawaian & Jabatan',
            'desc' => 'Status, JAD, struktural & SK',
            'keys' => ['status_kepegawaian', 'status_keaktifan', 'jabatan_fungsional', 'pangkat_golongan', 'jabatan_struktural', 'tugas_tambahan_fungsional', 'jenis_sk'],
        ],
        [
            'title' => 'Penggajian & Sistem',
            'desc' => 'Komponen & parameter tarif',
            'keys' => ['komponen_penggajian', 'parameter'],
        ],
    ];
@endphp

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    {{-- Panel Direktori Kiri (Menggantikan Tab Horizontal Menumpuk) --}}
    <div class="lg:col-span-4 xl:col-span-3 space-y-4">
        @foreach($clusters as $cluster)
            <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 shadow-2xs">
                <div class="px-2 pb-2 mb-2 border-b border-slate-100">
                    <div class="text-xs font-extrabold text-[#0B2A5B]">{{ $cluster['title'] }}</div>
                    <div class="text-[11px] text-slate-400">{{ $cluster['desc'] }}</div>
                </div>
                <div class="space-y-1">
                    @foreach($cluster['keys'] as $catKey)
                        @if(isset($categories[$catKey]))
                            @php $active = $catKey === $category; @endphp
                            <a href="{{ route('master-data.index', ['category' => $catKey]) }}"
                               class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold transition {{ $active ? 'bg-[#0B2A5B] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                <span class="truncate">{{ $categories[$catKey] }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums {{ $active ? 'bg-amber-400 text-[#0B2A5B]' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $counts[$catKey] ?? 0 }}
                                </span>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    {{-- Panel Konten Kanan --}}
    <div class="lg:col-span-8 xl:col-span-9 bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-base font-extrabold text-slate-900">{{ $categories[$category] ?? $category }}</h2>
                    <span class="px-2.5 py-0.5 rounded-full bg-blue-50 text-[#0B2A5B] text-xs font-bold tabular-nums">{{ $items->total() }} item</span>
                </div>
                @if($category === 'parameter')
                    <p class="text-xs text-amber-700 mt-1">Parameter tarif sistem tidak dapat dihapus agar riwayat kalkulasi payroll tetap konsisten.</p>
                @elseif($category === 'status_kepegawaian')
                    <p class="text-xs text-slate-500 mt-1">Centang kelayakan BPJS menentukan apakah pegawai berstatus tersebut dihitung potongan & iuran BPJS otomatis.</p>
                @endif
            </div>

            <form method="GET" action="{{ route('master-data.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="category" value="{{ $category }}">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari kode atau nama..."
                       class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs w-52 focus:border-[#0B2A5B] outline-none">
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">Cari</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-bold">
                    <tr>
                        <th class="px-5 py-3 text-left">Kode</th>
                        <th class="px-5 py-3 text-left">Nama / Label</th>
                        @if($category === 'program_studi')
                            <th class="px-5 py-3 text-left">Fakultas Induk</th>
                        @endif
                        @if($category === 'status_kepegawaian')
                            <th class="px-5 py-3 text-center">Kelayakan BPJS</th>
                        @endif
                        <th class="px-5 py-3 text-left">{{ $category === 'parameter' ? 'Nilai Aktif' : 'Keterangan' }}</th>
                        <th class="px-5 py-3 text-center">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $item)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-3.5 font-mono font-bold text-[#0B2A5B] whitespace-nowrap">{{ $item->code ?: '—' }}</td>
                            <td class="px-5 py-3.5 font-bold text-slate-900">{{ $item->name }}</td>
                            @if($category === 'program_studi')
                                <td class="px-5 py-3.5 text-slate-600">{{ $item->parent?->name ?? '—' }}</td>
                            @endif
                            @if($category === 'status_kepegawaian')
                                <td class="px-5 py-3.5 text-center">
                                    @if($item->is_bpjs_eligible)
                                        <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 font-bold">Wajib BPJS</span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-500 font-semibold">Non-BPJS</span>
                                    @endif
                                </td>
                            @endif
                            <td class="px-5 py-3.5 text-slate-600">
                                @if($category === 'parameter')
                                    <span class="px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 font-extrabold text-amber-900 tabular-nums">
                                        @if($item->code === 'tarif_sks_kelebihan')
                                            Rp {{ number_format((float) $item->description, 0, ',', '.') }}
                                        @elseif($item->code === 'periode_aktif')
                                            {{ $item->description }}
                                        @else
                                            {{ $item->description }}%
                                        @endif
                                    </span>
                                @else
                                    {{ $item->description ?: '—' }}
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="px-2.5 py-1 rounded-full font-bold {{ $item->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1.5">
                                <a href="{{ route('master-data.edit', $item) }}"
                                   class="inline-flex px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold transition">Edit</a>

                                {{-- Tombol Hapus disembunyikan pada tab parameter sesuai PRD --}}
                                @if($category !== 'parameter')
                                    <form action="{{ route('master-data.destroy', $item) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Hapus data {{ addslashes($item->name) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold transition cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-slate-400">Belum ada data pada kategori ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($items->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">
                {{ $items->links() }}
            </div>
        @endif
    </div>
</div>
@endsection