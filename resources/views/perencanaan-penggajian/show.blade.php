@extends('layouts.app')

@section('title', 'Perencanaan ' . $payrollPeriod->label_periode)
@section('page_title', 'Perencanaan Gaji — ' . $payrollPeriod->label_periode)
@section('page_subtitle', 'Tabel khusus perencanaan periode ' . $payrollPeriod->periode . ' · Edit atau hapus di sini tidak mempengaruhi tabel Data Pegawai utama')

@section('header_actions')
    <a href="{{ route('perencanaan-penggajian.index') }}"
       class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition">
        ← Kembali
    </a>
    <button type="button" @click="$dispatch('open-copy-period-modal')"
            style="background-color: #004B9B; color: #FFFFFF;"
            class="px-4 py-2 rounded-xl text-xs font-bold shadow-xs hover:opacity-95 transition cursor-pointer">
        + Tarik Data Pegawai / Bulan Lain
    </button>
@endsection

@section('content')
@php
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
@endphp

<div x-data="payrollPlanningDetail({{ $payrollPeriod->id }}, @js($otherPeriods->first()?->id ?? ''))"
     @open-copy-period-modal.window="copyModalOpen = true"
     class="space-y-5">

    {{-- Header Status Pembayaran & Ringkasan --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <div class="lg:col-span-3 rounded-2xl border border-slate-200/80 bg-white p-5">
            <div class="text-xs font-semibold text-slate-500">Status Pembayaran</div>
            <form action="{{ route('perencanaan-penggajian.update-status', $payrollPeriod) }}" method="POST" class="mt-2">
                @csrf
                @method('PATCH')
                <select name="status_pembayaran"
                        onchange="this.form.submit()"
                        class="w-full h-10 px-3 rounded-xl border text-xs font-bold outline-none cursor-pointer {{ $payrollPeriod->isPaid() ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-amber-50 border-amber-200 text-amber-800' }}">
                    <option value="BELUM_DIBAYARKAN" @selected(! $payrollPeriod->isPaid())>Belum Dibayarkan</option>
                    <option value="SUDAH_DIBAYARKAN" @selected($payrollPeriod->isPaid())>Sudah Dibayarkan</option>
                </select>
            </form>
            <div class="text-[11px] text-slate-400 mt-1.5">Otomatis tampil di Riwayat & Dashboard</div>
        </div>

        <div class="lg:col-span-3 rounded-2xl border border-slate-200/80 bg-white p-5">
            <div class="text-xs font-semibold text-slate-500">Pegawai di Perencanaan</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1 tabular-nums">{{ $summary['total_pegawai'] }}</div>
            <div class="text-[11px] text-slate-400 mt-1">{{ $summary['total_dosen'] }} Dosen · {{ $summary['total_tendik'] }} Tendik</div>
        </div>

        <div class="lg:col-span-3 rounded-2xl border border-slate-200/80 bg-white p-5">
            <div class="text-xs font-semibold text-slate-500">Total Penghasilan Bruto</div>
            <div class="text-xl font-extrabold text-slate-900 mt-1 tabular-nums">{{ $rp($summary['total_penghasilan']) }}</div>
            <div class="text-[11px] text-slate-400 mt-1">Potongan: {{ $rp($summary['total_potongan']) }}</div>
        </div>

        <div class="lg:col-span-3 rounded-2xl border border-slate-200/80 bg-white p-5">
            <div class="text-xs font-semibold text-slate-500">Total Take-Home Pay (THP)</div>
            <div class="text-xl font-extrabold text-[#0B2A5B] mt-1 tabular-nums">{{ $rp($summary['total_thp']) }}</div>
            <div class="text-[11px] text-slate-400 mt-1">Total Biaya: {{ $rp($summary['total_biaya']) }}</div>
        </div>
    </div>

    {{-- Filter Pegawai --}}
    <form method="GET" action="{{ route('perencanaan-penggajian.show', $payrollPeriod) }}"
          class="bg-white rounded-2xl border border-slate-200/80 p-4 flex flex-wrap items-center gap-3">
        <select name="jenis_pegawai" class="h-9 px-3 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 outline-none">
            <option value="">Semua Pegawai</option>
            <option value="DOSEN" @selected($jenis === 'DOSEN')>Dosen</option>
            <option value="TENDIK" @selected($jenis === 'TENDIK')>Tenaga Kependidikan</option>
        </select>
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, NIP, fakultas, atau unit..."
               class="flex-1 min-w-[200px] h-9 px-3.5 rounded-xl border border-slate-200 text-xs focus:border-[#004B9B] outline-none">
        <button type="submit" class="h-9 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">Filter</button>
    </form>

    {{-- Tabel Data Perencanaan Gaji (Tabel Terpisah payroll_plan_items) --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50/70 text-[11px] text-slate-400 uppercase tracking-wider font-semibold">
                    <tr>
                        <th class="px-5 py-3 text-left">Pegawai</th>
                        <th class="px-4 py-3 text-left">Penempatan</th>
                        <th class="px-4 py-3 text-right">Gaji Pokok</th>
                        <th class="px-4 py-3 text-right">Total Penghasilan</th>
                        <th class="px-4 py-3 text-right">Total Potongan</th>
                        <th class="px-4 py-3 text-right">Take-Home Pay</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $item)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-3.5" data-sort-value="{{ $item->nama }}">
                                @if($item->data_pegawai_id)
                                    <a href="{{ route('pegawai.show', $item->data_pegawai_id) }}" class="font-bold text-slate-900 hover:text-[#004B9B]">{{ $item->nama }}</a>
                                @else
                                    <span class="font-bold text-slate-900">{{ $item->nama }}</span>
                                @endif
                                <div class="text-[11px] text-slate-400 mt-0.5">{{ $item->jenis_pegawai }} · {{ $item->nip_nik_yayasan }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-slate-600">
                                @if($item->jenis_pegawai === 'DOSEN')
                                    <div class="font-semibold text-slate-800">{{ $item->fakultas ?: '-' }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $item->program_studi ?: '-' }}</div>
                                @else
                                    <div class="font-semibold text-slate-800">{{ $item->unit ?: '-' }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right tabular-nums text-slate-700">{{ $rp($item->gaji_pokok) }}</td>
                            <td class="px-4 py-3.5 text-right tabular-nums font-semibold text-slate-800">{{ $rp($item->total_penghasilan) }}</td>
                            <td class="px-4 py-3.5 text-right tabular-nums text-rose-600">-{{ $rp($item->total_potongan) }}</td>
                            <td class="px-4 py-3.5 text-right tabular-nums font-extrabold text-[#0B2A5B]">{{ $rp($item->take_home_pay) }}</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            @click="openEdit(@js($item->only([
                                                'id', 'nama', 'jenis_pegawai', 'serdos', 'gaji_pokok',
                                                'tunj_fungsional', 'tunj_struktural', 'tunj_kos', 'tunj_kehadiran',
                                                'kelebihan_mengajar_sks', 'honor_kelebihan_mengajar', 'honor_bimbingan_penguji',
                                                'tunjangan_serdos', 'tunj_lain', 'pph21', 'koperasi',
                                                'pinjaman_kasbon', 'potongan_absensi', 'potongan_lain'
                                            ])))"
                                            class="px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-[#004B9B] font-bold transition cursor-pointer">
                                        Edit Gaji
                                    </button>
                                    <form action="{{ route('perencanaan-penggajian.destroy-item', [$payrollPeriod, $item]) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Hapus {{ addslashes($item->nama) }} dari perencanaan {{ $payrollPeriod->label_periode }}? Master Data Pegawai tetap aman.')">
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
                            <td colspan="7" class="px-5 py-12 text-center text-slate-400">
                                Belum ada item pada perencanaan ini. Klik <strong>+ Tarik Data Pegawai / Bulan Lain</strong> untuk memuat data.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tarik Data dari Data Pegawai atau Bulan Lain --}}
    <div x-show="copyModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="copyModalOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
        <div class="relative z-10 w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
            <div style="background-color: #0B2A5B;" class="px-6 py-4 text-white flex items-center justify-between">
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
                    <button type="submit" style="background-color: #004B9B; color: #FFFFFF;" class="px-5 py-2 rounded-xl font-bold cursor-pointer">Tarik Data</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Cepat Gaji Perencanaan --}}
    <div x-show="editModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="editModalOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
        <div class="relative z-10 w-full max-w-2xl bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden max-h-[92vh] flex flex-col">
            <div style="background-color: #0B2A5B;" class="px-6 py-4 text-white flex items-center justify-between shrink-0">
                <div>
                    <h3 class="text-sm font-extrabold" x-text="'Edit Perencanaan Gaji — ' + editing.nama"></h3>
                    <p class="text-[11px] text-blue-200 mt-0.5">Periode {{ $payrollPeriod->label_periode }} · Hanya mengubah tabel perencanaan (master Data Pegawai aman)</p>
                </div>
                <button type="button" @click="editModalOpen = false" class="p-1 rounded-lg text-blue-200 hover:bg-white/10 cursor-pointer">✕</button>
            </div>

            <form :action="editAction" method="POST" class="p-6 overflow-y-auto space-y-5 text-xs">
                @csrf
                @method('PUT')

                <div>
                    <h4 class="text-xs font-extrabold text-[#0B2A5B] uppercase tracking-wider mb-3">Komponen Penghasilan</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Gaji Pokok</label>
                            <input type="number" step="1000" min="0" name="gaji_pokok" x-model.number="editing.gaji_pokok" required
                                   class="w-full h-9 px-3 rounded-xl border border-slate-300 font-bold text-slate-900 tabular-nums outline-none focus:border-[#004B9B]">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Tunjangan Fungsional</label>
                            <input type="number" step="1000" min="0" name="tunj_fungsional" x-model.number="editing.tunj_fungsional"
                                   class="w-full h-9 px-3 rounded-xl border border-slate-300 font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Tunjangan Struktural</label>
                            <input type="number" step="1000" min="0" name="tunj_struktural" x-model.number="editing.tunj_struktural"
                                   class="w-full h-9 px-3 rounded-xl border border-slate-300 font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Tunjangan Kos</label>
                            <input type="number" step="1000" min="0" name="tunj_kos" x-model.number="editing.tunj_kos"
                                   class="w-full h-9 px-3 rounded-xl border border-slate-300 font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Tunjangan Kehadiran</label>
                            <input type="number" step="1000" min="0" name="tunj_kehadiran" x-model.number="editing.tunj_kehadiran"
                                   class="w-full h-9 px-3 rounded-xl border border-slate-300 font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Tunjangan Lainnya</label>
                            <input type="number" step="1000" min="0" name="tunj_lain" x-model.number="editing.tunj_lain"
                                   class="w-full h-9 px-3 rounded-xl border border-slate-300 font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                        </div>

                        <template x-if="editing.jenis_pegawai === 'DOSEN'">
                            <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-3.5 pt-2 border-t border-slate-100">
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Honor Kelebihan Mengajar</label>
                                    <input type="number" step="1000" min="0" name="honor_kelebihan_mengajar" x-model.number="editing.honor_kelebihan_mengajar"
                                           class="w-full h-9 px-3 rounded-xl border border-slate-300 font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Honor Bimbingan & Penguji</label>
                                    <input type="number" step="1000" min="0" name="honor_bimbingan_penguji" x-model.number="editing.honor_bimbingan_penguji"
                                           class="w-full h-9 px-3 rounded-xl border border-slate-300 font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                                </div>
                                <div>
                                    <label class="block font-bold text-amber-800 mb-1">Tunjangan SERDOS</label>
                                    <input type="number" step="1000" min="0" name="tunjangan_serdos" x-model.number="editing.tunjangan_serdos"
                                           class="w-full h-9 px-3 rounded-xl border border-amber-300 bg-amber-50/40 font-bold text-amber-900 tabular-nums outline-none focus:border-amber-500">
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100">
                    <h4 class="text-xs font-extrabold text-rose-700 uppercase tracking-wider mb-3">Potongan Manual</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">PPh 21</label>
                            <input type="number" step="1000" min="0" name="pph21" x-model.number="editing.pph21"
                                   class="w-full h-9 px-3 rounded-xl border border-slate-300 font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Koperasi</label>
                            <input type="number" step="1000" min="0" name="koperasi" x-model.number="editing.koperasi"
                                   class="w-full h-9 px-3 rounded-xl border border-slate-300 font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Pinjaman / Kasbon</label>
                            <input type="number" step="1000" min="0" name="pinjaman_kasbon" x-model.number="editing.pinjaman_kasbon"
                                   class="w-full h-9 px-3 rounded-xl border border-slate-300 font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Potongan Absensi</label>
                            <input type="number" step="1000" min="0" name="potongan_absensi" x-model.number="editing.potongan_absensi"
                                   class="w-full h-9 px-3 rounded-xl border border-slate-300 font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Potongan Lainnya</label>
                            <input type="number" step="1000" min="0" name="potongan_lain" x-model.number="editing.potongan_lain"
                                   class="w-full h-9 px-3 rounded-xl border border-slate-300 font-semibold text-slate-800 tabular-nums outline-none focus:border-[#004B9B]">
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 bg-white font-bold text-slate-600 cursor-pointer">Batal</button>
                    <button type="submit" style="background-color: #0B2A5B; color: #FFFFFF;" class="px-5 py-2 rounded-xl font-bold cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection