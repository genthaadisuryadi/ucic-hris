@extends('layouts.app')

@section('title', 'Dashboard Eksekutif')
@section('page_title', 'Ringkasan Kepegawaian & Payroll')
@section('page_subtitle', 'Periode aktif ' . $selectedPeriode . ' · Monitoring anggaran, kelayakan JAD, masa berlaku SK struktural, dan rincian pegawai')

@section('header_actions')
    <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
        <input type="hidden" name="scope" value="{{ $scope }}">
        <input type="hidden" name="fakultas_id" value="{{ $selectedFakultasId }}">
        <input type="hidden" name="prodi_id" value="{{ $selectedProdiId }}">
        <input type="hidden" name="unit_id" value="{{ $selectedUnitId }}">
        <select name="periode" onchange="this.form.submit()"
                class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-bold text-[#0B2A5B] hover:border-slate-300 focus:border-[#004B9B] outline-none cursor-pointer">
            @foreach($availablePeriodes as $per)
                <option value="{{ $per }}" @selected($per === $selectedPeriode)>Periode {{ $per }}</option>
            @endforeach
        </select>
        <a href="{{ route('laporan.export-excel', ['periode' => $selectedPeriode]) }}"
           class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
            <span>Export</span>
        </a>
        <a href="{{ route('pegawai.create') }}"
           style="background-color: #004B9B; color: #FFFFFF;"
           class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-bold shadow-2xs transition">
            <span>+ Input Pegawai</span>
        </a>
    </form>
@endsection

@section('content')
@php
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $rpShort = function ($v) {
        $n = (float) $v;
        if ($n >= 1000000000) return 'Rp ' . number_format($n / 1000000000, 2, ',', '.') . ' M';
        if ($n >= 1000000) return 'Rp ' . number_format($n / 1000000, 1, ',', '.') . ' jt';
        return 'Rp ' . number_format($n, 0, ',', '.');
    };

    $radialRaw = collect()
        ->merge($byFakultas->map(fn ($f) => ['label' => ($selectedFakultasId ? 'Prodi ' : 'Fak. ') . $f->label, 'value' => (float) $f->total_biaya, 'count' => (int) $f->jumlah]))
        ->merge($byUnit->map(fn ($u) => ['label' => $u->label, 'value' => (float) $u->total_biaya, 'count' => (int) $u->jumlah]))
        ->filter(fn ($i) => $i['value'] > 0)
        ->sortByDesc('value')
        ->values();

    $radialTotal = $radialRaw->sum('value');
    $ucicPalette = ['#004B9B', '#1D74D8', '#F59E0B', '#0B2A5B', '#0EA5E9', '#D97706', '#64748B'];

    $radialItems = $radialRaw->take(6)->values()->map(function ($item, $i) use ($radialTotal, $ucicPalette) {
        return [
            'label' => $item['label'],
            'value' => $item['value'],
            'count' => $item['count'],
            'pct' => $radialTotal > 0 ? round(($item['value'] / $radialTotal) * 100) : 0,
            'color' => $ucicPalette[$i % count($ucicPalette)],
        ];
    });

    $filteredProdiList = $selectedFakultasId
        ? $prodiOptions->where('parent_id', (int) $selectedFakultasId)->values()
        : $prodiOptions;
@endphp

<div x-data="{
    activeTab: @js($activeTab),
    drawerOpen: false,
    drawerTab: 'penghasilan',
    selectedRow: null,
    skModalOpen: false,
    skTarget: null,
    skSelectedList: [],
    openDetail(row) {
        this.selectedRow = row;
        this.drawerTab = 'penghasilan';
        this.drawerOpen = true;
    },
    openSkModal(row) {
        this.skTarget = row;
        this.skSelectedList = row.jabatan_struktural
            ? row.jabatan_struktural.split(',').map(s => s.trim()).filter(Boolean)
            : [];
        this.skModalOpen = true;
    }
}" class="space-y-6">

    {{-- 0. Filter Bar Tombol (Seluruh | Dosen + Fakultas & Prodi | Tendik + Unit) --}}
    <div class="rounded-2xl border border-slate-200/80 bg-[#F8FAFC] p-3.5 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('dashboard', ['periode' => $selectedPeriode, 'scope' => 'all']) }}"
               style="{{ $scope === 'all' ? 'background-color: #0B2A5B; color: #FFFFFF;' : '' }}"
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $scope === 'all' ? 'shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:text-[#0B2A5B] hover:border-slate-300' }}">
                Seluruh Pegawai
            </a>
            <a href="{{ route('dashboard', ['periode' => $selectedPeriode, 'scope' => 'DOSEN']) }}"
               style="{{ $scope === 'DOSEN' ? 'background-color: #004B9B; color: #FFFFFF;' : '' }}"
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $scope === 'DOSEN' ? 'shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:text-[#004B9B] hover:border-slate-300' }}">
                Dosen Saja
            </a>
            <a href="{{ route('dashboard', ['periode' => $selectedPeriode, 'scope' => 'TENDIK']) }}"
               style="{{ $scope === 'TENDIK' ? 'background-color: #D97706; color: #FFFFFF;' : '' }}"
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $scope === 'TENDIK' ? 'shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:text-amber-700 hover:border-slate-300' }}">
                Tendik Saja
            </a>
        </div>

        {{-- Sub-filter dinamis berdasarkan tombol aktif --}}
        @if($scope === 'DOSEN')
            <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="periode" value="{{ $selectedPeriode }}">
                <input type="hidden" name="scope" value="DOSEN">
                <select name="fakultas_id" onchange="this.form.prodi_id.value=''; this.form.submit()"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 outline-none">
                    <option value="">Semua Fakultas</option>
                    @foreach($fakultasOptions as $f)
                        <option value="{{ $f->id }}" @selected((string) $selectedFakultasId === (string) $f->id)>{{ $f->name }}</option>
                    @endforeach
                </select>
                <select name="prodi_id" onchange="this.form.submit()"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 outline-none">
                    <option value="">Semua Program Studi</option>
                    @foreach($filteredProdiList as $pr)
                        <option value="{{ $pr->id }}" @selected((string) $selectedProdiId === (string) $pr->id)>{{ $pr->name }}</option>
                    @endforeach
                </select>
                @if($selectedFakultasId || $selectedProdiId)
                    <a href="{{ route('dashboard', ['periode' => $selectedPeriode, 'scope' => 'DOSEN']) }}"
                       class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-slate-500 hover:text-slate-800">Reset</a>
                @endif
            </form>
        @elseif($scope === 'TENDIK')
            <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="periode" value="{{ $selectedPeriode }}">
                <input type="hidden" name="scope" value="TENDIK">
                <select name="unit_id" onchange="this.form.submit()"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 outline-none">
                    <option value="">Semua Unit Kerja</option>
                    @foreach($unitOptions as $u)
                        <option value="{{ $u->id }}" @selected((string) $selectedUnitId === (string) $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
                @if($selectedUnitId)
                    <a href="{{ route('dashboard', ['periode' => $selectedPeriode, 'scope' => 'TENDIK']) }}"
                       class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-slate-500 hover:text-slate-800">Reset</a>
                @endif
            </form>
        @else
            <div class="text-xs text-slate-500">
                Menampilkan gabungan seluruh <strong class="text-[#0B2A5B]">Dosen & Tendik</strong> periode <strong>{{ $selectedPeriode }}</strong>
            </div>
        @endif
    </div>

    {{-- 1. Top KPI Strip --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden">
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-slate-200/80">
            <div class="p-5 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-500">Total Biaya Pegawai</p>
                    <div class="mt-1.5 flex items-baseline gap-2 flex-wrap">
                        <span class="text-xl font-extrabold text-[#0B2A5B] tabular-nums tracking-tight">{{ $rpShort($kpis['total_biaya_pegawai']['value']) }}</span>
                        @if($kpis['total_biaya_pegawai']['delta'] !== null)
                            <span class="inline-flex items-center text-[11px] font-bold {{ $kpis['total_biaya_pegawai']['delta'] >= 0 ? 'text-[#004B9B]' : 'text-emerald-600' }}">
                                {{ $kpis['total_biaya_pegawai']['delta'] >= 0 ? '↗ +' : '↘ ' }}{{ $kpis['total_biaya_pegawai']['delta'] }}%
                            </span>
                        @endif
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1 tabular-nums">{{ $rp($kpis['total_biaya_pegawai']['value']) }}</p>
                </div>
                <svg class="w-16 h-10 shrink-0" viewBox="0 0 64 36" fill="none">
                    <path d="M2 28 C12 24, 16 14, 24 18 C32 22, 38 10, 46 13 C54 16, 58 7, 62 5" stroke="#004B9B" stroke-width="2" stroke-linecap="round" fill="none"/>
                </svg>
            </div>

            <div class="p-5 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-500">Take-Home Pay (THP)</p>
                    <div class="mt-1.5 flex items-baseline gap-2 flex-wrap">
                        <span class="text-xl font-extrabold text-slate-900 tabular-nums tracking-tight">{{ $rpShort($kpis['total_thp']['value']) }}</span>
                        @if($kpis['total_thp']['delta'] !== null)
                            <span class="inline-flex items-center text-[11px] font-bold text-emerald-600">
                                ↗ {{ $kpis['total_thp']['delta'] >= 0 ? '+' : '' }}{{ $kpis['total_thp']['delta'] }}%
                            </span>
                        @endif
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1 tabular-nums">{{ $rp($kpis['total_thp']['value']) }}</p>
                </div>
                <svg class="w-16 h-10 shrink-0" viewBox="0 0 64 36" fill="none">
                    <path d="M2 26 C10 22, 18 25, 26 17 C34 9, 42 15, 50 11 C56 8, 60 6, 62 4" stroke="#10B981" stroke-width="2" stroke-linecap="round" fill="none"/>
                </svg>
            </div>

            <div class="p-5 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-500">Total SERDOS & Iuran</p>
                    <div class="mt-1.5 flex items-baseline gap-2 flex-wrap">
                        <span class="text-xl font-extrabold text-amber-600 tabular-nums tracking-tight">{{ $rpShort($kpis['total_serdos']['value']) }}</span>
                        <span class="text-[11px] font-semibold text-slate-400">SERDOS</span>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1 tabular-nums">Iuran Yayasan: {{ $rpShort($kpis['total_iuran_yayasan']['value']) }}</p>
                </div>
                <svg class="w-16 h-10 shrink-0" viewBox="0 0 64 36" fill="none">
                    <path d="M2 22 C10 26, 18 16, 28 19 C36 22, 44 12, 52 14 C57 15, 60 11, 62 9" stroke="#F59E0B" stroke-width="2" stroke-linecap="round" fill="none"/>
                </svg>
            </div>

            <div class="p-5 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-500">Pegawai Periode {{ $selectedPeriode }}</p>
                    <div class="mt-1.5 flex items-baseline gap-2">
                        <span class="text-xl font-extrabold text-slate-900 tabular-nums">{{ $kpis['total_pegawai'] }}</span>
                        <span class="text-xs font-semibold text-slate-400">Orang</span>
                    </div>
                    <div class="mt-1.5 flex items-center gap-1.5 text-[11px]">
                        <span class="px-1.5 py-0.5 rounded bg-blue-50 text-[#004B9B] font-bold">{{ $kpis['total_dosen'] }} Dosen</span>
                        <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 font-bold">{{ $kpis['total_tendik'] }} Tendik</span>
                    </div>
                </div>
                <div class="text-right text-[11px] text-slate-400">
                    <div>Potongan</div>
                    <div class="font-bold text-rose-600 tabular-nums mt-0.5">{{ $rpShort($kpis['total_potongan']['value']) }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. Monitoring Khusus: Kelayakan Kenaikan JAD & SK Struktural Akan Habis --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        {{-- Panel Kiri: Informasi Kenaikan / Masa JAD (Otomatis sesuai batas hari di Master JAD) --}}
        @if($scope !== 'TENDIK')
            <div class="{{ $scope === 'DOSEN' ? 'xl:col-span-6' : 'xl:col-span-6' }} rounded-2xl border border-slate-200/80 bg-white overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-sm font-extrabold text-slate-900">Monitoring Kenaikan JAD Dosen</h2>
                            <span style="background-color: #FEF3C7; color: #92400E;" class="px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums">
                                {{ $jadAlerts->count() }} dosen
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-400 mt-0.5">Otomatis tampil saat sisa waktu masuk batas pengingat hari atau sudah memenuhi standar</p>
                    </div>
                    <a href="{{ route('master-data.index', ['category' => 'jabatan_fungsional']) }}" class="text-[11px] font-bold text-[#004B9B] hover:underline shrink-0">Atur Standar →</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-xs">
                        <thead class="bg-slate-50/70 text-[10px] text-slate-400 uppercase font-semibold">
                            <tr>
                                <th class="px-4 py-2.5 text-left">Dosen & JAD Saat Ini</th>
                                <th class="px-4 py-2.5 text-left">Target & Status</th>
                                <th class="px-4 py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($jadAlerts as $d)
                                <tr class="hover:bg-slate-50/80">
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-slate-900">{{ $d->nama }}</div>
                                        <div class="text-[11px] text-slate-500">
                                            {{ $d->jabatan_fungsional }} · Standar {{ $d->jad_durasi_bulan }} bln (H-{{ $d->jad_peringatan_hari }} hr)
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold {{ $d->jad_status_tone === 'emerald' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                            {{ $d->jad_status }}
                                        </span>
                                        <div class="text-[10px] text-slate-400 mt-0.5">Jatuh tempo: {{ $d->jad_target_date ?? '-' }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <button type="button" @click="openDetail(@js($d))"
                                                class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:border-[#004B9B] hover:text-[#004B9B] text-slate-700 font-semibold cursor-pointer">
                                            Detail
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-4 py-8 text-center text-slate-400">
                                        Belum ada dosen yang memasuki batas pengingat kenaikan JAD.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- Panel Kanan: Tabel SK Jabatan Struktural Akan Habis --}}
        <div class="{{ $scope === 'TENDIK' ? 'xl:col-span-12' : 'xl:col-span-6' }} rounded-2xl border border-slate-200/80 bg-white overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-extrabold text-slate-900">SK Jabatan Struktural Akan Habis</h2>
                        <span style="background-color: #FFE4E6; color: #BE123C;" class="px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums">
                            {{ $skExpiringRows->count() }} SK
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-0.5">Masa berlaku SK ≤ 90 hari atau sudah berakhir — wajib upload SK terbaru saat ubah jabatan</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-xs">
                    <thead class="bg-slate-50/70 text-[10px] text-slate-400 uppercase font-semibold">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Pegawai & Jabatan</th>
                            <th class="px-4 py-2.5 text-left">Akhir SK & Status</th>
                            <th class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($skExpiringRows as $s)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900">{{ $s->nama }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $s->jabatan_struktural }} · {{ $s->nomor_sk ?: 'Tanpa No. SK' }}</div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold {{ $s->sk_status_tone === 'rose' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                        {{ $s->sk_status }}
                                    </span>
                                    <div class="text-[10px] text-slate-400 mt-0.5">Selesai: {{ $s->sk_selesai_formatted ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('pegawai.show', $s) }}"
                                           class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:border-[#004B9B] hover:text-[#004B9B] text-slate-600 font-semibold">
                                            Detail
                                        </a>
                                        <button type="button" @click="openSkModal(@js($s))"
                                                style="background-color: #004B9B; color: #FFFFFF;"
                                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold cursor-pointer">
                                            Ubah Jabatan
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-8 text-center text-slate-400">
                                    Seluruh SK Jabatan Struktural masih berlaku aman (&gt; 90 hari).
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- 3. Analitik Visual: Stepped-Radius Donut + Pipeline Peninjauan & Audit --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 rounded-2xl border border-slate-200/80 bg-white p-6"
             x-data="steppedRadialChart(@js($radialItems), {{ (float) $radialTotal }})">
            <div class="mb-2">
                <h2 class="text-sm font-extrabold text-slate-900">
                    @if($scope === 'DOSEN' && $selectedFakultasId)
                        Distribusi Biaya per Program Studi
                    @elseif($scope === 'DOSEN')
                        Distribusi Biaya per Fakultas
                    @elseif($scope === 'TENDIK')
                        Distribusi Biaya per Unit Kerja
                    @else
                        Distribusi Biaya per Fakultas & Unit
                    @endif
                </h2>
                <p class="text-xs text-slate-400">Arahkan kursor ke segmen atau daftar untuk fokus kategori</p>
            </div>

            <div class="relative flex items-center justify-center my-3">
                <svg viewBox="0 0 260 260" class="w-56 h-56 overflow-visible">
                    <template x-if="slices.length === 0">
                        <circle cx="130" cy="130" r="82" fill="none" stroke="#F1F5F9" stroke-width="28"/>
                    </template>
                    <template x-for="(slice, idx) in slices" :key="idx">
                        <path :d="slice.path" :fill="slice.color" class="radial-slice cursor-pointer"
                              :style="{ opacity: hovered === null || hovered === idx ? 1 : 0.22, transform: hovered === idx ? 'scale(1.035)' : 'scale(1)' }"
                              @mouseenter="hovered = idx" @mouseleave="hovered = null"/>
                    </template>
                </svg>

                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none text-center px-12">
                    <span class="text-[11px] font-medium text-slate-400" x-text="hovered !== null ? slices[hovered].label : 'Total Biaya'"></span>
                    <span class="text-base sm:text-lg font-extrabold text-slate-900 tabular-nums tracking-tight mt-0.5"
                          x-text="formatShort(hovered !== null ? slices[hovered].value : total)"></span>
                    <span x-show="hovered !== null" class="text-[10px] font-bold text-[#004B9B] mt-0.5"
                          x-text="hovered !== null ? (slices[hovered].pct + '% · ' + slices[hovered].count + ' org') : ''"></span>
                </div>
            </div>

            <div class="mt-4 space-y-1">
                <template x-for="(slice, idx) in slices" :key="'leg'+idx">
                    <div @mouseenter="hovered = idx" @mouseleave="hovered = null"
                         class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs cursor-pointer transition duration-200"
                         :class="hovered === idx ? 'bg-slate-50' : ''"
                         :style="{ opacity: hovered === null || hovered === idx ? 1 : 0.35 }">
                        <div class="flex items-center gap-2.5 min-w-0 pr-3">
                            <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="{ backgroundColor: slice.color }"></span>
                            <span class="truncate" :class="hovered === idx ? 'font-bold text-slate-900' : 'font-medium text-slate-600'" x-text="slice.label"></span>
                        </div>
                        <div class="flex items-center gap-4 shrink-0 tabular-nums">
                            <span class="text-slate-400 font-semibold w-9 text-right" x-text="slice.pct + '%'"></span>
                            <span class="font-bold text-slate-900 w-24 text-right" x-text="window.formatRupiah(slice.value)"></span>
                        </div>
                    </div>
                </template>
                <template x-if="slices.length === 0">
                    <p class="text-xs text-slate-400 text-center py-4">Belum ada data penggajian pada filter ini.</p>
                </template>
            </div>
        </div>

        <div class="lg:col-span-7 flex flex-col gap-6">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900">Rencana Peninjauan Gaji</h2>
                        <p class="text-xs text-slate-400">Status alur persetujuan penyesuaian gaji & tunjangan</p>
                    </div>
                    <a href="{{ route('peninjauan-gaji.index') }}" class="text-xs font-bold text-[#004B9B] hover:underline">Kelola Peninjauan →</a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                    @php
                        $reviewMeta = [
                            'DRAFT' => ['label' => 'Draft', 'dot' => 'bg-slate-400'],
                            'DIAJUKAN' => ['label' => 'Diajukan', 'dot' => 'bg-amber-500'],
                            'DISETUJUI' => ['label' => 'Disetujui', 'dot' => 'bg-[#004B9B]'],
                            'DITOLAK' => ['label' => 'Ditolak', 'dot' => 'bg-rose-500'],
                            'DITERAPKAN' => ['label' => 'Diterapkan', 'dot' => 'bg-emerald-500'],
                        ];
                    @endphp
                    @foreach($reviewMeta as $stKey => $meta)
                        <a href="{{ route('peninjauan-gaji.index', ['status' => $stKey]) }}"
                           class="p-3.5 rounded-xl border border-slate-200/80 hover:border-[#004B9B]/40 hover:bg-slate-50/70 transition">
                            <div class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-500">
                                <span class="w-2 h-2 rounded-full {{ $meta['dot'] }}"></span>
                                <span>{{ $meta['label'] }}</span>
                            </div>
                            <div class="mt-2 text-2xl font-extrabold text-slate-900 tabular-nums">{{ $reviewSummary[$stKey] ?? 0 }}</div>
                        </a>
                    @endforeach
                </div>

                <div class="mt-5 pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 text-xs">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-slate-400 font-semibold mr-1">Status:</span>
                        @foreach($byStatusKepegawaian as $st)
                            <span class="px-2 py-0.5 rounded-md border border-slate-200 bg-slate-50 text-slate-700 font-semibold">
                                {{ $st->label }} <strong class="text-[#004B9B]">{{ $st->jumlah }}</strong>
                            </span>
                        @endforeach
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-slate-400 font-semibold mr-1">Pendidikan:</span>
                        @foreach($byJenjang as $j)
                            <span class="px-2 py-0.5 rounded-md bg-blue-50/70 text-[#0B2A5B] font-bold">{{ $j->label }}: {{ $j->jumlah }}</span>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 flex-1">
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-3">Kenaikan Gaji Terakhir</h3>
                    <div class="divide-y divide-slate-100">
                        @forelse($recentRaises->take(4) as $raise)
                            <div class="py-2.5 flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-900 truncate">{{ $raise['nama'] }}</div>
                                    <div class="text-[11px] text-slate-400 truncate">{{ $raise['alasan'] ?? 'Penyesuaian gaji' }} · {{ $raise['periode_berlaku'] ?? '-' }}</div>
                                </div>
                                <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-bold tabular-nums shrink-0">+{{ $raise['persentase'] ?? 0 }}%</span>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 py-6 text-center">Belum ada riwayat kenaikan gaji.</p>
                        @endforelse
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200/80 bg-white p-5">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Aktivitas Terbaru</h3>
                        <a href="{{ route('audit-logs.index') }}" class="text-[11px] font-bold text-[#004B9B] hover:underline">Semua →</a>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @forelse($recentLogs->take(4) as $log)
                            <div class="py-2.5 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-slate-800 truncate">{{ $log->user?->name ?? 'Sistem' }}</span>
                                    <span class="text-[10px] text-slate-400 tabular-nums shrink-0">{{ $log->created_at->format('d M H:i') }}</span>
                                </div>
                                <p class="text-[11px] text-slate-500 truncate mt-0.5">{{ $log->activity }}</p>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 py-6 text-center">Belum ada log aktivitas.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 4. Daftar Rincian Payroll (Masa Kerja & Masa JAD dipindah khusus ke Detail Drawer) --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden">
        <div class="px-5 pt-3 border-b border-slate-200/80 flex items-center justify-between gap-4 flex-wrap">
            <div class="flex items-center gap-6">
                @if($scope !== 'TENDIK')
                    <button type="button" @click="activeTab = 'DOSEN'"
                            :class="activeTab === 'DOSEN' ? 'border-[#004B9B] text-[#0B2A5B] font-bold' : 'border-transparent text-slate-500 hover:text-slate-800 font-medium'"
                            class="pb-3 text-xs sm:text-sm border-b-2 transition cursor-pointer">
                        Dosen <span class="ml-1 text-xs text-slate-400 tabular-nums">{{ $dosenRows->count() }}</span>
                    </button>
                @endif
                @if($scope !== 'DOSEN')
                    <button type="button" @click="activeTab = 'TENDIK'"
                            :class="activeTab === 'TENDIK' ? 'border-[#004B9B] text-[#0B2A5B] font-bold' : 'border-transparent text-slate-500 hover:text-slate-800 font-medium'"
                            class="pb-3 text-xs sm:text-sm border-b-2 transition cursor-pointer">
                        Tenaga Kependidikan <span class="ml-1 text-xs text-slate-400 tabular-nums">{{ $tendikRows->count() }}</span>
                    </button>
                @endif
            </div>

            <form method="GET" action="{{ route('dashboard') }}" class="pb-2.5 flex flex-wrap items-center gap-2">
                <input type="hidden" name="periode" value="{{ $selectedPeriode }}">
                <input type="hidden" name="scope" value="{{ $scope }}">
                <input type="hidden" name="fakultas_id" value="{{ $selectedFakultasId }}">
                <input type="hidden" name="prodi_id" value="{{ $selectedProdiId }}">
                <input type="hidden" name="unit_id" value="{{ $selectedUnitId }}">
                <input type="hidden" name="tab" :value="activeTab">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama / NIP..."
                       class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs w-48 focus:border-[#004B9B] outline-none">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">Cari</button>
            </form>
        </div>

        {{-- Tabel Dosen (Tanpa Kolom Masa Kerja & Masa JAD) --}}
        @if($scope !== 'TENDIK')
            <div x-show="activeTab === 'DOSEN'" class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-xs">
                    <thead class="bg-slate-50/70 text-[11px] text-slate-400 uppercase tracking-wider font-semibold">
                        <tr>
                            <th class="px-5 py-3 text-left">Dosen</th>
                            <th class="px-4 py-3 text-left">Prodi & Status</th>
                            <th class="px-4 py-3 text-right">Internal (CIC)</th>
                            <th class="px-4 py-3 text-right">SERDOS</th>
                            <th class="px-4 py-3 text-right">Potongan</th>
                            <th class="px-4 py-3 text-right">Take-Home Pay</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($dosenRows as $row)
                            <tr class="hover:bg-slate-50/90 transition">
                                <td class="px-5 py-3.5">
                                    <button type="button" @click="openDetail(@js($row))" class="text-left group cursor-pointer">
                                        <div class="font-bold text-slate-900 group-hover:text-[#004B9B]">{{ $row->nama }}</div>
                                        <div class="text-[11px] text-slate-400 font-mono">{{ $row->nip_nik_yayasan }} · {{ $row->nidn_nidk_nuptk ?? '-' }}</div>
                                    </button>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="text-slate-700 font-medium">{{ $row->program_studi ?? '-' }}</div>
                                    <span class="inline-flex mt-0.5 px-1.5 py-0.5 rounded border border-slate-200 bg-slate-50 text-[10px] font-semibold text-slate-600">
                                        {{ $row->status_kepegawaian }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right tabular-nums text-slate-700">{{ $rp($row->total_penghasilan_internal) }}</td>
                                <td class="px-4 py-3.5 text-right tabular-nums font-semibold text-amber-600">{{ $rp($row->total_serdos) }}</td>
                                <td class="px-4 py-3.5 text-right tabular-nums text-rose-600">{{ $rp($row->total_potongan) }}</td>
                                <td class="px-4 py-3.5 text-right tabular-nums font-extrabold text-[#0B2A5B]">{{ $rp($row->take_home_pay) }}</td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <button type="button" @click="openDetail(@js($row))"
                                            class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:border-[#004B9B] hover:text-[#004B9B] text-slate-600 font-semibold transition cursor-pointer">
                                        Detail
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-10 text-center text-slate-400">Tidak ada data Dosen pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        {{-- Tabel Tendik (Tanpa Kolom Masa Kerja) --}}
        @if($scope !== 'DOSEN')
            <div x-show="activeTab === 'TENDIK'" x-cloak class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-xs">
                    <thead class="bg-slate-50/70 text-[11px] text-slate-400 uppercase tracking-wider font-semibold">
                        <tr>
                            <th class="px-5 py-3 text-left">Tenaga Kependidikan</th>
                            <th class="px-4 py-3 text-left">Unit & Status</th>
                            <th class="px-4 py-3 text-right">Gaji Pokok</th>
                            <th class="px-4 py-3 text-right">Bruto</th>
                            <th class="px-4 py-3 text-right">Potongan</th>
                            <th class="px-4 py-3 text-right">Take-Home Pay</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($tendikRows as $row)
                            <tr class="hover:bg-slate-50/90 transition">
                                <td class="px-5 py-3.5">
                                    <button type="button" @click="openDetail(@js($row))" class="text-left group cursor-pointer">
                                        <div class="font-bold text-slate-900 group-hover:text-[#004B9B]">{{ $row->nama }}</div>
                                        <div class="text-[11px] text-slate-400 font-mono">{{ $row->nip_nik_yayasan }}</div>
                                    </button>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="text-slate-700 font-medium">{{ $row->unit ?? '-' }}</div>
                                    <span class="inline-flex mt-0.5 px-1.5 py-0.5 rounded border border-slate-200 bg-slate-50 text-[10px] font-semibold text-slate-600">
                                        {{ $row->status_kepegawaian }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right tabular-nums text-slate-700">{{ $rp($row->gaji_pokok) }}</td>
                                <td class="px-4 py-3.5 text-right tabular-nums text-slate-700">{{ $rp($row->total_penghasilan) }}</td>
                                <td class="px-4 py-3.5 text-right tabular-nums text-rose-600">{{ $rp($row->total_potongan) }}</td>
                                <td class="px-4 py-3.5 text-right tabular-nums font-extrabold text-[#0B2A5B]">{{ $rp($row->take_home_pay) }}</td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <button type="button" @click="openDetail(@js($row))"
                                            class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:border-[#004B9B] hover:text-[#004B9B] text-slate-600 font-semibold transition cursor-pointer">
                                        Detail
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-10 text-center text-slate-400">Tidak ada data Tendik pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- 5. Slide-Over Right Drawer (Masa Kerja & Masa JAD ada di sini + Tombol Sub-Tab Rapi Berjarak) --}}
    <div x-show="drawerOpen" x-cloak class="fixed inset-0 z-50 flex justify-end p-0 sm:p-3">
        <div @click="drawerOpen = false" class="fixed inset-0 bg-slate-900/25 backdrop-blur-[1px]"></div>

        <div class="relative z-10 w-full max-w-lg bg-white h-full sm:rounded-2xl shadow-2xl border border-slate-200/90 flex flex-col overflow-hidden">
            <div class="h-14 px-5 border-b border-slate-100 flex items-center justify-between shrink-0">
                <button @click="drawerOpen = false" class="p-1.5 -ml-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
                <div class="flex items-center gap-2">
                    <button type="button" @click="drawerOpen = false; openSkModal(selectedRow)"
                            class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Ubah Struktural
                    </button>
                    <a :href="'/pegawai/' + selectedRow?.id"
                       style="background-color: #004B9B; color: #FFFFFF;"
                       class="px-3 py-1.5 rounded-lg text-xs font-bold">Halaman Penuh</a>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto px-6 py-5 space-y-5 text-xs" x-show="selectedRow">
                <div>
                    <h3 class="text-xl font-extrabold text-slate-900 tracking-tight" x-text="selectedRow?.nama"></h3>
                    <p class="text-xs text-slate-400 font-mono mt-0.5" x-text="'NIP ' + (selectedRow?.nip_nik_yayasan || '-')"></p>
                </div>

                {{-- Metadata Detail: termasuk Masa Kerja & Masa JAD --}}
                <div class="space-y-2.5">
                    <div class="grid grid-cols-3 items-center">
                        <span class="text-slate-400 font-medium">Jenis & Status</span>
                        <div class="col-span-2 flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-md font-bold text-[11px] bg-blue-50 text-[#004B9B]" x-text="selectedRow?.jenis_pegawai"></span>
                            <span class="px-2 py-0.5 rounded-md font-semibold text-[11px] bg-amber-50 text-amber-800" x-text="selectedRow?.status_kepegawaian"></span>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 items-center">
                        <span class="text-slate-400 font-medium">Penempatan</span>
                        <span class="col-span-2 font-semibold text-slate-800"
                              x-text="selectedRow?.jenis_pegawai === 'DOSEN' ? ((selectedRow?.fakultas || '-') + ' · ' + (selectedRow?.program_studi || '-')) : (selectedRow?.unit || '-')"></span>
                    </div>
                    <div class="grid grid-cols-3 items-center">
                        <span class="text-slate-400 font-medium">Masa Kerja</span>
                        <span class="col-span-2 font-bold text-[#0B2A5B]" x-text="(selectedRow?.masa_kerja || '-') + ' (Periode ' + (selectedRow?.periode || '-') + ')'"></span>
                    </div>
                    <template x-if="selectedRow?.jenis_pegawai === 'DOSEN'">
                        <div class="p-3 rounded-xl bg-blue-50/60 border border-blue-100 space-y-1.5">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-bold text-[#0B2A5B]" x-text="'JAD: ' + (selectedRow?.jabatan_fungsional || 'Belum Diatur')"></span>
                                <span x-show="selectedRow?.jad_status"
                                      class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                      :class="selectedRow?.jad_status_tone === 'emerald' ? 'bg-emerald-100 text-emerald-800' : (selectedRow?.jad_status_tone === 'amber' ? 'bg-amber-100 text-amber-800' : 'bg-white text-[#004B9B]')"
                                      x-text="selectedRow?.jad_status"></span>
                            </div>
                            <div class="flex justify-between text-[11px] text-slate-600">
                                <span>TMT Masuk JAD: <strong x-text="selectedRow?.tgl_masuk_jad_formatted || '-'"></strong></span>
                                <span>Masa JAD: <strong x-text="selectedRow?.jad_masa_label || '-'"></strong></span>
                            </div>
                            <div x-show="selectedRow?.jad_durasi_bulan" class="text-[11px] text-slate-500">
                                Standar: <strong x-text="selectedRow?.jad_durasi_bulan + ' bulan'"></strong> · Jatuh tempo: <strong x-text="selectedRow?.jad_target_date || '-'"></strong>
                            </div>
                        </div>
                    </template>
                    <div class="grid grid-cols-3 items-center">
                        <span class="text-slate-400 font-medium">Jabatan Struktural</span>
                        <div class="col-span-2">
                            <span class="font-semibold text-slate-800" x-text="selectedRow?.jabatan_struktural || '-'"></span>
                            <div x-show="selectedRow?.sk_selesai_formatted" class="text-[11px] text-slate-500 mt-0.5">
                                SK: <span x-text="selectedRow?.sk_mulai_formatted || '-'"></span> s/d <strong x-text="selectedRow?.sk_selesai_formatted"></strong>
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 items-center pt-1">
                        <span class="text-slate-400 font-medium">Take-Home Pay</span>
                        <span class="col-span-2 text-base font-extrabold text-[#0B2A5B] tabular-nums" x-text="window.formatRupiah(selectedRow?.take_home_pay)"></span>
                    </div>
                </div>

                {{-- Dokumen Payroll & SK --}}
                <div class="pt-3 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <a :href="'/pegawai/' + selectedRow?.id + '/slip-pdf'" target="_blank"
                       class="flex items-center gap-2.5 p-2.5 rounded-xl border border-slate-200 hover:border-[#004B9B] transition">
                        <div class="w-8 h-8 rounded-lg bg-rose-50 border border-rose-200 text-rose-600 font-extrabold text-[10px] flex items-center justify-center shrink-0">PDF</div>
                        <div class="min-w-0">
                            <div class="font-bold text-slate-900 truncate">Slip Gaji PDF</div>
                            <div class="text-[10px] text-slate-400 truncate" x-text="'Periode ' + (selectedRow?.periode || '')"></div>
                        </div>
                    </a>
                    <template x-if="selectedRow?.sk_file_url">
                        <a :href="selectedRow?.sk_file_url" target="_blank"
                           class="flex items-center gap-2.5 p-2.5 rounded-xl border border-slate-200 hover:border-[#004B9B] transition">
                            <div class="w-8 h-8 rounded-lg bg-blue-50 border border-blue-200 text-[#004B9B] font-extrabold text-[10px] flex items-center justify-center shrink-0">SK</div>
                            <div class="min-w-0">
                                <div class="font-bold text-slate-900 truncate">Dokumen SK</div>
                                <div class="text-[10px] text-slate-400 truncate" x-text="selectedRow?.nomor_sk || 'Lihat file SK'"></div>
                            </div>
                        </a>
                    </template>
                </div>

                {{-- Tombol Sub-Tab (Diperbaiki: Berjarak Tegas & Tidak Mepet!) --}}
                <div class="pt-2">
                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 4px; background-color: #F1F5F9; border-radius: 12px; margin-bottom: 14px;">
                        <button type="button" @click="drawerTab = 'penghasilan'"
                                :style="drawerTab === 'penghasilan' ? 'background-color: #FFFFFF; color: #0B2A5B; box-shadow: 0 1px 2px rgba(15,23,42,0.08);' : 'background-color: transparent; color: #64748B;'"
                                style="flex: 1; padding: 7px 12px; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer; transition: all 150ms;">
                            Penghasilan
                        </button>
                        <button type="button" @click="drawerTab = 'potongan'"
                                :style="drawerTab === 'potongan' ? 'background-color: #FFFFFF; color: #0B2A5B; box-shadow: 0 1px 2px rgba(15,23,42,0.08);' : 'background-color: transparent; color: #64748B;'"
                                style="flex: 1; padding: 7px 12px; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer; transition: all 150ms;">
                            Potongan & Yayasan
                        </button>
                        <button type="button" @click="drawerTab = 'rincian'"
                                :style="drawerTab === 'rincian' ? 'background-color: #FFFFFF; color: #0B2A5B; box-shadow: 0 1px 2px rgba(15,23,42,0.08);' : 'background-color: transparent; color: #64748B;'"
                                style="flex: 1; padding: 7px 12px; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer; transition: all 150ms;">
                            Rincian Item
                        </button>
                    </div>

                    <div x-show="drawerTab === 'penghasilan'" class="divide-y divide-slate-100">
                        <div class="py-2 flex justify-between"><span class="text-slate-500">Gaji Pokok</span><span class="font-bold tabular-nums" x-text="window.formatRupiah(selectedRow?.gaji_pokok)"></span></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-500">Tunjangan Fungsional</span><span class="font-bold tabular-nums" x-text="window.formatRupiah(selectedRow?.tunj_fungsional)"></span></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-500">Tunjangan Struktural</span><span class="font-bold tabular-nums" x-text="window.formatRupiah(selectedRow?.tunj_struktural)"></span></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-500">Tunjangan Kos & Kehadiran</span><span class="font-bold tabular-nums" x-text="window.formatRupiah(Number(selectedRow?.tunj_kos || 0) + Number(selectedRow?.tunj_kehadiran || 0))"></span></div>
                        <template x-if="selectedRow?.jenis_pegawai === 'DOSEN'">
                            <div class="divide-y divide-slate-100">
                                <div class="py-2 flex justify-between"><span class="text-slate-500">Honor Kelebihan (<span x-text="selectedRow?.kelebihan_mengajar_sks || 0"></span> SKS)</span><span class="font-bold tabular-nums" x-text="window.formatRupiah(selectedRow?.honor_kelebihan_mengajar)"></span></div>
                                <div class="py-2 flex justify-between"><span class="text-slate-500">Honor Bimbingan & Penguji</span><span class="font-bold tabular-nums" x-text="window.formatRupiah(selectedRow?.honor_bimbingan_penguji)"></span></div>
                                <div class="py-2 flex justify-between"><span class="font-semibold text-amber-700">Tunjangan SERDOS</span><span class="font-extrabold text-amber-700 tabular-nums" x-text="window.formatRupiah(selectedRow?.total_serdos)"></span></div>
                            </div>
                        </template>
                        <div class="py-2 flex justify-between"><span class="text-slate-500">Tunjangan Lain</span><span class="font-bold tabular-nums" x-text="window.formatRupiah(selectedRow?.tunj_lain)"></span></div>
                        <div class="py-2.5 flex justify-between font-extrabold text-slate-900"><span>Total Bruto</span><span class="tabular-nums" x-text="window.formatRupiah(selectedRow?.total_penghasilan)"></span></div>
                    </div>

                    <div x-show="drawerTab === 'potongan'" x-cloak class="divide-y divide-slate-100">
                        <div class="py-2 flex justify-between"><span class="text-slate-500">BPJS Karyawan (Kes + JHT + JP)</span><span class="font-bold text-rose-600 tabular-nums" x-text="window.formatRupiah(Number(selectedRow?.bpjs_kesehatan_1 || 0) + Number(selectedRow?.bpjs_jht_2 || 0) + Number(selectedRow?.bpjs_jp_1 || 0))"></span></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-500">PPh 21</span><span class="font-bold text-rose-600 tabular-nums" x-text="window.formatRupiah(selectedRow?.pph21)"></span></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-500">Koperasi, Kasbon, Absensi & Lain</span><span class="font-bold text-rose-600 tabular-nums" x-text="window.formatRupiah(Number(selectedRow?.koperasi || 0) + Number(selectedRow?.pinjaman_kasbon || 0) + Number(selectedRow?.potongan_absensi || 0) + Number(selectedRow?.potongan_lain || 0))"></span></div>
                        <div class="py-2.5 flex justify-between font-bold text-rose-700"><span>Total Potongan</span><span class="tabular-nums" x-text="window.formatRupiah(selectedRow?.total_potongan)"></span></div>
                        <div class="py-2.5 flex justify-between font-bold text-[#004B9B]"><span>Total Iuran Yayasan</span><span class="tabular-nums" x-text="window.formatRupiah(selectedRow?.total_iuran_yayasan)"></span></div>
                    </div>

                    <div x-show="drawerTab === 'rincian'" x-cloak class="space-y-2">
                        <template x-for="(item, i) in (selectedRow?.tunj_struktural_rincian || [])" :key="'str'+i">
                            <div class="px-3 py-2 rounded-lg bg-slate-50 border border-slate-200/80 flex justify-between">
                                <span x-text="'Struktural: ' + item.keterangan"></span>
                                <span class="font-bold tabular-nums" x-text="window.formatRupiah(item.nominal)"></span>
                            </div>
                        </template>
                        <template x-for="(item, i) in (selectedRow?.kelebihan_mengajar_rincian || [])" :key="'sks'+i">
                            <div class="px-3 py-2 rounded-lg bg-slate-50 border border-slate-200/80 flex justify-between">
                                <span x-text="item.keterangan + ' (' + item.sks + ' SKS)'"></span>
                                <span class="font-bold tabular-nums" x-text="window.formatRupiah(item.nominal)"></span>
                            </div>
                        </template>
                        <template x-if="(selectedRow?.tunj_struktural_rincian?.length || 0) === 0 && (selectedRow?.kelebihan_mengajar_rincian?.length || 0) === 0">
                            <p class="text-slate-400 text-center py-4">Tidak ada rincian item tambahan.</p>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 6. Modal Ubah Jabatan Struktural (WAJIB Upload SK Terbaru + Mulai & Selesai Tanggal) --}}
    <div x-show="skModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="skModalOpen = false" class="fixed inset-0 bg-slate-900/35 backdrop-blur-xs"></div>
        <div class="relative z-10 w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900">Ubah / Perpanjang Jabatan Struktural</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5" x-text="skTarget ? (skTarget.nama + ' · SK lama: ' + (skTarget.nomor_sk || '-')) : ''"></p>
                </div>
                <button type="button" @click="skModalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>
            <form :action="'/pegawai/' + skTarget?.id + '/ubah-jabatan-struktural'" method="POST" enctype="multipart/form-data" class="p-5 space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Pilih Jabatan Struktural Terbaru <span class="text-rose-500">*</span></label>
                    <div class="grid grid-cols-2 gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200 max-h-36 overflow-y-auto">
                        @foreach($strukturalOptions as $st)
                            <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                                <input type="checkbox" name="jabatan_struktural_list[]" value="{{ $st->name }}"
                                       x-model="skSelectedList"
                                       class="rounded border-slate-300 text-[#004B9B]">
                                <span>{{ $st->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jenis SK</label>
                        <select name="jenis_sk" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                            @foreach($jenisSkOptions as $jsk)
                                <option value="{{ $jsk->name }}" @selected($jsk->name === 'SK Jabatan Struktural')>{{ $jsk->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nomor SK Terbaru <span class="text-rose-500">*</span></label>
                        <input type="text" name="nomor_sk" required placeholder="SK/UCIC/2026/..." class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Tanggal Mulai SK <span class="text-rose-500">*</span></label>
                        <input type="date" name="sk_mulai_tanggal" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Tanggal Selesai SK <span class="text-rose-500">*</span></label>
                        <input type="date" name="sk_selesai_tanggal" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200">
                    <label class="block font-bold text-amber-900 mb-1">Upload File SK Terbaru (Wajib — PDF/JPG/PNG, maks 5 MB) <span class="text-rose-500">*</span></label>
                    <input type="file" name="sk_file" required accept=".pdf,.jpg,.jpeg,.png"
                           class="w-full text-xs text-slate-700 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-white file:text-[#0B2A5B] file:font-bold file:cursor-pointer">
                </div>

                <div class="pt-2 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" @click="skModalOpen = false" class="px-4 py-2 rounded-lg border border-slate-200 font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="submit" style="background-color: #004B9B; color: #FFFFFF;" class="px-4 py-2 rounded-lg font-bold cursor-pointer">
                        Simpan Jabatan & Upload SK
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('steppedRadialChart', (items, total) => ({
        hovered: null,
        total: Number(total) || 0,
        slices: [],
        init() {
            if (!items || !items.length || this.total <= 0) return;

            const cx = 130, cy = 130, rIn = 54;
            const maxOuter = 114, minOuter = 78;
            const gapDeg = items.length > 1 ? 4 : 0;
            let cursorDeg = -90;

            this.slices = items.map((item, idx) => {
                const rawSweep = (item.value / this.total) * 360;
                const sweep = items.length === 1 ? 356 : Math.max(8, rawSweep - gapDeg);
                const startDeg = cursorDeg + gapDeg / 2;
                const endDeg = startDeg + sweep;
                cursorDeg += rawSweep;

                const ratio = items.length > 1 ? 1 - (idx / (items.length - 1)) : 1;
                const rOut = minOuter + (maxOuter - minOuter) * ratio;

                return {
                    ...item,
                    path: this.annularSectorPath(cx, cy, rIn, rOut, startDeg, endDeg, 7),
                };
            });
        },
        polar(cx, cy, r, deg) {
            const rad = (deg * Math.PI) / 180;
            return { x: cx + r * Math.cos(rad), y: cy + r * Math.sin(rad) };
        },
        annularSectorPath(cx, cy, rIn, rOut, startDeg, endDeg, radius) {
            const sweep = endDeg - startDeg;
            const cr = Math.min(radius, (rOut - rIn) / 2.5, (sweep * Math.PI / 180) * rIn / 2.5);
            const dOut = (cr / rOut) * (180 / Math.PI);
            const dIn = (cr / rIn) * (180 / Math.PI);
            const largeArc = sweep > 180 ? 1 : 0;

            const p1 = this.polar(cx, cy, rOut, startDeg + dOut);
            const p2 = this.polar(cx, cy, rOut, endDeg - dOut);
            const p3 = this.polar(cx, cy, rOut - cr, endDeg);
            const p4 = this.polar(cx, cy, rIn + cr, endDeg);
            const p5 = this.polar(cx, cy, rIn, endDeg - dIn);
            const p6 = this.polar(cx, cy, rIn, startDeg + dIn);
            const p7 = this.polar(cx, cy, rIn + cr, startDeg);
            const p8 = this.polar(cx, cy, rOut - cr, startDeg);

            const cOutEnd = this.polar(cx, cy, rOut, endDeg);
            const cInEnd = this.polar(cx, cy, rIn, endDeg);
            const cInStart = this.polar(cx, cy, rIn, startDeg);
            const cOutStart = this.polar(cx, cy, rOut, startDeg);

            return [
                `M ${p1.x.toFixed(2)} ${p1.y.toFixed(2)}`,
                `A ${rOut} ${rOut} 0 ${largeArc} 1 ${p2.x.toFixed(2)} ${p2.y.toFixed(2)}`,
                `Q ${cOutEnd.x.toFixed(2)} ${cOutEnd.y.toFixed(2)} ${p3.x.toFixed(2)} ${p3.y.toFixed(2)}`,
                `L ${p4.x.toFixed(2)} ${p4.y.toFixed(2)}`,
                `Q ${cInEnd.x.toFixed(2)} ${cInEnd.y.toFixed(2)} ${p5.x.toFixed(2)} ${p5.y.toFixed(2)}`,
                `A ${rIn} ${rIn} 0 ${largeArc} 0 ${p6.x.toFixed(2)} ${p6.y.toFixed(2)}`,
                `Q ${cInStart.x.toFixed(2)} ${cInStart.y.toFixed(2)} ${p7.x.toFixed(2)} ${p7.y.toFixed(2)}`,
                `L ${p8.x.toFixed(2)} ${p8.y.toFixed(2)}`,
                `Q ${cOutStart.x.toFixed(2)} ${cOutStart.y.toFixed(2)} ${p1.x.toFixed(2)} ${p1.y.toFixed(2)}`,
                'Z'
            ].join(' ');
        },
        formatShort(val) {
            const n = Number(val) || 0;
            if (n >= 1000000000) return 'Rp ' + (n / 1000000000).toFixed(2).replace('.', ',') + ' M';
            if (n >= 1000000) return 'Rp ' + (n / 1000000).toFixed(1).replace('.', ',') + ' jt';
            return window.formatRupiah(n);
        }
    }));
});
</script>
@endpush