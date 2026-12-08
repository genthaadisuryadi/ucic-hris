@extends('layouts.app')

@section('title', 'Perencanaan ' . $payrollPeriod->label_periode)
@section('page_title', 'Perencanaan Gaji — ' . $payrollPeriod->label_periode)
@section('page_subtitle', 'Rencanakan perubahan gaji, tinjau selisih, dan terapkan ke Data Pegawai dalam satu halaman')

@section('header_actions')
    <div class="flex flex-wrap items-center gap-2">
        <select aria-label="Pindah periode perencanaan"
                onchange="if (this.value) window.location.href = this.value"
                class="h-9 px-3 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-800 outline-none cursor-pointer focus:border-[#004B9B]">
            @foreach($allPeriods as $perOption)
                <option value="{{ route('perencanaan-penggajian.show', $perOption) }}" @selected($perOption->id === $payrollPeriod->id)>
                    {{ $perOption->label_periode }} ({{ $perOption->periode }})
                </option>
            @endforeach
        </select>

        <a href="{{ route('perencanaan-penggajian.index') }}"
           class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">
            ← Semua Periode
        </a>
        <a href="{{ route('laporan.export-payroll-pdf', ['payroll_period_id' => $payrollPeriod->id, 'jenis_pegawai' => $jenis, 'search' => $search]) }}"
           target="_blank"
           class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:border-[#004B9B] hover:text-[#004B9B] text-slate-700 text-xs font-bold transition">
            Export Payroll PDF
        </a>
        <button type="button" @click="$dispatch('open-copy-period-modal')"
                class="px-3.5 py-2 rounded-xl bg-[#004B9B] hover:bg-[#0B2A5B] text-white text-xs font-bold shadow-xs transition cursor-pointer">
            + Tarik Data
        </button>
    </div>
@endsection

@section('content')
@php
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $regulerPaid = $payrollPeriod->isRegulerPaid();
    $tambahanPaid = $payrollPeriod->isTambahanPaid();
    $pendingApply = (int) $summary['total_pending_apply'];
    $totalSelisih = (float) $summary['total_selisih_penghasilan'];
@endphp

<div x-data="payrollPlanningDetail({{ $payrollPeriod->id }}, @js($otherPeriods->first()?->id ?? ''))"
     @open-copy-period-modal.window="copyModalOpen = true"
     class="space-y-5">

    {{-- Panel 2 Status Pembayaran (Reguler & Tambahan) — Bersih & Seragam --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[10px] font-bold uppercase tracking-wide">Akhir Bulan</span>
                    <span class="text-xs font-bold text-slate-700">Payroll Reguler</span>
                </div>
                <div class="text-xl font-extrabold tabular-nums text-[#0B2A5B] mt-1.5">{{ $rp($summary['total_thp_reguler']) }}</div>
                <div class="text-[11px] text-slate-400 mt-0.5">
                    @if($regulerPaid && $payrollPeriod->paid_reguler_at)
                        Dibayarkan {{ $payrollPeriod->paid_reguler_at->translatedFormat('d M Y H:i') }}
                    @else
                        Klik tombol untuk ubah status pembayaran reguler
                    @endif
                </div>
            </div>

            <form action="{{ route('perencanaan-penggajian.update-status', $payrollPeriod) }}" method="POST" class="shrink-0">
                @csrf
                @method('PATCH')
                <input type="hidden" name="payment_type" value="reguler">
                <input type="hidden" name="status_pembayaran" value="{{ $regulerPaid ? 'BELUM_DIBAYARKAN' : 'SUDAH_DIBAYARKAN' }}">
                <button type="submit"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-3.5 py-2 rounded-xl border text-xs font-bold transition cursor-pointer {{ $regulerPaid ? 'bg-emerald-50 border-emerald-200 text-emerald-700 hover:bg-emerald-100/80' : 'bg-white border-slate-300 text-slate-700 hover:border-[#004B9B] hover:text-[#004B9B]' }}">
                    <span class="w-2 h-2 rounded-full {{ $regulerPaid ? 'bg-emerald-500' : 'bg-amber-400' }}"></span>
                    <span>Payroll Reguler: {{ $regulerPaid ? 'Sudah Dibayarkan' : 'Belum Dibayarkan' }}</span>
                </button>
            </form>
        </div>

        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[10px] font-bold uppercase tracking-wide">Tgl 5 Bln Berikutnya</span>
                    <span class="text-xs font-bold text-slate-700">Payroll Tambahan</span>
                </div>
                <div class="text-xl font-extrabold tabular-nums text-[#0B2A5B] mt-1.5">{{ $rp($summary['total_thp_tambahan']) }}</div>
                <div class="text-[11px] text-slate-400 mt-0.5">
                    @if($tambahanPaid && $payrollPeriod->paid_tambahan_at)
                        Dibayarkan {{ $payrollPeriod->paid_tambahan_at->translatedFormat('d M Y H:i') }}
                    @else
                        Klik tombol untuk ubah status pembayaran tambahan
                    @endif
                </div>
            </div>

            <form action="{{ route('perencanaan-penggajian.update-status', $payrollPeriod) }}" method="POST" class="shrink-0">
                @csrf
                @method('PATCH')
                <input type="hidden" name="payment_type" value="tambahan">
                <input type="hidden" name="status_pembayaran" value="{{ $tambahanPaid ? 'BELUM_DIBAYARKAN' : 'SUDAH_DIBAYARKAN' }}">
                <button type="submit"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-3.5 py-2 rounded-xl border text-xs font-bold transition cursor-pointer {{ $tambahanPaid ? 'bg-emerald-50 border-emerald-200 text-emerald-700 hover:bg-emerald-100/80' : 'bg-white border-slate-300 text-slate-700 hover:border-[#004B9B] hover:text-[#004B9B]' }}">
                    <span class="w-2 h-2 rounded-full {{ $tambahanPaid ? 'bg-emerald-500' : 'bg-amber-400' }}"></span>
                    <span>Payroll Tambahan: {{ $tambahanPaid ? 'Sudah Dibayarkan' : 'Belum Dibayarkan' }}</span>
                </button>
            </form>
        </div>
    </div>

    {{-- Ringkasan 4 Kartu Seragam --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4">
            <div class="text-xs font-semibold text-slate-500">Pegawai di Periode</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1 tabular-nums">{{ $summary['total_pegawai'] }}</div>
            <div class="text-[11px] text-slate-400 mt-1">{{ $summary['total_dosen'] }} Dosen · {{ $summary['total_tendik'] }} Tendik</div>
        </div>

        <div class="rounded-2xl border border-slate-200/80 bg-white p-4">
            <div class="text-xs font-semibold text-slate-500">Rencana Perubahan Gaji</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1 tabular-nums">{{ $summary['total_changed'] }} <span class="text-sm font-bold text-slate-500">Pegawai</span></div>
            <div class="text-[11px] mt-1 font-semibold tabular-nums {{ $totalSelisih > 0 ? 'text-emerald-700' : ($totalSelisih < 0 ? 'text-rose-600' : 'text-slate-400') }}">
                Selisih Bruto: {{ $totalSelisih > 0 ? '+' : '' }}{{ $rp($totalSelisih) }}
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200/80 bg-white p-4">
            <div class="text-xs font-semibold text-slate-500">Total Penghasilan Bruto</div>
            <div class="text-xl font-extrabold text-slate-900 mt-1 tabular-nums">{{ $rp($summary['total_penghasilan']) }}</div>
            <div class="text-[11px] text-slate-400 mt-1">Potongan: {{ $rp($summary['total_potongan']) }}</div>
        </div>

        <div class="rounded-2xl border border-slate-200/80 bg-white p-4">
            <div class="text-xs font-semibold text-slate-500">Total Take-Home Pay (Gabungan)</div>
            <div class="text-xl font-extrabold text-[#0B2A5B] mt-1 tabular-nums">{{ $rp($summary['total_thp']) }}</div>
            <div class="text-[11px] text-slate-400 mt-1">Total Biaya: {{ $rp($summary['total_biaya']) }}</div>
        </div>
    </div>

    {{-- Bar Navigasi 2 Tab + Tombol Terapkan Semua Perubahan --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200/70 self-start">
            <a href="{{ route('perencanaan-penggajian.show', ['payrollPeriod' => $payrollPeriod, 'tab' => 'daftar']) }}"
               class="px-4 py-2 rounded-lg text-xs font-bold transition {{ $activeTab === 'daftar' ? 'bg-[#0B2A5B] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                Daftar Gaji Periode ({{ $summary['total_pegawai'] }})
            </a>
            <a href="{{ route('perencanaan-penggajian.show', ['payrollPeriod' => $payrollPeriod, 'tab' => 'perubahan']) }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-bold transition {{ $activeTab === 'perubahan' ? 'bg-[#0B2A5B] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                <span>Ringkasan Perubahan ({{ $summary['total_changed'] }})</span>
                @if($pendingApply > 0)
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums {{ $activeTab === 'perubahan' ? 'bg-white/20 text-white' : 'bg-blue-50 text-[#004B9B]' }}">
                        {{ $pendingApply }} menunggu
                    </span>
                @endif
            </a>
        </div>

        @if($pendingApply > 0)
            <form action="{{ route('perencanaan-penggajian.apply-all', $payrollPeriod) }}" method="POST"
                  data-confirm="Terapkan sekaligus {{ $pendingApply }} perubahan gaji periode {{ $payrollPeriod->label_periode }} ke Data Pegawai? Data periode sebelumnya tetap aman tidak tertimpa."
                  onsubmit="return confirm(this.dataset.confirm)">
                @csrf
                <button type="submit"
                        class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-[#004B9B] hover:bg-[#0B2A5B] text-white text-xs font-bold shadow-xs transition cursor-pointer">
                    Terapkan Semua Perubahan Periode Ini ({{ $pendingApply }})
                </button>
            </form>
        @endif
    </div>

    @if($activeTab === 'daftar')
        {{-- TAB 1: Daftar Semua Pegawai di Periode --}}
        <form method="GET" action="{{ route('perencanaan-penggajian.show', $payrollPeriod) }}"
              class="bg-white rounded-2xl border border-slate-200/80 p-4 flex flex-wrap items-center gap-3">
            <input type="hidden" name="tab" value="daftar">

            <div class="inline-flex p-0.5 rounded-xl bg-slate-100 border border-slate-200/70">
                <a href="{{ route('perencanaan-penggajian.show', ['payrollPeriod' => $payrollPeriod, 'tab' => 'daftar', 'jenis_pegawai' => $jenis, 'search' => $search]) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ ! $onlyChanged ? 'bg-white text-[#0B2A5B] shadow-2xs' : 'text-slate-500 hover:text-slate-800' }}">
                    Semua ({{ $summary['total_pegawai'] }})
                </a>
                <a href="{{ route('perencanaan-penggajian.show', ['payrollPeriod' => $payrollPeriod, 'tab' => 'daftar', 'only_changed' => 1, 'jenis_pegawai' => $jenis, 'search' => $search]) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ $onlyChanged ? 'bg-[#0B2A5B] text-white shadow-2xs' : 'text-slate-500 hover:text-slate-800' }}">
                    Ada Perubahan ({{ $summary['total_changed'] }})
                </a>
            </div>
            @if($onlyChanged)
                <input type="hidden" name="only_changed" value="1">
            @endif

            <select name="jenis_pegawai" class="h-9 px-3 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 outline-none">
                <option value="">Semua Jenis</option>
                <option value="DOSEN" @selected($jenis === 'DOSEN')>Dosen</option>
                <option value="TENDIK" @selected($jenis === 'TENDIK')>Tenaga Kependidikan</option>
            </select>
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, NIP, fakultas, atau unit..."
                   class="flex-1 min-w-[200px] h-9 px-3.5 rounded-xl border border-slate-200 text-xs focus:border-[#004B9B] outline-none">
            <button type="submit" class="h-9 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">Filter</button>
        </form>

        <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-xs">
                    <thead class="bg-slate-50/70 text-[11px] text-slate-400 uppercase tracking-wider font-semibold">
                        <tr>
                            <th class="px-5 py-3 text-left">Pegawai</th>
                            <th class="px-4 py-3 text-right">Bruto Saat Ini</th>
                            <th class="px-4 py-3 text-right">Rencana Baru</th>
                            <th class="px-4 py-3 text-right">THP Reguler & Tambahan</th>
                            <th class="px-4 py-3 text-right">Total THP</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($items as $item)
                            @php
                                $selisihBruto = $item->selisih_penghasilan;
                                $editPayload = $item->only([
                                    'id', 'nama', 'jenis_pegawai', 'serdos', 'gaji_pokok',
                                    'tunj_fungsional', 'tunj_struktural', 'tunj_kos', 'tunj_kehadiran',
                                    'kelebihan_mengajar_sks', 'honor_kelebihan_mengajar', 'honor_bimbingan_penguji',
                                    'tunjangan_serdos', 'tunj_lain', 'tunjangan_tambahan',
                                    'total_penghasilan', 'total_potongan', 'take_home_pay',
                                    'pph21', 'koperasi', 'pinjaman_kasbon', 'potongan_absensi', 'potongan_lain',
                                    'baseline_snapshot', 'alasan_perubahan',
                                ]);
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-5 py-3.5" data-sort-value="{{ $item->nama }}">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if($item->data_pegawai_id)
                                            <a href="{{ route('pegawai.show', $item->data_pegawai_id) }}" class="font-bold text-slate-900 hover:text-[#004B9B]">{{ $item->nama }}</a>
                                        @else
                                            <span class="font-bold text-slate-900">{{ $item->nama }}</span>
                                        @endif

                                        @if($item->has_changes && $item->is_applied)
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-semibold">Diterapkan</span>
                                        @elseif($item->has_changes)
                                            <span class="px-2 py-0.5 rounded-full bg-blue-50 border border-blue-200/80 text-[#004B9B] text-[10px] font-semibold">Berubah</span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-slate-400 mt-0.5">
                                        {{ $item->jenis_pegawai }} · {{ $item->nip_nik_yayasan }}
                                        @if($item->jenis_pegawai === 'DOSEN' && $item->program_studi)
                                            · {{ $item->program_studi }}
                                        @elseif($item->unit)
                                            · {{ $item->unit }}
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-right tabular-nums text-slate-500">
                                    {{ $rp($item->baseline_total_penghasilan) }}
                                </td>
                                <td class="px-4 py-3.5 text-right tabular-nums">
                                    <div class="font-bold text-slate-900">{{ $rp($item->total_penghasilan) }}</div>
                                    @if($item->has_changes)
                                        <div class="text-[11px] font-semibold {{ $selisihBruto >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                            {{ $selisihBruto > 0 ? '+' : '' }}{{ $rp($selisihBruto) }}
                                        </div>
                                    @else
                                        <div class="text-[10px] text-slate-400">Tetap</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right tabular-nums whitespace-nowrap">
                                    <div class="text-slate-700 font-semibold">Reg: {{ $rp($item->thp_reguler) }}</div>
                                    <div class="text-[11px] text-slate-400">Tgl 5: {{ $rp($item->thp_tambahan) }}</div>
                                </td>
                                <td class="px-4 py-3.5 text-right tabular-nums font-extrabold text-[#0B2A5B] whitespace-nowrap">
                                    {{ $rp($item->take_home_pay) }}
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                @click="openEdit(@js($editPayload))"
                                                class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:border-[#004B9B] hover:text-[#004B9B] text-slate-700 font-semibold transition cursor-pointer">
                                            Rencanakan Ubah
                                        </button>

                                        @if($item->has_changes && ! $item->is_applied)
                                            <form action="{{ route('perencanaan-penggajian.apply-item', [$payrollPeriod, $item]) }}" method="POST" class="inline"
                                                  data-confirm="Terapkan rencana perubahan gaji {{ $item->nama }} ke Data Pegawai periode {{ $payrollPeriod->label_periode }}?"
                                                  onsubmit="return confirm(this.dataset.confirm)">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#004B9B] hover:bg-[#0B2A5B] text-white font-bold transition cursor-pointer">
                                                    Terapkan
                                                </button>
                                            </form>
                                        @endif

                                        <form action="{{ route('perencanaan-penggajian.destroy-item', [$payrollPeriod, $item]) }}" method="POST" class="inline"
                                              data-confirm="Hapus {{ $item->nama }} dari perencanaan {{ $payrollPeriod->label_periode }}? Master Data Pegawai tetap aman."
                                              onsubmit="return confirm(this.dataset.confirm)">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600 font-semibold transition cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center text-slate-400">
                                    Tidak ada pegawai pada filter ini. Klik <strong>+ Tarik Data</strong> jika periode masih kosong.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        {{-- TAB 2: Ringkasan Perubahan Periode Ini --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Ringkasan Perubahan Gaji — {{ $payrollPeriod->label_periode }}</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Menampilkan khusus pegawai yang gajinya direncanakan berubah, lengkap dengan komponen yang naik/turun & alasannya</p>
                </div>
                <a href="{{ route('perencanaan-penggajian.show', ['payrollPeriod' => $payrollPeriod, 'tab' => 'daftar']) }}"
                   class="text-xs font-bold text-[#004B9B] hover:underline shrink-0">
                    + Rencanakan Ubah Pegawai Lain →
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-xs">
                    <thead class="bg-slate-50/70 text-[11px] text-slate-400 uppercase tracking-wider font-semibold">
                        <tr>
                            <th class="px-5 py-3 text-left">Pegawai</th>
                            <th class="px-4 py-3 text-left">Komponen yang Berubah & Alasan</th>
                            <th class="px-4 py-3 text-right">Bruto Lama → Baru</th>
                            <th class="px-4 py-3 text-right">Selisih</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($changedItems as $ch)
                            @php
                                $sel = $ch->selisih_penghasilan;
                                $chPayload = $ch->only([
                                    'id', 'nama', 'jenis_pegawai', 'serdos', 'gaji_pokok',
                                    'tunj_fungsional', 'tunj_struktural', 'tunj_kos', 'tunj_kehadiran',
                                    'kelebihan_mengajar_sks', 'honor_kelebihan_mengajar', 'honor_bimbingan_penguji',
                                    'tunjangan_serdos', 'tunj_lain', 'tunjangan_tambahan',
                                    'total_penghasilan', 'total_potongan', 'take_home_pay',
                                    'pph21', 'koperasi', 'pinjaman_kasbon', 'potongan_absensi', 'potongan_lain',
                                    'baseline_snapshot', 'alasan_perubahan',
                                ]);
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-5 py-3.5" data-sort-value="{{ $ch->nama }}">
                                    @if($ch->data_pegawai_id)
                                        <a href="{{ route('pegawai.show', $ch->data_pegawai_id) }}" class="font-bold text-slate-900 hover:text-[#004B9B]">{{ $ch->nama }}</a>
                                    @else
                                        <span class="font-bold text-slate-900">{{ $ch->nama }}</span>
                                    @endif
                                    <div class="text-[11px] text-slate-400 mt-0.5">{{ $ch->jenis_pegawai }} · {{ $ch->nip_nik_yayasan }}</div>
                                </td>
                                <td class="px-4 py-3.5 max-w-sm">
                                    @if(! empty($ch->change_details))
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach($ch->change_details as $d)
                                                @php $dDiff = (float) ($d['selisih'] ?? 0); @endphp
                                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10px] font-semibold">
                                                    {{ $d['komponen'] ?? 'Komponen' }}:
                                                    <span class="{{ $dDiff >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">{{ $dDiff >= 0 ? '+' : '' }}{{ $rp($dDiff) }}</span>
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                    @if($ch->alasan_perubahan)
                                        <div class="text-[11px] text-slate-500 mt-1">Alasan: <strong class="text-slate-700">{{ $ch->alasan_perubahan }}</strong></div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right tabular-nums whitespace-nowrap">
                                    <div class="text-slate-400 line-through">{{ $rp($ch->baseline_total_penghasilan) }}</div>
                                    <div class="font-extrabold text-[#0B2A5B]">{{ $rp($ch->total_penghasilan) }}</div>
                                </td>
                                <td class="px-4 py-3.5 text-right tabular-nums whitespace-nowrap font-bold {{ $sel >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                    {{ $sel > 0 ? '+' : '' }}{{ $rp($sel) }}
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    @if($ch->is_applied)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Sudah Diterapkan
                                        </span>
                                        @if($ch->applied_at)
                                            <div class="text-[10px] text-slate-400 mt-0.5">{{ $ch->applied_at->translatedFormat('d M Y H:i') }}</div>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 border border-slate-200 text-slate-600 text-[10px] font-bold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                            Belum Diterapkan
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" @click="openEdit(@js($chPayload))"
                                                class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:border-[#004B9B] hover:text-[#004B9B] text-slate-700 font-semibold cursor-pointer">
                                            Ubah
                                        </button>

                                        @if(! $ch->is_applied)
                                            <form action="{{ route('perencanaan-penggajian.apply-item', [$payrollPeriod, $ch]) }}" method="POST" class="inline"
                                                  data-confirm="Terapkan perubahan gaji {{ $ch->nama }} ke Data Pegawai periode {{ $payrollPeriod->label_periode }}?"
                                                  onsubmit="return confirm(this.dataset.confirm)">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#004B9B] hover:bg-[#0B2A5B] text-white font-bold cursor-pointer">
                                                    Terapkan
                                                </button>
                                            </form>

                                            <form action="{{ route('perencanaan-penggajian.reset-item', [$payrollPeriod, $ch]) }}" method="POST" class="inline"
                                                  data-confirm="Batalkan rencana perubahan gaji {{ $ch->nama }} dan kembalikan ke nilai dasar?"
                                                  onsubmit="return confirm(this.dataset.confirm)">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 font-semibold cursor-pointer">
                                                    Reset
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center text-slate-400">
                                    Belum ada pegawai yang direncanakan berubah gajinya pada periode <strong>{{ $payrollPeriod->label_periode }}</strong>.
                                    Buka tab <strong>Daftar Gaji Periode</strong> lalu klik <strong>Rencanakan Ubah</strong> pada pegawai yang diinginkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Modal Tarik Data dari Data Pegawai atau Bulan Lain --}}
    <div x-show="copyModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="copyModalOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
        <div class="relative z-10 w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="bg-[#0B2A5B] px-6 py-4 text-white flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-extrabold">Tarik Data ke Perencanaan</h3>
                    <p class="text-[11px] text-blue-200 mt-0.5">Periode tujuan: {{ $payrollPeriod->label_periode }}</p>
                </div>
                <button type="button" @click="copyModalOpen = false" class="p-1 rounded-lg text-blue-200 hover:bg-white/10 cursor-pointer">✕</button>
            </div>
            <form action="{{ route('perencanaan-penggajian.copy', $payrollPeriod) }}" method="POST" class="p-6 space-y-4 text-xs">
                @csrf
                <div class="space-y-2.5">
                    <label class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer"
                           :class="copySourceMode === 'data_pegawai' ? 'border-[#004B9B] bg-blue-50/40' : 'border-slate-200'">
                        <input type="radio" name="source_mode" value="data_pegawai" x-model="copySourceMode" class="mt-0.5 text-[#004B9B]">
                        <div>
                            <div class="font-bold text-slate-900">Tarik dari Tabel Data Pegawai (Default)</div>
                            <div class="text-[11px] text-slate-500">Menambahkan pegawai aktif yang belum masuk ke periode perencanaan ini.</div>
                        </div>
                    </label>

                    @if($otherPeriods->isNotEmpty())
                        <label class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer"
                               :class="copySourceMode === 'previous_plan' ? 'border-[#004B9B] bg-blue-50/40' : 'border-slate-200'">
                            <input type="radio" name="source_mode" value="previous_plan" x-model="copySourceMode" class="mt-0.5 text-[#004B9B]">
                            <div class="flex-1">
                                <div class="font-bold text-slate-900">Tarik dari Perencanaan Bulan Lain</div>
                                <select :name="copySourceMode === 'previous_plan' ? 'source_period_id' : ''"
                                        x-model="copySourcePeriodId"
                                        x-show="copySourceMode === 'previous_plan'"
                                        class="w-full h-9 mt-2 px-2.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-800 outline-none">
                                    @foreach($otherPeriods as $op)
                                        <option value="{{ $op->id }}">{{ $op->label_periode }} ({{ $op->periode }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </label>
                    @endif
                </div>

                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" @click="copyModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 bg-white font-bold text-slate-600 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-[#004B9B] hover:bg-[#0B2A5B] text-white font-bold cursor-pointer">Tarik Data</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Perbandingan 2 Kolom: Saat Ini (Lama) vs Rencana Baru --}}
    <div x-show="editModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="editModalOpen = false" class="fixed inset-0 bg-slate-900/45 backdrop-blur-xs"></div>
        <div class="relative z-10 w-full max-w-3xl bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden max-h-[92vh] flex flex-col">
            <div class="bg-[#0B2A5B] px-6 py-4 text-white flex items-center justify-between shrink-0">
                <div>
                    <h3 class="text-sm font-extrabold" x-text="'Rencanakan Perubahan Gaji — ' + editing.nama"></h3>
                    <p class="text-[11px] text-blue-200 mt-0.5">Periode {{ $payrollPeriod->label_periode }} · Bandingkan nilai saat ini (kiri) dengan rencana baru (kanan)</p>
                </div>
                <button type="button" @click="editModalOpen = false" class="p-1 rounded-lg text-blue-200 hover:bg-white/10 cursor-pointer">✕</button>
            </div>

            <div class="px-6 py-3 bg-slate-50 border-b border-slate-200 grid grid-cols-3 gap-3 text-xs shrink-0">
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400 block">Bruto Saat Ini</span>
                    <span class="text-sm font-bold text-slate-700 tabular-nums" x-text="window.formatRupiah(baseline.total_penghasilan)"></span>
                </div>
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400 block">Rencana Bruto Baru</span>
                    <span class="text-sm font-extrabold text-[#0B2A5B] tabular-nums" x-text="window.formatRupiah(proposedTotalPenghasilan)"></span>
                </div>
                <div class="text-right">
                    <span class="text-[10px] uppercase font-bold text-slate-400 block">Estimasi Selisih</span>
                    <span class="text-sm font-extrabold tabular-nums"
                          :class="selisihPenghasilan > 0 ? 'text-emerald-700' : (selisihPenghasilan < 0 ? 'text-rose-600' : 'text-slate-400')"
                          x-text="(selisihPenghasilan > 0 ? '+' : '') + window.formatRupiah(selisihPenghasilan) + (selisihPenghasilan !== 0 ? ' (' + (persentaseSelisih > 0 ? '+' : '') + persentaseSelisih + '%)' : '')"></span>
                </div>
            </div>

            <form :action="editAction" method="POST" class="p-6 overflow-y-auto space-y-5 text-xs">
                @csrf
                @method('PUT')

                <div>
                    <div class="grid grid-cols-12 gap-3 pb-2 mb-2 border-b border-slate-200 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                        <div class="col-span-5">Komponen Penghasilan</div>
                        <div class="col-span-3 text-right">Saat Ini (Lama)</div>
                        <div class="col-span-4 text-right">Rencana Baru (Rp)</div>
                    </div>

                    <div class="space-y-2.5">
                        <div class="grid grid-cols-12 gap-3 items-center">
                            <label class="col-span-5 font-bold text-slate-800">Gaji Pokok</label>
                            <div class="col-span-3 text-right tabular-nums text-slate-500" x-text="window.formatRupiah(baseline.gaji_pokok)"></div>
                            <div class="col-span-4">
                                <input type="number" step="1000" min="0" name="gaji_pokok" x-model.number="editing.gaji_pokok" required
                                       :class="diffOf('gaji_pokok') !== 0 ? 'border-[#004B9B] bg-blue-50/30' : 'border-slate-300 bg-white'"
                                       class="w-full h-9 px-3 rounded-xl border text-right font-extrabold text-[#0B2A5B] tabular-nums outline-none focus:border-[#004B9B]">
                            </div>
                        </div>

                        <div class="grid grid-cols-12 gap-3 items-center">
                            <label class="col-span-5 font-semibold text-slate-700">Tunjangan Fungsional</label>
                            <div class="col-span-3 text-right tabular-nums text-slate-500" x-text="window.formatRupiah(baseline.tunj_fungsional)"></div>
                            <div class="col-span-4">
                                <input type="number" step="1000" min="0" name="tunj_fungsional" x-model.number="editing.tunj_fungsional"
                                       :class="diffOf('tunj_fungsional') !== 0 ? 'border-[#004B9B] bg-blue-50/30' : 'border-slate-300 bg-white'"
                                       class="w-full h-9 px-3 rounded-xl border text-right font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                            </div>
                        </div>

                        <div class="grid grid-cols-12 gap-3 items-center">
                            <label class="col-span-5 font-semibold text-slate-700">Tunjangan Struktural / Jabatan</label>
                            <div class="col-span-3 text-right tabular-nums text-slate-500" x-text="window.formatRupiah(baseline.tunj_struktural)"></div>
                            <div class="col-span-4">
                                <input type="number" step="1000" min="0" name="tunj_struktural" x-model.number="editing.tunj_struktural"
                                       :class="diffOf('tunj_struktural') !== 0 ? 'border-[#004B9B] bg-blue-50/30' : 'border-slate-300 bg-white'"
                                       class="w-full h-9 px-3 rounded-xl border text-right font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                            </div>
                        </div>

                        <div class="grid grid-cols-12 gap-3 items-center">
                            <label class="col-span-5 font-semibold text-slate-700">Tunjangan Kos / Transport</label>
                            <div class="col-span-3 text-right tabular-nums text-slate-500" x-text="window.formatRupiah(baseline.tunj_kos)"></div>
                            <div class="col-span-4">
                                <input type="number" step="1000" min="0" name="tunj_kos" x-model.number="editing.tunj_kos"
                                       :class="diffOf('tunj_kos') !== 0 ? 'border-[#004B9B] bg-blue-50/30' : 'border-slate-300 bg-white'"
                                       class="w-full h-9 px-3 rounded-xl border text-right font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                            </div>
                        </div>

                        <div class="grid grid-cols-12 gap-3 items-center">
                            <label class="col-span-5 font-semibold text-slate-700">Tunjangan Kehadiran</label>
                            <div class="col-span-3 text-right tabular-nums text-slate-500" x-text="window.formatRupiah(baseline.tunj_kehadiran)"></div>
                            <div class="col-span-4">
                                <input type="number" step="1000" min="0" name="tunj_kehadiran" x-model.number="editing.tunj_kehadiran"
                                       :class="diffOf('tunj_kehadiran') !== 0 ? 'border-[#004B9B] bg-blue-50/30' : 'border-slate-300 bg-white'"
                                       class="w-full h-9 px-3 rounded-xl border text-right font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                            </div>
                        </div>

                        <div class="grid grid-cols-12 gap-3 items-center">
                            <label class="col-span-5 font-semibold text-slate-700">Tunjangan Lainnya</label>
                            <div class="col-span-3 text-right tabular-nums text-slate-500" x-text="window.formatRupiah(baseline.tunj_lain)"></div>
                            <div class="col-span-4">
                                <input type="number" step="1000" min="0" name="tunj_lain" x-model.number="editing.tunj_lain"
                                       :class="diffOf('tunj_lain') !== 0 ? 'border-[#004B9B] bg-blue-50/30' : 'border-slate-300 bg-white'"
                                       class="w-full h-9 px-3 rounded-xl border text-right font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                            </div>
                        </div>

                        <template x-if="editing.jenis_pegawai === 'DOSEN'">
                            <div class="space-y-2.5 pt-2 border-t border-slate-100">
                                <div class="grid grid-cols-12 gap-3 items-center">
                                    <label class="col-span-5 font-semibold text-slate-700">Honor Kelebihan Mengajar</label>
                                    <div class="col-span-3 text-right tabular-nums text-slate-500" x-text="window.formatRupiah(baseline.honor_kelebihan_mengajar)"></div>
                                    <div class="col-span-4">
                                        <input type="number" step="1000" min="0" name="honor_kelebihan_mengajar" x-model.number="editing.honor_kelebihan_mengajar"
                                               :class="diffOf('honor_kelebihan_mengajar') !== 0 ? 'border-[#004B9B] bg-blue-50/30' : 'border-slate-300 bg-white'"
                                               class="w-full h-9 px-3 rounded-xl border text-right font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                                    </div>
                                </div>

                                <div class="grid grid-cols-12 gap-3 items-center">
                                    <label class="col-span-5 font-semibold text-slate-700">Honor Bimbingan & Penguji</label>
                                    <div class="col-span-3 text-right tabular-nums text-slate-500" x-text="window.formatRupiah(baseline.honor_bimbingan_penguji)"></div>
                                    <div class="col-span-4">
                                        <input type="number" step="1000" min="0" name="honor_bimbingan_penguji" x-model.number="editing.honor_bimbingan_penguji"
                                               :class="diffOf('honor_bimbingan_penguji') !== 0 ? 'border-[#004B9B] bg-blue-50/30' : 'border-slate-300 bg-white'"
                                               class="w-full h-9 px-3 rounded-xl border text-right font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                                    </div>
                                </div>

                                <div class="grid grid-cols-12 gap-3 items-center">
                                    <label class="col-span-5 font-semibold text-slate-700">Tunjangan SERDOS</label>
                                    <div class="col-span-3 text-right tabular-nums text-slate-500" x-text="window.formatRupiah(baseline.tunjangan_serdos)"></div>
                                    <div class="col-span-4">
                                        <input type="number" step="1000" min="0" name="tunjangan_serdos" x-model.number="editing.tunjangan_serdos"
                                               :class="diffOf('tunjangan_serdos') !== 0 ? 'border-[#004B9B] bg-blue-50/30' : 'border-slate-300 bg-white'"
                                               class="w-full h-9 px-3 rounded-xl border text-right font-bold text-slate-900 tabular-nums outline-none focus:border-[#004B9B]">
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <div class="font-bold text-slate-900">Tambah Tunjangan / Item Khusus Bulan Ini</div>
                            <div class="text-[11px] text-slate-500">Contoh: Tunjangan Riset, Kunjungan Luar Kota, Insentif Akreditasi</div>
                        </div>
                        <button type="button" @click="addExtraAllowance()"
                                class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:border-[#004B9B] hover:text-[#004B9B] text-slate-700 text-[11px] font-bold cursor-pointer shrink-0">
                            + Tambah Tunjangan
                        </button>
                    </div>

                    <template x-for="(row, idx) in editing.tunjangan_tambahan" :key="idx">
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center p-2 rounded-xl bg-white border border-slate-200">
                            <div class="sm:col-span-6">
                                <input type="text" :name="`tunjangan_tambahan[${idx}][keterangan]`" x-model="row.keterangan" required
                                       placeholder="Nama tunjangan / pengeluaran"
                                       class="w-full h-9 px-3 rounded-lg border border-slate-300 text-xs outline-none focus:border-[#004B9B]">
                            </div>
                            <div class="sm:col-span-5">
                                <input type="number" step="1000" min="0" :name="`tunjangan_tambahan[${idx}][nominal]`" x-model.number="row.nominal" required
                                       placeholder="Nominal Rp"
                                       class="w-full h-9 px-3 rounded-lg border border-slate-300 text-right text-xs font-bold tabular-nums outline-none focus:border-[#004B9B]">
                            </div>
                            <div class="sm:col-span-1 flex justify-end">
                                <button type="button" @click="removeExtraAllowance(idx)" class="px-2 py-1.5 rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600 font-bold cursor-pointer">✕</button>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="pt-3 border-t border-slate-100">
                    <h4 class="text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-3">Potongan Manual</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">PPh 21 <span class="text-[10px] font-normal text-slate-400" x-text="'(Lama: ' + window.formatRupiah(baseline.pph21) + ')'"></span></label>
                            <input type="number" step="1000" min="0" name="pph21" x-model.number="editing.pph21"
                                   class="w-full h-9 px-3 rounded-xl border border-slate-300 text-right font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Koperasi <span class="text-[10px] font-normal text-slate-400" x-text="'(Lama: ' + window.formatRupiah(baseline.koperasi) + ')'"></span></label>
                            <input type="number" step="1000" min="0" name="koperasi" x-model.number="editing.koperasi"
                                   class="w-full h-9 px-3 rounded-xl border border-slate-300 text-right font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Pinjaman / Kasbon</label>
                            <input type="number" step="1000" min="0" name="pinjaman_kasbon" x-model.number="editing.pinjaman_kasbon"
                                   class="w-full h-9 px-3 rounded-xl border border-slate-300 text-right font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Potongan Absensi</label>
                            <input type="number" step="1000" min="0" name="potongan_absensi" x-model.number="editing.potongan_absensi"
                                   class="w-full h-9 px-3 rounded-xl border border-slate-300 text-right font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-bold text-slate-700 mb-1">Potongan Lainnya</label>
                            <input type="number" step="1000" min="0" name="potongan_lain" x-model.number="editing.potongan_lain"
                                   class="w-full h-9 px-3 rounded-xl border border-slate-300 text-right font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100">
                    <label class="block font-bold text-slate-700 mb-1.5">Alasan Perubahan (Tampil di Ringkasan & Histori Pegawai)</label>
                    <input type="text" name="alasan_perubahan" x-model="editing.alasan_perubahan"
                           placeholder="Contoh: Penyesuaian gaji tahunan / Promosi jabatan / Kunjungan luar kota"
                           class="w-full h-10 px-3.5 rounded-xl border border-slate-300 bg-white text-sm text-slate-800 focus:border-[#004B9B] focus:ring-2 focus:ring-blue-500/15 outline-none">
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                    <span class="text-[11px] text-slate-400">Master Data Pegawai tidak berubah hingga Anda klik <strong>Terapkan</strong>.</span>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 bg-white font-bold text-slate-600 cursor-pointer">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-[#0B2A5B] hover:bg-slate-900 text-white font-bold cursor-pointer">Simpan Rencana</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection