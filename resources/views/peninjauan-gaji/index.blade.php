@extends('layouts.app')

@section('title', 'Rencana Peninjauan Gaji')
@section('page_title', 'Rencana Peninjauan Gaji')
@section('page_subtitle', 'Kelola usulan penyesuaian gaji pokok & tunjangan dengan alur persetujuan DRAFT → DIAJUKAN → DISETUJUI → DITERAPKAN')

@section('header_actions')
    <button type="button" @click="$dispatch('open-new-review-modal')"
            style="background-color: #004B9B; color: #FFFFFF;"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold shadow-xs hover:opacity-95 transition cursor-pointer">
        <span>+ Buat Usulan Peninjauan</span>
    </button>
@endsection

@section('content')
@php
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $statusBadges = [
        'DRAFT' => 'bg-slate-100 border-slate-200 text-slate-700',
        'DIAJUKAN' => 'bg-amber-50 border-amber-200 text-amber-800',
        'DISETUJUI' => 'bg-blue-50 border-blue-200 text-blue-700',
        'DITOLAK' => 'bg-rose-50 border-rose-200 text-rose-700',
        'DITERAPKAN' => 'bg-emerald-50 border-emerald-200 text-emerald-700',
    ];
@endphp

<div x-data="salaryReviewPage()" @open-new-review-modal.window="modalOpen = true" class="space-y-5">
    {{-- Status Pipeline Cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        @foreach(['' => 'Semua', 'DRAFT' => 'Draft', 'DIAJUKAN' => 'Diajukan', 'DISETUJUI' => 'Disetujui', 'DITOLAK' => 'Ditolak', 'DITERAPKAN' => 'Diterapkan'] as $st => $label)
            @php $countVal = $st === '' ? $counts['ALL'] : ($counts[$st] ?? 0); $isActive = $statusFilter === $st; @endphp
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

    {{-- Daftar Rencana Peninjauan --}}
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
                        <th class="px-4 py-3 text-left">Alasan</th>
                        <th class="px-5 py-3 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($reviews as $p)
                        @php
                            $rev = $p->rencana_peninjauan_gaji;
                            $st = $rev['status'] ?? 'DRAFT';
                            $selisih = (float) ($rev['selisih_penghasilan'] ?? 0);
                            $persen = (float) ($rev['persentase_perubahan'] ?? 0);
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('pegawai.show', $p) }}" class="font-bold text-slate-900 hover:text-[#004B9B]">{{ $p->nama }}</a>
                                <div class="text-[11px] text-slate-400 mt-0.5">{{ $p->jenis_pegawai }} · Periode {{ $p->periode }} · {{ $p->nip_nik_yayasan }}</div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full border text-[10px] font-bold {{ $statusBadges[$st] ?? 'bg-slate-100 border-slate-200 text-slate-700' }}">{{ $st }}</span>
                                <div class="text-[11px] text-slate-500 mt-1">Berlaku: <strong>{{ $rev['tanggal_berlaku'] ?? '-' }}</strong></div>
                            </td>
                            <td class="px-4 py-3.5 text-right tabular-nums text-slate-600">{{ $rp($rev['total_penghasilan_saat_ini'] ?? 0) }}</td>
                            <td class="px-4 py-3.5 text-right tabular-nums font-extrabold text-[#0B2A5B]">{{ $rp($rev['total_penghasilan_usulan'] ?? 0) }}</td>
                            <td class="px-4 py-3.5 text-right tabular-nums font-bold {{ $selisih > 0 ? 'text-emerald-700' : ($selisih < 0 ? 'text-rose-600' : 'text-slate-500') }}">
                                {{ $selisih > 0 ? '+' : '' }}{{ $rp($selisih) }}
                                <div class="text-[10px]">({{ $persen > 0 ? '+' : '' }}{{ $persen }}%)</div>
                            </td>
                            <td class="px-4 py-3.5 text-slate-600 max-w-xs">{{ $rev['alasan_peninjauan'] ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if($st === 'DRAFT')
                                        <form action="{{ route('peninjauan-gaji.submit', $p) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" style="background-color: #D97706; color: #FFFFFF;" class="px-2.5 py-1.5 rounded-lg font-bold cursor-pointer">Ajukan</button>
                                        </form>
                                    @elseif($st === 'DIAJUKAN')
                                        <form action="{{ route('peninjauan-gaji.approve', $p) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" style="background-color: #004B9B; color: #FFFFFF;" class="px-2.5 py-1.5 rounded-lg font-bold cursor-pointer">Setujui</button>
                                        </form>
                                    @elseif($st === 'DISETUJUI')
                                        <form action="{{ route('peninjauan-gaji.apply', $p) }}" method="POST" class="inline"
                                              onsubmit="return confirm('Terapkan perubahan gaji {{ addslashes($p->nama) }} untuk berlaku {{ $rev['tanggal_berlaku'] ?? '' }}?')">
                                            @csrf
                                            <button type="submit" style="background-color: #059669; color: #FFFFFF;" class="px-2.5 py-1.5 rounded-lg font-bold cursor-pointer">Terapkan</button>
                                        </form>
                                    @endif

                                    <a href="{{ route('pegawai.show', $p) }}" class="inline-flex px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:border-[#004B9B] hover:text-[#004B9B] text-slate-700 font-semibold">Detail</a>

                                    @if($st !== 'DITERAPKAN')
                                        <form action="{{ route('peninjauan-gaji.destroy', $p) }}" method="POST" class="inline"
                                              onsubmit="return confirm('Hapus rencana peninjauan gaji untuk {{ addslashes($p->nama) }}? Data pegawai tetap aman dan tidak ikut terhapus.')">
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
                        <tr><td colspan="7" class="px-5 py-12 text-center text-slate-400">Belum ada rencana peninjauan gaji pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Buat Usulan Peninjauan Gaji --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="modalOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
        <div class="relative z-10 w-full max-w-2xl bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden max-h-[92vh] flex flex-col">
            <div style="background-color: #0B2A5B;" class="px-6 py-4 text-white flex items-center justify-between shrink-0">
                <div>
                    <h3 class="text-sm font-extrabold">Buat Usulan Peninjauan Gaji (DRAFT)</h3>
                    <p class="text-[11px] text-blue-200 mt-0.5">Nilai usulan tersimpan terpisah dan tidak mengubah gaji aktif sebelum disetujui & diterapkan</p>
                </div>
                <button type="button" @click="modalOpen = false" class="p-1 rounded-lg text-blue-200 hover:bg-white/10 hover:text-white cursor-pointer">✕</button>
            </div>

            <form :action="'/peninjauan-gaji/' + selectedId" method="POST" class="p-6 overflow-y-auto space-y-5 text-xs">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-start">
                    <div class="sm:col-span-8">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Pegawai & Periode Acuan <span class="text-rose-500">*</span></label>
                        <select x-model="selectedId" @change="loadPegawai()" required
                                class="w-full h-10 px-3.5 rounded-xl border border-slate-300 bg-white text-xs sm:text-sm font-semibold text-slate-800 focus:border-[#004B9B] focus:ring-2 focus:ring-blue-500/15 outline-none">
                            <option value="">-- Pilih Pegawai --</option>
                            <template x-for="opt in options" :key="opt.id">
                                <option :value="opt.id" x-text="`${opt.nama} (${opt.jenis_pegawai} · ${opt.periode})`"></option>
                            </template>
                        </select>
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
                    </div>
                </div>

                <div x-show="selectedObj" x-cloak class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Alasan Peninjauan <span class="text-rose-500">*</span></label>
                        <input type="text" name="alasan_peninjauan" required placeholder="Contoh: Penyesuaian gaji tahunan / Kenaikan JAD"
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
                        Simpan DRAFT
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.__reviewPegawaiOptions = @json($pegawaiOptions);
document.addEventListener('alpine:init', () => {
    Alpine.data('salaryReviewPage', () => ({
        modalOpen: false,
        options: window.__reviewPegawaiOptions,
        selectedId: '',
        selectedObj: null,
        form: { gaji_pokok: 0, tunj_jabatan: 0, tunj_fungsional: 0, tunj_kos: 0, tunj_kehadiran: 0, tunj_serdos: 0, tunj_lain: 0 },
        loadPegawai() {
            this.selectedObj = this.options.find(o => String(o.id) === String(this.selectedId)) || null;
            if (this.selectedObj) {
                this.form = {
                    gaji_pokok: Number(this.selectedObj.gaji_pokok || 0),
                    tunj_jabatan: Number(this.selectedObj.tunj_struktural || 0),
                    tunj_fungsional: Number(this.selectedObj.tunj_fungsional || 0),
                    tunj_kos: Number(this.selectedObj.tunj_kos || 0),
                    tunj_kehadiran: Number(this.selectedObj.tunj_kehadiran || 0),
                    tunj_serdos: Number(this.selectedObj.tunjangan_serdos || 0),
                    tunj_lain: Number(this.selectedObj.tunj_lain || 0),
                };
            }
        },
        get honorTetap() {
            if (!this.selectedObj || this.selectedObj.jenis_pegawai !== 'DOSEN') return 0;
            return Number(this.selectedObj.honor_kelebihan_mengajar || 0) + Number(this.selectedObj.honor_bimbingan_penguji || 0);
        },
        get currentTotal() {
            return Number(this.selectedObj?.total_penghasilan || 0);
        },
        get proposedTotal() {
            return (Number(this.form.gaji_pokok) || 0)
                + (Number(this.form.tunj_jabatan) || 0)
                + (Number(this.form.tunj_fungsional) || 0)
                + (Number(this.form.tunj_kos) || 0)
                + (Number(this.form.tunj_kehadiran) || 0)
                + (this.selectedObj?.jenis_pegawai === 'DOSEN' ? (Number(this.form.tunj_serdos) || 0) : 0)
                + (Number(this.form.tunj_lain) || 0)
                + this.honorTetap;
        },
        get delta() { return this.proposedTotal - this.currentTotal; },
        get deltaPct() { return this.currentTotal > 0 ? ((this.delta / this.currentTotal) * 100).toFixed(2) : '0.00'; }
    }));
});
</script>
@endpush