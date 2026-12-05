@extends('layouts.app')

@section('title', 'Rencana Peninjauan Gaji')
@section('page_title', 'Rencana Peninjauan Gaji')
@section('page_subtitle', 'Kelola pengajuan penyesuaian gaji pokok & tambah tunjangan — dari Pengajuan langsung pilih Terapkan')

@section('header_actions')
    <button type="button" @click="$dispatch('open-new-review-modal')"
            style="background-color: #004B9B; color: #FFFFFF;"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold shadow-xs hover:opacity-95 transition cursor-pointer">
        <span>+ Buat Pengajuan Peninjauan</span>
    </button>
@endsection

@section('content')
@php
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
@endphp

<div x-data="salaryReviewPage(@js($pegawaiOptions))" @open-new-review-modal.window="modalOpen = true" class="space-y-5">
    {{-- Status Pipeline Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach(['' => 'Semua', 'PENGAJUAN' => 'Pengajuan', 'DITERAPKAN' => 'Diterapkan', 'DITOLAK' => 'Ditolak'] as $st => $label)
            @php
                $countVal = $st === '' ? $counts['ALL'] : ($counts[$st] ?? 0);
                $isActive = ($st === 'PENGAJUAN' && in_array($statusFilter, ['PENGAJUAN', 'DRAFT', 'DIAJUKAN', 'DISETUJUI'], true))
                    || ($st !== 'PENGAJUAN' && $statusFilter === $st);
            @endphp
            <a href="{{ route('peninjauan-gaji.index', array_filter(['status' => $st, 'jenis_pegawai' => $jenisFilter, 'search' => $search])) }}"
               style="{{ $isActive ? 'background-color: #0B2A5B; color: #FFFFFF;' : '' }}"
               class="p-4 rounded-2xl border transition {{ $isActive ? 'border-[#0B2A5B] shadow-sm' : 'bg-white text-slate-700 border-slate-200/80 hover:border-[#004B9B]/40' }}">
                <div class="text-2xl font-extrabold tabular-nums">{{ $countVal }}</div>
                <div class="text-xs font-bold mt-0.5 {{ $isActive ? 'text-amber-300' : 'text-slate-500' }}">{{ $label }}</div>
            </a>
        @endforeach
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('peninjauan-gaji.index') }}" class="bg-white rounded-2xl border border-slate-200/80 p-4 flex flex-wrap items-center gap-3">
        <input type="hidden" name="status" value="{{ $statusFilter }}">
        <select name="jenis_pegawai" class="h-9 px-3 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 outline-none">
            <option value="">Semua Jenis Pegawai</option>
            <option value="DOSEN" @selected($jenisFilter === 'DOSEN')>Dosen</option>
            <option value="TENDIK" @selected($jenisFilter === 'TENDIK')>Tenaga Kependidikan</option>
        </select>
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau NIP..."
               class="flex-1 min-w-[200px] h-9 px-3.5 rounded-xl border border-slate-200 text-xs focus:border-[#004B9B] outline-none">
        <button type="submit" class="h-9 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">Filter</button>
    </form>

    {{-- Daftar Pengajuan Peninjauan --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50/70 text-[11px] text-slate-400 uppercase tracking-wider font-semibold">
                    <tr>
                        <th class="px-5 py-3 text-left">Pegawai</th>
                        <th class="px-4 py-3 text-left">Status & Berlaku</th>
                        <th class="px-4 py-3 text-right">Total Saat Ini</th>
                        <th class="px-4 py-3 text-right">Total Usulan</th>
                        <th class="px-4 py-3 text-right">Perubahan</th>
                        <th class="px-4 py-3 text-left">Alasan & Tambahan</th>
                        <th class="px-5 py-3 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($reviews as $p)
                        @php
                            $rev = $p->rencana_peninjauan_gaji;
                            $st = $rev['status'] ?? 'DIAJUKAN';
                            $isPending = in_array($st, ['DRAFT', 'DIAJUKAN', 'DISETUJUI'], true);
                            $badgeClass = $st === 'DITERAPKAN'
                                ? 'bg-emerald-50 border-emerald-200 text-emerald-700'
                                : ($st === 'DITOLAK'
                                    ? 'bg-rose-50 border-rose-200 text-rose-700'
                                    : 'bg-amber-50 border-amber-200 text-amber-800');
                            $badgeLabel = $isPending ? 'PENGAJUAN' : $st;
                            $selisih = (float) ($rev['selisih_penghasilan'] ?? 0);
                            $persen = (float) ($rev['persentase_perubahan'] ?? 0);
                            $extraAllowances = $rev['tunjangan_tambahan'] ?? [];
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-3.5" data-sort-value="{{ $p->nama }}">
                                <a href="{{ route('pegawai.show', $p) }}" class="font-bold text-slate-900 hover:text-[#004B9B]">{{ $p->nama }}</a>
                                <div class="text-[11px] text-slate-400 mt-0.5">{{ $p->jenis_pegawai }} · Periode {{ $p->periode }} · {{ $p->nip_nik_yayasan }}</div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap" data-sort-value="{{ $badgeLabel }}">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full border text-[10px] font-bold {{ $badgeClass }}">{{ $badgeLabel }}</span>
                                <div class="text-[11px] text-slate-500 mt-1">Berlaku: <strong>{{ $rev['tanggal_berlaku'] ?? '-' }}</strong></div>
                            </td>
                            <td class="px-4 py-3.5 text-right tabular-nums text-slate-600">{{ $rp($rev['total_penghasilan_saat_ini'] ?? 0) }}</td>
                            <td class="px-4 py-3.5 text-right tabular-nums font-extrabold text-[#0B2A5B]">{{ $rp($rev['total_penghasilan_usulan'] ?? 0) }}</td>
                            <td class="px-4 py-3.5 text-right tabular-nums font-bold {{ $selisih > 0 ? 'text-emerald-700' : ($selisih < 0 ? 'text-rose-600' : 'text-slate-500') }}">
                                {{ $selisih > 0 ? '+' : '' }}{{ $rp($selisih) }}
                                <div class="text-[10px]">({{ $persen > 0 ? '+' : '' }}{{ $persen }}%)</div>
                            </td>
                            <td class="px-4 py-3.5 text-slate-600 max-w-xs">
                                <div>{{ $rev['alasan_peninjauan'] ?? '-' }}</div>
                                @if(!empty($extraAllowances))
                                    <div class="flex flex-wrap gap-1 mt-1">
                                        @foreach($extraAllowances as $ea)
                                            <span class="inline-flex px-1.5 py-0.5 rounded bg-blue-50 text-[#004B9B] text-[10px] font-semibold">
                                                + {{ $ea['keterangan'] ?: 'Tunjangan' }} ({{ $rp($ea['nominal'] ?? 0) }})
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if($isPending)
                                        <form action="{{ route('peninjauan-gaji.apply', $p) }}" method="POST" class="inline"
                                              onsubmit="return confirm('Terapkan perubahan gaji {{ addslashes($p->nama) }} untuk berlaku {{ $rev['tanggal_berlaku'] ?? '' }}?')">
                                            @csrf
                                            <button type="submit" style="background-color: #059669; color: #FFFFFF;" class="px-3 py-1.5 rounded-lg font-bold cursor-pointer hover:opacity-95 transition">
                                                Terapkan
                                            </button>
                                        </form>
                                    @endif

                                    <a href="{{ route('pegawai.show', $p) }}" class="inline-flex px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:border-[#004B9B] hover:text-[#004B9B] text-slate-700 font-semibold">Detail</a>

                                    @if($st !== 'DITERAPKAN')
                                        <form action="{{ route('peninjauan-gaji.destroy', $p) }}" method="POST" class="inline"
                                              onsubmit="return confirm('Hapus pengajuan peninjauan gaji untuk {{ addslashes($p->nama) }}? Data pegawai tetap aman dan tidak ikut terhapus.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold transition cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-12 text-center text-slate-400">Belum ada pengajuan peninjauan gaji pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Buat Pengajuan Peninjauan Gaji (Dengan Search Dosen & + Tambah Tunjangan) --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="modalOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
        <div class="relative z-10 w-full max-w-2xl bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden max-h-[92vh] flex flex-col">
            <div style="background-color: #0B2A5B;" class="px-6 py-4 text-white flex items-center justify-between shrink-0">
                <div>
                    <h3 class="text-sm font-extrabold">Buat Pengajuan Peninjauan Gaji</h3>
                    <p class="text-[11px] text-blue-200 mt-0.5">Cari dosen/pegawai, sesuaikan gaji atau tambah tunjangan baru, lalu simpan pengajuan</p>
                </div>
                <button type="button" @click="modalOpen = false" class="p-1 rounded-lg text-blue-200 hover:bg-white/10 hover:text-white cursor-pointer">✕</button>
            </div>

            <form :action="'/peninjauan-gaji/' + selectedId" method="POST" class="p-6 overflow-y-auto space-y-5 text-xs">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-start">
                    {{-- Searchable Dosen / Pegawai Combobox --}}
                    <div class="sm:col-span-8 relative" @click.away="dropdownOpen = false">
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-bold text-slate-700">Cari & Pilih Dosen / Pegawai <span class="text-rose-500">*</span></label>
                            <div class="inline-flex items-center gap-1">
                                <button type="button" @click="jenisSearchFilter = 'ALL'; dropdownOpen = true"
                                        :class="jenisSearchFilter === 'ALL' ? 'bg-[#0B2A5B] text-white' : 'bg-slate-100 text-slate-600'"
                                        class="px-2 py-0.5 rounded-md text-[10px] font-bold cursor-pointer transition">Semua</button>
                                <button type="button" @click="jenisSearchFilter = 'DOSEN'; dropdownOpen = true"
                                        :class="jenisSearchFilter === 'DOSEN' ? 'bg-[#004B9B] text-white' : 'bg-slate-100 text-slate-600'"
                                        class="px-2 py-0.5 rounded-md text-[10px] font-bold cursor-pointer transition">Dosen</button>
                                <button type="button" @click="jenisSearchFilter = 'TENDIK'; dropdownOpen = true"
                                        :class="jenisSearchFilter === 'TENDIK' ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-600'"
                                        class="px-2 py-0.5 rounded-md text-[10px] font-bold cursor-pointer transition">Tendik</button>
                            </div>
                        </div>

                        <div class="relative flex items-center">
                            <svg width="15" height="15" class="absolute left-3 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                            </svg>
                            <input type="text"
                                   x-model="searchQuery"
                                   @focus="dropdownOpen = true"
                                   @input="dropdownOpen = true; if (selectedObj) { selectedId = ''; selectedObj = null; }"
                                   placeholder="Ketik nama dosen, NIP, NIDN, fakultas, atau unit..."
                                   autocomplete="off"
                                   class="w-full h-10 pl-9 pr-9 rounded-xl border border-slate-300 bg-white text-xs sm:text-sm font-semibold text-slate-800 focus:border-[#004B9B] focus:ring-2 focus:ring-blue-500/15 outline-none">
                            <button type="button" x-show="searchQuery" @click="clearSelected()"
                                    title="Hapus pilihan"
                                    class="absolute right-2.5 p-1 text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
                        </div>

                        {{-- Dropdown Hasil Pencarian --}}
                        <div x-show="dropdownOpen" x-cloak
                             class="absolute z-30 left-0 right-0 mt-1.5 max-h-56 overflow-y-auto rounded-xl bg-white border border-slate-200 shadow-xl divide-y divide-slate-100">
                            <template x-for="opt in filteredOptions" :key="opt.id">
                                <button type="button"
                                        @click="selectPegawai(opt)"
                                        class="w-full px-3.5 py-2.5 text-left hover:bg-blue-50/70 transition flex items-center justify-between gap-2 cursor-pointer">
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 truncate" x-text="opt.nama"></div>
                                        <div class="text-[11px] text-slate-500 truncate">
                                            <span x-text="opt.nip_nik_yayasan"></span>
                                            <span x-show="opt.nidn_nidk_nuptk" x-text="' · NIDN ' + opt.nidn_nidk_nuptk"></span>
                                            <span> · </span>
                                            <span x-text="opt.jenis_pegawai === 'DOSEN' ? (opt.program_studi || opt.fakultas || 'Dosen') : (opt.unit || 'Tendik')"></span>
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="inline-flex px-2 py-0.5 rounded-md text-[10px] font-bold"
                                              :class="opt.jenis_pegawai === 'DOSEN' ? 'bg-blue-50 text-[#004B9B]' : 'bg-amber-50 text-amber-700'"
                                              x-text="opt.jenis_pegawai"></span>
                                        <div class="text-[10px] text-slate-400 mt-0.5" x-text="opt.periode"></div>
                                    </div>
                                </button>
                            </template>
                            <div x-show="filteredOptions.length === 0" class="px-4 py-4 text-center text-slate-400 text-xs">
                                Tidak ditemukan dosen/pegawai yang cocok dengan kata kunci tersebut.
                            </div>
                        </div>
                    </div>

                    <div class="sm:col-span-4">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Tanggal Mulai Berlaku <span class="text-rose-500">*</span></label>
                        <input type="date" name="tanggal_berlaku" value="{{ now()->addMonth()->startOfMonth()->format('Y-m-d') }}" required
                               class="w-full h-10 px-3.5 rounded-xl border border-slate-300 bg-white text-xs sm:text-sm font-semibold text-slate-800 focus:border-[#004B9B] focus:ring-2 focus:ring-blue-500/15 outline-none">
                    </div>
                </div>

                <div x-show="selectedObj" x-cloak class="p-4 rounded-2xl bg-[#F8FAFC] border border-slate-200/80 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-200/70 pb-2.5">
                        <span class="text-xs font-extrabold text-[#0B2A5B]">Komponen Penghasilan Usulan</span>
                        <span class="text-[11px] font-semibold text-slate-500" x-text="selectedObj?.jenis_pegawai === 'DOSEN' ? 'Mode Dosen (Termasuk SERDOS)' : 'Mode Tenaga Kependidikan'"></span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Gaji Pokok Usulan</label>
                            <div class="flex items-center h-10 rounded-xl border border-slate-300 bg-white overflow-hidden focus-within:border-[#004B9B] focus-within:ring-2 focus-within:ring-blue-500/15">
                                <span class="px-3 h-full flex items-center bg-slate-50 border-r border-slate-200 text-xs font-semibold text-slate-400">Rp</span>
                                <input type="number" step="1000" min="0" name="gaji_pokok_usulan" x-model.number="form.gaji_pokok" required
                                       class="flex-1 min-w-0 h-full px-3 bg-transparent border-0 text-sm font-bold text-[#0B2A5B] tabular-nums focus:outline-none focus:ring-0">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Tunjangan Jabatan / Struktural</label>
                            <div class="flex items-center h-10 rounded-xl border border-slate-300 bg-white overflow-hidden focus-within:border-[#004B9B] focus-within:ring-2 focus-within:ring-blue-500/15">
                                <span class="px-3 h-full flex items-center bg-slate-50 border-r border-slate-200 text-xs font-semibold text-slate-400">Rp</span>
                                <input type="number" step="1000" min="0" name="tunjangan_jabatan_usulan" x-model.number="form.tunj_jabatan"
                                       class="flex-1 min-w-0 h-full px-3 bg-transparent border-0 text-sm font-semibold text-slate-800 tabular-nums focus:outline-none focus:ring-0">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Tunjangan Fungsional</label>
                            <div class="flex items-center h-10 rounded-xl border border-slate-300 bg-white overflow-hidden focus-within:border-[#004B9B] focus-within:ring-2 focus-within:ring-blue-500/15">
                                <span class="px-3 h-full flex items-center bg-slate-50 border-r border-slate-200 text-xs font-semibold text-slate-400">Rp</span>
                                <input type="number" step="1000" min="0" name="tunjangan_fungsional_usulan" x-model.number="form.tunj_fungsional"
                                       class="flex-1 min-w-0 h-full px-3 bg-transparent border-0 text-sm font-semibold text-slate-800 tabular-nums focus:outline-none focus:ring-0">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Tunjangan Kos</label>
                            <div class="flex items-center h-10 rounded-xl border border-slate-300 bg-white overflow-hidden focus-within:border-[#004B9B] focus-within:ring-2 focus-within:ring-blue-500/15">
                                <span class="px-3 h-full flex items-center bg-slate-50 border-r border-slate-200 text-xs font-semibold text-slate-400">Rp</span>
                                <input type="number" step="1000" min="0" name="tunjangan_kos_usulan" x-model.number="form.tunj_kos"
                                       class="flex-1 min-w-0 h-full px-3 bg-transparent border-0 text-sm font-semibold text-slate-800 tabular-nums focus:outline-none focus:ring-0">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Tunjangan Kehadiran</label>
                            <div class="flex items-center h-10 rounded-xl border border-slate-300 bg-white overflow-hidden focus-within:border-[#004B9B] focus-within:ring-2 focus-within:ring-blue-500/15">
                                <span class="px-3 h-full flex items-center bg-slate-50 border-r border-slate-200 text-xs font-semibold text-slate-400">Rp</span>
                                <input type="number" step="1000" min="0" name="tunjangan_kehadiran_usulan" x-model.number="form.tunj_kehadiran"
                                       class="flex-1 min-w-0 h-full px-3 bg-transparent border-0 text-sm font-semibold text-slate-800 tabular-nums focus:outline-none focus:ring-0">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Tunjangan Lainnya</label>
                            <div class="flex items-center h-10 rounded-xl border border-slate-300 bg-white overflow-hidden focus-within:border-[#004B9B] focus-within:ring-2 focus-within:ring-blue-500/15">
                                <span class="px-3 h-full flex items-center bg-slate-50 border-r border-slate-200 text-xs font-semibold text-slate-400">Rp</span>
                                <input type="number" step="1000" min="0" name="tunjangan_lainnya_usulan" x-model.number="form.tunj_lain"
                                       class="flex-1 min-w-0 h-full px-3 bg-transparent border-0 text-sm font-semibold text-slate-800 tabular-nums focus:outline-none focus:ring-0">
                            </div>
                        </div>

                        <div x-show="selectedObj?.jenis_pegawai === 'DOSEN'" class="sm:col-span-2 p-3.5 rounded-xl bg-amber-50/70 border border-amber-200">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <label class="text-xs font-bold text-amber-900">Tunjangan SERDOS Usulan (Khusus Dosen)</label>
                                <div class="flex items-center h-10 sm:w-64 rounded-xl border border-amber-300 bg-white overflow-hidden focus-within:border-amber-500 focus-within:ring-2 focus-within:ring-amber-400/20">
                                    <span class="px-3 h-full flex items-center bg-amber-50/70 border-r border-amber-200 text-xs font-semibold text-amber-700">Rp</span>
                                    <input type="number" step="1000" min="0" name="tunjangan_serdos_usulan" x-model.number="form.tunj_serdos"
                                           class="flex-1 min-w-0 h-full px-3 bg-transparent border-0 text-sm font-bold text-amber-900 tabular-nums focus:outline-none focus:ring-0">
                                </div>
                            </div>
                        </div>

                        {{-- Bagian Baru: + Tambah Tunjangan Dinamis --}}
                        <div class="sm:col-span-2 pt-3 border-t border-slate-200/80 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <div class="text-xs font-extrabold text-[#0B2A5B]">Tunjangan Tambahan Baru</div>
                                    <div class="text-[11px] text-slate-500">Tambahkan item tunjangan baru (otomatis masuk ke perhitungan saat diterapkan)</div>
                                </div>
                                <button type="button" @click="addTunjangan()"
                                        style="background-color: #004B9B; color: #FFFFFF;"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-[11px] font-bold shadow-2xs hover:opacity-95 transition cursor-pointer shrink-0">
                                    <span>+ Tambah Tunjangan</span>
                                </button>
                            </div>

                            <div x-show="tunjanganTambahan.length > 0" x-cloak class="space-y-2">
                                <template x-for="(item, idx) in tunjanganTambahan" :key="idx">
                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center p-2.5 rounded-xl bg-white border border-slate-200">
                                        <div class="sm:col-span-6">
                                            <input type="text"
                                                   :name="`tunjangan_tambahan[${idx}][keterangan]`"
                                                   x-model="item.keterangan"
                                                   required
                                                   placeholder="Nama tunjangan (misal: Tunjangan Riset / Koordinator)"
                                                   class="w-full h-9 px-3 rounded-lg border border-slate-300 text-xs text-slate-800 focus:border-[#004B9B] outline-none">
                                        </div>
                                        <div class="sm:col-span-5">
                                            <div class="flex items-center h-9 rounded-lg border border-slate-300 bg-white overflow-hidden focus-within:border-[#004B9B]">
                                                <span class="px-2.5 h-full flex items-center bg-slate-50 border-r border-slate-200 text-[11px] font-semibold text-slate-400">Rp</span>
                                                <input type="number" step="1000" min="0"
                                                       :name="`tunjangan_tambahan[${idx}][nominal]`"
                                                       x-model.number="item.nominal"
                                                       required
                                                       class="flex-1 min-w-0 h-full px-2.5 bg-transparent border-0 text-xs font-bold text-[#0B2A5B] tabular-nums focus:outline-none focus:ring-0">
                                            </div>
                                        </div>
                                        <div class="sm:col-span-1 flex justify-end">
                                            <button type="button" @click="removeTunjangan(idx)"
                                                    title="Hapus tunjangan"
                                                    class="p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold cursor-pointer">✕</button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                <div x-show="selectedObj" x-cloak class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Alasan Peninjauan <span class="text-rose-500">*</span></label>
                        <input type="text" name="alasan_peninjauan" required placeholder="Contoh: Penyesuaian gaji tahunan / Tambahan tugas riset"
                               class="w-full h-10 px-3.5 rounded-xl border border-slate-300 bg-white text-sm text-slate-900 focus:border-[#004B9B] focus:ring-2 focus:ring-blue-500/15 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Catatan Tambahan</label>
                        <input type="text" name="catatan" placeholder="Catatan opsional untuk pimpinan atau bagian keuangan..."
                               class="w-full h-10 px-3.5 rounded-xl border border-slate-300 bg-white text-sm text-slate-900 focus:border-[#004B9B] focus:ring-2 focus:ring-blue-500/15 outline-none">
                    </div>
                </div>

                <div x-show="selectedObj" x-cloak class="p-4 rounded-2xl bg-blue-50/70 border border-blue-200/80 flex items-center justify-between gap-4">
                    <div class="space-y-0.5">
                        <div class="text-xs text-slate-600">Total Saat Ini: <strong class="tabular-nums text-slate-800" x-text="window.formatRupiah(currentTotal)"></strong></div>
                        <div class="text-sm font-extrabold text-[#0B2A5B]">Total Usulan: <span class="tabular-nums" x-text="window.formatRupiah(proposedTotal)"></span></div>
                        <div x-show="totalTunjanganTambahan > 0" class="text-[10px] font-semibold text-[#004B9B]">
                            Termasuk tunjangan tambahan baru sebesar <span class="tabular-nums" x-text="window.formatRupiah(totalTunjanganTambahan)"></span>
                        </div>
                        <div x-show="honorTetap > 0" class="text-[10px] text-slate-500">
                            Termasuk honor mengajar & bimbingan aktif sebesar <span class="font-semibold tabular-nums" x-text="window.formatRupiah(honorTetap)"></span>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-sm font-extrabold tabular-nums"
                             :class="delta > 0 ? 'text-emerald-700' : (delta < 0 ? 'text-rose-600' : 'text-slate-500')"
                             x-text="(delta > 0 ? '+' : '') + window.formatRupiah(delta)"></div>
                        <div class="text-xs font-bold tabular-nums"
                             :class="delta > 0 ? 'text-emerald-600' : (delta < 0 ? 'text-rose-500' : 'text-slate-400')"
                             x-text="(delta > 0 ? '+' : '') + deltaPct + '%'"></div>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 font-bold text-slate-600 cursor-pointer">Batal</button>
                    <button type="submit" :disabled="!selectedId"
                            style="background-color: #0B2A5B; color: #FFFFFF;"
                            class="px-5 py-2.5 rounded-xl disabled:opacity-40 font-bold shadow-xs cursor-pointer">
                        Simpan Pengajuan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection