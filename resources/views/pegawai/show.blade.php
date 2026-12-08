@extends('layouts.app')

@section('title', 'Detail Pegawai — ' . $pegawai->nama)
@section('page_title', $pegawai->nama)
@section('page_subtitle', $pegawai->jenis_pegawai . ' · Periode ' . $pegawai->periode . ' · NIP ' . $pegawai->nip_nik_yayasan)

@section('header_actions')
    <div class="flex items-center gap-2">
        <a href="{{ route('pegawai.index', ['periode' => $pegawai->periode]) }}" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:bg-slate-50">← Daftar</a>
        <a href="{{ route('pegawai.edit', $pegawai) }}" class="px-3.5 py-2 rounded-xl bg-blue-50 hover:bg-blue-100 text-[#004B9B] text-xs font-bold">Edit</a>
        <a href="{{ route('pegawai.slip-pdf', $pegawai) }}" target="_blank"
           style="background-color: #D97706; color: #FFFFFF;"
           class="px-4 py-2 rounded-xl text-xs font-bold shadow-xs">Cetak Slip PDF</a>
    </div>
@endsection

@section('content')
@php
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $rev = $pegawai->rencana_peninjauan_gaji;
    $revStatus = $rev['status'] ?? null;
    $isPendingReview = in_array($revStatus, ['DRAFT', 'DIAJUKAN', 'DISETUJUI'], true);
    $canEditReview = $revStatus !== 'DITERAPKAN';

    $revBadgeClass = $revStatus === 'DITERAPKAN'
        ? 'bg-emerald-50 border-emerald-200 text-emerald-700'
        : ($revStatus === 'DITOLAK'
            ? 'bg-rose-50 border-rose-200 text-rose-700'
            : 'bg-amber-50 border-amber-200 text-amber-800');
    $revBadgeLabel = $isPendingReview ? 'PENGAJUAN' : $revStatus;

    $payrollSchedule = $pegawai->effective_payroll_schedule;
    $isTambahan = fn (string $key) => ($payrollSchedule[$key] ?? 'REGULER') === 'TAMBAHAN';

    $skItemsEnriched = $pegawai->sk_items_enriched ?? [];
    $skModalSeed = [
        'selectedList' => array_values(array_column($skItemsEnriched, 'jabatan')),
        'initialItems' => array_map(fn ($item) => [
            'jabatan' => $item['jabatan'] ?? '',
            'jenis_sk' => $item['jenis_sk'] ?? 'SK Jabatan Struktural',
            'nomor_sk' => $item['nomor_sk'] ?? '',
            'sk_mulai_tanggal' => $item['sk_mulai_tanggal'] ?? '',
            'sk_selesai_tanggal' => $item['sk_selesai_tanggal'] ?? '',
            'has_existing_file' => ! empty($item['sk_file_path']),
            'existing_file_name' => $item['sk_file_name'] ?? '',
            'existing_file_url' => $item['sk_file_url'] ?? '',
        ], $skItemsEnriched),
    ];

    $isNonPermanent = $pegawai->isNonPermanent();
    $kontrakSisaHari = ($isNonPermanent && $pegawai->kontrak_selesai_tanggal)
        ? (int) now()->startOfDay()->diffInDays($pegawai->kontrak_selesai_tanggal->copy()->startOfDay(), false)
        : null;
@endphp

<div class="space-y-6" x-data="{
    showReviewForm: false,
    tunjanganTambahan: @js($rev['tunjangan_tambahan'] ?? []),
    addExtra() { this.tunjanganTambahan.push({ keterangan: '', nominal: 0 }); },
    removeExtra(i) { this.tunjanganTambahan.splice(i, 1); }
}">
    {{-- 2 Kolom Informasi Utama --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-6 bg-white rounded-2xl border border-slate-200/80 p-6 space-y-5">
            <h2 class="text-sm font-extrabold text-[#0B2A5B] pb-3 border-b border-slate-100">Identitas, Masa Kerja & Kepegawaian</h2>
            <dl class="grid grid-cols-2 gap-y-3 gap-x-4 text-xs">
                <div><dt class="text-slate-400">Jenis Pegawai</dt><dd class="font-bold text-slate-900 mt-0.5">{{ $pegawai->jenis_pegawai }}</dd></div>
                <div><dt class="text-slate-400">Periode</dt><dd class="font-bold text-[#0B2A5B] mt-0.5">{{ $pegawai->periode }}</dd></div>
                <div><dt class="text-slate-400">NIP / NIK Yayasan</dt><dd class="font-mono font-bold text-slate-900 mt-0.5">{{ $pegawai->nip_nik_yayasan }}</dd></div>
                @if($pegawai->jenis_pegawai === 'DOSEN')
                    <div><dt class="text-slate-400">NIDN / NIDK / NUPTK</dt><dd class="font-mono font-bold text-slate-900 mt-0.5">{{ $pegawai->nidn_nidk_nuptk ?? '-' }}</dd></div>
                    <div><dt class="text-slate-400">Fakultas</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->fakultas ?? '-' }}</dd></div>
                    <div><dt class="text-slate-400">Program Studi</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->program_studi ?? '-' }}</dd></div>
                    <div><dt class="text-slate-400">Pangkat / Golongan</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->pangkat_golongan ?? '-' }}</dd></div>
                    <div><dt class="text-slate-400">SERDOS</dt><dd class="font-bold text-amber-700 mt-0.5">{{ $pegawai->serdos ?? 'Belum' }}</dd></div>
                    <div><dt class="text-slate-400">Tgl Perolehan NIDN</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->tgl_perolehan_nidn?->format('d M Y') ?? '-' }}</dd></div>
                @else
                    <div class="col-span-2"><dt class="text-slate-400">Unit Kerja</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->unit ?? '-' }}</dd></div>
                    <div><dt class="text-slate-400">Tanggal Masuk</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->tanggal_masuk?->format('d M Y') ?? '-' }}</dd></div>
                @endif
                <div><dt class="text-slate-400">Masa Kerja</dt><dd class="font-bold text-[#004B9B] mt-0.5">{{ $pegawai->masa_kerja ?? '-' }}</dd></div>
                <div><dt class="text-slate-400">Status Kepegawaian</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->status_kepegawaian }} ({{ $pegawai->status_keaktifan }})</dd></div>
                <div><dt class="text-slate-400">Pendidikan</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->jenjang_pendidikan ?? '-' }}</dd></div>
                <div><dt class="text-slate-400">PTKP / NPWP</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->status_ptkp ?? '-' }} · {{ $pegawai->npwp_nik ?? '-' }}</dd></div>
                <div class="col-span-2"><dt class="text-slate-400">Tugas Tambahan Fungsional</dt><dd class="font-semibold text-slate-800 mt-0.5">{{ $pegawai->tugas_tambahan_fungsional ?: '-' }}</dd></div>
            </dl>

            {{-- Kartu Dokumen Kontrak Kerja --}}
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="font-extrabold text-[#0B2A5B]">Dokumen Kontrak Kerja</div>
                        <div class="text-[11px] text-slate-500">Status: <strong>{{ $pegawai->status_kepegawaian }}</strong></div>
                    </div>
                    @if(! $isNonPermanent)
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Karyawan Tetap
                        </span>
                    @elseif($kontrakSisaHari !== null)
                        @if($kontrakSisaHari < 0)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                Kontrak Berakhir ({{ abs($kontrakSisaHari) }} hari lalu)
                            </span>
                        @elseif($kontrakSisaHari <= 30)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                Segera Berakhir (H-{{ $kontrakSisaHari }} hari)
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-[#004B9B] border border-blue-200">
                                Kontrak Aktif ({{ $kontrakSisaHari }} hari lagi)
                            </span>
                        @endif
                    @endif
                </div>

                @if($isNonPermanent)
                    <div class="grid grid-cols-2 gap-3 pt-2 border-t border-slate-200/70">
                        <div>
                            <div class="text-[10px] text-slate-400 uppercase">Mulai Kerja / Kontrak</div>
                            <div class="font-bold text-slate-900 mt-0.5">{{ $pegawai->kontrak_mulai_tanggal?->format('d M Y') ?? 'Belum diisi' }}</div>
                        </div>
                        <div>
                            <div class="text-[10px] text-slate-400 uppercase">Selesai Kontrak</div>
                            <div class="font-bold text-slate-900 mt-0.5">{{ $pegawai->kontrak_selesai_tanggal?->format('d M Y') ?? 'Belum diisi' }}</div>
                        </div>
                    </div>
                @else
                    <div class="text-[11px] text-slate-500 pt-2 border-t border-slate-200/70">
                        Pegawai berstatus tetap — tidak dibatasi tanggal selesai kontrak kerja.
                    </div>
                @endif

                @if($pegawai->kontrak_file_path)
                    <a href="{{ route('pegawai.kontrak-file', $pegawai) }}" target="_blank"
                       class="flex items-center justify-between p-2.5 rounded-xl bg-white border border-slate-200 hover:border-[#004B9B] transition">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-extrabold text-[10px]">KONTRAK</span>
                            <span class="font-bold text-slate-800 truncate">{{ $pegawai->kontrak_file_name ?: 'Dokumen Kontrak Kerja' }}</span>
                        </div>
                        <span class="font-bold text-[#004B9B] shrink-0">Lihat File →</span>
                    </a>
                @else
                    <div class="p-2.5 rounded-xl bg-amber-50/70 border border-amber-200 text-[11px] text-amber-800 flex items-center justify-between gap-2">
                        <span>Dokumen kontrak kerja belum di-upload.</span>
                        <a href="{{ route('pegawai.edit', $pegawai) }}" class="font-bold underline shrink-0">Upload di Edit →</a>
                    </div>
                @endif
            </div>

            @if($pegawai->jenis_pegawai === 'DOSEN')
                <div class="p-4 rounded-xl bg-blue-50/60 border border-blue-200/80 space-y-2.5 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="font-extrabold text-[#0B2A5B]">
                            Jabatan Akademik (JAD): {{ $pegawai->jabatan_fungsional ?: 'Belum Diatur' }}
                        </div>
                        @if($pegawai->jad_status)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $pegawai->jad_status_tone === 'emerald' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($pegawai->jad_status_tone === 'amber' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-white text-[#004B9B] border-blue-200') }}">
                                {{ $pegawai->jad_status }}
                            </span>
                        @endif
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 pt-2 border-t border-blue-200/60">
                        <div>
                            <div class="text-[10px] text-slate-500 uppercase">TMT Masuk JAD</div>
                            <div class="font-bold text-slate-900 mt-0.5">{{ $pegawai->tgl_masuk_jad_formatted ?: '-' }}</div>
                        </div>
                        <div>
                            <div class="text-[10px] text-slate-500 uppercase">Masa JAD</div>
                            <div class="font-bold text-[#004B9B] mt-0.5">{{ $pegawai->jad_masa_label ?: '-' }}</div>
                        </div>
                        <div>
                            <div class="text-[10px] text-slate-500 uppercase">Standar & Target</div>
                            <div class="font-bold text-slate-900 mt-0.5">
                                @if($pegawai->jad_durasi_bulan)
                                    {{ $pegawai->jad_durasi_bulan }} bln (H-{{ $pegawai->jad_peringatan_hari ?? 30 }} hr)
                                @else
                                    Jenjang Puncak
                                @endif
                            </div>
                        </div>
                    </div>
                    @if($pegawai->jad_target_date)
                        <div class="text-[11px] text-slate-600">
                            Jatuh tempo kenaikan ke <strong>{{ $pegawai->jad_next_level ?: 'jenjang berikutnya' }}</strong>: <strong>{{ $pegawai->jad_target_date }}</strong>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <div class="lg:col-span-6 space-y-5">
            {{-- Kartu THP Gabungan + Rincian Payroll Reguler & Tambahan --}}
            <div style="background-color: #0B2A5B;" class="rounded-2xl text-white p-6 shadow-md space-y-4">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-amber-300">Take-Home Pay (Gabungan)</p>
                        <p class="text-3xl font-extrabold tabular-nums mt-1">{{ $rp($pegawai->take_home_pay) }}</p>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-white/15 text-xs font-bold">{{ $pegawai->periode }}</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="p-3.5 rounded-xl bg-white/10">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-blue-200">Payroll Reguler (Akhir Bulan)</div>
                        <div class="text-lg font-extrabold tabular-nums mt-0.5">{{ $rp($pegawai->thp_reguler) }}</div>
                        <div class="text-[11px] text-blue-200/80 mt-0.5">Bruto {{ $rp($pegawai->total_payroll_reguler) }} − Potongan</div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-amber-400/15 border border-amber-300/30">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-amber-300">Payroll Tambahan (Tgl 5 Bln Berikutnya)</div>
                        <div class="text-lg font-extrabold tabular-nums text-amber-200 mt-0.5">{{ $rp($pegawai->thp_tambahan) }}</div>
                        <div class="text-[11px] text-amber-200/80 mt-0.5">Diterima utuh tgl 5 bulan berikutnya</div>
                    </div>
                </div>

                <div class="pt-3 border-t border-white/15 grid grid-cols-3 gap-3 text-xs">
                    <div><div class="text-blue-200">Internal (CIC)</div><div class="font-bold tabular-nums mt-0.5">{{ $rp($pegawai->total_penghasilan_internal) }}</div></div>
                    <div><div class="text-blue-200">SERDOS</div><div class="font-bold text-amber-300 tabular-nums mt-0.5">{{ $rp($pegawai->total_serdos) }}</div></div>
                    <div><div class="text-blue-200">Total Biaya</div><div class="font-bold tabular-nums mt-0.5">{{ $rp($pegawai->total_biaya_pegawai) }}</div></div>
                </div>
            </div>

            {{-- Kartu Jabatan Struktural & SK Individual per Jabatan --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="text-sm font-extrabold text-[#0B2A5B]">Jabatan Struktural & Dokumen SK</h2>
                        <p class="text-[11px] text-slate-400">Setiap jabatan struktural memiliki dokumen SK tersendiri</p>
                    </div>
                    <button type="button" @click="$dispatch('open-sk-modal')"
                            style="background-color: #004B9B; color: #FFFFFF;"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-bold cursor-pointer">
                        Ubah Jabatan / Upload SK
                    </button>
                </div>

                @if(count($skItemsEnriched) > 0)
                    <div class="space-y-3">
                        @foreach($skItemsEnriched as $skItem)
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2.5 text-xs">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="font-extrabold text-slate-900 text-sm">{{ $skItem['jabatan'] }}</div>
                                    @if(! empty($skItem['sk_status']))
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ ($skItem['sk_status_tone'] ?? '') === 'rose' ? 'bg-rose-50 text-rose-700 border-rose-200' : (($skItem['sk_status_tone'] ?? '') === 'amber' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200') }}">
                                            {{ $skItem['sk_status'] }}
                                        </span>
                                    @endif
                                </div>

                                <div class="grid grid-cols-2 gap-3 text-xs">
                                    <div>
                                        <div class="text-[10px] text-slate-400 uppercase">Nomor & Jenis SK</div>
                                        <div class="font-mono font-bold text-slate-800 mt-0.5">{{ $skItem['nomor_sk'] ?: '-' }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $skItem['jenis_sk'] ?: '-' }}</div>
                                    </div>
                                    <div>
                                        <div class="text-[10px] text-slate-400 uppercase">Masa Berlaku SK</div>
                                        <div class="font-bold text-slate-800 mt-0.5">
                                            {{ $skItem['sk_mulai_formatted'] ?: '-' }} s/d {{ $skItem['sk_selesai_formatted'] ?: '-' }}
                                        </div>
                                    </div>
                                </div>

                                @if(! empty($skItem['sk_file_url']))
                                    <a href="{{ $skItem['sk_file_url'] }}" target="_blank"
                                       class="flex items-center justify-between p-2.5 rounded-lg bg-white border border-slate-200 hover:border-[#004B9B] transition">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="px-2 py-0.5 rounded bg-blue-50 text-[#004B9B] font-extrabold text-[10px]">SK</span>
                                            <span class="font-bold text-slate-800 truncate">{{ $skItem['sk_file_name'] ?: 'Dokumen SK ' . $skItem['jabatan'] }}</span>
                                        </div>
                                        <span class="font-bold text-[#004B9B] shrink-0">Lihat File →</span>
                                    </a>
                                @else
                                    <div class="p-2.5 rounded-lg bg-amber-50/70 border border-amber-200 text-[11px] text-amber-800">
                                        File SK untuk jabatan <strong>{{ $skItem['jabatan'] }}</strong> belum di-upload.
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-500">
                        Tidak menjabat jabatan struktural. Klik <strong>Ubah Jabatan / Upload SK</strong> untuk menambahkan jabatan beserta SK resminya.
                    </div>
                @endif
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 p-5">
                <h2 class="text-sm font-extrabold text-[#0B2A5B] pb-3 border-b border-slate-100 mb-3">Rekening Pembayaran</h2>
                <dl class="grid grid-cols-3 gap-4 text-xs">
                    <div><dt class="text-slate-400">Bank</dt><dd class="font-bold text-slate-900 mt-0.5">{{ $pegawai->nama_bank ?: '-' }}</dd></div>
                    <div><dt class="text-slate-400">No. Rekening</dt><dd class="font-mono font-bold text-slate-900 mt-0.5">{{ $pegawai->no_rekening ?: '-' }}</dd></div>
                    <div><dt class="text-slate-400">Atas Nama</dt><dd class="font-bold text-slate-900 mt-0.5">{{ $pegawai->atas_nama_rekening ?: '-' }}</dd></div>
                </dl>
                @if($pegawai->keterangan)
                    <p class="mt-3 pt-3 border-t border-slate-100 text-xs text-slate-600"><strong>Catatan:</strong> {{ $pegawai->keterangan }}</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Histori SK Struktural --}}
    @if(!empty($pegawai->histori_sk_struktural))
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6">
            <h2 class="text-sm font-extrabold text-[#0B2A5B] mb-3">Riwayat SK Jabatan Struktural Sebelumnya</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase font-bold text-[10px]">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Jabatan Struktural</th>
                            <th class="px-4 py-2.5 text-left">Nomor SK</th>
                            <th class="px-4 py-2.5 text-left">Masa Berlaku</th>
                            <th class="px-4 py-2.5 text-left">File SK Lama</th>
                            <th class="px-4 py-2.5 text-right">Diarsipkan Pada</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach(array_reverse($pegawai->histori_sk_struktural) as $hsk)
                            <tr>
                                <td class="px-4 py-2.5 font-bold text-slate-800">{{ $hsk['jabatan_struktural'] ?? '-' }}</td>
                                <td class="px-4 py-2.5 font-mono text-slate-700">{{ $hsk['nomor_sk'] ?? '-' }}</td>
                                <td class="px-4 py-2.5 text-slate-600">{{ ($hsk['sk_mulai_tanggal'] ?? '-') . ' s/d ' . ($hsk['sk_selesai_tanggal'] ?? '-') }}</td>
                                <td class="px-4 py-2.5 text-slate-600">{{ $hsk['sk_file_name'] ?? '—' }}</td>
                                <td class="px-4 py-2.5 text-right text-slate-400 tabular-nums">{{ $hsk['diganti_pada'] ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Tabel Rincian Penghasilan (Dengan Badge Reguler/Tambahan), Potongan & Iuran Yayasan --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 text-xs">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5">
            <h3 class="font-extrabold text-[#0B2A5B] uppercase tracking-wider mb-3">Rincian Penghasilan</h3>
            <div class="divide-y divide-slate-100">
                <div class="py-2 flex items-center justify-between gap-2">
                    <span class="flex items-center gap-1.5">
                        <span>Gaji Pokok</span>
                        <span class="px-1.5 py-0.5 rounded bg-blue-50 text-[#004B9B] text-[9px] font-bold">Reguler</span>
                    </span>
                    <span class="font-bold tabular-nums">{{ $rp($pegawai->gaji_pokok) }}</span>
                </div>

                @foreach([
                    ['Tunjangan Fungsional', 'tunj_fungsional', $pegawai->tunj_fungsional],
                    ['Tunjangan Struktural', 'tunj_struktural', $pegawai->tunj_struktural],
                    ['Tunjangan Kos', 'tunj_kos', $pegawai->tunj_kos],
                    ['Tunjangan Kehadiran', 'tunj_kehadiran', $pegawai->tunj_kehadiran],
                ] as [$label, $schedKey, $val])
                    <div class="py-2 flex items-center justify-between gap-2">
                        <span class="flex items-center gap-1.5">
                            <span>{{ $label }}</span>
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold {{ $isTambahan($schedKey) ? 'bg-amber-50 text-amber-800' : 'bg-blue-50 text-[#004B9B]' }}">
                                {{ $isTambahan($schedKey) ? 'Tgl 5' : 'Reguler' }}
                            </span>
                        </span>
                        <span class="font-bold tabular-nums">{{ $rp($val) }}</span>
                    </div>
                @endforeach

                @if($pegawai->jenis_pegawai === 'DOSEN')
                    <div class="py-2 flex items-center justify-between gap-2">
                        <span class="flex items-center gap-1.5">
                            <span>Honor Kelebihan ({{ $pegawai->kelebihan_mengajar_sks }} SKS)</span>
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold {{ $isTambahan('honor_kelebihan_mengajar') ? 'bg-amber-50 text-amber-800' : 'bg-blue-50 text-[#004B9B]' }}">
                                {{ $isTambahan('honor_kelebihan_mengajar') ? 'Tgl 5' : 'Reguler' }}
                            </span>
                        </span>
                        <span class="font-bold tabular-nums">{{ $rp($pegawai->honor_kelebihan_mengajar) }}</span>
                    </div>
                    <div class="py-2 flex items-center justify-between gap-2">
                        <span class="flex items-center gap-1.5">
                            <span>Honor Bimbingan / Penguji</span>
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold {{ $isTambahan('honor_bimbingan_penguji') ? 'bg-amber-50 text-amber-800' : 'bg-blue-50 text-[#004B9B]' }}">
                                {{ $isTambahan('honor_bimbingan_penguji') ? 'Tgl 5' : 'Reguler' }}
                            </span>
                        </span>
                        <span class="font-bold tabular-nums">{{ $rp($pegawai->honor_bimbingan_penguji) }}</span>
                    </div>
                @endif

                <div class="py-2 flex items-center justify-between gap-2">
                    <span class="flex items-center gap-1.5">
                        <span>Tunjangan Lainnya</span>
                        <span class="px-1.5 py-0.5 rounded text-[9px] font-bold {{ $isTambahan('tunj_lain') ? 'bg-amber-50 text-amber-800' : 'bg-blue-50 text-[#004B9B]' }}">
                            {{ $isTambahan('tunj_lain') ? 'Tgl 5' : 'Reguler' }}
                        </span>
                    </span>
                    <span class="font-bold tabular-nums">{{ $rp($pegawai->tunj_lain) }}</span>
                </div>

                @if($pegawai->jenis_pegawai === 'DOSEN')
                    <div class="py-2 flex items-center justify-between gap-2 bg-amber-50/70 px-2 font-bold text-amber-900">
                        <span class="flex items-center gap-1.5">
                            <span>Tunjangan SERDOS</span>
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold {{ $isTambahan('tunjangan_serdos') ? 'bg-amber-200/80 text-amber-900' : 'bg-white text-[#004B9B]' }}">
                                {{ $isTambahan('tunjangan_serdos') ? 'Tgl 5' : 'Reguler' }}
                            </span>
                        </span>
                        <span class="tabular-nums">{{ $rp($pegawai->total_serdos) }}</span>
                    </div>
                @endif

                <div class="py-2 flex justify-between bg-blue-50/60 px-2 font-bold text-[#004B9B]"><span>Bruto Payroll Reguler</span><span class="tabular-nums">{{ $rp($pegawai->total_payroll_reguler) }}</span></div>
                <div class="py-2 flex justify-between bg-amber-50/60 px-2 font-bold text-amber-800"><span>Bruto Payroll Tambahan (Tgl 5)</span><span class="tabular-nums">{{ $rp($pegawai->total_payroll_tambahan) }}</span></div>
                <div class="py-2.5 flex justify-between font-extrabold text-[#0B2A5B] text-sm"><span>Total Penghasilan</span><span class="tabular-nums">{{ $rp($pegawai->total_penghasilan) }}</span></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-5">
            <h3 class="font-extrabold text-rose-700 uppercase tracking-wider mb-3">Rincian Potongan</h3>
            <div class="divide-y divide-slate-100">
                <div class="py-2 flex justify-between"><span>BPJS Kesehatan Karyawan</span><span class="font-bold tabular-nums">{{ $rp($pegawai->bpjs_kesehatan_1) }}</span></div>
                <div class="py-2 flex justify-between"><span>BPJS JHT Karyawan</span><span class="font-bold tabular-nums">{{ $rp($pegawai->bpjs_jht_2) }}</span></div>
                <div class="py-2 flex justify-between"><span>BPJS JP Karyawan</span><span class="font-bold tabular-nums">{{ $rp($pegawai->bpjs_jp_1) }}</span></div>
                <div class="py-2 flex justify-between"><span>PPh 21</span><span class="font-bold tabular-nums">{{ $rp($pegawai->pph21) }}</span></div>
                <div class="py-2 flex justify-between"><span>Koperasi</span><span class="font-bold tabular-nums">{{ $rp($pegawai->koperasi) }}</span></div>
                <div class="py-2 flex justify-between"><span>Pinjaman / Kasbon</span><span class="font-bold tabular-nums">{{ $rp($pegawai->pinjaman_kasbon) }}</span></div>
                <div class="py-2 flex justify-between"><span>Potongan Absensi</span><span class="font-bold tabular-nums">{{ $rp($pegawai->potongan_absensi) }}</span></div>
                <div class="py-2 flex justify-between"><span>Potongan Lainnya</span><span class="font-bold tabular-nums">{{ $rp($pegawai->potongan_lain) }}</span></div>
                <div class="py-2.5 flex justify-between font-extrabold text-rose-700 text-sm"><span>Total Potongan</span><span class="tabular-nums">{{ $rp($pegawai->total_potongan) }}</span></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-5">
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

    {{-- Riwayat Penggajian Pegawai per Bulan & Tahun --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
        <div class="p-5 bg-slate-50/70 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-extrabold text-[#0B2A5B]">Riwayat Penggajian Pegawai (Per Bulan & Tahun)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Terhubung otomatis dengan tabel khusus Perencanaan Penggajian untuk melacak gaji per bulan & status pembayaran</p>
            </div>
            <a href="{{ route('perencanaan-penggajian.index') }}"
               class="inline-flex items-center px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:border-[#004B9B] hover:text-[#004B9B] text-xs font-bold text-slate-700 transition shrink-0">
                Kelola Perencanaan Gaji →
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase font-bold text-[10px]">
                    <tr>
                        <th class="px-5 py-3 text-left">Periode (Bulan & Tahun)</th>
                        <th class="px-4 py-3 text-left">Status Pembayaran</th>
                        <th class="px-4 py-3 text-right">Gaji Pokok</th>
                        <th class="px-4 py-3 text-right">Total Penghasilan</th>
                        <th class="px-4 py-3 text-right">Total Potongan</th>
                        <th class="px-4 py-3 text-right">Take-Home Pay</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($payrollHistory ?? collect() as $histRow)
                        <tr class="{{ $histRow->is_current ? 'bg-blue-50/40' : 'hover:bg-slate-50/80' }} transition">
                            <td class="px-5 py-3 whitespace-nowrap" data-sort-value="{{ $histRow->periode }}">
                                <div class="flex items-center gap-2">
                                    <span class="font-extrabold text-slate-900">{{ $histRow->periode_label }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $histRow->source_type === 'plan' ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $histRow->source_type === 'plan' ? 'Perencanaan' : 'Data Pegawai' }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-400 mt-0.5">Kode: {{ $histRow->periode }}</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap" data-sort-value="{{ $histRow->is_paid ? 'Sudah Dibayarkan' : 'Belum Dibayarkan' }}">
                                @if($histRow->is_paid)
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold">Sudah Dibayarkan</span>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-bold">Belum Dibayarkan</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-700">{{ $rp($histRow->gaji_pokok) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums font-semibold text-slate-800">{{ $rp($histRow->total_penghasilan) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-rose-600">-{{ $rp($histRow->total_potongan) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums font-extrabold text-[#0B2A5B]">{{ $rp($histRow->take_home_pay) }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if($histRow->source_type === 'plan' && $histRow->period_id)
                                        <a href="{{ route('perencanaan-penggajian.show', $histRow->period_id) }}" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:border-[#004B9B] hover:text-[#004B9B] font-semibold text-slate-700">Lihat Perencanaan</a>
                                    @elseif($histRow->pegawai_record_id && ! $histRow->is_current)
                                        <a href="{{ route('pegawai.show', $histRow->pegawai_record_id) }}" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:border-[#004B9B] hover:text-[#004B9B] font-semibold text-slate-700">Buka</a>
                                    @endif
                                    @if($histRow->pegawai_record_id)
                                        <a href="{{ route('pegawai.slip-pdf', $histRow->pegawai_record_id) }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold">Slip PDF</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-slate-400">Belum ada riwayat penggajian lain untuk pegawai ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Bagian Khusus: Rencana Peninjauan Gaji --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
        <div class="p-5 bg-slate-50/70 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-extrabold text-slate-900">Rencana Peninjauan Gaji</h2>
                    @if($revStatus)
                        <span class="px-2.5 py-0.5 rounded-full border text-[11px] font-bold {{ $revBadgeClass }}">{{ $revBadgeLabel }}</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-500">Belum Ada Pengajuan</span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Nilai usulan tersimpan terpisah sebagai pengajuan dan dapat langsung diterapkan ke periode berlaku tanpa menimpa data historis.</p>
            </div>
            @if($canEditReview)
                <button type="button" @click="showReviewForm = !showReviewForm"
                        style="background-color: #0B2A5B; color: #FFFFFF;"
                        class="px-4 py-2 rounded-xl text-xs font-bold cursor-pointer">
                    {{ $rev ? 'Ubah Pengajuan' : '+ Buat Pengajuan Peninjauan' }}
                </button>
            @endif
        </div>

        <div class="p-6 space-y-5">
            @if($rev)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-xs" data-no-sort>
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
                                foreach (($rev['tunjangan_tambahan'] ?? []) as $ea) {
                                    $compRows[] = ['+ Tambahan: ' . ($ea['keterangan'] ?: 'Tunjangan Baru'), 0, (float) ($ea['nominal'] ?? 0)];
                                }
                                $revSelisih = (float) ($rev['selisih_penghasilan'] ?? 0);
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
                                <td class="px-4 py-3 text-right tabular-nums {{ $revSelisih >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                    {{ $revSelisih > 0 ? '+' : '' }}{{ $rp($revSelisih) }} ({{ $rev['persentase_perubahan'] ?? 0 }}%)
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 p-4 rounded-xl bg-slate-50 text-xs">
                    <div><span class="text-slate-400 block">Tanggal Berlaku</span><strong class="text-slate-900">{{ $rev['tanggal_berlaku'] ?? '-' }}</strong></div>
                    <div><span class="text-slate-400 block">Alasan Peninjauan</span><strong class="text-slate-900">{{ $rev['alasan_peninjauan'] ?? '-' }}</strong></div>
                    <div><span class="text-slate-400 block">Tanggal Penerapan</span><strong class="text-slate-900">{{ $rev['tanggal_penerapan'] ?? 'Belum diterapkan' }}</strong></div>
                    <div><span class="text-slate-400 block">Catatan</span><span class="text-slate-700">{{ $rev['catatan'] ?: '-' }}</span></div>
                </div>

                @if($isPendingReview)
                    <div class="flex flex-wrap items-center gap-2 pt-2">
                        <form action="{{ route('peninjauan-gaji.apply', $pegawai) }}" method="POST"
                              data-confirm="Terapkan perubahan gaji ini untuk periode berlaku {{ $rev['tanggal_berlaku'] ?? '' }}? Data periode sebelumnya tetap aman tidak tertimpa."
                              onsubmit="return confirm(this.dataset.confirm)">
                            @csrf
                            <button type="submit" style="background-color: #059669; color: #FFFFFF;" class="px-4 py-2 rounded-xl text-xs font-bold shadow-xs cursor-pointer">
                                Terapkan ke Penggajian Aktif
                            </button>
                        </form>
                        <form action="{{ route('peninjauan-gaji.destroy', $pegawai) }}" method="POST"
                              data-confirm="Hapus pengajuan peninjauan gaji untuk {{ $pegawai->nama }}?"
                              onsubmit="return confirm(this.dataset.confirm)">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-4 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold cursor-pointer">
                                Hapus Pengajuan
                            </button>
                        </form>
                    </div>
                @endif
            @endif

            {{-- Formulir Pengajuan Peninjauan Gaji + Tambah Tunjangan --}}
            @if($canEditReview)
                <form x-show="showReviewForm" x-cloak action="{{ route('peninjauan-gaji.save', $pegawai) }}" method="POST"
                      class="p-5 sm:p-6 rounded-2xl bg-[#F8FAFC] border border-slate-200/90 space-y-5 text-xs">
                    @csrf
                    <div class="pb-3 border-b border-slate-200/80">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#0B2A5B]">Formulir Pengajuan Peninjauan Gaji</h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Sesuaikan nominal komponen penghasilan atau tambahkan tunjangan baru beserta tanggal mulai berlakunya.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 items-start">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Gaji Pokok Usulan</label>
                            <div class="flex items-center h-10 rounded-xl border border-slate-300 bg-white overflow-hidden focus-within:border-[#004B9B] focus-within:ring-2 focus-within:ring-blue-500/15">
                                <span class="px-3 h-full flex items-center bg-slate-50 border-r border-slate-200 text-slate-400 font-semibold">Rp</span>
                                <input type="number" step="1000" min="0" name="gaji_pokok_usulan" value="{{ $rev['gaji_pokok_usulan'] ?? $pegawai->gaji_pokok }}" required
                                       class="flex-1 min-w-0 h-full px-3 bg-transparent border-0 text-sm font-bold text-[#0B2A5B] tabular-nums focus:outline-none focus:ring-0">
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Tunjangan Jabatan / Struktural</label>
                            <div class="flex items-center h-10 rounded-xl border border-slate-300 bg-white overflow-hidden focus-within:border-[#004B9B] focus-within:ring-2 focus-within:ring-blue-500/15">
                                <span class="px-3 h-full flex items-center bg-slate-50 border-r border-slate-200 text-slate-400 font-semibold">Rp</span>
                                <input type="number" step="1000" min="0" name="tunjangan_jabatan_usulan" value="{{ $rev['tunjangan_usulan']['tunjangan_jabatan'] ?? $pegawai->tunj_struktural }}"
                                       class="flex-1 min-w-0 h-full px-3 bg-transparent border-0 text-sm font-semibold text-slate-800 tabular-nums focus:outline-none focus:ring-0">
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Tunjangan Fungsional</label>
                            <div class="flex items-center h-10 rounded-xl border border-slate-300 bg-white overflow-hidden focus-within:border-[#004B9B] focus-within:ring-2 focus-within:ring-blue-500/15">
                                <span class="px-3 h-full flex items-center bg-slate-50 border-r border-slate-200 text-slate-400 font-semibold">Rp</span>
                                <input type="number" step="1000" min="0" name="tunjangan_fungsional_usulan" value="{{ $rev['tunjangan_usulan']['tunjangan_fungsional'] ?? $pegawai->tunj_fungsional }}"
                                       class="flex-1 min-w-0 h-full px-3 bg-transparent border-0 text-sm font-semibold text-slate-800 tabular-nums focus:outline-none focus:ring-0">
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Tunjangan Kos</label>
                            <div class="flex items-center h-10 rounded-xl border border-slate-300 bg-white overflow-hidden focus-within:border-[#004B9B] focus-within:ring-2 focus-within:ring-blue-500/15">
                                <span class="px-3 h-full flex items-center bg-slate-50 border-r border-slate-200 text-slate-400 font-semibold">Rp</span>
                                <input type="number" step="1000" min="0" name="tunjangan_kos_usulan" value="{{ $rev['tunjangan_usulan']['tunjangan_kos'] ?? $pegawai->tunj_kos }}"
                                       class="flex-1 min-w-0 h-full px-3 bg-transparent border-0 text-sm font-semibold text-slate-800 tabular-nums focus:outline-none focus:ring-0">
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Tunjangan Kehadiran</label>
                            <div class="flex items-center h-10 rounded-xl border border-slate-300 bg-white overflow-hidden focus-within:border-[#004B9B] focus-within:ring-2 focus-within:ring-blue-500/15">
                                <span class="px-3 h-full flex items-center bg-slate-50 border-r border-slate-200 text-slate-400 font-semibold">Rp</span>
                                <input type="number" step="1000" min="0" name="tunjangan_kehadiran_usulan" value="{{ $rev['tunjangan_usulan']['tunjangan_kehadiran'] ?? $pegawai->tunj_kehadiran }}"
                                       class="flex-1 min-w-0 h-full px-3 bg-transparent border-0 text-sm font-semibold text-slate-800 tabular-nums focus:outline-none focus:ring-0">
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Tunjangan Lainnya</label>
                            <div class="flex items-center h-10 rounded-xl border border-slate-300 bg-white overflow-hidden focus-within:border-[#004B9B] focus-within:ring-2 focus-within:ring-blue-500/15">
                                <span class="px-3 h-full flex items-center bg-slate-50 border-r border-slate-200 text-slate-400 font-semibold">Rp</span>
                                <input type="number" step="1000" min="0" name="tunjangan_lainnya_usulan" value="{{ $rev['tunjangan_usulan']['tunjangan_lainnya'] ?? $pegawai->tunj_lain }}"
                                       class="flex-1 min-w-0 h-full px-3 bg-transparent border-0 text-sm font-semibold text-slate-800 tabular-nums focus:outline-none focus:ring-0">
                            </div>
                        </div>

                        @if($pegawai->jenis_pegawai === 'DOSEN')
                            <div>
                                <label class="block font-bold text-amber-800 mb-1.5">Tunjangan SERDOS Usulan</label>
                                <div class="flex items-center h-10 rounded-xl border border-amber-300 bg-white overflow-hidden focus-within:border-amber-500 focus-within:ring-2 focus-within:ring-amber-400/20">
                                    <span class="px-3 h-full flex items-center bg-amber-50/70 border-r border-amber-200 text-amber-700 font-semibold">Rp</span>
                                    <input type="number" step="1000" min="0" name="tunjangan_serdos_usulan" value="{{ $rev['tunjangan_usulan']['tunjangan_serdos'] ?? $pegawai->tunjangan_serdos }}"
                                           class="flex-1 min-w-0 h-full px-3 bg-transparent border-0 text-sm font-bold text-amber-900 tabular-nums focus:outline-none focus:ring-0">
                                </div>
                            </div>
                        @endif

                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Tanggal Mulai Berlaku <span class="text-rose-500">*</span></label>
                            <input type="date" name="tanggal_berlaku" value="{{ $rev['tanggal_berlaku'] ?? now()->addMonth()->startOfMonth()->format('Y-m-d') }}" required
                                   class="w-full h-10 px-3.5 rounded-xl border border-slate-300 bg-white text-sm text-slate-800 focus:border-[#004B9B] focus:ring-2 focus:ring-blue-500/15 outline-none">
                        </div>

                        <div class="{{ $pegawai->jenis_pegawai === 'DOSEN' ? 'sm:col-span-2 lg:col-span-1' : 'sm:col-span-2' }}">
                            <label class="block font-bold text-slate-700 mb-1.5">Alasan Peninjauan <span class="text-rose-500">*</span></label>
                            <input type="text" name="alasan_peninjauan" value="{{ $rev['alasan_peninjauan'] ?? '' }}" required placeholder="Contoh: Penyesuaian gaji tahunan / Promosi jabatan"
                                   class="w-full h-10 px-3.5 rounded-xl border border-slate-300 bg-white text-sm text-slate-800 focus:border-[#004B9B] focus:ring-2 focus:ring-blue-500/15 outline-none">
                        </div>

                        <div class="sm:col-span-2 lg:col-span-3 pt-3 border-t border-slate-200/80 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-extrabold text-[#0B2A5B]">Tunjangan Tambahan Baru</span>
                                <button type="button" @click="addExtra()"
                                        style="background-color: #004B9B; color: #FFFFFF;"
                                        class="px-3 py-1.5 rounded-lg text-[11px] font-bold cursor-pointer">+ Tambah Tunjangan</button>
                            </div>
                            <template x-for="(item, idx) in tunjanganTambahan" :key="idx">
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center p-2.5 rounded-xl bg-white border border-slate-200">
                                    <div class="sm:col-span-6">
                                        <input type="text" :name="`tunjangan_tambahan[${idx}][keterangan]`" x-model="item.keterangan" required
                                               placeholder="Nama tunjangan tambahan" class="w-full h-9 px-3 rounded-lg border border-slate-300 text-xs outline-none focus:border-[#004B9B]">
                                    </div>
                                    <div class="sm:col-span-5">
                                        <input type="number" step="1000" min="0" :name="`tunjangan_tambahan[${idx}][nominal]`" x-model.number="item.nominal" required
                                               placeholder="Nominal Rp" class="w-full h-9 px-3 rounded-lg border border-slate-300 text-xs font-bold tabular-nums outline-none focus:border-[#004B9B]">
                                    </div>
                                    <div class="sm:col-span-1 flex justify-end">
                                        <button type="button" @click="removeExtra(idx)" class="p-1.5 rounded-lg bg-rose-50 text-rose-600 font-bold cursor-pointer">✕</button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <div class="sm:col-span-2 lg:col-span-3">
                            <label class="block font-bold text-slate-700 mb-1.5">Catatan Tambahan</label>
                            <input type="text" name="catatan" value="{{ $rev['catatan'] ?? '' }}" placeholder="Catatan opsional untuk pimpinan atau bagian keuangan..."
                                   class="w-full h-10 px-3.5 rounded-xl border border-slate-300 bg-white text-sm text-slate-800 focus:border-[#004B9B] focus:ring-2 focus:ring-blue-500/15 outline-none">
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-200/80 flex justify-end gap-2.5">
                        <button type="button" @click="showReviewForm = false" class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-600 cursor-pointer">Batal</button>
                        <button type="submit" style="background-color: #004B9B; color: #FFFFFF;" class="px-5 py-2.5 rounded-xl text-xs font-bold shadow-xs cursor-pointer">Simpan Pengajuan</button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    {{-- Histori Kenaikan Gaji --}}
    @if(!empty($pegawai->histori_kenaikan_gaji))
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6">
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

    {{-- Modal Ubah / Perpanjang Jabatan Struktural (Upload SK per Jabatan) --}}
    <div x-data="skStrukturalModal(@js($skModalSeed))"
         @open-sk-modal.window="openModal()"
         x-show="open"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="closeModal()" class="fixed inset-0 bg-slate-900/35 backdrop-blur-xs"></div>
        <div class="relative z-10 w-full max-w-2xl bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden max-h-[92vh] flex flex-col">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900">Ubah / Perpanjang Jabatan Struktural (SK per Jabatan)</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">{{ $pegawai->nama }} · SK lama yang diganti/dihapus otomatis tersimpan di riwayat</p>
                </div>
                <button type="button" @click="closeModal()" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>
            <form action="{{ route('pegawai.ubah-jabatan-struktural', $pegawai) }}" method="POST" enctype="multipart/form-data" class="p-5 overflow-y-auto space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Pilih Jabatan Struktural Aktif <span class="text-rose-500">*</span></label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200 max-h-36 overflow-y-auto">
                        @foreach($strukturalList as $st)
                            <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                                <input type="checkbox" value="{{ $st->name }}"
                                       x-model="selectedList"
                                       class="rounded border-slate-300 text-[#004B9B]">
                                <span>{{ $st->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div x-show="skItems.length === 0" class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-center">
                    Pilih minimal satu jabatan struktural di atas.
                </div>

                <div x-show="skItems.length > 0" class="space-y-3.5">
                    <template x-for="(item, idx) in skItems" :key="item.jabatan">
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-200/70">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded bg-[#0B2A5B] text-amber-300 font-extrabold text-[10px]" x-text="'SK #' + (idx + 1)"></span>
                                    <span class="font-extrabold text-[#0B2A5B]" x-text="item.jabatan"></span>
                                </div>
                                <span x-show="!isFileRequired(item)" class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold">
                                    SK Lama Aktif
                                </span>
                                <span x-show="isFileRequired(item)" class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-bold">
                                    Wajib Upload SK Baru
                                </span>
                            </div>

                            <input type="hidden" :name="`sk_struktural_items[${idx}][jabatan]`" :value="item.jabatan">

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Jenis SK</label>
                                    <select :name="`sk_struktural_items[${idx}][jenis_sk]`" x-model="item.jenis_sk"
                                            class="w-full h-9 px-3 rounded-xl border border-slate-300 bg-white">
                                        @foreach($jenisSkList as $jsk)
                                            <option value="{{ $jsk->name }}">{{ $jsk->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Nomor SK <span class="text-rose-500">*</span></label>
                                    <input type="text" :name="`sk_struktural_items[${idx}][nomor_sk]`" x-model="item.nomor_sk" required
                                           placeholder="SK/UCIC/2026/..." class="w-full h-9 px-3 rounded-xl border border-slate-300 bg-white font-mono">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Tanggal Mulai SK <span class="text-rose-500">*</span></label>
                                    <input type="date" :name="`sk_struktural_items[${idx}][sk_mulai_tanggal]`" x-model="item.sk_mulai_tanggal" required
                                           class="w-full h-9 px-3 rounded-xl border border-slate-300 bg-white">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Tanggal Selesai SK <span class="text-rose-500">*</span></label>
                                    <input type="date" :name="`sk_struktural_items[${idx}][sk_selesai_tanggal]`" x-model="item.sk_selesai_tanggal" required
                                           class="w-full h-9 px-3 rounded-xl border border-slate-300 bg-white">
                                </div>
                            </div>

                            <div class="p-3 rounded-xl border" :class="isFileRequired(item) ? 'bg-amber-50/70 border-amber-200' : 'bg-white border-slate-200'">
                                <label class="block font-bold mb-1" :class="isFileRequired(item) ? 'text-amber-900' : 'text-slate-700'">
                                    Upload File SK <span x-text="item.jabatan"></span> (PDF/JPG/PNG, maks 5 MB)
                                    <span x-show="isFileRequired(item)" class="text-rose-500">*</span>
                                </label>
                                <input type="file"
                                       :name="`sk_struktural_items[${idx}][sk_file]`"
                                       :required="isFileRequired(item)"
                                       accept=".pdf,.jpg,.jpeg,.png"
                                       class="w-full text-xs text-slate-700 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-blue-50 file:text-[#0B2A5B] file:font-bold file:cursor-pointer">
                                <div x-show="item.has_existing_file && item.existing_file_url" class="mt-1.5 text-[11px] text-slate-500">
                                    File saat ini: <a :href="item.existing_file_url" target="_blank" class="font-bold text-[#004B9B] hover:underline" x-text="item.existing_file_name || 'Lihat File'"></a>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Catatan Perubahan (Opsional)</label>
                    <input type="text" name="catatan_sk" placeholder="Contoh: Pengangkatan rangkap jabatan periode 2026–2028" class="w-full h-10 px-3 rounded-xl border border-slate-300">
                </div>

                <div class="pt-2 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" @click="closeModal()" class="px-4 py-2 rounded-lg border border-slate-200 font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="submit" :disabled="skItems.length === 0" style="background-color: #004B9B; color: #FFFFFF;" class="px-4 py-2 rounded-lg font-bold disabled:opacity-40 cursor-pointer">
                        Simpan Jabatan & Upload SK
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection