@extends('layouts.app')

@section('title', $pegawai->exists ? 'Edit Pegawai & Payroll' : 'Tambah Pegawai & Payroll')
@section('page_title', $pegawai->exists ? 'Edit Data Pegawai: ' . $pegawai->nama : 'Tambah Pegawai & Payroll Baru')
@section('page_subtitle', 'Kalkulator otomatis menghitung Payroll Reguler (Akhir Bulan), Payroll Tambahan (Tgl 5), SERDOS, Masa JAD, BPJS, Kontrak Kerja, dan SK per Jabatan')

@section('header_actions')
    <a href="{{ route('pegawai.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700">← Kembali</a>
@endsection

@section('content')
@php
    $existingSkByJabatan = collect($pegawai->exists ? $pegawai->active_sk_list : [])
        ->values()
        ->map(function ($entry, $idx) use ($pegawai) {
            $entry['existing_file_url'] = ! empty($entry['sk_file_path'])
                ? route('pegawai.sk-file', ['pegawai' => $pegawai->id, 'index' => $idx])
                : '';
            return $entry;
        })
        ->keyBy('jabatan');

    $originalStruktural = $pegawai->exists
        ? ($existingSkByJabatan->keys()->values()->all() ?: array_values(array_filter(array_map('trim', explode(',', (string) $pegawai->jabatan_struktural)))))
        : [];

    $oldSkItems = old('sk_struktural_items');
    $selectedStruktural = array_values(old(
        'jabatan_struktural_list',
        is_array($oldSkItems) ? array_column($oldSkItems, 'jabatan') : $originalStruktural
    ));

    if (is_array($oldSkItems)) {
        $initialSkItems = collect($oldSkItems)->map(function ($row) use ($existingSkByJabatan) {
            $jab = trim((string) ($row['jabatan'] ?? ''));
            $ex = $existingSkByJabatan->get($jab);

            return [
                'jabatan' => $jab,
                'jenis_sk' => $row['jenis_sk'] ?? ($ex['jenis_sk'] ?? 'SK Jabatan Struktural'),
                'nomor_sk' => $row['nomor_sk'] ?? '',
                'sk_mulai_tanggal' => $row['sk_mulai_tanggal'] ?? '',
                'sk_selesai_tanggal' => $row['sk_selesai_tanggal'] ?? '',
                'has_existing_file' => ! empty($ex['sk_file_path']),
                'existing_file_name' => $ex['sk_file_name'] ?? '',
                'existing_file_url' => $ex['existing_file_url'] ?? '',
            ];
        })->values()->all();
    } else {
        $initialSkItems = $existingSkByJabatan->values()->map(fn ($ex) => [
            'jabatan' => $ex['jabatan'] ?? '',
            'jenis_sk' => $ex['jenis_sk'] ?? 'SK Jabatan Struktural',
            'nomor_sk' => $ex['nomor_sk'] ?? '',
            'sk_mulai_tanggal' => $ex['sk_mulai_tanggal'] ?? '',
            'sk_selesai_tanggal' => $ex['sk_selesai_tanggal'] ?? '',
            'has_existing_file' => ! empty($ex['sk_file_path']),
            'existing_file_name' => $ex['sk_file_name'] ?? '',
            'existing_file_url' => $ex['existing_file_url'] ?? '',
        ])->all();
    }

    $nextLevelMap = \App\Services\DashboardAnalyticsService::JAD_NEXT_LEVEL;
    $jadMetaList = $jafungList->map(fn ($jf) => [
        'name' => $jf->name,
        'code' => $jf->code,
        'durasi_bulan' => $jf->durasi_bulan ? (int) $jf->durasi_bulan : null,
        'peringatan_hari' => $jf->peringatan_hari ? (int) $jf->peringatan_hari : 30,
        'description' => $jf->description,
        'next_level' => $nextLevelMap[$jf->name] ?? null,
    ])->values();

    $permanentCodes = ['TETAP', 'DT_FULL', 'DT FULL', 'KARYAWAN TETAP', 'DOSEN TETAP'];
    $permanentMap = $statusKepegawaianList->mapWithKeys(function ($s) use ($permanentCodes) {
        $key = strtoupper(trim((string) ($s->code ?: $s->name)));
        return [(string) $s->id => in_array($key, $permanentCodes, true)];
    });

    $initialSchedule = \App\Services\PayrollCalculator::normalizeSchedule(
        old('payroll_component_schedule', $pegawai->payroll_component_schedule)
    );

    $formSeed = [
        'isEdit' => $pegawai->exists,
        'jenis' => old('jenis_pegawai', $pegawai->jenis_pegawai ?: 'DOSEN'),
        'periode' => old('periode', $pegawai->periode ?: $defaultPeriode),
        'fakultas_id' => (string) old('fakultas_master_id', $pegawai->fakultas_master_id ?? ''),
        'prodi_id' => (string) old('program_studi_master_id', $pegawai->program_studi_master_id ?? ''),
        'status_kepegawaian_id' => (string) old('status_kepegawaian_master_id', $pegawai->status_kepegawaian_master_id ?? ($statusKepegawaianList->first()?->id ?? '')),
        'serdos' => old('serdos', $pegawai->serdos ?: 'Belum'),
        'tgl_nidn' => old('tgl_perolehan_nidn', $pegawai->tgl_perolehan_nidn?->format('Y-m-d') ?? ''),
        'tgl_masuk' => old('tanggal_masuk', $pegawai->tanggal_masuk?->format('Y-m-d') ?? ''),
        'jad' => old('jabatan_fungsional', $pegawai->jabatan_fungsional ?? ''),
        'tgl_masuk_jad' => old('tgl_masuk_jad', $pegawai->tgl_masuk_jad?->format('Y-m-d') ?? ''),
        'jadList' => $jadMetaList,
        'originalStruktural' => $originalStruktural,
        'selectedStruktural' => $selectedStruktural,
        'initialSkItems' => $initialSkItems,
        'schedule' => $initialSchedule,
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
        'permanentMap' => $permanentMap,
        'params' => $payrollParameters,
    ];
@endphp

<form method="POST"
      action="{{ $pegawai->exists ? route('pegawai.update', $pegawai) : route('pegawai.store') }}"
      enctype="multipart/form-data"
      x-data="pegawaiPayrollForm(@js($formSeed))"
      class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    @csrf
    @if($pegawai->exists) @method('PUT') @endif

    {{-- Kolom Kiri: Form Utama --}}
    <div class="lg:col-span-8 space-y-6">
        {{-- Bagian 1: Identitas & Masa Kerja --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                <div>
                    <h2 class="text-sm font-extrabold text-[#0B2A5B]">1. Identitas & Masa Kerja</h2>
                    <p class="text-xs text-slate-500">Pilih jenis pegawai untuk menyesuaikan atribut akademik atau unit kerja</p>
                </div>
                <div class="inline-flex p-1 rounded-xl bg-slate-100">
                    <button type="button" @click="jenis = 'DOSEN'"
                            :style="jenis === 'DOSEN' ? 'background-color: #0B2A5B; color: #FFFFFF;' : ''"
                            :class="jenis === 'DOSEN' ? 'shadow-xs' : 'text-slate-600'"
                            class="px-4 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer">DOSEN</button>
                    <button type="button" @click="jenis = 'TENDIK'"
                            :style="jenis === 'TENDIK' ? 'background-color: #0B2A5B; color: #FFFFFF;' : ''"
                            :class="jenis === 'TENDIK' ? 'shadow-xs' : 'text-slate-600'"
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
                    <p class="text-[11px] text-[#004B9B] mt-1">Dasar masa kerja Dosen: <strong x-text="masaKerjaPreview"></strong></p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Tanggal Masuk Kerja <span x-show="jenis === 'TENDIK'" class="text-rose-500">*</span></label>
                    <input type="date" name="tanggal_masuk" x-model="tglMasuk" :required="jenis === 'TENDIK'"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    <p x-show="jenis === 'TENDIK'" class="text-[11px] text-[#004B9B] mt-1">Dasar masa kerja Tendik: <strong x-text="masaKerjaPreview"></strong></p>
                </div>
            </div>
        </div>

        {{-- Bagian 2: Penempatan, Kontrak Kerja, JAD, Jabatan Struktural & Upload SK per Jabatan --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 space-y-5">
            <h2 class="text-sm font-extrabold text-[#0B2A5B] pb-3 border-b border-slate-100">2. Penempatan, Kontrak Kerja, JAD & Dokumen SK Struktural</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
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

                {{-- Blok Dokumen Kontrak Kerja Pegawai --}}
                <div class="sm:col-span-2 p-4 rounded-xl bg-emerald-50/50 border border-emerald-200/80 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-xs font-extrabold text-[#0B2A5B]">Dokumen Kontrak Kerja Pegawai</h3>
                            <p class="text-[11px] text-slate-600 mt-0.5">
                                Setiap pegawai memiliki arsip kontrak kerja. Untuk status non-tetap wajib mengisi tanggal mulai & selesai kontrak.
                            </p>
                        </div>
                        <span x-show="!isNonPermanent"
                              class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">
                            Karyawan Tetap (Tanpa Batas Akhir)
                        </span>
                        <span x-show="isNonPermanent" x-cloak
                              class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-bold">
                            Non-Tetap · Wajib Isi Durasi Kontrak
                        </span>
                    </div>

                    <div x-show="isNonPermanent" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">
                                Tanggal Mulai Kerja / Kontrak <span class="text-rose-500">*</span>
                            </label>
                            <input type="date"
                                   name="kontrak_mulai_tanggal"
                                   value="{{ old('kontrak_mulai_tanggal', $pegawai->kontrak_mulai_tanggal?->format('Y-m-d')) }}"
                                   :required="isNonPermanent"
                                   :disabled="!isNonPermanent"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-emerald-300 bg-white text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">
                                Tanggal Selesai Kontrak <span class="text-rose-500">*</span>
                            </label>
                            <input type="date"
                                   name="kontrak_selesai_tanggal"
                                   value="{{ old('kontrak_selesai_tanggal', $pegawai->kontrak_selesai_tanggal?->format('Y-m-d')) }}"
                                   :required="isNonPermanent"
                                   :disabled="!isNonPermanent"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-emerald-300 bg-white text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Upload Dokumen Kontrak Kerja (PDF, JPG, PNG · maks 5 MB)
                        </label>
                        <input type="file" name="kontrak_file" accept=".pdf,.jpg,.jpeg,.png"
                               class="w-full text-xs text-slate-700 bg-white border border-emerald-300 rounded-xl p-2 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:text-emerald-800 file:font-bold file:cursor-pointer">
                        @if($pegawai->exists && $pegawai->kontrak_file_path)
                            <div class="mt-2 flex items-center gap-2 text-xs text-slate-600">
                                <span>Dokumen kontrak tersimpan saat ini:</span>
                                <a href="{{ route('pegawai.kontrak-file', $pegawai) }}" target="_blank" class="font-bold text-[#004B9B] hover:underline">
                                    {{ $pegawai->kontrak_file_name ?: 'Lihat Dokumen Kontrak' }} →
                                </a>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Blok Jabatan Akademik Dosen (JAD) --}}
                <div x-show="jenis === 'DOSEN'" class="sm:col-span-2 p-4 rounded-xl bg-blue-50/60 border border-blue-200/80 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-[#0B2A5B] mb-1.5">Jabatan Akademik Dosen (JAD)</label>
                            <select name="jabatan_fungsional" x-model="jad" class="w-full px-3.5 py-2.5 rounded-xl border border-blue-200 bg-white text-sm font-semibold text-slate-800">
                                <option value="">-- Pilih JAD --</option>
                                @foreach($jafungList as $jf)
                                    <option value="{{ $jf->name }}">{{ $jf->name }} ({{ $jf->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#0B2A5B] mb-1.5">
                                Tanggal Masuk / TMT JAD <span x-show="jad !== ''" class="text-rose-500">*</span>
                            </label>
                            <input type="date" name="tgl_masuk_jad" x-model="tglMasukJad" :required="jenis === 'DOSEN' && jad !== ''"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-blue-200 bg-white text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#0B2A5B] mb-1.5">Pangkat / Golongan</label>
                            <select name="pangkat_golongan" class="w-full px-3.5 py-2.5 rounded-xl border border-blue-200 bg-white text-sm">
                                <option value="">-- Pilih Pangkat/Golongan --</option>
                                @foreach($pangkatList as $pg)
                                    <option value="{{ $pg->name }}" @selected(old('pangkat_golongan', $pegawai->pangkat_golongan) === $pg->name)>{{ $pg->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div x-show="selectedJadInfo" x-cloak class="p-3.5 rounded-xl bg-white border border-blue-200/80 text-xs space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-md bg-[#0B2A5B] text-amber-300 font-bold text-[10px]" x-text="selectedJadInfo?.code"></span>
                                <span class="font-extrabold text-[#0B2A5B]" x-text="selectedJadInfo?.name"></span>
                                <span class="text-slate-500" x-text="selectedJadInfo?.description ? '· ' + selectedJadInfo.description : ''"></span>
                            </div>
                            <span x-show="jadLiveSummary.status"
                                  class="px-2.5 py-0.5 rounded-full text-[10px] font-bold"
                                  :class="jadLiveSummary.tone === 'emerald' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : (jadLiveSummary.tone === 'amber' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-blue-50 text-[#004B9B] border border-blue-200')"
                                  x-text="jadLiveSummary.status"></span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2 border-t border-slate-100">
                            <div>
                                <div class="text-[10px] text-slate-400 uppercase font-semibold">Standar Masa JAD</div>
                                <div class="font-bold text-slate-800 mt-0.5" x-text="selectedJadInfo?.durasi_bulan ? (selectedJadInfo.durasi_bulan + ' bulan') : 'Jenjang Puncak'"></div>
                            </div>
                            <div>
                                <div class="text-[10px] text-slate-400 uppercase font-semibold">Pengingat Dashboard</div>
                                <div class="font-bold text-amber-700 mt-0.5" x-text="selectedJadInfo?.durasi_bulan ? ('H-' + selectedJadInfo.peringatan_hari + ' hari') : '—'"></div>
                            </div>
                            <div>
                                <div class="text-[10px] text-slate-400 uppercase font-semibold">Masa JAD Berjalan</div>
                                <div class="font-bold text-[#004B9B] mt-0.5" x-text="jadLiveSummary.masaLabel"></div>
                            </div>
                            <div>
                                <div class="text-[10px] text-slate-400 uppercase font-semibold">Target Naik Jabatan</div>
                                <div class="font-bold text-slate-800 mt-0.5" x-text="jadLiveSummary.targetDate"></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- SERDOS Khusus Dosen (Dengan Pilihan Payroll Reguler / Tambahan) --}}
                <div x-show="jenis === 'DOSEN'" class="sm:col-span-2 space-y-3 p-4 rounded-xl bg-amber-50/70 border border-amber-200">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-extrabold text-amber-900">Sertifikasi Dosen (SERDOS)</span>
                        <select name="payroll_component_schedule[tunjangan_serdos]" x-model="schedule.tunjangan_serdos"
                                class="h-8 px-2.5 rounded-lg border text-[11px] font-bold cursor-pointer outline-none"
                                :class="schedule.tunjangan_serdos === 'TAMBAHAN' ? 'bg-amber-100 border-amber-300 text-amber-900' : 'bg-white border-blue-200 text-[#004B9B]'">
                            <option value="REGULER">Payroll Reguler (Akhir Bulan)</option>
                            <option value="TAMBAHAN">Payroll Tambahan (Tgl 5)</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-amber-900 mb-1.5">Status SERDOS</label>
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
                </div>

                {{-- Rangkap Jabatan Struktural + Upload SK Individual per Jabatan --}}
                <div class="sm:col-span-2 p-4 rounded-xl bg-slate-50 border border-slate-200/90 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <label class="block text-xs font-bold text-[#0B2A5B]">Jabatan Struktural (Mendukung Rangkap Jabatan)</label>
                            <p class="text-[11px] text-slate-500 mt-0.5">Centang satu atau lebih jabatan. Setiap jabatan yang dipilih akan memiliki form upload SK tersendiri.</p>
                        </div>
                        <span x-show="skItems.length > 0" x-cloak
                              class="px-2.5 py-0.5 rounded-full bg-blue-100 text-[#0B2A5B] text-[10px] font-bold tabular-nums"
                              x-text="skItems.length + ' jabatan dipilih'"></span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 p-3 rounded-xl bg-white border border-slate-200">
                        @foreach($strukturalList as $st)
                            <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                                <input type="checkbox" name="jabatan_struktural_list[]" value="{{ $st->name }}"
                                       x-model="selectedStruktural"
                                       class="rounded border-slate-300 text-[#004B9B]">
                                <span>{{ $st->name }}</span>
                            </label>
                        @endforeach
                    </div>

                    <div x-show="skItems.length === 0" class="p-3 rounded-xl bg-white border border-dashed border-slate-300 text-xs text-slate-500 text-center">
                        Tidak menjabat struktural. Centang jabatan di atas jika pegawai memiliki SK Jabatan Struktural.
                    </div>

                    <div x-show="hasMissingSkFile" x-cloak class="p-3 rounded-xl bg-amber-50 border border-amber-300 text-xs text-amber-900 font-medium">
                        <strong>Wajib Upload SK per Jabatan:</strong> Lengkapi <strong>Nomor SK</strong>, <strong>Tanggal Mulai</strong>, <strong>Tanggal Selesai</strong>, dan <strong>upload file SK</strong> untuk setiap jabatan struktural baru di bawah ini.
                    </div>

                    <div x-show="skItems.length > 0" x-cloak class="space-y-4">
                        <template x-for="(item, idx) in skItems" :key="item.jabatan">
                            <div class="p-4 rounded-xl bg-white border border-slate-200 shadow-2xs space-y-3.5">
                                <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-md bg-[#0B2A5B] text-amber-300 text-[10px] font-extrabold tabular-nums" x-text="'SK #' + (idx + 1)"></span>
                                        <span class="text-xs font-extrabold text-[#0B2A5B]" x-text="item.jabatan"></span>
                                    </div>
                                    <span x-show="item.has_existing_file" class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold">
                                        SK Tersimpan
                                    </span>
                                    <span x-show="!item.has_existing_file" class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-bold">
                                        Wajib Upload SK
                                    </span>
                                </div>

                                <input type="hidden" :name="`sk_struktural_items[${idx}][jabatan]`" :value="item.jabatan">

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-600 mb-1">Jenis SK</label>
                                        <select :name="`sk_struktural_items[${idx}][jenis_sk]`" x-model="item.jenis_sk"
                                                class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs sm:text-sm">
                                            @foreach($jenisSkList as $sk)
                                                <option value="{{ $sk->name }}">{{ $sk->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-600 mb-1">
                                            Nomor SK <span class="text-rose-500">*</span>
                                        </label>
                                        <input type="text"
                                               :name="`sk_struktural_items[${idx}][nomor_sk]`"
                                               x-model="item.nomor_sk"
                                               required
                                               placeholder="SK/UCIC/2026/..."
                                               class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs sm:text-sm font-mono">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-600 mb-1">
                                            Tanggal Mulai SK <span class="text-rose-500">*</span>
                                        </label>
                                        <input type="date"
                                               :name="`sk_struktural_items[${idx}][sk_mulai_tanggal]`"
                                               x-model="item.sk_mulai_tanggal"
                                               required
                                               class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs sm:text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-600 mb-1">
                                            Tanggal Selesai SK <span class="text-rose-500">*</span>
                                        </label>
                                        <input type="date"
                                               :name="`sk_struktural_items[${idx}][sk_selesai_tanggal]`"
                                               x-model="item.sk_selesai_tanggal"
                                               required
                                               class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs sm:text-sm">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-bold text-slate-600 mb-1">
                                            Upload File SK <span x-text="item.jabatan"></span> (PDF, JPG, PNG · maks 5 MB)
                                            <span x-show="!item.has_existing_file" class="text-rose-500">*</span>
                                        </label>
                                        <input type="file"
                                               :name="`sk_struktural_items[${idx}][sk_file]`"
                                               :required="!item.has_existing_file"
                                               accept=".pdf,.jpg,.jpeg,.png"
                                               class="w-full text-xs text-slate-700 bg-slate-50 border border-slate-300 rounded-xl p-2 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-blue-50 file:text-[#004B9B] file:font-bold file:cursor-pointer">
                                        <div x-show="item.has_existing_file && item.existing_file_url" class="mt-1.5 flex items-center gap-2 text-xs text-slate-600">
                                            <span>File tersimpan:</span>
                                            <a :href="item.existing_file_url" target="_blank" class="font-bold text-[#004B9B] hover:underline" x-text="(item.existing_file_name || 'Lihat Dokumen SK') + ' →'"></a>
                                            <span class="text-[11px] text-slate-400">(kosongkan jika tidak ingin mengganti file)</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Tugas Tambahan & Pajak --}}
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

        {{-- Bagian 3: Komponen Penghasilan & Pilihan Payroll Reguler vs Tambahan --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 space-y-5">
            <div class="pb-3 border-b border-slate-100">
                <h2 class="text-sm font-extrabold text-[#0B2A5B]">3. Komponen Penghasilan & Jadwal Pencairan Payroll</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Gaji Pokok otomatis masuk <strong>Payroll Reguler (akhir bulan)</strong>. Setiap komponen di luar Gaji Pokok dapat dipilih masuk <strong>Reguler (akhir bulan)</strong> atau <strong>Tambahan (tgl 5 bulan berikutnya)</strong>.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                        <label class="block text-xs font-bold text-slate-600">Gaji Pokok (Rp) <span class="text-rose-500">*</span></label>
                        <span class="px-2 py-0.5 rounded-md bg-blue-50 border border-blue-200 text-[#004B9B] text-[10px] font-bold">
                            Wajib Payroll Reguler · Akhir Bulan
                        </span>
                    </div>
                    <input type="number" step="1000" min="0" name="gaji_pokok" x-model.number="gajiPokok" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-base font-extrabold text-[#0B2A5B] tabular-nums">
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <label class="block text-xs font-bold text-slate-700">Tunjangan Kos (Rp)</label>
                        <select name="payroll_component_schedule[tunj_kos]" x-model="schedule.tunj_kos"
                                class="h-7 px-2 rounded-lg border text-[10px] font-bold cursor-pointer outline-none"
                                :class="schedule.tunj_kos === 'TAMBAHAN' ? 'bg-amber-50 border-amber-300 text-amber-800' : 'bg-blue-50 border-blue-200 text-[#004B9B]'">
                            <option value="REGULER">Reguler · Akhir Bln</option>
                            <option value="TAMBAHAN">Tambahan · Tgl 5</option>
                        </select>
                    </div>
                    <input type="number" step="1000" min="0" name="tunj_kos" x-model.number="tunjKos"
                           class="w-full px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-sm tabular-nums font-bold">
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <label class="block text-xs font-bold text-slate-700">Tunjangan Kehadiran (Rp)</label>
                        <select name="payroll_component_schedule[tunj_kehadiran]" x-model="schedule.tunj_kehadiran"
                                class="h-7 px-2 rounded-lg border text-[10px] font-bold cursor-pointer outline-none"
                                :class="schedule.tunj_kehadiran === 'TAMBAHAN' ? 'bg-amber-50 border-amber-300 text-amber-800' : 'bg-blue-50 border-blue-200 text-[#004B9B]'">
                            <option value="REGULER">Reguler · Akhir Bln</option>
                            <option value="TAMBAHAN">Tambahan · Tgl 5</option>
                        </select>
                    </div>
                    <input type="number" step="1000" min="0" name="tunj_kehadiran" x-model.number="tunjKehadiran"
                           class="w-full px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-sm tabular-nums font-bold">
                </div>
            </div>

            {{-- Rincian Dinamis: Tunjangan Fungsional --}}
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex-1 min-w-[160px]">
                        <label class="block text-xs font-bold text-slate-700">Tunjangan Fungsional (Rp)</label>
                        <span x-show="rincian.tunj_fungsional.length > 0" class="text-[10px] font-bold text-[#004B9B]">Terkunci otomatis — dihitung dari total rincian di bawah</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <select name="payroll_component_schedule[tunj_fungsional]" x-model="schedule.tunj_fungsional"
                                class="h-7 px-2 rounded-lg border text-[10px] font-bold cursor-pointer outline-none"
                                :class="schedule.tunj_fungsional === 'TAMBAHAN' ? 'bg-amber-50 border-amber-300 text-amber-800' : 'bg-blue-50 border-blue-200 text-[#004B9B]'">
                            <option value="REGULER">Reguler · Akhir Bln</option>
                            <option value="TAMBAHAN">Tambahan · Tgl 5</option>
                        </select>
                        <button type="button" @click="addRow('tunj_fungsional')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-[11px] font-bold text-slate-700 hover:bg-slate-100 cursor-pointer">+ Rincian</button>
                    </div>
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
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex-1 min-w-[160px]">
                        <label class="block text-xs font-bold text-slate-700">Tunjangan Struktural / Jabatan (Rp)</label>
                        <span x-show="rincian.tunj_struktural.length > 0" class="text-[10px] font-bold text-[#004B9B]">Terkunci otomatis — dihitung dari total rincian</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <select name="payroll_component_schedule[tunj_struktural]" x-model="schedule.tunj_struktural"
                                class="h-7 px-2 rounded-lg border text-[10px] font-bold cursor-pointer outline-none"
                                :class="schedule.tunj_struktural === 'TAMBAHAN' ? 'bg-amber-50 border-amber-300 text-amber-800' : 'bg-blue-50 border-blue-200 text-[#004B9B]'">
                            <option value="REGULER">Reguler · Akhir Bln</option>
                            <option value="TAMBAHAN">Tambahan · Tgl 5</option>
                        </select>
                        <button type="button" @click="addRow('tunj_struktural')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-[11px] font-bold text-slate-700 hover:bg-slate-100 cursor-pointer">+ Rincian</button>
                    </div>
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
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <label class="block text-xs font-bold text-[#0B2A5B]">Kelebihan Mengajar (SKS) & Honor Kelebihan</label>
                            <p class="text-[11px] text-slate-500">Tarif standar aktif: <strong x-text="window.formatRupiah(params.tarif_sks_kelebihan)"></strong> / SKS</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <select name="payroll_component_schedule[honor_kelebihan_mengajar]" x-model="schedule.honor_kelebihan_mengajar"
                                    class="h-7 px-2 rounded-lg border text-[10px] font-bold cursor-pointer outline-none"
                                    :class="schedule.honor_kelebihan_mengajar === 'TAMBAHAN' ? 'bg-amber-50 border-amber-300 text-amber-800' : 'bg-white border-blue-300 text-[#004B9B]'">
                                <option value="REGULER">Reguler · Akhir Bln</option>
                                <option value="TAMBAHAN">Tambahan · Tgl 5</option>
                            </select>
                            <button type="button" @click="addSksRow()" class="px-2.5 py-1 rounded-lg bg-white border border-blue-300 text-[11px] font-bold text-[#0B2A5B] hover:bg-blue-50 cursor-pointer">+ Mata Kuliah</button>
                        </div>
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
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="block text-xs font-bold text-slate-700">Honor Bimbingan & Penguji (Rp)</label>
                        <div class="flex items-center gap-2">
                            <select name="payroll_component_schedule[honor_bimbingan_penguji]" x-model="schedule.honor_bimbingan_penguji"
                                    class="h-7 px-2 rounded-lg border text-[10px] font-bold cursor-pointer outline-none"
                                    :class="schedule.honor_bimbingan_penguji === 'TAMBAHAN' ? 'bg-amber-50 border-amber-300 text-amber-800' : 'bg-blue-50 border-blue-200 text-[#004B9B]'">
                                <option value="REGULER">Reguler · Akhir Bln</option>
                                <option value="TAMBAHAN">Tambahan · Tgl 5</option>
                            </select>
                            <button type="button" @click="addRow('honor_bimbingan')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-[11px] font-bold text-slate-700 hover:bg-slate-100 cursor-pointer">+ Rincian</button>
                        </div>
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
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="block text-xs font-bold text-slate-700">Tunjangan Lainnya / Sewaktu-waktu (Rp)</label>
                    <div class="flex items-center gap-2">
                        <select name="payroll_component_schedule[tunj_lain]" x-model="schedule.tunj_lain"
                                class="h-7 px-2 rounded-lg border text-[10px] font-bold cursor-pointer outline-none"
                                :class="schedule.tunj_lain === 'TAMBAHAN' ? 'bg-amber-50 border-amber-300 text-amber-800' : 'bg-blue-50 border-blue-200 text-[#004B9B]'">
                            <option value="REGULER">Reguler · Akhir Bln</option>
                            <option value="TAMBAHAN">Tambahan · Tgl 5</option>
                        </select>
                        <button type="button" @click="addRow('tunj_lain')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-[11px] font-bold text-slate-700 hover:bg-slate-100 cursor-pointer">+ Rincian</button>
                    </div>
                </div>
                <input type="number" step="1000" min="0" name="tunj_lain"
                       :value="effectiveTunjLain"
                       @input="if (rincian.tunj_lain.length === 0) tunjLain = Number($event.target.value || 0)"
                       :readonly="rincian.tunj_lain.length > 0"
                       :class="rincian.tunj_lain.length > 0 ? 'bg-slate-100 text-slate-600' : 'bg-white'"
                       class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm font-bold tabular-nums">
                <template x-for="(row, idx) in rincian.tunj_lain" :key="'tl'+idx">
                    <div class="flex gap-2 items-center">
                        <input type="text" :name="`tunj_lain_rincian[${idx}][keterangan]`" x-model="row.keterangan" placeholder="Keterangan (misal: Kunjungan Luar Kota)" class="flex-1 px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs">
                        <input type="number" step="1000" min="0" :name="`tunj_lain_rincian[${idx}][nominal]`" x-model.number="row.nominal" placeholder="Nominal" class="w-36 px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs tabular-nums">
                        <button type="button" @click="removeRow('tunj_lain', idx)" class="px-2 py-1.5 rounded-lg bg-rose-50 text-rose-600 text-xs font-bold cursor-pointer">✕</button>
                    </div>
                </template>
            </div>
        </div>

        {{-- Bagian 4: Potongan Manual & Rekening --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 space-y-5">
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

    {{-- Kolom Kanan: Sticky Live Payroll Preview Card (Reguler, Tambahan & Gabungan) --}}
    <div class="lg:col-span-4 lg:sticky lg:top-20 space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-md shadow-slate-200/60 overflow-hidden">
            <div style="background-color: #0B2A5B;" class="p-5 text-white space-y-4">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-amber-300">Live Payroll Simulator</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                          :class="isBpjsEligible ? 'bg-emerald-400/20 text-emerald-200' : 'bg-white/15 text-blue-200'"
                          x-text="isBpjsEligible ? 'BPJS Otomatis Aktif' : 'Non-BPJS'"></span>
                </div>
                <div>
                    <div class="text-xs text-blue-200">Total Take-Home Pay (Gabungan)</div>
                    <div class="text-2xl font-extrabold tabular-nums tracking-tight mt-0.5 text-white" x-text="window.formatRupiah(takeHomePay)"></div>
                </div>
                <div class="grid grid-cols-2 gap-2.5 pt-3 border-t border-white/15">
                    <div class="p-2.5 rounded-xl bg-white/10">
                        <div class="text-[10px] uppercase tracking-wider text-blue-200 font-bold">Reguler (Akhir Bln)</div>
                        <div class="text-sm font-extrabold tabular-nums text-white mt-0.5" x-text="window.formatRupiah(thpReguler)"></div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-amber-400/15 border border-amber-300/30">
                        <div class="text-[10px] uppercase tracking-wider text-amber-300 font-bold">Tambahan (Tgl 5)</div>
                        <div class="text-sm font-extrabold tabular-nums text-amber-200 mt-0.5" x-text="window.formatRupiah(thpTambahan)"></div>
                    </div>
                </div>
            </div>

            <div class="p-5 space-y-3 text-xs">
                <div class="flex justify-between">
                    <span class="text-slate-600">Bruto Payroll Reguler</span>
                    <span class="font-bold text-[#004B9B] tabular-nums" x-text="window.formatRupiah(totalPayrollReguler)"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600">Bruto Payroll Tambahan (Tgl 5)</span>
                    <span class="font-bold text-amber-700 tabular-nums" x-text="window.formatRupiah(totalPayrollTambahan)"></span>
                </div>
                <div class="flex justify-between" x-show="jenis === 'DOSEN'">
                    <span class="text-slate-500">Termasuk SERDOS</span>
                    <span class="font-semibold text-amber-800 tabular-nums" x-text="window.formatRupiah(totalSerdos)"></span>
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
                        <span>Total Potongan (Kurangi Reguler)</span>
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
                        style="background-color: #004B9B; color: #FFFFFF;"
                        class="w-full py-3 px-4 rounded-xl font-bold text-sm shadow-sm transition cursor-pointer">
                    {{ $pegawai->exists ? 'Simpan Perubahan Payroll' : 'Simpan Data Pegawai & Payroll' }}
                </button>
            </div>
        </div>
    </div>
</form>
@endsection