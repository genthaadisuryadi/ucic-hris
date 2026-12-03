<?php

namespace App\Services;

use App\Models\DataPegawai;
use App\Models\MasterData;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PegawaiWorkflow
{
    public function __construct(
        private readonly PayrollCalculator $calculator
    ) {}

    public function validateAndSave(Request $request, ?DataPegawai $pegawai = null): DataPegawai
    {
        $isDosen = $request->input('jenis_pegawai') === 'DOSEN';
        $periodeCode = trim((string) $request->input('periode'));

        // Hitung calon jabatan struktural baru untuk mendeteksi perubahan jabatan
        $incomingStruktural = $this->resolveJabatanStruktural(
            $request->input('jabatan_struktural_list'),
            $request->input('jabatan_struktural')
        );
        $oldStruktural = $pegawai ? trim((string) $pegawai->jabatan_struktural) : '';
        $hasStruktural = $incomingStruktural !== null && $incomingStruktural !== '';
        $isStrukturalChanged = $pegawai === null
            ? $hasStruktural
            : ($hasStruktural && $incomingStruktural !== $oldStruktural);

        $validated = $request->validate([
            'jenis_pegawai' => ['required', Rule::in(['DOSEN', 'TENDIK'])],
            'periode' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'nama' => ['required', 'string', 'max:150'],
            'nip_nik_yayasan' => [
                'required',
                'string',
                'max:30',
                Rule::unique('data_pegawai', 'nip_nik_yayasan')
                    ->where(fn ($q) => $q->where('periode', $periodeCode)->whereNull('deleted_at'))
                    ->ignore($pegawai?->id),
            ],
            'nidn_nidk_nuptk' => array_filter([
                $isDosen ? 'required' : 'nullable',
                'string',
                'max:30',
                $isDosen
                    ? Rule::unique('data_pegawai', 'nidn_nidk_nuptk')
                        ->where(fn ($q) => $q->where('periode', $periodeCode)->whereNull('deleted_at'))
                        ->ignore($pegawai?->id)
                    : null,
            ]),

            'tgl_perolehan_nidn' => [$isDosen ? 'required' : 'nullable', 'date', 'before_or_equal:today'],
            'tanggal_masuk' => [$isDosen ? 'nullable' : 'required', 'date', 'before_or_equal:today'],

            'unit_master_id' => [
                $isDosen ? 'nullable' : 'required',
                'integer',
                Rule::exists('master_data', 'id')->where('category', 'unit')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'fakultas_master_id' => [
                $isDosen ? 'required' : 'nullable',
                'integer',
                Rule::exists('master_data', 'id')->where('category', 'fakultas')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'program_studi_master_id' => [
                $isDosen ? 'required' : 'nullable',
                'integer',
                Rule::exists('master_data', 'id')
                    ->where('category', 'program_studi')
                    ->where('parent_id', $request->input('fakultas_master_id'))
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],

            'status_kepegawaian_master_id' => [
                'required',
                'integer',
                Rule::exists('master_data', 'id')->where('category', 'status_kepegawaian')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'status_keaktifan_master_id' => [
                'required',
                'integer',
                Rule::exists('master_data', 'id')->where('category', 'status_keaktifan')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'jenjang_pendidikan_master_id' => [
                'required',
                'integer',
                Rule::exists('master_data', 'id')->where('category', 'jenjang_pendidikan')->where('is_active', true)->whereNull('deleted_at'),
            ],

            // JAD + Tanggal Masuk JAD
            'jabatan_fungsional' => ['nullable', 'string', 'max:40'],
            'tgl_masuk_jad' => [
                ($isDosen && $request->filled('jabatan_fungsional')) ? 'required' : 'nullable',
                'date',
                'before_or_equal:today',
            ],
            'pangkat_golongan' => ['nullable', 'string', 'max:50'],
            'jabatan_struktural' => ['nullable', 'string', 'max:255'],
            'jabatan_struktural_list' => ['nullable', 'array'],
            'jabatan_struktural_list.*' => ['string', 'max:100'],
            'tugas_tambahan_fungsional' => ['nullable', 'string', 'max:1000'],

            // SK Struktural — wajib isi tanggal & upload file SK jika jabatan struktural diisi/diubah
            'jenis_sk' => ['nullable', 'string', 'max:100'],
            'nomor_sk' => [$isStrukturalChanged ? 'required' : 'nullable', 'string', 'max:100'],
            'sk_mulai_tanggal' => [$isStrukturalChanged ? 'required' : 'nullable', 'date'],
            'sk_selesai_tanggal' => [
                $isStrukturalChanged ? 'required' : 'nullable',
                'date',
                'after_or_equal:sk_mulai_tanggal',
            ],
            'sk_file' => [
                $isStrukturalChanged ? 'required' : 'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],

            'serdos' => ['nullable', Rule::in(['Sudah', 'Belum'])],
            'tunjangan_serdos' => ['nullable', 'numeric', 'min:0'],
            'status_ptkp' => ['nullable', 'string', 'max:10'],
            'npwp_nik' => ['nullable', 'string', 'max:30'],

            'gaji_pokok' => ['required', 'numeric', 'min:0'],
            'tunj_fungsional' => ['nullable', 'numeric', 'min:0'],
            'tunj_struktural' => ['nullable', 'numeric', 'min:0'],
            'tunj_kos' => ['nullable', 'numeric', 'min:0'],
            'tunj_kehadiran' => ['nullable', 'numeric', 'min:0'],
            'kelebihan_mengajar_sks' => ['nullable', 'numeric', 'min:0', 'max:999'],
            'honor_kelebihan_mengajar' => ['nullable', 'numeric', 'min:0'],
            'honor_bimbingan_penguji' => ['nullable', 'numeric', 'min:0'],
            'tunj_lain' => ['nullable', 'numeric', 'min:0'],

            'tunj_fungsional_rincian' => ['nullable', 'array'],
            'tunj_fungsional_rincian.*.keterangan' => ['nullable', 'string', 'max:200'],
            'tunj_fungsional_rincian.*.nominal' => ['nullable', 'numeric', 'min:0'],

            'tunj_struktural_rincian' => ['nullable', 'array'],
            'tunj_struktural_rincian.*.keterangan' => ['nullable', 'string', 'max:200'],
            'tunj_struktural_rincian.*.nominal' => ['nullable', 'numeric', 'min:0'],

            'kelebihan_mengajar_rincian' => ['nullable', 'array'],
            'kelebihan_mengajar_rincian.*.keterangan' => ['nullable', 'string', 'max:200'],
            'kelebihan_mengajar_rincian.*.sks' => ['nullable', 'numeric', 'min:0'],
            'kelebihan_mengajar_rincian.*.nominal' => ['nullable', 'numeric', 'min:0'],

            'honor_kelebihan_rincian' => ['nullable', 'array'],
            'honor_kelebihan_rincian.*.keterangan' => ['nullable', 'string', 'max:200'],
            'honor_kelebihan_rincian.*.nominal' => ['nullable', 'numeric', 'min:0'],

            'honor_bimbingan_rincian' => ['nullable', 'array'],
            'honor_bimbingan_rincian.*.keterangan' => ['nullable', 'string', 'max:200'],
            'honor_bimbingan_rincian.*.nominal' => ['nullable', 'numeric', 'min:0'],

            'tunj_lain_rincian' => ['nullable', 'array'],
            'tunj_lain_rincian.*.keterangan' => ['nullable', 'string', 'max:200'],
            'tunj_lain_rincian.*.nominal' => ['nullable', 'numeric', 'min:0'],

            'pph21' => ['nullable', 'numeric', 'min:0'],
            'koperasi' => ['nullable', 'numeric', 'min:0'],
            'pinjaman_kasbon' => ['nullable', 'numeric', 'min:0'],
            'potongan_absensi' => ['nullable', 'numeric', 'min:0'],
            'potongan_lain' => ['nullable', 'numeric', 'min:0'],

            'nama_bank' => ['nullable', 'string', 'max:50'],
            'no_rekening' => ['nullable', 'string', 'max:30'],
            'atas_nama_rekening' => ['nullable', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ], [
            'periode.regex' => 'Format periode wajib YYYY-MM (contoh: 2026-11).',
            'program_studi_master_id.exists' => 'Program studi wajib aktif dan sesuai dengan fakultas yang dipilih.',
            'nip_nik_yayasan.unique' => 'NIP/NIK Yayasan sudah terdaftar pada periode ini.',
            'nidn_nidk_nuptk.unique' => 'NIDN/NIDK/NUPTK sudah terdaftar pada periode ini.',
            'tgl_perolehan_nidn.required' => 'Tanggal perolehan NIDN wajib diisi untuk menghitung masa kerja Dosen.',
            'tanggal_masuk.required' => 'Tanggal masuk wajib diisi untuk menghitung masa kerja Tendik.',
            'tgl_masuk_jad.required' => 'Tanggal masuk / TMT JAD wajib diisi jika Jabatan Akademik dipilih.',
            'nomor_sk.required' => 'Nomor SK wajib diisi saat menetapkan atau mengubah Jabatan Struktural.',
            'sk_mulai_tanggal.required' => 'Tanggal mulai SK wajib diisi saat menetapkan atau mengubah Jabatan Struktural.',
            'sk_selesai_tanggal.required' => 'Tanggal selesai SK wajib diisi saat menetapkan atau mengubah Jabatan Struktural.',
            'sk_selesai_tanggal.after_or_equal' => 'Tanggal selesai SK tidak boleh lebih awal dari tanggal mulai SK.',
            'sk_file.required' => 'File SK wajib di-upload setiap kali menetapkan atau mengubah Jabatan Struktural.',
            'sk_file.mimes' => 'File SK wajib berformat PDF, JPG, JPEG, atau PNG (maksimal 5 MB).',
        ]);

        return DB::transaction(function () use ($validated, $pegawai, $request, $isDosen, $incomingStruktural, $isStrukturalChanged) {
            $params = MasterData::getPayrollParameters();
            $tarifSks = (float) $params['tarif_sks_kelebihan'];

            $statusKepegawaian = MasterData::findOrFail($validated['status_kepegawaian_master_id']);
            $statusKeaktifan = MasterData::findOrFail($validated['status_keaktifan_master_id']);
            $jenjang = MasterData::findOrFail($validated['jenjang_pendidikan_master_id']);

            $unit = ! empty($validated['unit_master_id']) ? MasterData::findOrFail($validated['unit_master_id']) : null;
            $fakultas = $isDosen && ! empty($validated['fakultas_master_id']) ? MasterData::findOrFail($validated['fakultas_master_id']) : null;
            $prodi = $isDosen && ! empty($validated['program_studi_master_id']) ? MasterData::findOrFail($validated['program_studi_master_id']) : null;

            // Upload file SK baru & arsipkan histori SK lama jika berubah
            $skFilePath = $pegawai?->sk_file_path;
            $skFileName = $pegawai?->sk_file_name;
            $historiSk = $pegawai?->histori_sk_struktural ?? [];

            if ($pegawai !== null && $isStrukturalChanged && ! empty($pegawai->jabatan_struktural)) {
                $historiSk[] = [
                    'jabatan_struktural' => $pegawai->jabatan_struktural,
                    'jenis_sk' => $pegawai->jenis_sk,
                    'nomor_sk' => $pegawai->nomor_sk,
                    'sk_mulai_tanggal' => $pegawai->sk_mulai_tanggal?->format('Y-m-d'),
                    'sk_selesai_tanggal' => $pegawai->sk_selesai_tanggal?->format('Y-m-d'),
                    'sk_file_path' => $pegawai->sk_file_path,
                    'sk_file_name' => $pegawai->sk_file_name,
                    'diganti_pada' => now()->toDateTimeString(),
                ];
            }

            if ($request->hasFile('sk_file')) {
                $file = $request->file('sk_file');
                $skFilePath = Storage::disk('public')->putFile('sk-struktural', $file);
                $skFileName = $file->getClientOriginalName();
            }

            // Normalisasi 6 rincian JSON
            $tunjFungsionalRincian = $this->normalizeNominalRows($validated['tunj_fungsional_rincian'] ?? []);
            $tunjStrukturalRincian = $this->normalizeNominalRows($validated['tunj_struktural_rincian'] ?? []);
            $tunjLainRincian = $this->normalizeNominalRows($validated['tunj_lain_rincian'] ?? []);

            $tunjFungsional = ! empty($tunjFungsionalRincian)
                ? array_sum(array_column($tunjFungsionalRincian, 'nominal'))
                : (float) ($validated['tunj_fungsional'] ?? 0);

            $tunjStruktural = ! empty($tunjStrukturalRincian)
                ? array_sum(array_column($tunjStrukturalRincian, 'nominal'))
                : (float) ($validated['tunj_struktural'] ?? 0);

            $tunjLain = ! empty($tunjLainRincian)
                ? array_sum(array_column($tunjLainRincian, 'nominal'))
                : (float) ($validated['tunj_lain'] ?? 0);

            if ($isDosen) {
                $kelebihanMengajarRincian = $this->normalizeSksRows($validated['kelebihan_mengajar_rincian'] ?? [], $tarifSks);
                $honorKelebihanRincian = $this->normalizeNominalRows($validated['honor_kelebihan_rincian'] ?? []);
                $honorBimbinganRincian = $this->normalizeNominalRows($validated['honor_bimbingan_rincian'] ?? []);

                $kelebihanSks = ! empty($kelebihanMengajarRincian)
                    ? round(array_sum(array_column($kelebihanMengajarRincian, 'sks')), 2)
                    : round((float) ($validated['kelebihan_mengajar_sks'] ?? 0), 2);

                if (! empty($honorKelebihanRincian)) {
                    $honorKelebihan = array_sum(array_column($honorKelebihanRincian, 'nominal'));
                } elseif (! empty($kelebihanMengajarRincian)) {
                    $honorKelebihan = array_sum(array_column($kelebihanMengajarRincian, 'nominal'));
                } else {
                    $honorKelebihan = (float) ($validated['honor_kelebihan_mengajar'] ?? 0);
                }

                $honorBimbingan = ! empty($honorBimbinganRincian)
                    ? array_sum(array_column($honorBimbinganRincian, 'nominal'))
                    : (float) ($validated['honor_bimbingan_penguji'] ?? 0);

                $serdosStatus = $validated['serdos'] ?? 'Belum';
                $tunjanganSerdos = $serdosStatus === 'Sudah'
                    ? (float) ($validated['tunjangan_serdos'] ?? 0)
                    : 0.0;
            } else {
                $kelebihanMengajarRincian = [];
                $honorKelebihanRincian = [];
                $honorBimbinganRincian = [];
                $kelebihanSks = 0.0;
                $honorKelebihan = 0.0;
                $honorBimbingan = 0.0;
                $serdosStatus = null;
                $tunjanganSerdos = 0.0;
            }

            $tanggalAcuan = $isDosen
                ? ($validated['tgl_perolehan_nidn'] ?? null)
                : ($validated['tanggal_masuk'] ?? null);

            $tglMasukJad = ($isDosen && ! empty($validated['jabatan_fungsional']))
                ? ($validated['tgl_masuk_jad'] ?? null)
                : null;

            $masaJad = $tglMasukJad
                ? $this->computeMasaKerja($tglMasukJad, $validated['periode'])
                : null;

            $calc = $this->calculator->calculate([
                'gaji_pokok' => $validated['gaji_pokok'],
                'tunj_fungsional' => $tunjFungsional,
                'tunj_struktural' => $tunjStruktural,
                'tunj_kos' => $validated['tunj_kos'] ?? 0,
                'tunj_kehadiran' => $validated['tunj_kehadiran'] ?? 0,
                'honor_kelebihan_mengajar' => $honorKelebihan,
                'honor_bimbingan_penguji' => $honorBimbingan,
                'tunj_lain' => $tunjLain,
                'tunjangan_serdos' => $tunjanganSerdos,
                'pph21' => $validated['pph21'] ?? 0,
                'koperasi' => $validated['koperasi'] ?? 0,
                'pinjaman_kasbon' => $validated['pinjaman_kasbon'] ?? 0,
                'potongan_absensi' => $validated['potongan_absensi'] ?? 0,
                'potongan_lain' => $validated['potongan_lain'] ?? 0,
            ], (bool) $statusKepegawaian->is_bpjs_eligible, $params, $validated['jenis_pegawai']);

            $actorId = $request->user()?->id;

            $payload = array_merge([
                'jenis_pegawai' => $validated['jenis_pegawai'],
                'periode' => $validated['periode'],
                'periode_master_id' => null,
                'nama' => $validated['nama'],
                'nip_nik_yayasan' => $validated['nip_nik_yayasan'],
                'nidn_nidk_nuptk' => $validated['nidn_nidk_nuptk'] ?? null,
                'tanggal_masuk' => $validated['tanggal_masuk'] ?? null,
                'tgl_perolehan_nidn' => $isDosen ? ($validated['tgl_perolehan_nidn'] ?? null) : null,
                'masa_kerja' => $tanggalAcuan ? $this->computeMasaKerja($tanggalAcuan, $validated['periode']) : '-',

                'unit_master_id' => $unit?->id,
                'unit' => $unit?->name,
                'fakultas_master_id' => $fakultas?->id,
                'fakultas' => $fakultas?->name,
                'program_studi_master_id' => $prodi?->id,
                'program_studi' => $prodi?->name,

                'status_kepegawaian_master_id' => $statusKepegawaian->id,
                'status_kepegawaian' => $statusKepegawaian->name,
                'status_keaktifan_master_id' => $statusKeaktifan->id,
                'status_keaktifan' => $statusKeaktifan->name,
                'jenjang_pendidikan_master_id' => $jenjang->id,
                'jenjang_pendidikan' => $jenjang->name,

                'jabatan_fungsional' => $isDosen ? ($validated['jabatan_fungsional'] ?? null) : null,
                'tgl_masuk_jad' => $tglMasukJad,
                'masa_jad' => $masaJad,
                'pangkat_golongan' => $isDosen ? ($validated['pangkat_golongan'] ?? null) : null,
                'jabatan_struktural' => $incomingStruktural,
                'tugas_tambahan_fungsional' => $validated['tugas_tambahan_fungsional'] ?? null,
                'jenis_sk' => $validated['jenis_sk'] ?? null,
                'nomor_sk' => $validated['nomor_sk'] ?? null,
                'sk_mulai_tanggal' => $validated['sk_mulai_tanggal'] ?? null,
                'sk_selesai_tanggal' => $validated['sk_selesai_tanggal'] ?? null,
                'sk_file_path' => $skFilePath,
                'sk_file_name' => $skFileName,
                'histori_sk_struktural' => $historiSk ?: null,
                'serdos' => $serdosStatus,
                'status_ptkp' => $validated['status_ptkp'] ?? null,
                'npwp_nik' => $validated['npwp_nik'] ?? null,

                'kelebihan_mengajar_sks' => $kelebihanSks,
                'tunj_fungsional_rincian' => $tunjFungsionalRincian ?: null,
                'tunj_struktural_rincian' => $tunjStrukturalRincian ?: null,
                'kelebihan_mengajar_rincian' => $kelebihanMengajarRincian ?: null,
                'honor_kelebihan_rincian' => $honorKelebihanRincian ?: null,
                'honor_bimbingan_rincian' => $honorBimbinganRincian ?: null,
                'tunj_lain_rincian' => $tunjLainRincian ?: null,

                'nama_bank' => $validated['nama_bank'] ?? null,
                'no_rekening' => $validated['no_rekening'] ?? null,
                'atas_nama_rekening' => $validated['atas_nama_rekening'] ?? null,
                'keterangan' => $validated['keterangan'] ?? null,
                'updated_by' => $actorId,
            ], $calc);

            if ($pegawai === null) {
                $payload['created_by'] = $actorId;
                $saved = DataPegawai::create($payload);

                AuditLogger::record(
                    "Menambahkan data pegawai & payroll: {$saved->nama} ({$saved->periode})",
                    'pegawai',
                    $saved->id,
                    "NIP: {$saved->nip_nik_yayasan} | Jenis: {$saved->jenis_pegawai} | THP: Rp ".number_format((float) $saved->take_home_pay, 0, ',', '.')
                );

                return $saved;
            }

            $pegawai->update($payload);

            AuditLogger::record(
                "Memperbarui data pegawai & payroll: {$pegawai->nama} ({$pegawai->periode})",
                'pegawai',
                $pegawai->id,
                "NIP: {$pegawai->nip_nik_yayasan} | Jenis: {$pegawai->jenis_pegawai} | THP: Rp ".number_format((float) $pegawai->take_home_pay, 0, ',', '.')
            );

            return $pegawai->fresh();
        });
    }

    /**
     * Ubah / perpanjang Jabatan Struktural secara khusus (WAJIB upload SK terbaru + mulai & selesai tanggal).
     */
    public function updateJabatanStruktural(Request $request, DataPegawai $pegawai): DataPegawai
    {
        $validated = $request->validate([
            'jabatan_struktural_list' => ['nullable', 'array'],
            'jabatan_struktural_list.*' => ['string', 'max:100'],
            'jabatan_struktural' => ['nullable', 'string', 'max:255'],
            'jenis_sk' => ['nullable', 'string', 'max:100'],
            'nomor_sk' => ['required', 'string', 'max:100'],
            'sk_mulai_tanggal' => ['required', 'date'],
            'sk_selesai_tanggal' => ['required', 'date', 'after_or_equal:sk_mulai_tanggal'],
            'sk_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'catatan_sk' => ['nullable', 'string', 'max:500'],
        ], [
            'nomor_sk.required' => 'Nomor SK terbaru wajib diisi.',
            'sk_mulai_tanggal.required' => 'Tanggal mulai SK terbaru wajib diisi.',
            'sk_selesai_tanggal.required' => 'Tanggal selesai SK terbaru wajib diisi.',
            'sk_selesai_tanggal.after_or_equal' => 'Tanggal selesai SK harus sama atau setelah tanggal mulai.',
            'sk_file.required' => 'Upload file SK terbaru wajib dilakukan saat mengubah atau memperpanjang jabatan struktural.',
            'sk_file.mimes' => 'File SK wajib berformat PDF, JPG, JPEG, atau PNG (maksimal 5 MB).',
        ]);

        $newJabatan = $this->resolveJabatanStruktural(
            $validated['jabatan_struktural_list'] ?? null,
            $validated['jabatan_struktural'] ?? null
        );

        if (! $newJabatan) {
            throw ValidationException::withMessages([
                'jabatan_struktural_list' => 'Pilih minimal satu Jabatan Struktural.',
            ]);
        }

        return DB::transaction(function () use ($request, $pegawai, $validated, $newJabatan) {
            $historiSk = $pegawai->histori_sk_struktural ?? [];

            if (! empty($pegawai->jabatan_struktural) || ! empty($pegawai->nomor_sk) || ! empty($pegawai->sk_file_path)) {
                $historiSk[] = [
                    'jabatan_struktural' => $pegawai->jabatan_struktural,
                    'jenis_sk' => $pegawai->jenis_sk,
                    'nomor_sk' => $pegawai->nomor_sk,
                    'sk_mulai_tanggal' => $pegawai->sk_mulai_tanggal?->format('Y-m-d'),
                    'sk_selesai_tanggal' => $pegawai->sk_selesai_tanggal?->format('Y-m-d'),
                    'sk_file_path' => $pegawai->sk_file_path,
                    'sk_file_name' => $pegawai->sk_file_name,
                    'diganti_pada' => now()->toDateTimeString(),
                ];
            }

            $file = $request->file('sk_file');
            $storedPath = Storage::disk('public')->putFile('sk-struktural', $file);
            $originalName = $file->getClientOriginalName();

            $oldJabatan = $pegawai->jabatan_struktural ?: '-';

            $pegawai->update([
                'jabatan_struktural' => $newJabatan,
                'jenis_sk' => $validated['jenis_sk'] ?: ($pegawai->jenis_sk ?: 'SK Jabatan Struktural'),
                'nomor_sk' => $validated['nomor_sk'],
                'sk_mulai_tanggal' => $validated['sk_mulai_tanggal'],
                'sk_selesai_tanggal' => $validated['sk_selesai_tanggal'],
                'sk_file_path' => $storedPath,
                'sk_file_name' => $originalName,
                'histori_sk_struktural' => $historiSk,
                'keterangan' => ! empty($validated['catatan_sk'])
                    ? trim(($pegawai->keterangan ? $pegawai->keterangan.' | ' : '').'SK Struktural: '.$validated['catatan_sk'])
                    : $pegawai->keterangan,
                'updated_by' => $request->user()?->id,
            ]);

            AuditLogger::record(
                "Memperbarui Jabatan Struktural & SK: {$pegawai->nama}",
                'pegawai',
                $pegawai->id,
                "Jabatan: {$oldJabatan} → {$newJabatan} | No. SK: {$validated['nomor_sk']} ({$validated['sk_mulai_tanggal']} s/d {$validated['sk_selesai_tanggal']}) | File: {$originalName}"
            );

            return $pegawai->fresh();
        });
    }

    public function clonePeriod(string $sourcePeriode, string $targetPeriode, int $actorId): array
    {
        if ($sourcePeriode === $targetPeriode) {
            throw ValidationException::withMessages([
                'target_periode' => 'Periode tujuan harus berbeda dari periode sumber.',
            ]);
        }

        return DB::transaction(function () use ($sourcePeriode, $targetPeriode, $actorId) {
            $params = MasterData::getPayrollParameters();

            $existingNips = DataPegawai::query()
                ->where('periode', $targetPeriode)
                ->pluck('nip_nik_yayasan')
                ->all();

            $sources = DataPegawai::query()
                ->with(['statusKepegawaianMaster'])
                ->where('periode', $sourcePeriode)
                ->where(function ($q) {
                    $q->whereNull('status_keaktifan')
                        ->orWhereRaw('LOWER(status_keaktifan) != ?', ['nonaktif']);
                })
                ->get();

            $copied = 0;
            $skipped = 0;

            foreach ($sources as $row) {
                if (in_array($row->nip_nik_yayasan, $existingNips, true)) {
                    $skipped++;
                    continue;
                }

                $isBpjsEligible = (bool) ($row->statusKepegawaianMaster?->is_bpjs_eligible ?? false);
                $calc = $this->calculator->calculate([
                    'gaji_pokok' => $row->gaji_pokok,
                    'tunj_fungsional' => $row->tunj_fungsional,
                    'tunj_struktural' => $row->tunj_struktural,
                    'tunj_kos' => $row->tunj_kos,
                    'tunj_kehadiran' => $row->tunj_kehadiran,
                    'honor_kelebihan_mengajar' => $row->honor_kelebihan_mengajar,
                    'honor_bimbingan_penguji' => $row->honor_bimbingan_penguji,
                    'tunj_lain' => $row->tunj_lain,
                    'tunjangan_serdos' => $row->tunjangan_serdos,
                    'pph21' => $row->pph21,
                    'koperasi' => $row->koperasi,
                    'pinjaman_kasbon' => $row->pinjaman_kasbon,
                    'potongan_absensi' => 0,
                    'potongan_lain' => $row->potongan_lain,
                ], $isBpjsEligible, $params, $row->jenis_pegawai);

                $tanggalAcuan = $row->jenis_pegawai === 'DOSEN'
                    ? $row->tgl_perolehan_nidn?->format('Y-m-d')
                    : $row->tanggal_masuk?->format('Y-m-d');

                $tglMasukJad = $row->jenis_pegawai === 'DOSEN'
                    ? $row->tgl_masuk_jad?->format('Y-m-d')
                    : null;

                $clone = $row->replicate([
                    'periode',
                    'masa_kerja',
                    'masa_jad',
                    'rencana_peninjauan_gaji',
                    'created_by',
                    'updated_by',
                    'created_at',
                    'updated_at',
                    'deleted_at',
                ]);

                $clone->fill(array_merge([
                    'periode' => $targetPeriode,
                    'masa_kerja' => $tanggalAcuan ? $this->computeMasaKerja($tanggalAcuan, $targetPeriode) : '-',
                    'masa_jad' => $tglMasukJad ? $this->computeMasaKerja($tglMasukJad, $targetPeriode) : null,
                    'rencana_peninjauan_gaji' => null,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ], $calc));

                $clone->save();
                $existingNips[] = $row->nip_nik_yayasan;
                $copied++;
            }

            AuditLogger::record(
                "Menyalin data payroll dari periode {$sourcePeriode} ke {$targetPeriode}",
                'pegawai',
                null,
                "Disalin: {$copied} pegawai | Dilewati: {$skipped} pegawai",
                $actorId
            );

            return [
                'copied' => $copied,
                'skipped' => $skipped,
                'source' => $sourcePeriode,
                'target' => $targetPeriode,
            ];
        });
    }

    public function computeMasaKerja(string $tanggalAcuan, string $periodeCode): string
    {
        $mulai = Carbon::parse($tanggalAcuan)->startOfDay();
        $akhirPeriode = Carbon::createFromFormat('Y-m', $periodeCode)->endOfMonth()->startOfDay();

        if ($mulai->gt($akhirPeriode)) {
            return 'Belum mulai';
        }

        $diff = $mulai->diff($akhirPeriode);

        return "{$diff->y} thn {$diff->m} bln";
    }

    private function resolveJabatanStruktural(?array $list, ?string $text): ?string
    {
        if (! empty($list)) {
            $joined = implode(', ', array_unique(array_filter(array_map('trim', $list))));
            if ($joined !== '') {
                return mb_substr($joined, 0, 255);
            }
        }

        $clean = trim((string) $text);

        return $clean !== '' ? mb_substr($clean, 0, 255) : null;
    }

    private function normalizeNominalRows(array $rows): array
    {
        $normalized = [];

        foreach ($rows as $row) {
            $keterangan = trim((string) ($row['keterangan'] ?? ''));
            $nominalRaw = $row['nominal'] ?? null;
            $nominal = is_numeric($nominalRaw) ? round((float) $nominalRaw, 2) : 0.0;

            if ($keterangan === '' && $nominal <= 0) {
                continue;
            }

            $normalized[] = [
                'keterangan' => $keterangan !== '' ? $keterangan : 'Rincian',
                'nominal' => $nominal,
            ];
        }

        return $normalized;
    }

    private function normalizeSksRows(array $rows, float $tarifSks): array
    {
        $normalized = [];

        foreach ($rows as $row) {
            $keterangan = trim((string) ($row['keterangan'] ?? ''));
            $sks = is_numeric($row['sks'] ?? null) ? round((float) $row['sks'], 2) : 0.0;
            $nominalRaw = $row['nominal'] ?? null;
            $hasNominal = $nominalRaw !== null && $nominalRaw !== '' && is_numeric($nominalRaw) && (float) $nominalRaw > 0;

            if ($keterangan === '' && $sks <= 0 && ! $hasNominal) {
                continue;
            }

            $nominal = $hasNominal ? round((float) $nominalRaw, 2) : round($sks * $tarifSks, 2);

            $normalized[] = [
                'keterangan' => $keterangan !== '' ? $keterangan : 'Kelebihan Mengajar',
                'sks' => $sks,
                'nominal' => $nominal,
            ];
        }

        return $normalized;
    }
}