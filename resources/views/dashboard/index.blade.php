@extends('layouts.app')

@section('title', 'Dashboard Eksekutif')
@section('page_title', 'Executive & Financial Command Center')
@section('page_subtitle', 'Ringkasan anggaran gaji, komposisi Dosen & Tendik, peninjauan gaji, dan rincian payroll periode ' . $selectedPeriode)

@section('header_actions')
    <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
        <input type="hidden" name="tab" value="{{ $activeTab }}">
        <select name="periode" onchange="this.form.submit()"
                class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-bold text-[#0B2A5B] focus:border-blue-600 focus:ring-2 focus:ring-blue-500/20 outline-none">
            @foreach($availablePeriodes as $per)
                <option value="{{ $per }}" @selected($per === $selectedPeriode)>Periode {{ $per }}</option>
            @endforeach
        </select>
        <a href="{{ route('pegawai.create') }}"
           class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#0B2A5B] hover:bg-blue-900 text-white text-xs font-bold shadow-xs transition">
            <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            <span>Input Pegawai</span>
        </a>
    </form>
@endsection

@section('content')
@php
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
@endphp

<div x-data="{
    activeTab: @js($activeTab),
    drawerOpen: false,
    selectedRow: null,
    openDetail(row) {
        this.selectedRow = row;
        this.drawerOpen = true;
    }
}" class="space-y-6">

    {{-- Baris 1: Hero KPI Finansial + SDM --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-4">
        {{-- Total Biaya Pegawai (Highlight Navy) --}}
        <div class="xl:col-span-2 rounded-2xl bg-[#0B2A5B] text-white p-5 shadow-md shadow-blue-950/15 relative overflow-hidden">
            <div class="absolute right-0 top-0 w-36 h-36 bg-amber-400/15 rounded-full -mr-10 -mt-10 blur-xl"></div>
            <div class="relative z-10 flex items-start justify-between gap-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-blue-200">Total Biaya Pegawai (Institusi)</p>
                    <p class="mt-2 text-2xl sm:text-3xl font-extrabold tabular-nums tracking-tight">{{ $rp($kpis['total_biaya_pegawai']['value']) }}</p>
                </div>
                @if($kpis['total_biaya_pegawai']['delta'] !== null)
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $kpis['total_biaya_pegawai']['delta'] >= 0 ? 'bg-amber-400/20 text-amber-300' : 'bg-emerald-400/20 text-emerald-200' }}">
                        {{ $kpis['total_biaya_pegawai']['delta'] >= 0 ? '+' : '' }}{{ $kpis['total_biaya_pegawai']['delta'] }}% MoM
                    </span>
                @endif
            </div>
            <div class="relative z-10 mt-4 pt-3.5 border-t border-white/15 grid grid-cols-3 gap-3 text-xs">
                <div>
                    <div class="text-blue-200/80">Internal (CIC)</div>
                    <div class="font-bold tabular-nums mt-0.5">{{ $rp($kpis['total_internal']['value']) }}</div>
                </div>
                <div>
                    <div class="text-blue-200/80">Total SERDOS</div>
                    <div class="font-bold text-amber-300 tabular-nums mt-0.5">{{ $rp($kpis['total_serdos']['value']) }}</div>
                </div>
                <div>
                    <div class="text-blue-200/80">Iuran Yayasan</div>
                    <div class="font-bold tabular-nums mt-0.5">{{ $rp($kpis['total_iuran_yayasan']['value']) }}</div>
                </div>
            </div>
        </div>

        {{-- Take-Home Pay --}}
        <div class="rounded-2xl bg-white border border-slate-200/90 p-5 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Take-Home Pay (THP)</p>
                <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75"/></svg>
                </span>
            </div>
            <div class="mt-3">
                <p class="text-xl font-extrabold text-slate-900 tabular-nums">{{ $rp($kpis['total_thp']['value']) }}</p>
                <p class="text-xs text-slate-500 mt-1">
                    @if($kpis['total_thp']['delta'] !== null)
                        <span class="font-bold {{ $kpis['total_thp']['delta'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $kpis['total_thp']['delta'] >= 0 ? '+' : '' }}{{ $kpis['total_thp']['delta'] }}%</span>
                        vs {{ $previousPeriodeCode }}
                    @else
                        Gaji bersih siap transfer
                    @endif
                </p>
            </div>
        </div>

        {{-- Total Potongan --}}
        <div class="rounded-2xl bg-white border border-slate-200/90 p-5 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Potongan</p>
                <span class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
            </div>
            <div class="mt-3">
                <p class="text-xl font-extrabold text-slate-900 tabular-nums">{{ $rp($kpis['total_potongan']['value']) }}</p>
                <p class="text-xs text-slate-500 mt-1">Bruto: <span class="font-semibold text-slate-700 tabular-nums">{{ $rp($kpis['total_bruto']['value']) }}</span></p>
            </div>
        </div>

        {{-- Komposisi SDM Aktif --}}
        <div class="rounded-2xl bg-white border border-slate-200/90 p-5 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Pegawai Periode Ini</p>
                <span class="w-8 h-8 rounded-xl bg-blue-50 text-[#0B2A5B] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/></svg>
                </span>
            </div>
            <div class="mt-3">
                <p class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $kpis['total_pegawai'] }} <span class="text-xs font-semibold text-slate-400">Orang</span></p>
                <div class="mt-2 flex items-center gap-2 text-xs font-semibold">
                    <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700">{{ $kpis['total_dosen'] }} Dosen</span>
                    <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700">{{ $kpis['total_tendik'] }} Tendik</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Baris 2: Grafik Analitik + Ringkasan Rencana Peninjauan Gaji --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Grafik Beban Biaya per Fakultas & Unit --}}
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Distribusi Biaya per Fakultas & Unit</h2>
                    <p class="text-xs text-slate-500">Total biaya institusi (Bruto + Iuran Yayasan)</p>
                </div>
            </div>
            <div class="h-60">
                <canvas id="costDistributionChart"></canvas>
            </div>
        </div>

        {{-- Grafik Status Kepegawaian & Jenjang --}}
        <div class="lg:col-span-3 bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs flex flex-col">
            <div class="mb-4">
                <h2 class="text-sm font-extrabold text-slate-900">Status Kepegawaian</h2>
                <p class="text-xs text-slate-500">Komposisi SDM aktif</p>
            </div>
            <div class="h-44 flex items-center justify-center">
                <canvas id="statusDistributionChart"></canvas>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap gap-1.5">
                @foreach($byJenjang as $j)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold">
                        {{ $j->label }}: <strong class="text-[#0B2A5B]">{{ $j->jumlah }}</strong>
                    </span>
                @endforeach
            </div>
        </div>

        {{-- Ringkasan Rencana Peninjauan Gaji (SRS) --}}
        <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900">Rencana Peninjauan Gaji</h2>
                        <p class="text-xs text-slate-500">Pipeline persetujuan perubahan gaji</p>
                    </div>
                    <a href="{{ route('peninjauan-gaji.index') }}" class="text-xs font-bold text-blue-700 hover:underline">Kelola →</a>
                </div>

                <div class="grid grid-cols-5 gap-2 text-center mb-4">
                    @php
                        $reviewMeta = [
                            'DRAFT' => ['label' => 'Draft', 'cls' => 'bg-slate-100 text-slate-700'],
                            'DIAJUKAN' => ['label' => 'Diajukan', 'cls' => 'bg-amber-50 text-amber-700 border border-amber-200'],
                            'DISETUJUI' => ['label' => 'Disetujui', 'cls' => 'bg-blue-50 text-blue-700 border border-blue-200'],
                            'DITOLAK' => ['label' => 'Ditolak', 'cls' => 'bg-rose-50 text-rose-700'],
                            'DITERAPKAN' => ['label' => 'Terap', 'cls' => 'bg-emerald-50 text-emerald-700'],
                        ];
                    @endphp
                    @foreach($reviewMeta as $stKey => $meta)
                        <a href="{{ route('peninjauan-gaji.index', ['status' => $stKey]) }}"
                           class="p-2 rounded-xl {{ $meta['cls'] }} hover:opacity-90 transition">
                            <div class="text-lg font-extrabold tabular-nums">{{ $reviewSummary[$stKey] ?? 0 }}</div>
                            <div class="text-[10px] font-bold uppercase tracking-tight">{{ $meta['label'] }}</div>
                        </a>
                    @endforeach
                </div>

                {{-- Kenaikan Gaji Terakhir --}}
                <div class="pt-3 border-t border-slate-100">
                    <div class="text-xs font-bold text-slate-700 mb-2.5">Kenaikan Gaji Terakhir</div>
                    @forelse($recentRaises->take(3) as $raise)
                        <div class="flex items-center justify-between py-2 border-b border-slate-100 last:border-0 text-xs">
                            <div class="min-w-0 pr-2">
                                <div class="font-bold text-slate-800 truncate">{{ $raise['nama'] }}</div>
                                <div class="text-[11px] text-slate-500 truncate">{{ $raise['alasan'] ?? 'Penyesuaian gaji' }} ({{ $raise['periode_berlaku'] ?? '-' }})</div>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="inline-flex px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold tabular-nums">
                                    +{{ $raise['persentase'] ?? 0 }}%
                                </span>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 italic py-2">Belum ada riwayat penerapan kenaikan gaji.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Baris 3: Eksplorasi Rincian Payroll Dosen & Tendik Interaktif --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    @click="activeTab = 'DOSEN'"
                    :class="activeTab === 'DOSEN' ? 'bg-[#0B2A5B] text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer"
                >
                    Dosen ({{ $dosenRows->count() }})
                </button>
                <button
                    type="button"
                    @click="activeTab = 'TENDIK'"
                    :class="activeTab === 'TENDIK' ? 'bg-[#0B2A5B] text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer"
                >
                    Tenaga Kependidikan ({{ $tendikRows->count() }})
                </button>
            </div>

            <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="periode" value="{{ $selectedPeriode }}">
                <input type="hidden" name="tab" :value="activeTab">

                <select name="fakultas_id" x-show="activeTab === 'DOSEN'" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-700">
                    <option value="">Semua Fakultas</option>
                    @foreach($fakultasOptions as $f)
                        <option value="{{ $f->id }}" @selected(request('fakultas_id') == $f->id)>{{ $f->name }}</option>
                    @endforeach
                </select>

                <select name="unit_id" x-show="activeTab === 'TENDIK'" x-cloak class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-700">
                    <option value="">Semua Unit Kerja</option>
                    @foreach($unitOptions as $u)
                        <option value="{{ $u->id }}" @selected(request('unit_id') == $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>

                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama / NIP / NIDN..."
                       class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs w-48 focus:border-blue-600 outline-none">

                <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">Filter</button>
                <a href="{{ route('laporan.export-excel', ['periode' => $selectedPeriode]) }}"
                   class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Export Excel</a>
            </form>
        </div>

        {{-- Tabel Dosen --}}
        <div x-show="activeTab === 'DOSEN'" class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50/90 text-slate-500 uppercase tracking-wider font-bold">
                    <tr>
                        <th class="px-4 py-3 text-left">Dosen & Prodi</th>
                        <th class="px-4 py-3 text-left">Masa Kerja</th>
                        <th class="px-4 py-3 text-right">Internal (CIC)</th>
                        <th class="px-4 py-3 text-right">SERDOS</th>
                        <th class="px-4 py-3 text-right">Total Bruto</th>
                        <th class="px-4 py-3 text-right">Potongan</th>
                        <th class="px-4 py-3 text-right">Take-Home Pay</th>
                        <th class="px-4 py-3 text-right">Biaya Institusi</th>
                        <th class="px-4 py-3 text-center">Rincian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($dosenRows as $row)
                        <tr class="hover:bg-blue-50/40 transition">
                            <td class="px-4 py-3">
                                <a href="{{ route('pegawai.show', $row) }}" class="font-bold text-slate-900 hover:text-blue-700">{{ $row->nama }}</a>
                                <div class="text-[11px] text-slate-500">{{ $row->program_studi ?? '-' }} · {{ $row->jabatan_fungsional ?? '-' }} · {{ $row->status_kepegawaian }}</div>
                            </td>
                            <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $row->masa_kerja ?? '-' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-700">{{ $rp($row->total_penghasilan_internal) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums font-semibold text-amber-700">{{ $rp($row->total_serdos) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums font-semibold text-slate-800">{{ $rp($row->total_penghasilan) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-rose-600">{{ $rp($row->total_potongan) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums font-extrabold text-emerald-700">{{ $rp($row->take_home_pay) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums font-bold text-[#0B2A5B]">{{ $rp($row->total_biaya_pegawai) }}</td>
                            <td class="px-4 py-3 text-center">
                                <button type="button" @click="openDetail(@js($row))"
                                        class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-[#0B2A5B] hover:text-white text-slate-700 font-bold transition cursor-pointer">
                                    Bedah
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-8 text-center text-slate-400">Tidak ada data Dosen pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Tabel Tendik --}}
        <div x-show="activeTab === 'TENDIK'" x-cloak class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50/90 text-slate-500 uppercase tracking-wider font-bold">
                    <tr>
                        <th class="px-4 py-3 text-left">Tendik & Unit Kerja</th>
                        <th class="px-4 py-3 text-left">Masa Kerja</th>
                        <th class="px-4 py-3 text-right">Gaji Pokok</th>
                        <th class="px-4 py-3 text-right">Total Bruto</th>
                        <th class="px-4 py-3 text-right">Potongan</th>
                        <th class="px-4 py-3 text-right">Take-Home Pay</th>
                        <th class="px-4 py-3 text-right">Iuran Yayasan</th>
                        <th class="px-4 py-3 text-right">Biaya Institusi</th>
                        <th class="px-4 py-3 text-center">Rincian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tendikRows as $row)
                        <tr class="hover:bg-blue-50/40 transition">
                            <td class="px-4 py-3">
                                <a href="{{ route('pegawai.show', $row) }}" class="font-bold text-slate-900 hover:text-blue-700">{{ $row->nama }}</a>
                                <div class="text-[11px] text-slate-500">{{ $row->unit ?? '-' }} · {{ $row->jabatan_struktural ?? '-' }} · {{ $row->status_kepegawaian }}</div>
                            </td>
                            <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $row->masa_kerja ?? '-' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-700">{{ $rp($row->gaji_pokok) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums font-semibold text-slate-800">{{ $rp($row->total_penghasilan) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-rose-600">{{ $rp($row->total_potongan) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums font-extrabold text-emerald-700">{{ $rp($row->take_home_pay) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-600">{{ $rp($row->total_iuran_yayasan) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums font-bold text-[#0B2A5B]">{{ $rp($row->total_biaya_pegawai) }}</td>
                            <td class="px-4 py-3 text-center">
                                <button type="button" @click="openDetail(@js($row))"
                                        class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-[#0B2A5B] hover:text-white text-slate-700 font-bold transition cursor-pointer">
                                    Bedah
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-8 text-center text-slate-400">Tidak ada data Tenaga Kependidikan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Baris 4: Widget Audit Trail Aktivitas Sistem (10 Terbaru) --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900">Audit Trail Aktivitas Terbaru</h2>
                <p class="text-xs text-slate-500">10 pencatatan perubahan data terakhir (append-only)</p>
            </div>
            <a href="{{ route('audit-logs.index') }}" class="text-xs font-bold text-blue-700 hover:underline">Lihat Semua Log →</a>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($recentLogs as $log)
                <div class="py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                    <div class="flex items-start gap-3">
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-bold uppercase text-[10px] shrink-0 mt-0.5">{{ $log->module }}</span>
                        <div>
                            <span class="font-bold text-slate-900">{{ $log->user?->name ?? 'Sistem' }}</span>
                            <span class="text-slate-600">— {{ $log->activity }}</span>
                            @if($log->details)
                                <div class="text-[11px] text-slate-400 mt-0.5">{{ $log->details }}</div>
                            @endif
                        </div>
                    </div>
                    <div class="text-[11px] text-slate-400 shrink-0 tabular-nums">{{ $log->created_at->format('d M Y H:i') }}</div>
                </div>
            @empty
                <p class="text-xs text-slate-400 py-4 text-center">Belum ada catatan audit.</p>
            @endforelse
        </div>
    </div>

    {{-- Slide-Over Drawer Rincian Komponen & JSON --}}
    <div x-show="drawerOpen" x-cloak class="fixed inset-0 z-50 flex justify-end">
        <div @click="drawerOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
        <div class="relative z-10 w-full max-w-lg bg-white h-full shadow-2xl flex flex-col overflow-hidden">
            <div class="p-5 bg-[#0B2A5B] text-white flex items-start justify-between">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-amber-300" x-text="selectedRow?.jenis_pegawai + ' · Periode ' + selectedRow?.periode"></div>
                    <h3 class="text-lg font-extrabold mt-0.5" x-text="selectedRow?.nama"></h3>
                    <p class="text-xs text-blue-200 mt-0.5" x-text="'NIP: ' + (selectedRow?.nip_nik_yayasan || '-') + ' · Masa Kerja: ' + (selectedRow?.masa_kerja || '-')"></p>
                </div>
                <button @click="drawerOpen = false" class="p-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white">✕</button>
            </div>

            <div class="flex-1 overflow-y-auto p-5 space-y-5 text-xs" x-show="selectedRow">
                <div class="grid grid-cols-2 gap-3">
                    <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200">
                        <div class="text-emerald-700 font-semibold">Take-Home Pay</div>
                        <div class="text-base font-extrabold text-emerald-900 tabular-nums mt-0.5" x-text="window.formatRupiah(selectedRow?.take_home_pay)"></div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-blue-50 border border-blue-200">
                        <div class="text-blue-700 font-semibold">Total Biaya Pegawai</div>
                        <div class="text-base font-extrabold text-[#0B2A5B] tabular-nums mt-0.5" x-text="window.formatRupiah(selectedRow?.total_biaya_pegawai)"></div>
                    </div>
                </div>

                <div>
                    <h4 class="font-extrabold text-slate-900 uppercase tracking-wider text-[11px] mb-2">Rincian Penghasilan</h4>
                    <div class="rounded-xl border border-slate-200 divide-y divide-slate-100">
                        <div class="px-3.5 py-2 flex justify-between"><span>Gaji Pokok</span><span class="font-bold tabular-nums" x-text="window.formatRupiah(selectedRow?.gaji_pokok)"></span></div>
                        <div class="px-3.5 py-2 flex justify-between"><span>Tunjangan Fungsional</span><span class="font-bold tabular-nums" x-text="window.formatRupiah(selectedRow?.tunj_fungsional)"></span></div>
                        <div class="px-3.5 py-2 flex justify-between"><span>Tunjangan Struktural</span><span class="font-bold tabular-nums" x-text="window.formatRupiah(selectedRow?.tunj_struktural)"></span></div>
                        <div class="px-3.5 py-2 flex justify-between"><span>Tunjangan Kos & Kehadiran</span><span class="font-bold tabular-nums" x-text="window.formatRupiah(Number(selectedRow?.tunj_kos || 0) + Number(selectedRow?.tunj_kehadiran || 0))"></span></div>
                        <template x-if="selectedRow?.jenis_pegawai === 'DOSEN'">
                            <div>
                                <div class="px-3.5 py-2 flex justify-between border-t border-slate-100"><span>Honor Kelebihan Mengajar (<span x-text="selectedRow?.kelebihan_mengajar_sks || 0"></span> SKS)</span><span class="font-bold tabular-nums" x-text="window.formatRupiah(selectedRow?.honor_kelebihan_mengajar)"></span></div>
                                <div class="px-3.5 py-2 flex justify-between border-t border-slate-100"><span>Honor Bimbingan & Penguji</span><span class="font-bold tabular-nums" x-text="window.formatRupiah(selectedRow?.honor_bimbingan_penguji)"></span></div>
                                <div class="px-3.5 py-2 flex justify-between border-t border-slate-100 bg-amber-50/70"><span class="font-bold text-amber-900">Tunjangan SERDOS</span><span class="font-extrabold text-amber-800 tabular-nums" x-text="window.formatRupiah(selectedRow?.total_serdos)"></span></div>
                            </div>
                        </template>
                        <div class="px-3.5 py-2 flex justify-between"><span>Tunjangan Lain</span><span class="font-bold tabular-nums" x-text="window.formatRupiah(selectedRow?.tunj_lain)"></span></div>
                        <div class="px-3.5 py-2.5 flex justify-between bg-slate-50 font-extrabold text-slate-900"><span>Total Penghasilan Bruto</span><span class="tabular-nums" x-text="window.formatRupiah(selectedRow?.total_penghasilan)"></span></div>
                    </div>
                </div>

                <div>
                    <h4 class="font-extrabold text-slate-900 uppercase tracking-wider text-[11px] mb-2">Rincian Potongan & Iuran Yayasan</h4>
                    <div class="rounded-xl border border-slate-200 divide-y divide-slate-100">
                        <div class="px-3.5 py-2 flex justify-between"><span>BPJS Karyawan (Kes + JHT + JP)</span><span class="font-bold text-rose-600 tabular-nums" x-text="window.formatRupiah(Number(selectedRow?.bpjs_kesehatan_1 || 0) + Number(selectedRow?.bpjs_jht_2 || 0) + Number(selectedRow?.bpjs_jp_1 || 0))"></span></div>
                        <div class="px-3.5 py-2 flex justify-between"><span>PPh 21</span><span class="font-bold text-rose-600 tabular-nums" x-text="window.formatRupiah(selectedRow?.pph21)"></span></div>
                        <div class="px-3.5 py-2 flex justify-between"><span>Koperasi, Kasbon, Absensi & Lain</span><span class="font-bold text-rose-600 tabular-nums" x-text="window.formatRupiah(Number(selectedRow?.koperasi || 0) + Number(selectedRow?.pinjaman_kasbon || 0) + Number(selectedRow?.potongan_absensi || 0) + Number(selectedRow?.potongan_lain || 0))"></span></div>
                        <div class="px-3.5 py-2 flex justify-between bg-slate-50 font-bold"><span>Total Iuran Yayasan (Tanggungan Institusi)</span><span class="text-[#0B2A5B] tabular-nums" x-text="window.formatRupiah(selectedRow?.total_iuran_yayasan)"></span></div>
                    </div>
                </div>

                {{-- Rincian Item JSON jika tersedia --}}
                <template x-if="(selectedRow?.kelebihan_mengajar_rincian?.length || 0) > 0 || (selectedRow?.tunj_struktural_rincian?.length || 0) > 0">
                    <div>
                        <h4 class="font-extrabold text-slate-900 uppercase tracking-wider text-[11px] mb-2">Item Rincian Dinamis</h4>
                        <div class="space-y-2">
                            <template x-for="(item, i) in (selectedRow?.tunj_struktural_rincian || [])" :key="'str'+i">
                                <div class="px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 flex justify-between">
                                    <span x-text="'Struktural: ' + item.keterangan"></span>
                                    <span class="font-bold tabular-nums" x-text="window.formatRupiah(item.nominal)"></span>
                                </div>
                            </template>
                            <template x-for="(item, i) in (selectedRow?.kelebihan_mengajar_rincian || [])" :key="'sks'+i">
                                <div class="px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 flex justify-between">
                                    <span x-text="item.keterangan + ' (' + item.sks + ' SKS)'"></span>
                                    <span class="font-bold tabular-nums" x-text="window.formatRupiah(item.nominal)"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            <div class="p-4 border-t border-slate-200 bg-slate-50 flex items-center justify-end gap-2">
                <a :href="'/pegawai/' + selectedRow?.id + '/slip-pdf'" target="_blank"
                   class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold">Slip PDF</a>
                <a :href="'/pegawai/' + selectedRow?.id"
                   class="px-4 py-2 rounded-xl bg-[#0B2A5B] hover:bg-blue-900 text-white text-xs font-bold">Buka Halaman Detail</a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const costLabels = [
        ...@json($byFakultas->pluck('label')->map(fn($l) => 'Fak. ' . $l)->values()),
        ...@json($byUnit->pluck('label')->values())
    ];
    const costValues = [
        ...@json($byFakultas->pluck('total_biaya')->map(fn($v) => (float) $v)->values()),
        ...@json($byUnit->pluck('total_biaya')->map(fn($v) => (float) $v)->values())
    ];

    const costCtx = document.getElementById('costDistributionChart');
    if (costCtx && window.Chart) {
        new window.Chart(costCtx, {
            type: 'bar',
            data: {
                labels: costLabels.length ? costLabels : ['Belum ada data'],
                datasets: [{
                    label: 'Total Biaya (Rp)',
                    data: costValues.length ? costValues : [0],
                    backgroundColor: '#0B2A5B',
                    hoverBackgroundColor: '#D97706',
                    borderRadius: 8,
                    maxBarThickness: 36,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => window.formatRupiah(ctx.parsed.y)
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: '#F1F5F9' },
                        ticks: {
                            font: { size: 11 },
                            callback: (val) => 'Rp ' + (val / 1000000).toFixed(1) + ' jt'
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 10 } }
                    }
                }
            }
        });
    }

    const statusLabels = @json($byStatusKepegawaian->pluck('label')->values());
    const statusValues = @json($byStatusKepegawaian->pluck('jumlah')->values());
    const statusCtx = document.getElementById('statusDistributionChart');
    if (statusCtx && window.Chart) {
        new window.Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: statusLabels.length ? statusLabels : ['Kosong'],
                datasets: [{
                    data: statusValues.length ? statusValues : [1],
                    backgroundColor: ['#0B2A5B', '#1D4ED8', '#F59E0B', '#10B981', '#64748B', '#E11D48'],
                    borderWidth: 2,
                    borderColor: '#FFFFFF'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 10, font: { size: 10 } }
                    }
                }
            }
        });
    }
});
</script>
@endpush