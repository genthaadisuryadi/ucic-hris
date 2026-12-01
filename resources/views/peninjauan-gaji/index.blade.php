@extends('layouts.app')

@section('title', 'Rencana Peninjauan Gaji')
@section('page_title', 'Rencana Peninjauan Gaji')
@section('page_subtitle', 'Kelola usulan penyesuaian gaji pokok & tunjangan dengan alur persetujuan DRAFT → DIAJUKAN → DISETUJUI → DITERAPKAN')

@section('header_actions')
    <button type="button" @click="$dispatch('open-new-review-modal')"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#0B2A5B] hover:bg-blue-900 text-white text-xs font-bold shadow-xs cursor-pointer">
        <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
        <span>Buat Usulan Peninjauan</span>
    </button>
@endsection

@section('content')
@php
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $statusBadges = [
        'DRAFT' => 'bg-slate-100 text-slate-700',
        'DIAJUKAN' => 'bg-amber-100 text-amber-800',
        'DISETUJUI' => 'bg-blue-100 text-blue-800',
        'DITOLAK' => 'bg-rose-100 text-rose-700',
        'DITERAPKAN' => 'bg-emerald-100 text-emerald-700',
    ];
@endphp

<div x-data="salaryReviewPage()" @open-new-review-modal.window="modalOpen = true" class="space-y-5">
    {{-- Status Pipeline Cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        @foreach(['' => 'Semua', 'DRAFT' => 'Draft', 'DIAJUKAN' => 'Diajukan', 'DISETUJUI' => 'Disetujui', 'DITOLAK' => 'Ditolak', 'DITERAPKAN' => 'Diterapkan'] as $st => $label)
            @php $countVal = $st === '' ? $counts['ALL'] : ($counts[$st] ?? 0); $isActive = $statusFilter === $st; @endphp
            <a href="{{ route('peninjauan-gaji.index', array_filter(['status' => $st, 'jenis_pegawai' => $jenisFilter, 'search' => $search])) }}"
               class="p-4 rounded-2xl border transition {{ $isActive ? 'bg-[#0B2A5B] text-white border-[#0B2A5B] shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:border-blue-300' }}">
                <div class="text-2xl font-extrabold tabular-nums">{{ $countVal }}</div>
                <div class="text-xs font-bold mt-0.5 {{ $isActive ? 'text-amber-300' : 'text-slate-500' }}">{{ $label }}</div>
            </a>
        @endforeach
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('peninjauan-gaji.index') }}" class="bg-white rounded-2xl border border-slate-200/90 p-4 flex flex-wrap items-center gap-3">
        <input type="hidden" name="status" value="{{ $statusFilter }}">
        <select name="jenis_pegawai" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold">
            <option value="">Semua Jenis Pegawai</option>
            <option value="DOSEN" @selected($jenisFilter === 'DOSEN')>Dosen</option>
            <option value="TENDIK" @selected($jenisFilter === 'TENDIK')>Tendik</option>
        </select>
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau NIP..." class="flex-1 min-w-[200px] px-3.5 py-2 rounded-xl border border-slate-200 text-xs">
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold cursor-pointer">Filter</button>
    </form>

    {{-- Daftar Rencana Peninjauan --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase font-bold">
                    <tr>
                        <th class="px-5 py-3.5 text-left">Pegawai</th>
                        <th class="px-4 py-3.5 text-left">Status & Berlaku</th>
                        <th class="px-4 py-3.5 text-right">Total Saat Ini</th>
                        <th class="px-4 py-3.5 text-right">Total Usulan</th>
                        <th class="px-4 py-3.5 text-right">Perubahan</th>
                        <th class="px-4 py-3.5 text-left">Alasan</th>
                        <th class="px-5 py-3.5 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($reviews as $p)
                        @php $rev = $p->rencana_peninjauan_gaji; $st = $rev['status'] ?? 'DRAFT'; @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('pegawai.show', $p) }}" class="font-bold text-slate-900 hover:text-blue-700">{{ $p->nama }}</a>
                                <div class="text-[11px] text-slate-500">{{ $p->jenis_pegawai }} · Periode {{ $p->periode }} · {{ $p->nip_nik_yayasan }}</div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold {{ $statusBadges[$st] ?? 'bg-slate-100' }}">{{ $st }}</span>
                                <div class="text-[11px] text-slate-500 mt-1">Berlaku: <strong>{{ $rev['tanggal_berlaku'] ?? '-' }}</strong></div>
                            </td>
                            <td class="px-4 py-3.5 text-right tabular-nums text-slate-600">{{ $rp($rev['total_penghasilan_saat_ini'] ?? 0) }}</td>
                            <td class="px-4 py-3.5 text-right tabular-nums font-extrabold text-[#0B2A5B]">{{ $rp($rev['total_penghasilan_usulan'] ?? 0) }}</td>
                            <td class="px-4 py-3.5 text-right tabular-nums font-bold text-emerald-700">
                                +{{ $rp($rev['selisih_penghasilan'] ?? 0) }}
                                <div class="text-[10px]">({{ $rev['persentase_perubahan'] ?? 0 }}%)</div>
                            </td>
                            <td class="px-4 py-3.5 text-slate-600 max-w-xs">{{ $rev['alasan_peninjauan'] ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                                @if($st === 'DRAFT')
                                    <form action="{{ route('peninjauan-gaji.submit', $p) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white font-bold cursor-pointer">Ajukan</button>
                                    </form>
                                @elseif($st === 'DIAJUKAN')
                                    <form action="{{ route('peninjauan-gaji.approve', $p) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white font-bold cursor-pointer">Setujui</button>
                                    </form>
                                @elseif($st === 'DISETUJUI')
                                    <form action="{{ route('peninjauan-gaji.apply', $p) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Terapkan perubahan gaji {{ addslashes($p->nama) }} untuk berlaku {{ $rev['tanggal_berlaku'] ?? '' }}?')">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">Terapkan</button>
                                    </form>
                                @endif
                                <a href="{{ route('pegawai.show', $p) }}" class="inline-flex px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-12 text-center text-slate-400">Belum ada rencana peninjauan gaji pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Buat Rencana Peninjauan Baru --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="modalOpen = false" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs"></div>
        <div class="relative z-10 w-full max-w-2xl bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden max-h-[90vh] flex flex-col">
            <div class="p-5 bg-[#0B2A5B] text-white flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-extrabold">Buat Usulan Peninjauan Gaji (DRAFT)</h3>
                    <p class="text-[11px] text-blue-200">Simulasi otomatis perbandingan penghasilan aktif vs usulan</p>
                </div>
                <button @click="modalOpen = false" class="text-blue-200 hover:text-white">✕</button>
            </div>

            <form :action="'/peninjauan-gaji/' + selectedId" method="POST" class="p-5 overflow-y-auto space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-600 mb-1.5">Pilih Pegawai & Periode Acuan <span class="text-rose-500">*</span></label>
                    <select x-model="selectedId" @change="loadPegawai()" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold">
                        <option value="">-- Pilih Pegawai --</option>
                        <template x-for="opt in options" :key="opt.id">
                            <option :value="opt.id" x-text="`${opt.nama} (${opt.jenis_pegawai} · ${opt.periode})`"></option>
                        </template>
                    </select>
                </div>

                <div x-show="selectedObj" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Gaji Pokok Usulan</label>
                        <input type="number" step="1000" min="0" name="gaji_pokok_usulan" x-model.number="form.gaji_pokok" required class="w-full px-3 py-2 rounded-xl border border-slate-300 tabular-nums font-bold">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Tunj. Jabatan / Struktural Usulan</label>
                        <input type="number" step="1000" min="0" name="tunjangan_jabatan_usulan" x-model.number="form.tunj_jabatan" class="w-full px-3 py-2 rounded-xl border border-slate-300 tabular-nums">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Tunj. Fungsional Usulan</label>
                        <input type="number" step="1000" min="0" name="tunjangan_fungsional_usulan" x-model.number="form.tunj_fungsional" class="w-full px-3 py-2 rounded-xl border border-slate-300 tabular-nums">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Tunj. Lainnya Usulan</label>
                        <input type="number" step="1000" min="0" name="tunjangan_lainnya_usulan" x-model.number="form.tunj_lain" class="w-full px-3 py-2 rounded-xl border border-slate-300 tabular-nums">
                    </div>
                    <div x-show="selectedObj?.jenis_pegawai === 'DOSEN'">
                        <label class="block font-bold text-amber-800 mb-1">Tunj. SERDOS Usulan</label>
                        <input type="number" step="1000" min="0" name="tunjangan_serdos_usulan" x-model.number="form.tunj_serdos" class="w-full px-3 py-2 rounded-xl border border-amber-300 tabular-nums">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Tanggal Mulai Berlaku <span class="text-rose-500">*</span></label>
                        <input type="date" name="tanggal_berlaku" value="{{ now()->addMonth()->startOfMonth()->format('Y-m-d') }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-600 mb-1">Alasan Peninjauan <span class="text-rose-500">*</span></label>
                        <input type="text" name="alasan_peninjauan" required placeholder="Contoh: Penyesuaian tahunan / Kenaikan JAD" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-600 mb-1">Catatan</label>
                        <input type="text" name="catatan" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                    </div>
                    <input type="hidden" name="tunjangan_kos_usulan" :value="form.tunj_kos">
                    <input type="hidden" name="tunjangan_kehadiran_usulan" :value="form.tunj_kehadiran">
                </div>

                <div x-show="selectedObj" class="p-4 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-between">
                    <div>
                        <div class="text-slate-600">Saat Ini: <strong class="tabular-nums" x-text="window.formatRupiah(currentTotal)"></strong></div>
                        <div class="text-[#0B2A5B] font-extrabold text-sm">Usulan: <span class="tabular-nums" x-text="window.formatRupiah(proposedTotal)"></span></div>
                    </div>
                    <div class="text-right">
                        <div class="text-xs font-bold text-emerald-700 tabular-nums" x-text="(delta >= 0 ? '+' : '') + window.formatRupiah(delta)"></div>
                        <div class="text-[11px] font-bold text-emerald-600" x-text="deltaPct + '%'"></div>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 font-bold text-slate-600">Batal</button>
                    <button type="submit" :disabled="!selectedId" class="px-4 py-2 rounded-xl bg-[#0B2A5B] disabled:opacity-40 text-white font-bold cursor-pointer">Simpan DRAFT</button>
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
        get currentTotal() { return Number(this.selectedObj?.total_penghasilan || 0); },
        get proposedTotal() {
            return (Number(this.form.gaji_pokok)||0) + (Number(this.form.tunj_jabatan)||0) + (Number(this.form.tunj_fungsional)||0)
                + (Number(this.form.tunj_kos)||0) + (Number(this.form.tunj_kehadiran)||0)
                + (this.selectedObj?.jenis_pegawai === 'DOSEN' ? (Number(this.form.tunj_serdos)||0) : 0)
                + (Number(this.form.tunj_lain)||0);
        },
        get delta() { return this.proposedTotal - this.currentTotal; },
        get deltaPct() { return this.currentTotal > 0 ? ((this.delta / this.currentTotal) * 100).toFixed(2) : '0.00'; }
    }));
});
</script>
@endpush