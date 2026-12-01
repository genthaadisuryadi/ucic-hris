@extends('layouts.app')

@section('title', $pegawai->exists ? 'Edit Pegawai & Payroll' : 'Tambah Pegawai & Payroll')
@section('page_title', $pegawai->exists ? 'Edit Data Pegawai: ' . $pegawai->nama : 'Tambah Pegawai & Payroll Baru')
@section('page_subtitle', 'Kalkulator otomatis menghitung Penghasilan Internal, SERDOS, BPJS, THP, dan Biaya Yayasan secara real-time')

@section('header_actions')
    <a href="{{ route('pegawai.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700">← Kembali</a>
@endsection

@section('content')
@php
    $selectedStruktural = old('jabatan_struktural_list', array_filter(array_map('trim', explode(',', (string) $pegawai->jabatan_struktural))));
    $formSeed = [
        'jenis' => old('jenis_pegawai', $pegawai->jenis_pegawai ?: 'DOSEN'),
        'periode' => old('periode', $pegawai->periode ?: $defaultPeriode),
        'fakultas_id' => (string) old('fakultas_master_id', $pegawai->fakultas_master_id ?? ''),
        'prodi_id' => (string) old('program_studi_master_id', $pegawai->program_studi_master_id ?? ''),
        'status_kepegawaian_id' => (string) old('status_kepegawaian_master_id', $pegawai->status_kepegawaian_master_id ?? ($statusKepegawaianList->first()?->id ?? '')),
        'serdos' => old('serdos', $pegawai->serdos ?: 'Belum'),
        'tgl_nidn' => old('tgl_perolehan_nidn', $pegawai->tgl_perolehan_nidn?->format('Y-m-d') ?? ''),
        'tgl_masuk' => old('tanggal_masuk', $pegawai->tanggal_masuk?->format('Y-m-d') ?? ''),
        'gaji_pokok' => (float) old('gaji_pokok', $pegawai->gaji_pokok ?? 0),
        'tunj_fungsional' => (float) old('tunj_fungsional', $pegawai->tunj_fungsional ?? 0),
        'tunj_struktural' => (float) old('tunj_struktural', $pegawai->tunj_struktural ?? 0),
        'tunj_kos' => (float) old('tunj_kos', $pegawai->tunj_kos ?? 0),
        'tunj_kehadiran' => (float) old('tunj_kehadiran', $pegawai->tunj_kehadiran ?? 0),
        'kelebihan_mengajar_sks' => (float) old('kelebihan_mengajar_sks', $pegawai->kelebihan_mengajar_sks ?? 0),
        'honor_kelebihan_mengajar' => (float) old('honor_kelebihan_mengajar', $pegawai->honor_kelebihan_mengajar ?? 0),
        'honor_bimbingan_penguji' => (float) old('honor_bimbingan_penguji', $pegawai->honor_bimbingan_penguji ?? 0),
        'tunj_lain' => (float) old('tunj_lain', $pegawai->tunj_lain ?? 0),
        'tunjangan_serdos' => (float) old('tunjangan_serdos', $pegawai->tunjangan_serdos ?? 0),
        'pph21' => (float) old('pph21', $pegawai->pph21 ?? 0),
        'koperasi' => (float) old('koperasi', $pegawai->koperasi ?? 0),
        'pinjaman_kasbon' => (float) old('pinjaman_kasbon', $pegawai->pinjaman_kasbon ?? 0),
        'potongan_absensi' => (float) old('potongan_absensi', $pegawai->potongan_absensi ?? 0),
        'potongan_lain' => (float) old('potongan_lain', $pegawai->potongan_lain ?? 0),
        'rincian' => [
            'tunj_fungsional' => old('tunj_fungsional_rincian', $pegawai->tunj_fungsional_rincian ?? []),
            'tunj_struktural' => old('tunj_struktural_rincian', $pegawai->tunj_struktural_rincian ?? []),
            'kelebihan_mengajar' => old('kelebihan_mengajar_rincian', $pegawai->kelebihan_mengajar_rincian ?? []),
            'honor_kelebihan' => old('honor_kelebihan_rincian', $pegawai->honor_kelebihan_rincian ?? []),
            'honor_bimbingan' => old('honor_bimbingan_rincian', $pegawai->honor_bimbingan_rincian ?? []),
            'tunj_lain' => old('tunj_lain_rincian', $pegawai->tunj_lain_rincian ?? []),
        ],
        'prodiList' => $prodiList->map(fn ($p) => ['id' => (string)$p->id, 'parent_id' => (string)$p->parent_id, 'name' => $p->name])->values(),
        'bpjsMap' => $statusKepegawaianList->mapWithKeys(fn ($s) => [(string)$s->id => (bool)$s->is_bpjs_eligible]),
        'params' => $payrollParameters,
    ];
@endphp

<form method="POST" action="{{ $pegawai->exists ? route('pegawai.update', $pegawai) : route('pegawai.store') }}"
      x-data="pegawaiPayrollForm()"
      class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    @csrf
    @if($pegawai->exists) @method('PUT') @endif

    {{-- Kolom Kiri: Form Utama --}}
    <div class="lg:col-span-8 space-y-6">
        {{-- Bagian 1: Jenis Pegawai, Periode & Identitas --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                <div>
                    <h2 class="text-sm font-extrabold text-[#0B2A5B]">1. Identitas & Masa Kerja</h2>
                    <p class="text-xs text-slate-500">Pilih jenis pegawai untuk menyesuaikan atribut akademik atau unit kerja</p>
                </div>
                <div class="inline-flex p-1 rounded-xl bg-slate-100">
                    <button type="button" @click="jenis = 'DOSEN'"
                            :class="jenis === 'DOSEN' ? 'bg-[#0B2A5B] text-white shadow-xs' : 'text-slate-600'"
                            class="px-4 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer">DOSEN</button>
                    <button type="button" @click="jenis = 'TENDIK'"
                            :class="jenis === 'TENDIK' ? 'bg-[#0B2A5B] text-white shadow-xs' : 'text-slate-600'"
                            class="px-4 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer">TENDIK</button>
                </div>
                <input type="hidden" name="jenis_pegawai" :value="jenis">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Periode Penggajian (YYYY-MM) <span class="text-rose-500">*</span></label>
                    <input type="month" name="periode" x-model="periode" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-bold text-[#0B2A5B]">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Nama Lengkap & Gelar <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama" value="{{ old('nama', $pegawai->nama) }}" required placeholder="Contoh: Dr. Hendra Wijaya, M.Kom."
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">NIP / NIK Yayasan <span class="text-rose-500">*</span></label>
                    <input type="text" name="nip_nik_yayasan" value="{{ old('nip_nik_yayasan', $pegawai->nip_nik_yayasan) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono">
                </div>
                <div x-show="jenis === 'DOSEN'">
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">NIDN / NIDK / NUPTK <span class="text-rose-500">*</span></label>
                    <input type="text" name="nidn_nidk_nuptk" value="{{ old('nidn_nidk_nuptk', $pegawai->nidn_nidk_nuptk) }}" :required="jenis === 'DOSEN'"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono">
                </div>
                <div x-show="jenis === 'DOSEN'">
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Tanggal Perolehan NIDN <span class="text-rose-500">*</span></label>
                    <input type="date" name="tgl_perolehan_nidn" x-model="tglNidn" :required="jenis === 'DOSEN'"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    <p class="text-[11px] text-blue-700 mt-1">Dasar masa kerja Dosen: <strong x-text="masaKerjaPreview"></strong></p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Tanggal Masuk Kerja <span x-show="jenis === 'TENDIK'" class="text-rose-500">*</span></label>
                    <input type="date" name="tanggal_masuk" x-model="tglMasuk" :required="jenis === 'TENDIK'"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    <p x-show="jenis === 'TENDIK'" class="text-[11px] text-blue-700 mt-1">Dasar masa kerja Tendik: <strong x-text="masaKerjaPreview"></strong></p>
                </div>
            </div>
        </div>

        {{-- Bagian 2: Penempatan, Status Kepegawaian, Jabatan & SK --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs space-y-5">
            <h2 class="text-sm font-extrabold text-[#0B2A5B] pb-3 border-b border-slate-100">2. Penempatan, Status & Jabatan</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {{-- Khusus Dosen: Fakultas & Prodi Berjenjang --}}
                <div x-show="jenis === 'DOSEN'">
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Fakultas <span class="text-rose-500">*</span></label>
                    <select name="fakultas_master_id" x-model="fakultasId" @change="prodiId = ''" :required="jenis === 'DOSEN'"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        <option value="">-- Pilih Fakultas --</option>
                        @foreach($fakultasList as $f)
                            <option value="{{ $f->id }}">{{ $f->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div x-show="jenis === 'DOSEN'">
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Program Studi <span class="text-rose-500">*</span></label>
                    <select name="program_studi_master_id" x-model="prodiId" :required="jenis === 'DOSEN'"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        <option value="">-- Pilih Program Studi --</option>
                        <template x-for="p in filteredProdis" :key="p.id">
                            <option :value="p.id" x-text="p.name" :selected="p.id === prodiId"></option>
                        </template>
                    </select>
                </div>

                {{-- Unit Kerja (Wajib Tendik, Opsional Dosen) --}}
                <div :class="jenis === 'TENDIK' ? 'sm:col-span-2' : ''">
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Unit Kerja <span x-show="jenis === 'TENDIK'" class="text-rose-500">*</span></label>
                    <select name="unit_master_id" :required="jenis === 'TENDIK'" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        <option value="">-- Pilih Unit Kerja --</option>
                        @foreach($units as $u)
                            <option value="{{ $u->id }}" @selected(old('unit_master_id', $pegawai->unit_master_id) == $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Status Kepegawaian <span class="text-rose-500">*</span></label>
                    <select name="status_kepegawaian_master_id" x-model="statusKepegawaianId" required
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        @foreach($statusKepegawaianList as $s)
                            <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->is_bpjs_eligible ? 'BPJS' : 'Non-BPJS' }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Status Keaktifan <span class="text-rose-500">*</span></label>
                    <select name="status_keaktifan_master_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        @foreach($statusKeaktifanList as $s)
                            <option value="{{ $s->id }}" @selected(old('status_keaktifan_master_id', $pegawai->status_keaktifan_master_id) == $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Jenjang Pendidikan <span class="text-rose-500">*</span></label>
                    <select name="jenjang_pendidikan_master_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        @foreach($jenjangList as $j)
                            <option value="{{ $j->id }}" @selected(old('jenjang_pendidikan_master_id', $pegawai->jenjang_pendidikan_master_id) == $j->id)>{{ $j->name }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Atribut Akademik Dosen --}}
                <div x-show="jenis === 'DOSEN'">
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Jabatan Akademik Dosen (JAD)</label>
                    <select name="jabatan_fungsional" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        <option value="">-- Pilih JAD --</option>
                        @foreach($jafungList as $jf)
                            <option value="{{ $jf->name }}" @selected(old('jabatan_fungsional', $pegawai->jabatan_fungsional) === $jf->name)>{{ $jf->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div x-show="jenis === 'DOSEN'">
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Pangkat / Golongan</label>
                    <select name="pangkat_golongan" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        <option value="">-- Pilih Pangkat/Golongan --</option>
                        @foreach($pangkatList as $pg)
                            <option value="{{ $pg->name }}" @selected(old('pangkat_golongan', $pegawai->pangkat_golongan) === $pg->name)>{{ $pg->name }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- SERDOS Khusus Dosen --}}
                <div x-show="jenis === 'DOSEN'" class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-xl bg-amber-50/70 border border-amber-200">
                    <div>
                        <label class="block text-xs font-bold text-amber-900 mb-1.5">Status Sertifikasi Dosen (SERDOS)</label>
                        <select name="serdos" x-model="serdos" class="w-full px-3.5 py-2.5 rounded-xl border border-amber-300 bg-white text-sm font-semibold">
                            <option value="Belum">Belum SERDOS</option>
                            <option value="Sudah">Sudah SERDOS</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-amber-900 mb-1.5">Nominal Tunjangan SERDOS (Rp)</label>
                        <input type="number" step="1000" min="0" name="tunjangan_serdos" x-model.number="tunjanganSerdos"
                               :disabled="serdos !== 'Sudah'"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-amber-300 bg-white disabled:bg-slate-100 text-sm tabular-nums font-bold">
                    </div>
                </div>

                {{-- Rangkap Jabatan Struktural --}}
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-600 mb-2">Jabatan Struktural (Mendukung Rangkap Jabatan)</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200">
                        @foreach($strukturalList as $st)
                            <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                                <input type="checkbox" name="jabatan_struktural_list[]" value="{{ $st->name }}"
                                       @checked(in_array($st->name, $selectedStruktural, true))
                                       class="rounded border-slate-300 text-[#0B2A5B]">
                                <span>{{ $st->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Tugas Tambahan & Dokumentasi SK --}}
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Tugas Tambahan Fungsional</label>
                    <input type="text" name="tugas_tambahan_fungsional" list="tugasTambahanOptions"
                           value="{{ old('tugas_tambahan_fungsional', $pegawai->tugas_tambahan_fungsional) }}"
                           placeholder="Pilih atau ketik tugas tambahan fungsional..."
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    <datalist id="tugasTambahanOptions">
                        @foreach($tugasTambahanList as $tt)
                            <option value="{{ $tt->name }}">
                        @endforeach
                    </datalist>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Jenis SK Dokumentasi</label>
                    <select name="jenis_sk" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        <option value="">-- Pilih Jenis SK --</option>
                        @foreach($jenisSkList as $sk)
                            <option value="{{ $sk->name }}" @selected(old('jenis_sk', $pegawai->jenis_sk) === $sk->name)>{{ $sk->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Nomor SK</label>
                    <input type="text" name="nomor_sk" value="{{ old('nomor_sk', $pegawai->nomor_sk) }}" placeholder="SK/UCIC/2026/..."
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Status PTKP</label>
                    <select name="status_ptkp" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        <option value="">-- Pilih PTKP --</option>
                        @foreach(['TK/0','TK/1','TK/2','TK/3','K/0','K/1','K/2','K/3'] as $ptkp)
                            <option value="{{ $ptkp }}" @selected(old('status_ptkp', $pegawai->status_ptkp) === $ptkp)>{{ $ptkp }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">NPWP / NIK Pajak</label>
                    <input type="text" name="npwp_nik" value="{{ old('npwp_nik', $pegawai->npwp_nik) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono">
                </div>
            </div>
        </div>

        {{-- Bagian 3: Komponen Penghasilan Internal (CIC) & Rincian Dinamis --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs space-y-5">
            <h2 class="text-sm font-extrabold text-[#0B2A5B] pb-3 border-b border-slate-100">3. Komponen Penghasilan Internal (CIC)</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Gaji Pokok (Rp) <span class="text-rose-500">*</span></label>
                    <input type="number" step="1000" min="0" name="gaji_pokok" x-model.number="gajiPokok" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-base font-extrabold text-[#0B2A5B] tabular-nums">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Tunjangan Kos (Rp)</label>
                    <input type="number" step="1000" min="0" name="tunj_kos" x-model.number="tunjKos"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm tabular-nums">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Tunjangan Kehadiran (Rp)</label>
                    <input type="number" step="1000" min="0" name="tunj_kehadiran" x-model.number="tunjKehadiran"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm tabular-nums">
                </div>
            </div>

            {{-- Rincian Dinamis: Tunjangan Fungsional --}}
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex-1">
                        <label class="block text-xs font-bold text-slate-700">Tunjangan Fungsional (Rp)</label>
                        <span x-show="rincian.tunj_fungsional.length > 0" class="text-[10px] font-bold text-blue-700">Terkunci otomatis — dihitung dari total rincian di bawah</span>
                    </div>
                    <button type="button" @click="addRow('tunj_fungsional')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-[11px] font-bold text-slate-700 hover:bg-slate-100 cursor-pointer">+ Rincian</button>
                </div>
                <input type="number" step="1000" min="0" name="tunj_fungsional"
                       :value="effectiveTunjFungsional"
                       @input="if (rincian.tunj_fungsional.length === 0) tunjFungsional = Number($event.target.value || 0)"
                       :readonly="rincian.tunj_fungsional.length > 0"
                       :class="rincian.tunj_fungsional.length > 0 ? 'bg-slate-100 text-slate-600' : 'bg-white'"
                       class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm font-bold tabular-nums">
                <template x-for="(row, idx) in rincian.tunj_fungsional" :key="'tf'+idx">
                    <div class="flex gap-2 items-center">
                        <input type="text" :name="`tunj_fungsional_rincian[${idx}][keterangan]`" x-model="row.keterangan" placeholder="Keterangan" class="flex-1 px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs">
                        <input type="number" step="1000" min="0" :name="`tunj_fungsional_rincian[${idx}][nominal]`" x-model.number="row.nominal" placeholder="Nominal" class="w-36 px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs tabular-nums">
                        <button type="button" @click="removeRow('tunj_fungsional', idx)" class="px-2 py-1.5 rounded-lg bg-rose-50 text-rose-600 text-xs font-bold cursor-pointer">✕</button>
                    </div>
                </template>
            </div>

            {{-- Rincian Dinamis: Tunjangan Struktural --}}
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex-1">
                        <label class="block text-xs font-bold text-slate-700">Tunjangan Struktural / Jabatan (Rp)</label>
                        <span x-show="rincian.tunj_struktural.length > 0" class="text-[10px] font-bold text-blue-700">Terkunci otomatis — dihitung dari total rincian</span>
                    </div>
                    <button type="button" @click="addRow('tunj_struktural')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-[11px] font-bold text-slate-700 hover:bg-slate-100 cursor-pointer">+ Rincian</button>
                </div>
                <input type="number" step="1000" min="0" name="tunj_struktural"
                       :value="effectiveTunjStruktural"
                       @input="if (rincian.tunj_struktural.length === 0) tunjStruktural = Number($event.target.value || 0)"
                       :readonly="rincian.tunj_struktural.length > 0"
                       :class="rincian.tunj_struktural.length > 0 ? 'bg-slate-100 text-slate-600' : 'bg-white'"
                       class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm font-bold tabular-nums">
                <template x-for="(row, idx) in rincian.tunj_struktural" :key="'ts'+idx">
                    <div class="flex gap-2 items-center">
                        <input type="text" :name="`tunj_struktural_rincian[${idx}][keterangan]`" x-model="row.keterangan" placeholder="Contoh: Dekan / Kaprodi" class="flex-1 px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs">
                        <input type="number" step="1000" min="0" :name="`tunj_struktural_rincian[${idx}][nominal]`" x-model.number="row.nominal" placeholder="Nominal" class="w-36 px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs tabular-nums">
                        <button type="button" @click="removeRow('tunj_struktural', idx)" class="px-2 py-1.5 rounded-lg bg-rose-50 text-rose-600 text-xs font-bold cursor-pointer">✕</button>
                    </div>
                </template>
            </div>

            {{-- Khusus Dosen: Kelebihan Mengajar SKS & Honor Bimbingan --}}
            <div x-show="jenis === 'DOSEN'" class="space-y-4">
                <div class="p-4 rounded-xl bg-blue-50/50 border border-blue-200/80 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <label class="block text-xs font-bold text-[#0B2A5B]">Kelebihan Mengajar (SKS) & Honor Kelebihan</label>
                            <p class="text-[11px] text-slate-500">Tarif standar aktif: <strong x-text="window.formatRupiah(params.tarif_sks_kelebihan)"></strong> / SKS</p>
                        </div>
                        <button type="button" @click="addSksRow()" class="px-2.5 py-1 rounded-lg bg-white border border-blue-300 text-[11px] font-bold text-[#0B2A5B] hover:bg-blue-50 cursor-pointer">+ Mata Kuliah</button>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Total SKS</label>
                            <input type="number" step="0.5" min="0" name="kelebihan_mengajar_sks"
                                   :value="effectiveKelebihanSks"
                                   @input="if (rincian.kelebihan_mengajar.length === 0) kelebihanSks = Number($event.target.value || 0)"
                                   :readonly="rincian.kelebihan_mengajar.length > 0"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-sm font-bold tabular-nums">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Total Honor Kelebihan (Rp)</label>
                            <input type="number" step="1000" min="0" name="honor_kelebihan_mengajar"
                                   :value="effectiveHonorKelebihan"
                                   @input="if (rincian.kelebihan_mengajar.length === 0) honorKelebihan = Number($event.target.value || 0)"
                                   :readonly="rincian.kelebihan_mengajar.length > 0"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-sm font-bold tabular-nums">
                        </div>
                    </div>
                    <template x-for="(row, idx) in rincian.kelebihan_mengajar" :key="'sks'+idx">
                        <div class="flex flex-wrap sm:flex-nowrap gap-2 items-center">
                            <input type="text" :name="`kelebihan_mengajar_rincian[${idx}][keterangan]`" x-model="row.keterangan" placeholder="Nama Mata Kuliah" class="flex-1 px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs">
                            <input type="number" step="0.5" min="0" :name="`kelebihan_mengajar_rincian[${idx}][sks]`" x-model.number="row.sks" @input="row.nominal = Number(row.sks || 0) * Number(params.tarif_sks_kelebihan || 0)" placeholder="SKS" class="w-20 px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs tabular-nums">
                            <input type="number" step="1000" min="0" :name="`kelebihan_mengajar_rincian[${idx}][nominal]`" x-model.number="row.nominal" placeholder="Nominal Rp" class="w-36 px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs tabular-nums">
                            <button type="button" @click="removeRow('kelebihan_mengajar', idx)" class="px-2 py-1.5 rounded-lg bg-rose-50 text-rose-600 text-xs font-bold cursor-pointer">✕</button>
                        </div>
                    </template>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <label class="block text-xs font-bold text-slate-700">Honor Bimbingan & Penguji (Rp)</label>
                        <button type="button" @click="addRow('honor_bimbingan')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-[11px] font-bold text-slate-700 hover:bg-slate-100 cursor-pointer">+ Rincian</button>
                    </div>
                    <input type="number" step="1000" min="0" name="honor_bimbingan_penguji"
                           :value="effectiveHonorBimbingan"
                           @input="if (rincian.honor_bimbingan.length === 0) honorBimbingan = Number($event.target.value || 0)"
                           :readonly="rincian.honor_bimbingan.length > 0"
                           :class="rincian.honor_bimbingan.length > 0 ? 'bg-slate-100 text-slate-600' : 'bg-white'"
                           class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm font-bold tabular-nums">
                    <template x-for="(row, idx) in rincian.honor_bimbingan" :key="'hb'+idx">
                        <div class="flex gap-2 items-center">
                            <input type="text" :name="`honor_bimbingan_rincian[${idx}][keterangan]`" x-model="row.keterangan" placeholder="Contoh: Penguji Skripsi" class="flex-1 px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs">
                            <input type="number" step="1000" min="0" :name="`honor_bimbingan_rincian[${idx}][nominal]`" x-model.number="row.nominal" placeholder="Nominal" class="w-36 px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs tabular-nums">
                            <button type="button" @click="removeRow('honor_bimbingan', idx)" class="px-2 py-1.5 rounded-lg bg-rose-50 text-rose-600 text-xs font-bold cursor-pointer">✕</button>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Rincian Dinamis: Tunjangan Lain --}}
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <label class="block text-xs font-bold text-slate-700">Tunjangan Lainnya (Rp)</label>
                    <button type="button" @click="addRow('tunj_lain')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-[11px] font-bold text-slate-700 hover:bg-slate-100 cursor-pointer">+ Rincian</button>
                </div>
                <input type="number" step="1000" min="0" name="tunj_lain"
                       :value="effectiveTunjLain"
                       @input="if (rincian.tunj_lain.length === 0) tunjLain = Number($event.target.value || 0)"
                       :readonly="rincian.tunj_lain.length > 0"
                       :class="rincian.tunj_lain.length > 0 ? 'bg-slate-100 text-slate-600' : 'bg-white'"
                       class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm font-bold tabular-nums">
                <template x-for="(row, idx) in rincian.tunj_lain" :key="'tl'+idx">
                    <div class="flex gap-2 items-center">
                        <input type="text" :name="`tunj_lain_rincian[${idx}][keterangan]`" x-model="row.keterangan" placeholder="Keterangan" class="flex-1 px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs">
                        <input type="number" step="1000" min="0" :name="`tunj_lain_rincian[${idx}][nominal]`" x-model.number="row.nominal" placeholder="Nominal" class="w-36 px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs tabular-nums">
                        <button type="button" @click="removeRow('tunj_lain', idx)" class="px-2 py-1.5 rounded-lg bg-rose-50 text-rose-600 text-xs font-bold cursor-pointer">✕</button>
                    </div>
                </template>
            </div>
        </div>

        {{-- Bagian 4: Potongan Manual & Rekening --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs space-y-5">
            <h2 class="text-sm font-extrabold text-[#0B2A5B] pb-3 border-b border-slate-100">4. Potongan & Rekening Pembayaran</h2>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">PPh 21 (Rp)</label>
                    <input type="number" step="1000" min="0" name="pph21" x-model.number="pph21" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm tabular-nums">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Koperasi (Rp)</label>
                    <input type="number" step="1000" min="0" name="koperasi" x-model.number="koperasi" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm tabular-nums">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Pinjaman / Kasbon (Rp)</label>
                    <input type="number" step="1000" min="0" name="pinjaman_kasbon" x-model.number="pinjamanKasbon" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm tabular-nums">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Potongan Absensi (Rp)</label>
                    <input type="number" step="1000" min="0" name="potongan_absensi" x-model.number="potonganAbsensi" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm tabular-nums">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Potongan Lainnya (Rp)</label>
                    <input type="number" step="1000" min="0" name="potongan_lain" x-model.number="potonganLain" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm tabular-nums">
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Nama Bank</label>
                    <input type="text" name="nama_bank" value="{{ old('nama_bank', $pegawai->nama_bank) }}" placeholder="Mandiri / BCA / BNI" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Nomor Rekening</label>
                    <input type="text" name="no_rekening" value="{{ old('no_rekening', $pegawai->no_rekening) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Atas Nama Rekening</label>
                    <input type="text" name="atas_nama_rekening" value="{{ old('atas_nama_rekening', $pegawai->atas_nama_rekening) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div class="sm:col-span-3">
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Catatan / Keterangan</label>
                    <textarea name="keterangan" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">{{ old('keterangan', $pegawai->keterangan) }}</textarea>
                </div>
            </div>
        </div>
    </div>

    {{-- Kolom Kanan: Sticky Live Payroll Preview Card --}}
    <div class="lg:col-span-4 lg:sticky lg:top-24 space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-md shadow-slate-200/60 overflow-hidden">
            <div class="p-5 bg-[#0B2A5B] text-white">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-amber-300">Live Payroll Simulator</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                          :class="isBpjsEligible ? 'bg-emerald-400/20 text-emerald-200' : 'bg-white/15 text-blue-200'"
                          x-text="isBpjsEligible ? 'BPJS Otomatis Aktif' : 'Non-BPJS'"></span>
                </div>
                <div class="mt-3">
                    <div class="text-xs text-blue-200">Estimasi Take-Home Pay (THP)</div>
                    <div class="text-2xl font-extrabold tabular-nums tracking-tight mt-0.5 text-white" x-text="window.formatRupiah(takeHomePay)"></div>
                </div>
            </div>

            <div class="p-5 space-y-3 text-xs">
                <div class="flex justify-between">
                    <span class="text-slate-600">Penghasilan Internal (CIC)</span>
                    <span class="font-bold text-slate-900 tabular-nums" x-text="window.formatRupiah(totalInternal)"></span>
                </div>
                <div class="flex justify-between" x-show="jenis === 'DOSEN'">
                    <span class="text-amber-700 font-semibold">Total SERDOS</span>
                    <span class="font-bold text-amber-800 tabular-nums" x-text="window.formatRupiah(totalSerdos)"></span>
                </div>
                <div class="flex justify-between pt-2 border-t border-slate-100 font-extrabold text-slate-900">
                    <span>Total Penghasilan Bruto</span>
                    <span class="tabular-nums" x-text="window.formatRupiah(totalPenghasilan)"></span>
                </div>

                <div class="pt-3 border-t border-slate-100 space-y-1.5">
                    <div class="flex justify-between text-slate-500">
                        <span>BPJS Kes (<span x-text="params.bpjs_kes_karyawan"></span>%)</span>
                        <span class="tabular-nums" x-text="window.formatRupiah(bpjsKesKaryawan)"></span>
                    </div>
                    <div class="flex justify-between text-slate-500">
                        <span>BPJS JHT (<span x-text="params.jht_karyawan"></span>%) & JP (<span x-text="params.jp_karyawan"></span>%)</span>
                        <span class="tabular-nums" x-text="window.formatRupiah(bpjsJhtKaryawan + bpjsJpKaryawan)"></span>
                    </div>
                    <div class="flex justify-between text-slate-500">
                        <span>Potongan Manual (PPh21, Kop, dll)</span>
                        <span class="tabular-nums" x-text="window.formatRupiah(totalPotonganManual)"></span>
                    </div>
                    <div class="flex justify-between font-bold text-rose-600 pt-1">
                        <span>Total Potongan</span>
                        <span class="tabular-nums" x-text="'- ' + window.formatRupiah(totalPotongan)"></span>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 space-y-1.5 bg-slate-50 -mx-5 px-5 py-3">
                    <div class="flex justify-between text-slate-600">
                        <span>Total Iuran Yayasan (BPJS)</span>
                        <span class="font-bold tabular-nums" x-text="window.formatRupiah(totalIuranYayasan)"></span>
                    </div>
                    <div class="flex justify-between font-extrabold text-[#0B2A5B] text-sm">
                        <span>Total Biaya Pegawai</span>
                        <span class="tabular-nums" x-text="window.formatRupiah(totalBiayaPegawai)"></span>
                    </div>
                </div>

                <button type="submit"
                        class="w-full py-3 px-4 rounded-xl bg-[#0B2A5B] hover:bg-blue-900 text-white font-bold text-sm shadow-sm transition cursor-pointer">
                    {{ $pegawai->exists ? 'Simpan Perubahan Payroll' : 'Simpan Data Pegawai & Payroll' }}
                </button>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
window.__pegawaiFormSeed = @json($formSeed);
document.addEventListener('alpine:init', () => {
    Alpine.data('pegawaiPayrollForm', () => ({
        jenis: window.__pegawaiFormSeed.jenis,
        periode: window.__pegawaiFormSeed.periode,
        fakultasId: window.__pegawaiFormSeed.fakultas_id,
        prodiId: window.__pegawaiFormSeed.prodi_id,
        statusKepegawaianId: window.__pegawaiFormSeed.status_kepegawaian_id,
        serdos: window.__pegawaiFormSeed.serdos,
        tglNidn: window.__pegawaiFormSeed.tgl_nidn,
        tglMasuk: window.__pegawaiFormSeed.tgl_masuk,
        gajiPokok: window.__pegawaiFormSeed.gaji_pokok,
        tunjFungsional: window.__pegawaiFormSeed.tunj_fungsional,
        tunjStruktural: window.__pegawaiFormSeed.tunj_struktural,
        tunjKos: window.__pegawaiFormSeed.tunj_kos,
        tunjKehadiran: window.__pegawaiFormSeed.tunj_kehadiran,
        kelebihanSks: window.__pegawaiFormSeed.kelebihan_mengajar_sks,
        honorKelebihan: window.__pegawaiFormSeed.honor_kelebihan_mengajar,
        honorBimbingan: window.__pegawaiFormSeed.honor_bimbingan_penguji,
        tunjLain: window.__pegawaiFormSeed.tunj_lain,
        tunjanganSerdos: window.__pegawaiFormSeed.tunjangan_serdos,
        pph21: window.__pegawaiFormSeed.pph21,
        koperasi: window.__pegawaiFormSeed.koperasi,
        pinjamanKasbon: window.__pegawaiFormSeed.pinjaman_kasbon,
        potonganAbsensi: window.__pegawaiFormSeed.potongan_absensi,
        potonganLain: window.__pegawaiFormSeed.potongan_lain,
        rincian: window.__pegawaiFormSeed.rincian,
        prodiList: window.__pegawaiFormSeed.prodiList,
        bpjsMap: window.__pegawaiFormSeed.bpjsMap,
        params: window.__pegawaiFormSeed.params,

        get filteredProdis() {
            return this.prodiList.filter(p => p.parent_id === String(this.fakultasId));
        },
        get isBpjsEligible() {
            return Boolean(this.bpjsMap[String(this.statusKepegawaianId)]);
        },
        get masaKerjaPreview() {
            const refDate = this.jenis === 'DOSEN' ? this.tglNidn : this.tglMasuk;
            if (!refDate || !this.periode) return 'Isi tanggal & periode';
            const [y, m] = this.periode.split('-').map(Number);
            const endMonth = new Date(y, m, 0);
            const start = new Date(refDate);
            if (start > endMonth) return 'Belum mulai';
            let years = endMonth.getFullYear() - start.getFullYear();
            let months = endMonth.getMonth() - start.getMonth();
            if (endMonth.getDate() < start.getDate()) months--;
            if (months < 0) { years--; months += 12; }
            return `${Math.max(0, years)} thn ${Math.max(0, months)} bln`;
        },
        sumNominal(list) {
            return (list || []).reduce((acc, r) => acc + (Number(r.nominal) || 0), 0);
        },
        get effectiveTunjFungsional() {
            return this.rincian.tunj_fungsional.length ? this.sumNominal(this.rincian.tunj_fungsional) : (Number(this.tunjFungsional) || 0);
        },
        get effectiveTunjStruktural() {
            return this.rincian.tunj_struktural.length ? this.sumNominal(this.rincian.tunj_struktural) : (Number(this.tunjStruktural) || 0);
        },
        get effectiveKelebihanSks() {
            if (this.jenis !== 'DOSEN') return 0;
            return this.rincian.kelebihan_mengajar.length
                ? this.rincian.kelebihan_mengajar.reduce((a, r) => a + (Number(r.sks) || 0), 0)
                : (Number(this.kelebihanSks) || 0);
        },
        get effectiveHonorKelebihan() {
            if (this.jenis !== 'DOSEN') return 0;
            return this.rincian.kelebihan_mengajar.length ? this.sumNominal(this.rincian.kelebihan_mengajar) : (Number(this.honorKelebihan) || 0);
        },
        get effectiveHonorBimbingan() {
            if (this.jenis !== 'DOSEN') return 0;
            return this.rincian.honor_bimbingan.length ? this.sumNominal(this.rincian.honor_bimbingan) : (Number(this.honorBimbingan) || 0);
        },
        get effectiveTunjLain() {
            return this.rincian.tunj_lain.length ? this.sumNominal(this.rincian.tunj_lain) : (Number(this.tunjLain) || 0);
        },
        get totalInternal() {
            return (Number(this.gajiPokok) || 0)
                + this.effectiveTunjFungsional
                + this.effectiveTunjStruktural
                + (Number(this.tunjKos) || 0)
                + (Number(this.tunjKehadiran) || 0)
                + this.effectiveHonorKelebihan
                + this.effectiveHonorBimbingan
                + this.effectiveTunjLain;
        },
        get totalSerdos() {
            return (this.jenis === 'DOSEN' && this.serdos === 'Sudah') ? (Number(this.tunjanganSerdos) || 0) : 0;
        },
        get totalPenghasilan() { return this.totalInternal + this.totalSerdos; },
        get bpjsKesKaryawan() { return this.isBpjsEligible ? Math.round((Number(this.gajiPokok) || 0) * (Number(this.params.bpjs_kes_karyawan) / 100)) : 0; },
        get bpjsJhtKaryawan() { return this.isBpjsEligible ? Math.round((Number(this.gajiPokok) || 0) * (Number(this.params.jht_karyawan) / 100)) : 0; },
        get bpjsJpKaryawan() { return this.isBpjsEligible ? Math.round((Number(this.gajiPokok) || 0) * (Number(this.params.jp_karyawan) / 100)) : 0; },
        get totalPotonganManual() {
            return (Number(this.pph21) || 0) + (Number(this.koperasi) || 0) + (Number(this.pinjamanKasbon) || 0)
                + (Number(this.potonganAbsensi) || 0) + (Number(this.potonganLain) || 0);
        },
        get totalPotongan() { return this.bpjsKesKaryawan + this.bpjsJhtKaryawan + this.bpjsJpKaryawan + this.totalPotonganManual; },
        get takeHomePay() { return this.totalPenghasilan - this.totalPotongan; },
        get totalIuranYayasan() {
            if (!this.isBpjsEligible) return 0;
            const gp = Number(this.gajiPokok) || 0;
            const pct = Number(this.params.bpjs_kes_yayasan) + Number(this.params.jht_yayasan)
                + Number(this.params.jp_yayasan) + Number(this.params.jkk_yayasan) + Number(this.params.jkm_yayasan);
            return Math.round(gp * (pct / 100));
        },
        get totalBiayaPegawai() { return this.totalPenghasilan + this.totalIuranYayasan; },
        addRow(key) { this.rincian[key].push({ keterangan: '', nominal: 0 }); },
        addSksRow() { this.rincian.kelebihan_mengajar.push({ keterangan: '', sks: 0, nominal: 0 }); },
        removeRow(key, idx) { this.rincian[key].splice(idx, 1); },
    }));
});
</script>
@endpush