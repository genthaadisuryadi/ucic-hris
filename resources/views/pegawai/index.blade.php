@extends('layouts.app')

@section('title', 'Data Pegawai & Payroll')
@section('page_title', 'Data Pegawai & Payroll')
@section('page_subtitle', 'Kelola biodata Dosen & Tendik, komponen penghasilan, potongan, serta salin periode bulanan')

@section('header_actions')
    <div class="flex items-center gap-2">
        <button type="button" @click="$dispatch('open-clone-modal')"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 cursor-pointer">
            <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 01-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 011.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 00-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 01-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 00-3.375-3.375h-1.5a1.125 1.125 0 01-1.125-1.125v-1.5a3.375 3.375 0 00-3.375-3.375H9.75"/></svg>
            <span class="hidden sm:inline">Salin Periode</span>
        </button>

        <a href="{{ route('pegawai.export-excel', ['periode' => $periode, 'jenis_pegawai' => $jenis, 'search' => $search]) }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
            <span class="hidden sm:inline">Excel</span>
        </a>

        <a href="{{ route('pegawai.create') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#0B2A5B] hover:bg-blue-900 text-white text-xs font-bold shadow-xs">
            <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            <span>Tambah Pegawai</span>
        </a>
    </div>
@endsection

@section('content')
@php $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.'); @endphp

<div x-data="{ cloneOpen: false }" @open-clone-modal.window="cloneOpen = true" class="space-y-5">
    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('pegawai.index') }}"
          class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-2xs flex flex-col md:flex-row md:items-center gap-3">
        <div class="flex flex-wrap items-center gap-2.5 flex-1">
            <select name="periode" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-bold text-[#0B2A5B] bg-slate-50/70">
                <option value="">Semua Periode</option>
                @foreach($availablePeriodes as $per)
                    <option value="{{ $per }}" @selected($periode === $per)>Periode {{ $per }}</option>
                @endforeach
            </select>

            <select name="jenis_pegawai" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700">
                <option value="">Semua Jenis</option>
                <option value="DOSEN" @selected($jenis === 'DOSEN')>Dosen</option>
                <option value="TENDIK" @selected($jenis === 'TENDIK')>Tenaga Kependidikan</option>
            </select>

            <input type="text" name="search" value="{{ $search }}" placeholder="Cari Nama, NIP/NIK Yayasan, atau NIDN..."
                   class="flex-1 min-w-[220px] px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:border-[#0B2A5B] outline-none">
        </div>

        <div class="flex items-center gap-2">
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">Terapkan</button>
            <a href="{{ route('pegawai.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
        </div>
    </form>

    {{-- Tabel Data Pegawai --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-bold">
                    <tr>
                        <th class="px-5 py-3.5 text-left">Pegawai & Identitas</th>
                        <th class="px-4 py-3.5 text-left">Periode & Jenis</th>
                        <th class="px-4 py-3.5 text-left">Fakultas / Prodi / Unit</th>
                        <th class="px-4 py-3.5 text-left">Status & Masa Kerja</th>
                        <th class="px-4 py-3.5 text-right">Total Penghasilan</th>
                        <th class="px-4 py-3.5 text-right">Take-Home Pay</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pegawais as $p)
                        @php $revStatus = $p->review_status; @endphp
                        <tr class="hover:bg-blue-50/30 transition">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('pegawai.show', $p) }}" class="font-bold text-slate-900 hover:text-blue-700 text-sm">{{ $p->nama }}</a>
                                <div class="text-[11px] text-slate-500 mt-0.5 font-mono">
                                    NIP: {{ $p->nip_nik_yayasan }}
                                    @if($p->nidn_nidk_nuptk) · NIDN: {{ $p->nidn_nidk_nuptk }} @endif
                                </div>
                                @if($revStatus)
                                    <span class="mt-1 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                        Peninjauan: {{ $revStatus }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="font-bold text-[#0B2A5B] tabular-nums">{{ $p->periode }}</div>
                                <span class="mt-1 inline-flex px-2 py-0.5 rounded-md text-[10px] font-bold {{ $p->jenis_pegawai === 'DOSEN' ? 'bg-blue-50 text-blue-700' : 'bg-amber-50 text-amber-800' }}">
                                    {{ $p->jenis_pegawai }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                @if($p->jenis_pegawai === 'DOSEN')
                                    <div class="font-semibold text-slate-800">{{ $p->fakultas ?? '-' }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $p->program_studi ?? '-' }}</div>
                                @else
                                    <div class="font-semibold text-slate-800">{{ $p->unit ?? '-' }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $p->jabatan_struktural ?? 'Staf' }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full font-bold text-[10px] {{ strtolower((string)$p->status_keaktifan) === 'aktif' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $p->status_keaktifan ?? '-' }}
                                </span>
                                <span class="ml-1 text-[11px] font-semibold text-slate-600">{{ $p->status_kepegawaian }}</span>
                                <div class="text-[11px] text-slate-400 mt-0.5">Masa kerja: {{ $p->masa_kerja ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-right tabular-nums">
                                <div class="font-bold text-slate-800">{{ $rp($p->total_penghasilan) }}</div>
                                @if($p->jenis_pegawai === 'DOSEN' && (float)$p->total_serdos > 0)
                                    <div class="text-[10px] text-amber-700">Inc. SERDOS {{ $rp($p->total_serdos) }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right tabular-nums">
                                <div class="font-extrabold text-emerald-700 text-sm">{{ $rp($p->take_home_pay) }}</div>
                                <div class="text-[10px] text-slate-400">Biaya: {{ $rp($p->total_biaya_pegawai) }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('pegawai.show', $p) }}" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">Lihat</a>
                                    <a href="{{ route('pegawai.edit', $p) }}" class="px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold">Edit</a>
                                    <a href="{{ route('pegawai.slip-pdf', $p) }}" target="_blank" class="px-2.5 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold">PDF</a>
                                    <form action="{{ route('pegawai.destroy', $p) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Hapus data {{ addslashes($p->nama) }} periode {{ $p->periode }}?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold cursor-pointer">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-slate-400">
                                Belum ada data pegawai yang cocok dengan filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($pegawais->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">{{ $pegawais->links() }}</div>
        @endif
    </div>

    {{-- Modal Salin Periode (Clone Period) --}}
    <div x-show="cloneOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="cloneOpen = false" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs"></div>
        <div class="relative z-10 w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="p-5 bg-[#0B2A5B] text-white flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-extrabold">Salin Data Payroll Antar Periode</h3>
                    <p class="text-[11px] text-blue-200 mt-0.5">Duplikasi pegawai aktif, hitung ulang masa kerja & tarif terbaru</p>
                </div>
                <button @click="cloneOpen = false" class="text-blue-200 hover:text-white">✕</button>
            </div>
            <form action="{{ route('pegawai.clone-period') }}" method="POST" class="p-5 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Periode Sumber</label>
                    <select name="source_periode" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-bold text-slate-800">
                        @foreach($availablePeriodes as $per)
                            <option value="{{ $per }}">{{ $per }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Periode Tujuan (YYYY-MM)</label>
                    <input type="month" name="target_periode" value="{{ now()->addMonth()->format('Y-m') }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-bold text-[#0B2A5B]">
                    <p class="text-[11px] text-slate-500 mt-1">Data periode sumber tidak berubah. Pegawai yang sudah ada di periode tujuan dilewati otomatis.</p>
                </div>
                <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" @click="cloneOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#0B2A5B] hover:bg-blue-900 text-white text-xs font-bold cursor-pointer">Jalankan Salin</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection