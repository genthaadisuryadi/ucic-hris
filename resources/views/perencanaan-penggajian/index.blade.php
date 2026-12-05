@extends('layouts.app')

@section('title', 'Perencanaan Penggajian')
@section('page_title', 'Perencanaan & Riwayat Penggajian')
@section('page_subtitle', 'Tersimpan di tabel perencanaan terpisah — default mengambil data pegawai & gaji tanpa mengubah tabel Data Pegawai utama')

@section('header_actions')
    <button type="button" @click="$dispatch('open-create-period-modal')"
            style="background-color: #004B9B; color: #FFFFFF;"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold shadow-xs hover:opacity-95 transition cursor-pointer">
        <span>+ Tambah Perencanaan</span>
    </button>
@endsection

@section('content')
@php
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
@endphp

<div x-data="payrollPlanningIndex(@js($defaultNextPeriode), @js($defaultSourcePeriodId))"
     @open-create-period-modal.window="createModalOpen = true"
     class="space-y-6">

    {{-- Ringkasan Cepat --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5">
            <div class="text-xs font-semibold text-slate-500">Total Periode Perencanaan</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1 tabular-nums">{{ $periods->count() }} Periode</div>
            <div class="text-[11px] text-slate-400 mt-1">Tersimpan di tabel terpisah (Data Pegawai tetap aman)</div>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5">
            <div class="text-xs font-semibold text-slate-500">Sudah Dibayarkan</div>
            <div class="text-2xl font-extrabold text-emerald-700 mt-1 tabular-nums">
                {{ $periods->where('status_pembayaran', 'SUDAH_DIBAYARKAN')->count() }} Periode
            </div>
            <div class="text-[11px] text-slate-400 mt-1">Status langsung sinkron ke Dashboard & Riwayat</div>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5">
            <div class="text-xs font-semibold text-slate-500">Belum Dibayarkan</div>
            <div class="text-2xl font-extrabold text-amber-600 mt-1 tabular-nums">
                {{ $periods->where('status_pembayaran', 'BELUM_DIBAYARKAN')->count() }} Periode
            </div>
            <div class="text-[11px] text-slate-400 mt-1">Pegawai aktif siap ditarik: {{ $activeEmployeeCount }} orang</div>
        </div>
    </div>

    {{-- Daftar Periode Perencanaan --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900">Daftar Periode Perencanaan Penggajian</h2>
                <p class="text-xs text-slate-400 mt-0.5">Klik kolom header untuk mengurutkan data · Klik Kelola Data untuk edit/hapus item perencanaan</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50/70 text-[11px] text-slate-400 uppercase tracking-wider font-semibold">
                    <tr>
                        <th class="px-5 py-3 text-left">Periode</th>
                        <th class="px-4 py-3 text-center">Pegawai</th>
                        <th class="px-4 py-3 text-right">Total Penghasilan</th>
                        <th class="px-4 py-3 text-right">Total THP</th>
                        <th class="px-4 py-3 text-left">Status Pembayaran</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($periods as $period)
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
                                <span class="font-bold text-slate-800 tabular-nums">{{ $period->total_pegawai }}</span>
                                <div class="text-[10px] text-slate-400 mt-0.5">
                                    {{ $period->total_dosen }} Dosen · {{ $period->total_tendik }} Tendik
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-right tabular-nums text-slate-700 font-semibold">
                                {{ $rp($period->total_penghasilan) }}
                            </td>
                            <td class="px-4 py-3.5 text-right tabular-nums font-extrabold text-[#0B2A5B]">
                                {{ $rp($period->total_thp) }}
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap" data-sort-value="{{ $period->status_label }}">
                                <form action="{{ route('perencanaan-penggajian.update-status', $period) }}" method="POST" class="inline-flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status_pembayaran"
                                            onchange="this.form.submit()"
                                            class="h-8 px-2.5 rounded-lg border text-xs font-bold outline-none cursor-pointer transition {{ $period->isPaid() ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-amber-50 border-amber-200 text-amber-800' }}">
                                        <option value="BELUM_DIBAYARKAN" @selected(! $period->isPaid())>Belum Dibayarkan</option>
                                        <option value="SUDAH_DIBAYARKAN" @selected($period->isPaid())>Sudah Dibayarkan</option>
                                    </select>
                                </form>
                                @if($period->paid_at)
                                    <div class="text-[10px] text-slate-400 mt-1">Ditandai: {{ $period->paid_at->translatedFormat('d M Y H:i') }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('dashboard', ['periode' => $period->periode]) }}"
                                       class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:border-[#004B9B] hover:text-[#004B9B] text-slate-600 font-semibold transition">
                                        Dashboard
                                    </a>
                                    <a href="{{ route('perencanaan-penggajian.show', $period) }}"
                                       style="background-color: #004B9B; color: #FFFFFF;"
                                       class="px-3 py-1.5 rounded-lg font-bold transition hover:opacity-95">
                                        Kelola Data
                                    </a>
                                    <form action="{{ route('perencanaan-penggajian.destroy', $period) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Hapus perencanaan periode {{ $period->label_periode }}? Data Pegawai utama tetap aman dan tidak ikut terhapus.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold transition cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-slate-400">
                                Belum ada perencanaan penggajian. Klik <strong>+ Tambah Perencanaan</strong> — data pegawai & gajinya otomatis dimuat ke tabel perencanaan terpisah.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tambah Perencanaan Baru --}}
    <div x-show="createModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="createModalOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
        <div class="relative z-10 w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
            <div style="background-color: #0B2A5B;" class="px-6 py-4 text-white flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-extrabold">Tambah Perencanaan Penggajian</h3>
                    <p class="text-[11px] text-blue-200 mt-0.5">Default otomatis menarik dari tabel Data Pegawai ke tabel perencanaan terpisah</p>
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
                    <button type="submit" style="background-color: #004B9B; color: #FFFFFF;" class="px-5 py-2 rounded-xl font-bold shadow-xs cursor-pointer">
                        Simpan Perencanaan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection