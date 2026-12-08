@extends('layouts.app')

@section('title', 'Master Data — ' . ($categories[$category] ?? $category))
@section('page_title', 'Master Data Referensi')
@section('page_subtitle', 'Kelola struktur organisasi, kepegawaian, urutan priority jenjang, standar masa JAD, komponen penggajian, dan parameter tarif')

@section('header_actions')
    <a href="{{ route('master-data.create', ['category' => $category]) }}"
       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#004B9B] hover:bg-[#0B2A5B] text-white text-xs font-bold shadow-xs transition">
        <span>+ Tambah {{ $categories[$category] ?? 'Data' }}</span>
    </a>
@endsection

@section('content')
@php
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

<div class="space-y-4">
    {{-- Pemilih Kategori Mobile --}}
    <div class="lg:hidden bg-white rounded-2xl border border-slate-200/90 p-3.5 shadow-2xs">
        <label for="mobile-master-category" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Pilih Kategori Master Data</label>
        <select id="mobile-master-category"
                data-base-url="{{ route('master-data.index') }}"
                onchange="window.location.href = this.dataset.baseUrl + '?category=' + encodeURIComponent(this.value)"
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm font-bold text-[#0B2A5B] outline-none">
            @foreach($clusters as $cluster)
                <optgroup label="{{ $cluster['title'] }}">
                    @foreach($cluster['keys'] as $catKey)
                        @if(isset($categories[$catKey]))
                            <option value="{{ $catKey }}" @selected($catKey === $category)>
                                {{ $categories[$catKey] }} ({{ $counts[$catKey] ?? 0 }})
                            </option>
                        @endif
                    @endforeach
                </optgroup>
            @endforeach
        </select>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Panel Direktori Kiri Desktop --}}
        <div class="hidden lg:block lg:col-span-4 xl:col-span-3 lg:sticky lg:top-20 space-y-4">
            @foreach($clusters as $cluster)
                <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5">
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
        <div class="lg:col-span-8 xl:col-span-9 bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-extrabold text-slate-900">{{ $categories[$category] ?? $category }}</h2>
                        <span class="px-2.5 py-0.5 rounded-full bg-blue-50 text-[#004B9B] text-xs font-bold tabular-nums">{{ $items->total() }} item</span>
                    </div>
                    @if($category === 'jabatan_fungsional')
                        <p class="text-xs text-slate-500 mt-1">Priority 1 = jenjang tertinggi (misal Guru Besar). Atur juga standar masa jabatan (bulan) & batas pengingat Dashboard.</p>
                    @elseif($category === 'parameter')
                        <p class="text-xs text-amber-700 mt-1">Parameter tarif sistem tidak dapat dihapus agar riwayat kalkulasi payroll tetap konsisten.</p>
                    @elseif($category === 'status_kepegawaian')
                        <p class="text-xs text-slate-500 mt-1">Centang kelayakan BPJS menentukan perhitungan otomatis potongan & iuran BPJS. Diurutkan otomatis berdasarkan Priority.</p>
                    @else
                        <p class="text-xs text-slate-500 mt-1">Data diurutkan otomatis berdasarkan <strong>Priority</strong> terkecil ke terbesar (1 = posisi paling atas pada tampilan & dropdown).</p>
                    @endif
                </div>

                <form method="GET" action="{{ route('master-data.index') }}" class="flex items-center gap-2">
                    <input type="hidden" name="category" value="{{ $category }}">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari kode atau nama..."
                           class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs w-52 focus:border-[#004B9B] outline-none">
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">Cari</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-xs">
                    <thead class="bg-slate-50/80 text-slate-400 uppercase tracking-wider font-semibold text-[11px]">
                        <tr>
                            <th class="px-4 py-3 text-center">Priority</th>
                            <th class="px-5 py-3 text-left">Kode</th>
                            <th class="px-5 py-3 text-left">Nama / Label</th>
                            @if($category === 'program_studi')
                                <th class="px-5 py-3 text-left">Fakultas Induk</th>
                            @endif
                            @if($category === 'jabatan_fungsional')
                                <th class="px-5 py-3 text-left">Standar Masa & Pengingat</th>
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
                                <td class="px-4 py-3.5 text-center whitespace-nowrap" data-sort-value="{{ $item->priority }}">
                                    <span class="inline-flex items-center justify-center min-w-[28px] px-2 py-0.5 rounded-lg bg-slate-100 text-[#0B2A5B] font-extrabold tabular-nums">
                                        {{ $item->priority }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 font-mono font-bold text-[#0B2A5B] whitespace-nowrap">{{ $item->code ?: '—' }}</td>
                                <td class="px-5 py-3.5 font-bold text-slate-900">{{ $item->name }}</td>
                                @if($category === 'program_studi')
                                    <td class="px-5 py-3.5 text-slate-600">{{ $item->parent?->name ?? '—' }}</td>
                                @endif
                                @if($category === 'jabatan_fungsional')
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        @if($item->durasi_bulan)
                                            <span class="inline-flex px-2 py-0.5 rounded-md bg-blue-50 text-[#004B9B] font-bold tabular-nums">
                                                {{ $item->durasi_bulan }} bln
                                            </span>
                                            <span class="ml-1 inline-flex px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 font-bold tabular-nums">
                                                Pengingat H-{{ $item->peringatan_hari ?? 30 }} hari
                                            </span>
                                        @else
                                            <span class="text-slate-400 italic">Jenjang Puncak</span>
                                        @endif
                                    </td>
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
                                       class="inline-flex px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-[#004B9B] font-bold transition">Edit</a>

                                    @if($category !== 'parameter')
                                        <form action="{{ route('master-data.destroy', $item) }}" method="POST" class="inline"
                                              data-confirm="Hapus data {{ $item->name }}?"
                                              onsubmit="return confirm(this.dataset.confirm)">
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
                                <td colspan="9" class="px-5 py-10 text-center text-slate-400">Belum ada data pada kategori ini.</td>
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
</div>
@endsection