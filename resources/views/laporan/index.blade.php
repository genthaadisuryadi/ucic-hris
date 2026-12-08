@extends('layouts.app')

@section('title', 'Laporan Gaji & Tunjangan')
@section('page_title', 'Laporan Gaji & Tunjangan')
@section('page_subtitle', 'Laporan terpisah Dosen (Internal CIC vs SERDOS) dan Tenaga Kependidikan siap cetak PDF, Export Payroll PDF, & Excel')

@section('header_actions')
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('laporan.export-payroll-pdf', ['periode' => $periode, 'search' => $search]) }}" target="_blank"
           style="background-color: #0B2A5B; color: #FFFFFF;"
           class="px-4 py-2 rounded-xl hover:opacity-95 text-xs font-bold shadow-xs transition">Export Payroll PDF</a>
        <a href="{{ route('laporan.print', ['periode' => $periode, 'jenis_pegawai' => $jenis]) }}" target="_blank"
           class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-xs">Cetak PDF</a>
        <a href="{{ route('laporan.export-excel', ['periode' => $periode, 'jenis_pegawai' => $jenis, 'search' => $search]) }}"
           class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs">Export Excel</a>
    </div>
@endsection

@section('content')
@php $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.'); @endphp

<div class="space-y-5">
    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('laporan.index') }}" class="bg-white rounded-2xl border border-slate-200/90 p-4 flex flex-wrap items-center gap-3">
        <select name="periode" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-bold text-[#0B2A5B]">
            @foreach($availablePeriodes as $per)
                <option value="{{ $per }}" @selected($periode === $per)>Periode {{ $per }}</option>
            @endforeach
        </select>

        <div class="inline-flex p-1 rounded-xl bg-slate-100">
            <a href="{{ route('laporan.index', ['periode' => $periode, 'jenis_pegawai' => 'DOSEN']) }}"
               class="px-4 py-1.5 rounded-lg text-xs font-bold {{ $jenis === 'DOSEN' ? 'bg-[#0B2A5B] text-white' : 'text-slate-600' }}">Laporan Dosen</a>
            <a href="{{ route('laporan.index', ['periode' => $periode, 'jenis_pegawai' => 'TENDIK']) }}"
               class="px-4 py-1.5 rounded-lg text-xs font-bold {{ $jenis === 'TENDIK' ? 'bg-[#0B2A5B] text-white' : 'text-slate-600' }}">Laporan Tendik</a>
        </div>
        <input type="hidden" name="jenis_pegawai" value="{{ $jenis }}">

        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama / NIP / NIDN..." class="flex-1 min-w-[180px] px-3.5 py-2 rounded-xl border border-slate-200 text-xs">
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold cursor-pointer">Tampilkan</button>
    </form>

    <div class="px-4 py-3 rounded-xl bg-blue-50 border border-blue-100 text-xs text-[#0B2A5B]">
        <strong>Catatan SRS:</strong> Laporan ini hanya menampilkan komponen gaji aktif periode <strong>{{ $periode }}</strong>. Rencana peninjauan gaji yang belum disetujui & diterapkan tidak masuk dalam perhitungan.
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase font-bold">
                    <tr>
                        <th class="px-4 py-3 text-left">Nama & Identitas</th>
                        @if($jenis === 'DOSEN')
                            <th class="px-3 py-3 text-left">Fak / Prodi / JAD</th>
                            <th class="px-3 py-3 text-left">Masa Kerja (NIDN)</th>
                            <th class="px-3 py-3 text-right">Gaji Pokok</th>
                            <th class="px-3 py-3 text-right">Internal (CIC)</th>
                            <th class="px-3 py-3 text-right">SERDOS</th>
                        @else
                            <th class="px-3 py-3 text-left">Unit Kerja</th>
                            <th class="px-3 py-3 text-left">Masa Kerja (Masuk)</th>
                            <th class="px-3 py-3 text-right">Gaji Pokok</th>
                        @endif
                        <th class="px-3 py-3 text-right">Total Bruto</th>
                        <th class="px-3 py-3 text-right">Potongan</th>
                        <th class="px-3 py-3 text-right">Take-Home Pay</th>
                        <th class="px-3 py-3 text-right">Iuran Yayasan</th>
                        <th class="px-4 py-3 text-right">Total Biaya</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rows as $r)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">{{ $r->nama }}</div>
                                <div class="text-[10px] text-slate-500 font-mono">{{ $r->nip_nik_yayasan }} {{ $r->nidn_nidk_nuptk ? '· '.$r->nidn_nidk_nuptk : '' }}</div>
                                <div class="text-[10px] text-slate-400">{{ $r->nama_bank }} {{ $r->no_rekening }}</div>
                            </td>
                            @if($jenis === 'DOSEN')
                                <td class="px-3 py-3">
                                    <div class="font-semibold">{{ $r->fakultas }} — {{ $r->program_studi }}</div>
                                    <div class="text-[10px] text-slate-500">{{ $r->jabatan_fungsional ?? '-' }} · {{ $r->status_kepegawaian }} · {{ $r->kelebihan_mengajar_sks }} SKS</div>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">{{ $r->masa_kerja ?? '-' }}</td>
                                <td class="px-3 py-3 text-right tabular-nums">{{ $rp($r->gaji_pokok) }}</td>
                                <td class="px-3 py-3 text-right tabular-nums font-semibold">{{ $rp($r->total_penghasilan_internal) }}</td>
                                <td class="px-3 py-3 text-right tabular-nums font-bold text-amber-700">{{ $rp($r->total_serdos) }}</td>
                            @else
                                <td class="px-3 py-3">
                                    <div class="font-semibold">{{ $r->unit ?? '-' }}</div>
                                    <div class="text-[10px] text-slate-500">{{ $r->status_kepegawaian }} · {{ $r->jenjang_pendidikan }}</div>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">{{ $r->masa_kerja ?? '-' }}</td>
                                <td class="px-3 py-3 text-right tabular-nums">{{ $rp($r->gaji_pokok) }}</td>
                            @endif
                            <td class="px-3 py-3 text-right tabular-nums font-bold text-slate-800">{{ $rp($r->total_penghasilan) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums text-rose-600">{{ $rp($r->total_potongan) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums font-extrabold text-emerald-700">{{ $rp($r->take_home_pay) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums text-slate-600">{{ $rp($r->total_iuran_yayasan) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums font-extrabold text-[#0B2A5B]">{{ $rp($r->total_biaya_pegawai) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="12" class="px-4 py-10 text-center text-slate-400">Tidak ada data laporan untuk filter terpilih.</td></tr>
                    @endforelse
                </tbody>
                @if($rows->isNotEmpty())
                    <tfoot class="bg-[#0B2A5B] text-white font-extrabold">
                        <tr>
                            <td colspan="3" class="px-4 py-3">TOTAL ({{ $rows->count() }} {{ $jenis }})</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ $rp($totals['gaji_pokok']) }}</td>
                            @if($jenis === 'DOSEN')
                                <td class="px-3 py-3 text-right tabular-nums">{{ $rp($totals['total_internal']) }}</td>
                                <td class="px-3 py-3 text-right tabular-nums text-amber-300">{{ $rp($totals['total_serdos']) }}</td>
                            @endif
                            <td class="px-3 py-3 text-right tabular-nums">{{ $rp($totals['total_penghasilan']) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ $rp($totals['total_potongan']) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums text-emerald-300">{{ $rp($totals['take_home_pay']) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ $rp($totals['total_iuran_yayasan']) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-amber-300">{{ $rp($totals['total_biaya_pegawai']) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection