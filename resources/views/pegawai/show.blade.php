@extends('layouts.app')

@section('title', 'Detail Pegawai — ' . $pegawai->nama)
@section('page_title', $pegawai->nama)
@section('page_subtitle', $pegawai->jenis_pegawai . ' · Periode ' . $pegawai->periode . ' · NIP ' . $pegawai->nip_nik_yayasan)

@section('header_actions')
    <div class="flex items-center gap-2">
        <a href="{{ route('pegawai.index', ['periode' => $pegawai->periode]) }}" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700">← Daftar</a>
        <a href="{{ route('pegawai.edit', $pegawai) }}" class="px-3.5 py-2 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold">Edit</a>
        <a href="{{ route('pegawai.slip-pdf', $pegawai) }}" target="_blank" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-xs">Cetak Slip PDF</a>
    </div>
@endsection

@section('content')
@php
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $rev = $pegawai->rencana_peninjauan_gaji;
    $revStatus = $rev['status'] ?? null;
    $canEditReview = ! in_array($revStatus, ['DIAJUKAN', 'DISETUJUI'], true);
@endphp

<div class="space-y-6" x-data="{ showReviewForm: false, showRejectBox: false }">
    {{-- 2 Kolom Informasi Utama --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Identitas & Kepegawaian --}}
        <div class="lg:col-span-6 bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs">
            <h2 class="text-sm font-extrabold text-[#0B2A5B] pb-3 border-b border-slate-100 mb-4">Identitas & Kepegawaian</h2>
            <dl class="grid grid-cols-2 gap-y-3 gap-x-4 text-xs">
                <div><dt class="text-slate-400">Jenis Pegawai</dt><dd class="font-bold text-slate-900 mt-0.5">{{ $pegawai->jenis_pegawai }}</dd></div>
                <div><dt class="text-slate-400">Periode</dt><dd class="font-bold text-[#0B2A5B] mt-0.5">{{ $pegawai->periode }}</dd></div>
                <div><dt class="text-slate-400">NIP / NIK Yayasan</dt><dd class="font-mono font-bold text-slate-900 mt-0.5">{{ $pegawai->nip_nik_yayasan }}</dd></div>
                @if($pegawai->jenis_pegawai === 'DOSEN')
                    <div><dt class="text-slate-400">NIDN / NIDK / NUPTK</dt><dd class="font-mono font-bold text-slate-900 mt-0.5">{{ $pegawai->nidn_nidk_nuptk ?? '-' }}</dd></div>
                    <div><dt class="text-slate-400">Fakultas</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->fakultas ?? '-' }}</dd></div>
                    <div><dt class="text-slate-400">Program Studi</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->program_studi ?? '-' }}</dd></div>
                    <div><dt class="text-slate-400">Jabatan Akademik (JAD)</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->jabatan_fungsional ?? '-' }}</dd></div>
                    <div><dt class="text-slate-400">Pangkat / Golongan</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->pangkat_golongan ?? '-' }}</dd></div>
                    <div><dt class="text-slate-400">SERDOS</dt><dd class="font-bold text-amber-700 mt-0.5">{{ $pegawai->serdos ?? 'Belum' }}</dd></div>
                    <div><dt class="text-slate-400">Tgl Perolehan NIDN</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->tgl_perolehan_nidn?->format('d M Y') ?? '-' }}</dd></div>
                @else
                    <div class="col-span-2"><dt class="text-slate-400">Unit Kerja</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->unit ?? '-' }}</dd></div>
                    <div><dt class="text-slate-400">Tanggal Masuk</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->tanggal_masuk?->format('d M Y') ?? '-' }}</dd></div>
                @endif
                <div><dt class="text-slate-400">Masa Kerja</dt><dd class="font-bold text-blue-700 mt-0.5">{{ $pegawai->masa_kerja ?? '-' }}</dd></div>
                <div><dt class="text-slate-400">Status Kepegawaian</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->status_kepegawaian }} ({{ $pegawai->status_keaktifan }})</dd></div>
                <div><dt class="text-slate-400">Pendidikan</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->jenjang_pendidikan ?? '-' }}</dd></div>
                <div><dt class="text-slate-400">PTKP / NPWP</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->status_ptkp ?? '-' }} · {{ $pegawai->npwp_nik ?? '-' }}</dd></div>
                <div class="col-span-2"><dt class="text-slate-400">Jabatan Struktural</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->jabatan_struktural ?: '-' }}</dd></div>
                <div class="col-span-2"><dt class="text-slate-400">Tugas Tambahan Fungsional</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->tugas_tambahan_fungsional ?: '-' }}</dd></div>
                <div class="col-span-2"><dt class="text-slate-400">Dokumentasi SK</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->jenis_sk ?: '-' }} {{ $pegawai->nomor_sk ? '(' . $pegawai->nomor_sk . ')' : '' }}</dd></div>
            </dl>
        </div>

        {{-- Ringkasan Penghasilan & Rekening --}}
        <div class="lg:col-span-6 space-y-5">
            <div class="rounded-2xl bg-[#0B2A5B] text-white p-6 shadow-md">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-amber-300">Take-Home Pay (THP)</p>
                        <p class="text-3xl font-extrabold tabular-nums mt-1">{{ $rp($pegawai->take_home_pay) }}</p>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-white/15 text-xs font-bold">{{ $pegawai->periode }}</span>
                </div>
                <div class="mt-5 pt-4 border-t border-white/15 grid grid-cols-3 gap-3 text-xs">
                    <div><div class="text-blue-200">Internal (CIC)</div><div class="font-bold tabular-nums mt-0.5">{{ $rp($pegawai->total_penghasilan_internal) }}</div></div>
                    <div><div class="text-blue-200">SERDOS</div><div class="font-bold text-amber-300 tabular-nums mt-0.5">{{ $rp($pegawai->total_serdos) }}</div></div>
                    <div><div class="text-blue-200">Total Biaya</div><div class="font-bold tabular-nums mt-0.5">{{ $rp($pegawai->total_biaya_pegawai) }}</div></div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs">
                <h2 class="text-sm font-extrabold text-[#0B2A5B] pb-3 border-b border-slate-100 mb-4">Rekening Pembayaran</h2>
                <dl class="grid grid-cols-3 gap-4 text-xs">
                    <div><dt class="text-slate-400">Bank</dt><dd class="font-bold text-slate-900 mt-0.5">{{ $pegawai->nama_bank ?: '-' }}</dd></div>
                    <div><dt class="text-slate-400">No. Rekening</dt><dd class="font-mono font-bold text-slate-900 mt-0.5">{{ $pegawai->no_rekening ?: '-' }}</dd></div>
                    <div><dt class="text-slate-400">Atas Nama</dt><dd class="font-bold text-slate-900 mt-0.5">{{ $pegawai->atas_nama_rekening ?: '-' }}</dd></div>
                </dl>
                @if($pegawai->keterangan)
                    <p class="mt-4 pt-3 border-t border-slate-100 text-xs text-slate-600"><strong>Catatan:</strong> {{ $pegawai->keterangan }}</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Tabel Rincian Penghasilan, Potongan & Iuran Yayasan --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 text-xs">
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
            <h3 class="font-extrabold text-[#0B2A5B] uppercase tracking-wider mb-3">Rincian Penghasilan</h3>
            <div class="divide-y divide-slate-100">
                <div class="py-2 flex justify-between"><span>Gaji Pokok</span><span class="font-bold tabular-nums">{{ $rp($pegawai->gaji_pokok) }}</span></div>
                <div class="py-2 flex justify-between"><span>Tunj. Fungsional</span><span class="font-bold tabular-nums">{{ $rp($pegawai->tunj_fungsional) }}</span></div>
                <div class="py-2 flex justify-between"><span>Tunj. Struktural</span><span class="font-bold tabular-nums">{{ $rp($pegawai->tunj_struktural) }}</span></div>
                <div class="py-2 flex justify-between"><span>Tunj. Kos</span><span class="font-bold tabular-nums">{{ $rp($pegawai->tunj_kos) }}</span></div>
                <div class="py-2 flex justify-between"><span>Tunj. Kehadiran</span><span class="font-bold tabular-nums">{{ $rp($pegawai->tunj_kehadiran) }}</span></div>
                @if($pegawai->jenis_pegawai === 'DOSEN')
                    <div class="py-2 flex justify-between"><span>Honor Kelebihan ({{ $pegawai->kelebihan_mengajar_sks }} SKS)</span><span class="font-bold tabular-nums">{{ $rp($pegawai->honor_kelebihan_mengajar) }}</span></div>
                    <div class="py-2 flex justify-between"><span>Honor Bimbingan / Penguji</span><span class="font-bold tabular-nums">{{ $rp($pegawai->honor_bimbingan_penguji) }}</span></div>
                @endif
                <div class="py-2 flex justify-between"><span>Tunjangan Lain</span><span class="font-bold tabular-nums">{{ $rp($pegawai->tunj_lain) }}</span></div>
                <div class="py-2 flex justify-between bg-slate-50 px-2 font-bold"><span>Total Internal (CIC)</span><span class="tabular-nums">{{ $rp($pegawai->total_penghasilan_internal) }}</span></div>
                @if($pegawai->jenis_pegawai === 'DOSEN')
                    <div class="py-2 flex justify-between bg-amber-50 px-2 font-bold text-amber-900"><span>Total SERDOS</span><span class="tabular-nums">{{ $rp($pegawai->total_serdos) }}</span></div>
                @endif
                <div class="py-2.5 flex justify-between font-extrabold text-[#0B2A5B] text-sm"><span>Total Penghasilan</span><span class="tabular-nums">{{ $rp($pegawai->total_penghasilan) }}</span></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
            <h3 class="font-extrabold text-rose-700 uppercase tracking-wider mb-3">Rincian Potongan</h3>
            <div class="divide-y divide-slate-100">
                <div class="py-2 flex justify-between"><span>BPJS Kesehatan Karyawan</span><span class="font-bold tabular-nums">{{ $rp($pegawai->bpjs_kesehatan_1) }}</span></div>
                <div class="py-2 flex justify-between"><span>BPJS JHT Karyawan</span><span class="font-bold tabular-nums">{{ $rp($pegawai->bpjs_jht_2) }}</span></div>
                <div class="py-2 flex justify-between"><span>BPJS JP Karyawan</span><span class="font-bold tabular-nums">{{ $rp($pegawai->bpjs_jp_1) }}</span></div>
                <div class="py-2 flex justify-between"><span>PPh 21</span><span class="font-bold tabular-nums">{{ $rp($pegawai->pph21) }}</span></div>
                <div class="py-2 flex justify-between"><span>Koperasi</span><span class="font-bold tabular-nums">{{ $rp($pegawai->koperasi) }}</span></div>
                <div class="py-2 flex justify-between"><span>Pinjaman / Kasbon</span><span class="font-bold tabular-nums">{{ $rp($pegawai->pinjaman_kasbon) }}</span></div>
                <div class="py-2 flex justify-between"><span>Potongan Absensi</span><span class="font-bold tabular-nums">{{ $rp($pegawai->potongan_absensi) }}</span></div>
                <div class="py-2 flex justify-between"><span>Potongan Lain</span><span class="font-bold tabular-nums">{{ $rp($pegawai->potongan_lain) }}</span></div>
                <div class="py-2.5 flex justify-between font-extrabold text-rose-700 text-sm"><span>Total Potongan</span><span class="tabular-nums">{{ $rp($pegawai->total_potongan) }}</span></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
            <h3 class="font-extrabold text-[#0B2A5B] uppercase tracking-wider mb-3">Iuran Tanggungan Yayasan</h3>
            <div class="divide-y divide-slate-100">
                <div class="py-2 flex justify-between"><span>BPJS Kesehatan Yayasan</span><span class="font-bold tabular-nums">{{ $rp($pegawai->iuran_bpjs_kesehatan_4) }}</span></div>
                <div class="py-2 flex justify-between"><span>JHT Yayasan</span><span class="font-bold tabular-nums">{{ $rp($pegawai->iuran_jht_37) }}</span></div>
                <div class="py-2 flex justify-between"><span>JP Yayasan</span><span class="font-bold tabular-nums">{{ $rp($pegawai->iuran_jp_2) }}</span></div>
                <div class="py-2 flex justify-between"><span>JKK Yayasan</span><span class="font-bold tabular-nums">{{ $rp($pegawai->iuran_jkk_024) }}</span></div>
                <div class="py-2 flex justify-between"><span>JKM Yayasan</span><span class="font-bold tabular-nums">{{ $rp($pegawai->iuran_jkm_03) }}</span></div>
                <div class="py-2.5 flex justify-between font-extrabold text-[#0B2A5B]"><span>Total Iuran Yayasan</span><span class="tabular-nums">{{ $rp($pegawai->total_iuran_yayasan) }}</span></div>
                <div class="py-2.5 flex justify-between font-extrabold text-slate-900 text-sm bg-blue-50/70 px-2 rounded-lg mt-2">
                    <span>Total Biaya Pegawai</span><span class="tabular-nums">{{ $rp($pegawai->total_biaya_pegawai) }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Bagian Khusus SRS: Rencana Peninjauan Gaji (Terpisah dari Gaji Aktif) --}}
    <div class="bg-white rounded-2xl border border-amber-200 shadow-2xs overflow-hidden">
        <div class="p-5 bg-amber-50/70 border-b border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-extrabold text-slate-900">Rencana Peninjauan Gaji</h2>
                    @if($revStatus)
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-[#0B2A5B] text-amber-300">{{ $revStatus }}</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-200 text-slate-600">Belum Ada Rencana</span>
                    @endif
                </div>
                <p class="text-xs text-slate-600 mt-0.5">Nilai usulan tersimpan terpisah dan tidak mengubah gaji aktif sebelum berstatus DISETUJUI dan DITERAPKAN.</p>
            </div>
            @if($canEditReview)
                <button type="button" @click="showReviewForm = !showReviewForm"
                        class="px-4 py-2 rounded-xl bg-[#0B2A5B] hover:bg-blue-900 text-white text-xs font-bold cursor-pointer">
                    {{ $rev ? 'Ubah Draft Peninjauan' : '+ Buat Rencana Peninjauan' }}
                </button>
            @endif
        </div>

        <div class="p-6 space-y-5">
            @if($rev)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-xs">
                        <thead class="bg-slate-50 text-slate-500 uppercase font-bold">
                            <tr>
                                <th class="px-4 py-2.5 text-left">Komponen</th>
                                <th class="px-4 py-2.5 text-right">Nilai Saat Ini</th>
                                <th class="px-4 py-2.5 text-right">Nilai Usulan</th>
                                <th class="px-4 py-2.5 text-right">Selisih</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @php
                                $tNow = $rev['tunjangan_saat_ini'] ?? [];
                                $tNew = $rev['tunjangan_usulan'] ?? [];
                                $compRows = [
                                    ['Gaji Pokok', $rev['gaji_pokok_saat_ini'] ?? 0, $rev['gaji_pokok_usulan'] ?? 0],
                                    ['Tunjangan Jabatan / Struktural', $tNow['tunjangan_jabatan'] ?? 0, $tNew['tunjangan_jabatan'] ?? 0],
                                    ['Tunjangan Fungsional', $tNow['tunjangan_fungsional'] ?? 0, $tNew['tunjangan_fungsional'] ?? 0],
                                    ['Tunjangan Kos', $tNow['tunjangan_kos'] ?? 0, $tNew['tunjangan_kos'] ?? 0],
                                    ['Tunjangan Kehadiran', $tNow['tunjangan_kehadiran'] ?? 0, $tNew['tunjangan_kehadiran'] ?? 0],
                                    ['Tunjangan Lainnya', $tNow['tunjangan_lainnya'] ?? 0, $tNew['tunjangan_lainnya'] ?? 0],
                                ];
                                if ($pegawai->jenis_pegawai === 'DOSEN') {
                                    $compRows[] = ['Tunjangan SERDOS', $tNow['tunjangan_serdos'] ?? 0, $tNew['tunjangan_serdos'] ?? 0];
                                }
                            @endphp
                            @foreach($compRows as [$lbl, $nowVal, $newVal])
                                @php $diff = (float)$newVal - (float)$nowVal; @endphp
                                <tr>
                                    <td class="px-4 py-2.5 font-semibold text-slate-800">{{ $lbl }}</td>
                                    <td class="px-4 py-2.5 text-right tabular-nums text-slate-600">{{ $rp($nowVal) }}</td>
                                    <td class="px-4 py-2.5 text-right tabular-nums font-bold text-[#0B2A5B]">{{ $rp($newVal) }}</td>
                                    <td class="px-4 py-2.5 text-right tabular-nums font-bold {{ $diff > 0 ? 'text-emerald-600' : ($diff < 0 ? 'text-rose-600' : 'text-slate-400') }}">
                                        {{ $diff > 0 ? '+' : '' }}{{ $rp($diff) }}
                                    </td>
                                </tr>
                            @endforeach
                            <tr class="bg-blue-50/70 font-extrabold text-sm">
                                <td class="px-4 py-3 text-[#0B2A5B]">Total Penghasilan</td>
                                <td class="px-4 py-3 text-right tabular-nums text-slate-700">{{ $rp($rev['total_penghasilan_saat_ini'] ?? 0) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums text-[#0B2A5B]">{{ $rp($rev['total_penghasilan_usulan'] ?? 0) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums text-emerald-700">
                                    +{{ $rp($rev['selisih_penghasilan'] ?? 0) }} ({{ $rev['persentase_perubahan'] ?? 0 }}%)
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 p-4 rounded-xl bg-slate-50 text-xs">
                    <div><span class="text-slate-400 block">Tanggal Berlaku</span><strong class="text-slate-900">{{ $rev['tanggal_berlaku'] ?? '-' }}</strong></div>
                    <div><span class="text-slate-400 block">Alasan Peninjauan</span><strong class="text-slate-900">{{ $rev['alasan_peninjauan'] ?? '-' }}</strong></div>
                    <div><span class="text-slate-400 block">Persetujuan / Penerapan</span><strong class="text-slate-900">{{ $rev['tanggal_persetujuan'] ?? 'Belum disetujui' }}</strong></div>
                    <div><span class="text-slate-400 block">Catatan</span><span class="text-slate-700">{{ $rev['catatan'] ?: '-' }}</span></div>
                </div>

                {{-- Tombol Workflow Status Peninjauan --}}
                <div class="flex flex-wrap items-center gap-2 pt-2">
                    @if($revStatus === 'DRAFT')
                        <form action="{{ route('peninjauan-gaji.submit', $pegawai) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold cursor-pointer">Ajukan Persetujuan (DRAFT → DIAJUKAN)</button>
                        </form>
                    @elseif($revStatus === 'DIAJUKAN')
                        <form action="{{ route('peninjauan-gaji.approve', $pegawai) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-700 hover:bg-blue-800 text-white text-xs font-bold cursor-pointer">Setujui Rencana (DIAJUKAN → DISETUJUI)</button>
                        </form>
                        <button type="button" @click="showRejectBox = !showRejectBox" class="px-4 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold cursor-pointer">Tolak Rencana</button>
                    @elseif($revStatus === 'DISETUJUI')
                        <form action="{{ route('peninjauan-gaji.apply', $pegawai) }}" method="POST"
                              onsubmit="return confirm('Terapkan perubahan gaji ini untuk periode berlaku {{ $rev['tanggal_berlaku'] }}? Data periode sebelumnya tetap aman tidak tertimpa.')">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs cursor-pointer">Terapkan ke Penggajian Aktif (DISETUJUI → DITERAPKAN)</button>
                        </form>
                        <button type="button" @click="showRejectBox = !showRejectBox" class="px-4 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold cursor-pointer">Batalkan / Tolak</button>
                    @endif
                </div>

                <form x-show="showRejectBox" x-cloak action="{{ route('peninjauan-gaji.reject', $pegawai) }}" method="POST" class="p-4 rounded-xl bg-rose-50 border border-rose-200 flex flex-col sm:flex-row gap-2">
                    @csrf
                    <input type="text" name="alasan_penolakan" required placeholder="Tuliskan alasan penolakan..." class="flex-1 px-3 py-2 rounded-lg border border-rose-300 bg-white text-xs">
                    <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 text-white text-xs font-bold cursor-pointer">Konfirmasi Tolak</button>
                </form>
            @endif

            {{-- Form Buat/Edit Draft Rencana Peninjauan --}}
            @if($canEditReview)
                <form x-show="showReviewForm" x-cloak action="{{ route('peninjauan-gaji.save', $pegawai) }}" method="POST"
                      class="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-4">
                    @csrf
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#0B2A5B]">Formulir Usulan Peninjauan Gaji (DRAFT)</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Gaji Pokok Usulan</label>
                            <input type="number" step="1000" min="0" name="gaji_pokok_usulan" value="{{ $rev['gaji_pokok_usulan'] ?? $pegawai->gaji_pokok }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white tabular-nums font-bold">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Tunj. Jabatan Usulan</label>
                            <input type="number" step="1000" min="0" name="tunjangan_jabatan_usulan" value="{{ $rev['tunjangan_usulan']['tunjangan_jabatan'] ?? $pegawai->tunj_struktural }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white tabular-nums">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Tunj. Fungsional Usulan</label>
                            <input type="number" step="1000" min="0" name="tunjangan_fungsional_usulan" value="{{ $rev['tunjangan_usulan']['tunjangan_fungsional'] ?? $pegawai->tunj_fungsional }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white tabular-nums">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Tunj. Kos Usulan</label>
                            <input type="number" step="1000" min="0" name="tunjangan_kos_usulan" value="{{ $rev['tunjangan_usulan']['tunjangan_kos'] ?? $pegawai->tunj_kos }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white tabular-nums">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Tunj. Kehadiran Usulan</label>
                            <input type="number" step="1000" min="0" name="tunjangan_kehadiran_usulan" value="{{ $rev['tunjangan_usulan']['tunjangan_kehadiran'] ?? $pegawai->tunj_kehadiran }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white tabular-nums">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Tunj. Lainnya Usulan</label>
                            <input type="number" step="1000" min="0" name="tunjangan_lainnya_usulan" value="{{ $rev['tunjangan_usulan']['tunjangan_lainnya'] ?? $pegawai->tunj_lain }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white tabular-nums">
                        </div>
                        @if($pegawai->jenis_pegawai === 'DOSEN')
                            <div>
                                <label class="block font-bold text-amber-800 mb-1">Tunj. SERDOS Usulan</label>
                                <input type="number" step="1000" min="0" name="tunjangan_serdos_usulan" value="{{ $rev['tunjangan_usulan']['tunjangan_serdos'] ?? $pegawai->tunjangan_serdos }}" class="w-full px-3 py-2 rounded-xl border border-amber-300 bg-white tabular-nums">
                            </div>
                        @endif
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Tanggal Mulai Berlaku <span class="text-rose-500">*</span></label>
                            <input type="date" name="tanggal_berlaku" value="{{ $rev['tanggal_berlaku'] ?? now()->addMonth()->startOfMonth()->format('Y-m-d') }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-bold text-slate-600 mb-1">Alasan Peninjauan <span class="text-rose-500">*</span></label>
                            <input type="text" name="alasan_peninjauan" value="{{ $rev['alasan_peninjauan'] ?? '' }}" required placeholder="Contoh: Penyesuaian gaji tahunan / Promosi jabatan" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block font-bold text-slate-600 mb-1">Catatan Tambahan</label>
                            <input type="text" name="catatan" value="{{ $rev['catatan'] ?? '' }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="showReviewForm = false" class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-600">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#0B2A5B] text-white text-xs font-bold cursor-pointer">Simpan DRAFT</button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    {{-- Histori Kenaikan Gaji --}}
    @if(!empty($pegawai->histori_kenaikan_gaji))
        <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs">
            <h2 class="text-sm font-extrabold text-[#0B2A5B] mb-4">Histori Kenaikan & Penerapan Gaji</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase font-bold">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Periode Berlaku</th>
                            <th class="px-4 py-2.5 text-left">Alasan</th>
                            <th class="px-4 py-2.5 text-right">Gaji Pokok Lama → Baru</th>
                            <th class="px-4 py-2.5 text-right">Selisih Total</th>
                            <th class="px-4 py-2.5 text-right">Tanggal Diterapkan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($pegawai->histori_kenaikan_gaji as $h)
                            <tr>
                                <td class="px-4 py-2.5 font-bold text-[#0B2A5B]">{{ $h['periode_berlaku'] ?? '-' }}</td>
                                <td class="px-4 py-2.5 text-slate-700">{{ $h['alasan'] ?? '-' }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums">{{ $rp($h['gaji_pokok_lama'] ?? 0) }} → <strong>{{ $rp($h['gaji_pokok_baru'] ?? 0) }}</strong></td>
                                <td class="px-4 py-2.5 text-right tabular-nums font-bold text-emerald-700">+{{ $rp($h['selisih'] ?? 0) }} (+{{ $h['persentase'] ?? 0 }}%)</td>
                                <td class="px-4 py-2.5 text-right text-slate-500">{{ $h['tanggal_penerapan'] ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection