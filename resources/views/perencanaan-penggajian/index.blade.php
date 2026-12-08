@extends('layouts.app')

@section('title', 'Perencanaan & Peninjauan Gaji')
@section('page_title', 'Perencanaan Gaji')
@section('page_subtitle', 'Satu tempat untuk membuat periode gaji, merencanakan perubahan gaji pegawai, meninjau selisih, dan memantau pembayaran')

@section('header_actions')
    <button type="button" @click="$dispatch('open-create-period-modal')"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#004B9B] hover:bg-[#0B2A5B] text-white text-xs font-bold shadow-xs transition cursor-pointer">
        <span>+ Buat Periode Baru</span>
    </button>
@endsection

@section('content')
@php
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
@endphp

<div x-data="payrollPlanningIndex(@js($defaultNextPeriode), @js($defaultSourcePeriodId))"
     @open-create-period-modal.window="createModalOpen = true"
     class="space-y-6">

    {{-- Ringkasan Cepat — Seragam & Netral --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5">
            <div class="text-xs font-semibold text-slate-500">Total Periode Perencanaan</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1 tabular-nums">{{ $periods->count() }} <span class="text-sm font-bold text-slate-500">Periode</span></div>
            <div class="text-[11px] text-slate-400 mt-1">Pegawai aktif siap ditarik: {{ $activeEmployeeCount }} orang</div>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5">
            <div class="text-xs font-semibold text-slate-500">Rencana Perubahan Menunggu Diterapkan</div>
            <div class="text-2xl font-extrabold text-[#0B2A5B] mt-1 tabular-nums">{{ $totalPendingChanges }} <span class="text-sm font-bold text-slate-500">Pegawai</span></div>
            <div class="text-[11px] text-slate-400 mt-1">Cek di tab Ringkasan Perubahan untuk tinjau & terapkan</div>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5">
            <div class="text-xs font-semibold text-slate-500">Status Pembayaran Lunas</div>
            <div class="text-xs font-semibold text-slate-700 mt-2 space-y-1.5">
                <div class="flex justify-between">
                    <span class="text-slate-500">Reguler (Akhir Bln)</span>
                    <span class="font-extrabold text-slate-900 tabular-nums">{{ $periods->filter(fn ($p) => $p->isRegulerPaid())->count() }} / {{ $periods->count() }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Tambahan (Tgl 5)</span>
                    <span class="font-extrabold text-slate-900 tabular-nums">{{ $periods->filter(fn ($p) => $p->isTambahanPaid())->count() }} / {{ $periods->count() }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Navigasi 2 Tab Sederhana --}}
    <div class="inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200/70">
        <a href="{{ route('perencanaan-penggajian.index', ['tab' => 'periods']) }}"
           class="px-4 py-2 rounded-lg text-xs font-bold transition {{ $activeTab === 'periods' ? 'bg-[#0B2A5B] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
            Daftar Periode ({{ $periods->count() }})
        </a>
        <a href="{{ route('perencanaan-penggajian.index', ['tab' => 'changes']) }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-bold transition {{ $activeTab === 'changes' ? 'bg-[#0B2A5B] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
            <span>Ringkasan Perubahan Gaji</span>
            @if($totalPendingChanges > 0)
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums {{ $activeTab === 'changes' ? 'bg-white/20 text-white' : 'bg-blue-50 text-[#004B9B]' }}">
                    {{ $totalPendingChanges }}
                </span>
            @endif
        </a>
    </div>

    @if($activeTab === 'periods')
        {{-- TAB 1: Daftar Periode Perencanaan --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="text-sm font-extrabold text-slate-900">Daftar Periode Perencanaan Penggajian</h2>
                <p class="text-xs text-slate-400 mt-0.5">Klik <strong>Buka Periode</strong> untuk melihat tabel pegawai dan merencanakan perubahan gaji siapa saja di bulan tersebut</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-xs">
                    <thead class="bg-slate-50/70 text-[11px] text-slate-400 uppercase tracking-wider font-semibold">
                        <tr>
                            <th class="px-5 py-3 text-left">Periode</th>
                            <th class="px-4 py-3 text-center">Pegawai & Perubahan</th>
                            <th class="px-4 py-3 text-right">THP Reguler</th>
                            <th class="px-4 py-3 text-right">THP Tambahan</th>
                            <th class="px-4 py-3 text-right">Total THP</th>
                            <th class="px-4 py-3 text-left">Status Pembayaran</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($periods as $period)
                            @php
                                $regulerPaid = $period->isRegulerPaid();
                                $tambahanPaid = $period->isTambahanPaid();
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-5 py-3.5" data-sort-value="{{ $period->periode }}">
                                    <a href="{{ route('perencanaan-penggajian.show', $period) }}" class="font-extrabold text-slate-900 hover:text-[#004B9B]">
                                        {{ $period->label_periode }}
                                    </a>
                                    <div class="text-[11px] text-slate-400 mt-0.5">
                                        Kode: {{ $period->periode }}
                                        @if($period->catatan)
                                            · {{ $period->catatan }}
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap" data-sort-value="{{ $period->total_pegawai }}">
                                    <div class="font-bold text-slate-800 tabular-nums">{{ $period->total_pegawai }} Pegawai</div>
                                    <div class="mt-1 flex items-center justify-center gap-1">
                                        @if($period->total_changed > 0)
                                            <a href="{{ route('perencanaan-penggajian.show', ['payrollPeriod' => $period, 'tab' => 'perubahan']) }}"
                                               class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-[#004B9B] border border-blue-200/80 hover:bg-blue-100">
                                                {{ $period->total_changed }} diubah
                                            </a>
                                        @else
                                            <span class="text-[10px] text-slate-400">{{ $period->total_dosen }} Dosen · {{ $period->total_tendik }} Tendik</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-right tabular-nums text-slate-700 font-semibold">
                                    {{ $rp($period->total_thp_reguler) }}
                                </td>
                                <td class="px-4 py-3.5 text-right tabular-nums text-slate-500 font-semibold">
                                    {{ $rp($period->total_thp_tambahan) }}
                                </td>
                                <td class="px-4 py-3.5 text-right tabular-nums font-extrabold text-[#0B2A5B]">
                                    {{ $rp($period->total_thp) }}
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap" data-sort-value="{{ $period->status_label }}">
                                    <div class="flex flex-col gap-1.5">
                                        <form action="{{ route('perencanaan-penggajian.update-status', $period) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="payment_type" value="reguler">
                                            <input type="hidden" name="status_pembayaran" value="{{ $regulerPaid ? 'BELUM_DIBAYARKAN' : 'SUDAH_DIBAYARKAN' }}">
                                            <button type="submit"
                                                    class="w-full inline-flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg border text-[11px] font-semibold transition cursor-pointer {{ $regulerPaid ? 'bg-emerald-50 border-emerald-200 text-emerald-700 hover:bg-emerald-100/80' : 'bg-white border-slate-200 text-slate-700 hover:border-[#004B9B] hover:text-[#004B9B]' }}">
                                                <span class="inline-flex items-center gap-1.5">
                                                    <span class="w-1.5 h-1.5 rounded-full {{ $regulerPaid ? 'bg-emerald-500' : 'bg-amber-400' }}"></span>
                                                    <span>Reguler: {{ $regulerPaid ? 'Sudah Dibayarkan' : 'Belum Dibayarkan' }}</span>
                                                </span>
                                            </button>
                                        </form>

                                        <form action="{{ route('perencanaan-penggajian.update-status', $period) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="payment_type" value="tambahan">
                                            <input type="hidden" name="status_pembayaran" value="{{ $tambahanPaid ? 'BELUM_DIBAYARKAN' : 'SUDAH_DIBAYARKAN' }}">
                                            <button type="submit"
                                                    class="w-full inline-flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg border text-[11px] font-semibold transition cursor-pointer {{ $tambahanPaid ? 'bg-emerald-50 border-emerald-200 text-emerald-700 hover:bg-emerald-100/80' : 'bg-white border-slate-200 text-slate-700 hover:border-[#004B9B] hover:text-[#004B9B]' }}">
                                                <span class="inline-flex items-center gap-1.5">
                                                    <span class="w-1.5 h-1.5 rounded-full {{ $tambahanPaid ? 'bg-emerald-500' : 'bg-amber-400' }}"></span>
                                                    <span>Tambahan: {{ $tambahanPaid ? 'Sudah Dibayarkan' : 'Belum Dibayarkan' }}</span>
                                                </span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('perencanaan-penggajian.show', $period) }}"
                                           class="px-3.5 py-1.5 rounded-lg bg-[#004B9B] hover:bg-[#0B2A5B] text-white font-bold transition">
                                            Buka Periode
                                        </a>
                                        <form action="{{ route('perencanaan-penggajian.destroy', $period) }}" method="POST" class="inline"
                                              data-confirm="Hapus perencanaan periode {{ $period->label_periode }}? Data Pegawai utama tetap aman dan tidak ikut terhapus."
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
                                <td colspan="7" class="px-5 py-12 text-center text-slate-400">
                                    Belum ada perencanaan penggajian. Klik <strong>+ Buat Periode Baru</strong> — seluruh pegawai aktif otomatis dimuat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        {{-- TAB 2: Ringkasan Perubahan Gaji Lintas Periode --}}
        <div class="space-y-4">
            <form method="GET" action="{{ route('perencanaan-penggajian.index') }}"
                  class="bg-white rounded-2xl border border-slate-200/80 p-4 flex flex-wrap items-center gap-3">
                <input type="hidden" name="tab" value="changes">
                <select name="periode" class="h-9 px-3 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-800 outline-none">
                    <option value="">Semua Periode</option>
                    @foreach($periods as $p)
                        <option value="{{ $p->periode }}" @selected($filterPeriode === $p->periode)>{{ $p->label_periode }} ({{ $p->periode }})</option>
                    @endforeach
                </select>
                <select name="applied" class="h-9 px-3 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 outline-none">
                    <option value="">Semua Status</option>
                    <option value="pending" @selected($filterApplied === 'pending')>Menunggu Diterapkan</option>
                    <option value="applied" @selected($filterApplied === 'applied')>Sudah Diterapkan</option>
                </select>
                <button type="submit" class="h-9 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">Filter</button>
            </form>

            <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h2 class="text-sm font-extrabold text-slate-900">Daftar Pegawai dengan Rencana Perubahan Gaji</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Menampilkan seluruh pegawai yang gajinya direncanakan berubah beserta rincian komponen dan alasannya</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-xs">
                        <thead class="bg-slate-50/70 text-[11px] text-slate-400 uppercase tracking-wider font-semibold">
                            <tr>
                                <th class="px-5 py-3 text-left">Periode & Pegawai</th>
                                <th class="px-4 py-3 text-left">Rincian Perubahan & Alasan</th>
                                <th class="px-4 py-3 text-right">Bruto Lama → Baru</th>
                                <th class="px-4 py-3 text-right">Selisih</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($allChangedItems as $ch)
                                @php $sel = $ch->selisih_penghasilan; @endphp
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="px-5 py-3.5" data-sort-value="{{ $ch->periode }}">
                                        <span class="inline-flex px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]">
                                            {{ $ch->period?->label_periode ?? $ch->periode }}
                                        </span>
                                        <div class="font-bold text-slate-900 mt-1">{{ $ch->nama }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $ch->jenis_pegawai }} · {{ $ch->nip_nik_yayasan }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 max-w-xs">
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
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 border border-slate-200 text-slate-600 text-[10px] font-bold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                                Belum Diterapkan
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            @if(! $ch->is_applied && $ch->period)
                                                <form action="{{ route('perencanaan-penggajian.apply-item', [$ch->period, $ch]) }}" method="POST" class="inline"
                                                      data-confirm="Terapkan perubahan gaji {{ $ch->nama }} ke Data Pegawai periode {{ $ch->period->label_periode }}?"
                                                      onsubmit="return confirm(this.dataset.confirm)">
                                                    @csrf
                                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#004B9B] hover:bg-[#0B2A5B] text-white font-bold cursor-pointer">
                                                        Terapkan
                                                    </button>
                                                </form>
                                            @endif
                                            @if($ch->period)
                                                <a href="{{ route('perencanaan-penggajian.show', ['payrollPeriod' => $ch->period, 'tab' => 'perubahan']) }}"
                                                   class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:border-[#004B9B] hover:text-[#004B9B] font-semibold text-slate-700">
                                                    Buka Periode
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-12 text-center text-slate-400">
                                        Belum ada rencana perubahan gaji pegawai. Buka salah satu periode lalu klik <strong>Rencanakan Ubah</strong> pada pegawai yang ingin diubah.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Buat Periode Perencanaan Baru --}}
    <div x-show="createModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="createModalOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
        <div class="relative z-10 w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="bg-[#0B2A5B] px-6 py-4 text-white flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-extrabold">Buat Periode Perencanaan Gaji</h3>
                    <p class="text-[11px] text-blue-200 mt-0.5">Default otomatis menarik seluruh pegawai aktif ke tabel perencanaan terpisah</p>
                </div>
                <button type="button" @click="createModalOpen = false" class="p-1 rounded-lg text-blue-200 hover:bg-white/10 hover:text-white cursor-pointer">✕</button>
            </div>

            <form action="{{ route('perencanaan-penggajian.store') }}" method="POST" class="p-6 space-y-4 text-xs">
                @csrf

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Pilih Bulan & Tahun Perencanaan <span class="text-rose-500">*</span></label>
                    <input type="month" name="periode" x-model="periode" required
                           class="w-full h-10 px-3.5 rounded-xl border border-slate-300 bg-white text-sm font-bold text-slate-900 focus:border-[#004B9B] focus:ring-2 focus:ring-blue-500/15 outline-none">
                </div>

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2.5">
                    <label class="block font-bold text-slate-800">Sumber Data Pegawai & Gaji Awal</label>

                    <label class="flex items-start gap-2.5 p-2.5 rounded-lg bg-white border cursor-pointer"
                           :class="sourceMode === 'data_pegawai' ? 'border-[#004B9B] ring-1 ring-[#004B9B]/20' : 'border-slate-200'">
                        <input type="radio" name="source_mode" value="data_pegawai" x-model="sourceMode" class="mt-0.5 text-[#004B9B]">
                        <div>
                            <div class="font-bold text-slate-900">Default: Ambil dari Data Pegawai ({{ $activeEmployeeCount }} pegawai aktif)</div>
                            <div class="text-[11px] text-slate-500">Seluruh data pegawai aktif beserta rincian gajinya disalin otomatis ke tabel perencanaan terpisah.</div>
                        </div>
                    </label>

                    @if($periods->isNotEmpty())
                        <label class="flex items-start gap-2.5 p-2.5 rounded-lg bg-white border cursor-pointer"
                               :class="sourceMode === 'previous_plan' ? 'border-[#004B9B] ring-1 ring-[#004B9B]/20' : 'border-slate-200'">
                            <input type="radio" name="source_mode" value="previous_plan" x-model="sourceMode" class="mt-0.5 text-[#004B9B]">
                            <div class="flex-1">
                                <div class="font-bold text-slate-900">Tarik dari Perencanaan Bulan Sebelumnya</div>
                                <div class="text-[11px] text-slate-500 mb-2">Salin hasil revisi gaji dari periode perencanaan sebelumnya.</div>
                                <select :name="sourceMode === 'previous_plan' ? 'source_period_id' : ''"
                                        x-model="sourcePeriodId"
                                        x-show="sourceMode === 'previous_plan'"
                                        class="w-full h-9 px-2.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-800 outline-none">
                                    @foreach($periods as $p)
                                        <option value="{{ $p->id }}">{{ $p->label_periode }} ({{ $p->periode }} · {{ $p->total_pegawai }} pegawai)</option>
                                    @endforeach
                                </select>
                            </div>
                        </label>
                    @endif

                    <label class="flex items-start gap-2.5 p-2.5 rounded-lg bg-white border cursor-pointer"
                           :class="sourceMode === 'empty' ? 'border-[#004B9B] ring-1 ring-[#004B9B]/20' : 'border-slate-200'">
                        <input type="radio" name="source_mode" value="empty" x-model="sourceMode" class="mt-0.5 text-[#004B9B]">
                        <div>
                            <div class="font-bold text-slate-900">Buat Periode Kosong</div>
                            <div class="text-[11px] text-slate-500">Data pegawai dapat ditarik belakangan dari dalam halaman detail.</div>
                        </div>
                    </label>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Catatan Perencanaan (Opsional)</label>
                    <input type="text" name="catatan" placeholder="Contoh: Perencanaan gaji Januari 2027"
                           class="w-full h-10 px-3.5 rounded-xl border border-slate-300 bg-white text-sm text-slate-800 focus:border-[#004B9B] focus:ring-2 focus:ring-blue-500/15 outline-none">
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="createModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 font-bold text-slate-600 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-[#004B9B] hover:bg-[#0B2A5B] text-white font-bold shadow-xs cursor-pointer">
                        Simpan Perencanaan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection