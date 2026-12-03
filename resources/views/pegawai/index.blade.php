@extends('layouts.app')

@section('title', 'Data Pegawai & Payroll')
@section('page_title', 'Data Pegawai & Payroll')
@section('page_subtitle', 'Manajemen biodata Dosen & Tendik, komponen penghasilan, potongan, serta salin periode bulanan')

@section('header_actions')
    <div class="flex items-center gap-2">
        <button type="button" @click="$dispatch('open-clone-modal')"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 cursor-pointer">
            <span>Salin Periode</span>
        </button>

        <a href="{{ route('pegawai.export-excel', ['periode' => $periode, 'jenis_pegawai' => $jenis, 'search' => $search]) }}"
           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
            <span>Export</span>
        </a>

        <a href="{{ route('pegawai.create') }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-[#004B9B] hover:bg-[#0B2A5B] text-white text-xs font-bold shadow-2xs">
            <span>+ Tambah Pegawai</span>
        </a>
    </div>
@endsection

@section('content')
@php
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');

    $reviewBadgeStyles = [
        'DRAFT' => 'bg-slate-100 border-slate-200 text-slate-700',
        'DIAJUKAN' => 'bg-amber-50 border-amber-200 text-amber-800',
        'DISETUJUI' => 'bg-blue-50 border-blue-200 text-blue-700',
        'DITOLAK' => 'bg-rose-50 border-rose-200 text-rose-700',
        'DITERAPKAN' => 'bg-emerald-50 border-emerald-200 text-emerald-700',
    ];
@endphp

<div x-data="{ cloneOpen: false }" @open-clone-modal.window="cloneOpen = true" class="space-y-4">
    <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden">
        {{-- Underline Tabs + Inline Search Toolbar --}}
        <div class="px-5 pt-3 border-b border-slate-200/80 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex items-center gap-6">
                @foreach(['' => 'Semua Pegawai', 'DOSEN' => 'Dosen', 'TENDIK' => 'Tenaga Kependidikan'] as $val => $lbl)
                    <a href="{{ route('pegawai.index', array_filter(['periode' => $periode, 'jenis_pegawai' => $val, 'search' => $search])) }}"
                       class="pb-3 text-xs sm:text-sm border-b-2 transition {{ $jenis === $val ? 'border-[#004B9B] text-[#0B2A5B] font-bold' : 'border-transparent text-slate-500 hover:text-slate-800 font-medium' }}">
                        {{ $lbl }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('pegawai.index') }}" class="pb-2.5 flex flex-wrap items-center gap-2">
                <input type="hidden" name="jenis_pegawai" value="{{ $jenis }}">
                <select name="periode" onchange="this.form.submit()" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-bold text-[#0B2A5B] outline-none">
                    <option value="">Semua Periode</option>
                    @foreach($availablePeriodes as $per)
                        <option value="{{ $per }}" @selected($periode === $per)>Periode {{ $per }}</option>
                    @endforeach
                </select>
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, NIP, atau NIDN..."
                       class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs w-52 focus:border-[#004B9B] outline-none">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">Cari</button>
            </form>
        </div>

        {{-- Hairline Table --}}
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50/70 text-[11px] text-slate-400 uppercase tracking-wider font-semibold">
                    <tr>
                        <th class="px-5 py-3 text-left">Pegawai</th>
                        <th class="px-4 py-3 text-left">Periode & Jenis</th>
                        <th class="px-4 py-3 text-left">Penempatan</th>
                        <th class="px-4 py-3 text-left">Status & Masa Kerja</th>
                        <th class="px-4 py-3 text-right">Total Penghasilan</th>
                        <th class="px-4 py-3 text-right">Take-Home Pay</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pegawais as $p)
                        @php
                            $revStatus = $p->review_status;
                            $revBadgeClass = $reviewBadgeStyles[$revStatus] ?? 'bg-slate-100 border-slate-200 text-slate-700';
                        @endphp
                        <tr class="hover:bg-slate-50/90 transition">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('pegawai.show', $p) }}" class="font-bold text-slate-900 hover:text-[#004B9B]">{{ $p->nama }}</a>
                                <div class="text-[11px] text-slate-400 font-mono mt-0.5">
                                    {{ $p->nip_nik_yayasan }} @if($p->nidn_nidk_nuptk) · {{ $p->nidn_nidk_nuptk }} @endif
                                </div>
                                @if($revStatus)
                                    <span class="mt-1.5 inline-flex items-center px-2.5 py-0.5 rounded-full border text-[10px] font-bold tracking-tight {{ $revBadgeClass }}">
                                        Peninjauan: {{ $revStatus }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="font-bold text-slate-800 tabular-nums">{{ $p->periode }}</div>
                                <span class="inline-flex mt-0.5 px-1.5 py-0.5 rounded text-[10px] font-bold {{ $p->jenis_pegawai === 'DOSEN' ? 'bg-blue-50 text-[#004B9B]' : 'bg-amber-50 text-amber-700' }}">
                                    {{ $p->jenis_pegawai }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                @if($p->jenis_pegawai === 'DOSEN')
                                    <div class="font-medium text-slate-800">{{ $p->fakultas ?? '-' }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $p->program_studi ?? '-' }}</div>
                                @else
                                    <div class="font-medium text-slate-800">{{ $p->unit ?? '-' }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $p->jabatan_struktural ?? 'Staf' }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded border text-[10px] font-bold {{ strtolower((string)$p->status_keaktifan) === 'aktif' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-slate-50 text-slate-500' }}">
                                    {{ $p->status_keaktifan ?? '-' }}
                                </span>
                                <span class="ml-1 text-[11px] font-medium text-slate-600">{{ $p->status_kepegawaian }}</span>
                                <div class="text-[11px] text-slate-400 mt-0.5">{{ $p->masa_kerja ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-right tabular-nums">
                                <div class="font-semibold text-slate-800">{{ $rp($p->total_penghasilan) }}</div>
                                @if($p->jenis_pegawai === 'DOSEN' && (float)$p->total_serdos > 0)
                                    <div class="text-[10px] text-amber-600">SERDOS {{ $rp($p->total_serdos) }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right tabular-nums">
                                <div class="font-extrabold text-[#0B2A5B]">{{ $rp($p->take_home_pay) }}</div>
                                <div class="text-[10px] text-slate-400">Biaya: {{ $rp($p->total_biaya_pegawai) }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('pegawai.show', $p) }}" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:border-[#004B9B] hover:text-[#004B9B] text-slate-600 font-semibold">Detail</a>
                                    <a href="{{ route('pegawai.edit', $p) }}" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-blue-50 text-[#004B9B] font-semibold">Edit</a>
                                    <a href="{{ route('pegawai.slip-pdf', $p) }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold">PDF</a>
                                    <form action="{{ route('pegawai.destroy', $p) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Hapus data {{ addslashes($p->nama) }} periode {{ $p->periode }}?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg hover:bg-rose-50 text-rose-600 font-semibold cursor-pointer">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-12 text-center text-slate-400">Belum ada data pegawai yang cocok dengan filter saat ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($pegawais->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100">{{ $pegawais->links() }}</div>
        @endif
    </div>

    {{-- Modal Salin Periode --}}
    <div x-show="cloneOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="cloneOpen = false" class="fixed inset-0 bg-slate-900/35 backdrop-blur-xs"></div>
        <div class="relative z-10 w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900">Salin Data Payroll Antar Periode</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Duplikasi pegawai aktif & hitung ulang masa kerja otomatis</p>
                </div>
                <button @click="cloneOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>
            <form action="{{ route('pegawai.clone-period') }}" method="POST" class="p-5 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Periode Sumber</label>
                    <select name="source_periode" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-bold text-slate-800">
                        @foreach($availablePeriodes as $per)
                            <option value="{{ $per }}">{{ $per }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Periode Tujuan (YYYY-MM)</label>
                    <input type="month" name="target_periode" value="{{ now()->addMonth()->format('Y-m') }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-bold text-[#0B2A5B]">
                </div>
                <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" @click="cloneOpen = false" class="px-4 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#004B9B] hover:bg-[#0B2A5B] text-white text-xs font-bold cursor-pointer">Jalankan Salin</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection