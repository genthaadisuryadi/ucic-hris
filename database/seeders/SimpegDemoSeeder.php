<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\DataPegawai;
use App\Models\MasterData;
use App\Models\User;
use App\Services\PayrollCalculator;
use App\Services\PegawaiWorkflow;
use App\Services\SalaryReviewService;
use Illuminate\Database\Seeder;

class SimpegDemoSeeder extends Seeder
{
    public function run(): void
    {
        $calculator = app(PayrollCalculator::class);
        $workflow = app(PegawaiWorkflow::class);
        $params = MasterData::getPayrollParameters();
        $actor = User::first();

        $master = fn (string $cat, string $code) => MasterData::where('category', $cat)->where('code', $code)->firstOrFail();

        $fti = $master('fakultas', 'FTI');
        $feb = $master('fakultas', 'FEB');
        $ti = $master('program_studi', 'TI');
        $si = $master('program_studi', 'SI');
        $mnj = $master('program_studi', 'MNJ');

        $unitIt = $master('unit', 'IT');
        $unitKeu = $master('unit', 'KEU');

        $stDtFull = $master('status_kepegawaian', 'DT_FULL');
        $stDlb = $master('status_kepegawaian', 'DLB');
        $stTetap = $master('status_kepegawaian', 'TETAP');
        $stKontrak = $master('status_kepegawaian', 'KONTRAK');

        $aktif = $master('status_keaktifan', 'AKTIF');
        $s1 = $master('jenjang_pendidikan', 'S1');
        $s2 = $master('jenjang_pendidikan', 'S2');
        $s3 = $master('jenjang_pendidikan', 'S3');

        $rows = [
            [
                'jenis_pegawai' => 'DOSEN',
                'nama' => 'Dr. Hendra Wijaya, M.Kom.',
                'nip_nik_yayasan' => 'UCIC-DSN-001',
                'nidn_nidk_nuptk' => '0412058501',
                'tgl_perolehan_nidn' => '2019-03-15',
                'tanggal_masuk' => '2018-09-01',
                'fakultas_master' => $fti,
                'prodi_master' => $ti,
                'status_kepegawaian_master' => $stDtFull,
                'jenjang_master' => $s3,
                'jabatan_fungsional' => 'Lektor Kepala',
                'tgl_masuk_jad' => '2023-02-01', // 45 bln dari 48 bln -> segera layak Guru Besar
                'pangkat_golongan' => 'Pembina (IV/a)',
                'jabatan_struktural' => 'Dekan, Kepala Laboratorium',
                'tugas_tambahan_fungsional' => 'Tim Akreditasi Institusi / Prodi',
                'jenis_sk' => 'SK Jabatan Struktural',
                'nomor_sk' => 'SK/UCIC/2024/041',
                'sk_mulai_tanggal' => '2024-12-20',
                'sk_selesai_tanggal' => '2026-12-20', // Akan habis 17 hari lagi
                'serdos' => 'Sudah',
                'tunjangan_serdos' => 3800000,
                'status_ptkp' => 'K/2',
                'npwp_nik' => '09.254.294.3-426.000',
                'gaji_pokok' => 6500000,
                'tunj_fungsional' => 2000000,
                'tunj_fungsional_rincian' => [['keterangan' => 'Tunjangan Lektor Kepala', 'nominal' => 2000000]],
                'tunj_struktural' => 2500000,
                'tunj_struktural_rincian' => [
                    ['keterangan' => 'Tunjangan Dekan FTI', 'nominal' => 2000000],
                    ['keterangan' => 'Rangkap Kepala Lab AI', 'nominal' => 500000],
                ],
                'tunj_kos' => 500000,
                'tunj_kehadiran' => 750000,
                'kelebihan_mengajar_sks' => 4,
                'kelebihan_mengajar_rincian' => [
                    ['keterangan' => 'Kecerdasan Buatan (Kelas Sore)', 'sks' => 2, 'nominal' => 300000],
                    ['keterangan' => 'Arsitektur Enterprise', 'sks' => 2, 'nominal' => 300000],
                ],
                'honor_kelebihan_mengajar' => 600000,
                'honor_bimbingan_penguji' => 850000,
                'honor_bimbingan_rincian' => [['keterangan' => 'Penguji Skripsi 5 Mahasiswa', 'nominal' => 850000]],
                'tunj_lain' => 300000,
                'pph21' => 525000,
                'koperasi' => 150000,
                'pinjaman_kasbon' => 0,
                'potongan_absensi' => 0,
                'potongan_lain' => 0,
                'nama_bank' => 'Bank Mandiri',
                'no_rekening' => '1340019283746',
                'atas_nama_rekening' => 'Hendra Wijaya',
                'sample_review' => [
                    'status' => SalaryReviewService::STATUS_DISETUJUI,
                    'gaji_pokok_saat_ini' => 6500000,
                    'gaji_pokok_usulan' => 7000000,
                    'tunjangan_saat_ini' => [
                        'tunjangan_jabatan' => 2500000,
                        'tunjangan_fungsional' => 2000000,
                        'tunjangan_kos' => 500000,
                        'tunjangan_kehadiran' => 750000,
                        'tunjangan_serdos' => 3800000,
                        'tunjangan_lainnya' => 300000,
                    ],
                    'tunjangan_usulan' => [
                        'tunjangan_jabatan' => 2750000,
                        'tunjangan_fungsional' => 2250000,
                        'tunjangan_kos' => 500000,
                        'tunjangan_kehadiran' => 750000,
                        'tunjangan_serdos' => 3800000,
                        'tunjangan_lainnya' => 300000,
                    ],
                    'total_penghasilan_saat_ini' => 17800000,
                    'total_penghasilan_usulan' => 18800000,
                    'selisih_penghasilan' => 1000000,
                    'persentase_perubahan' => 5.62,
                    'tanggal_berlaku' => '2026-12-01',
                    'alasan_peninjauan' => 'Penyesuaian kinerja & akreditasi Unggul FTI',
                    'catatan' => 'Disetujui rapat pimpinan yayasan untuk mulai Desember 2026.',
                    'tanggal_pengajuan' => '2026-11-20 09:30:00',
                    'tanggal_persetujuan' => '2026-11-25 14:15:00',
                    'tanggal_penerapan' => null,
                ],
                'sample_history' => [
                    [
                        'tanggal_penerapan' => '2026-01-05 10:00:00',
                        'tanggal_berlaku' => '2026-01-01',
                        'periode_berlaku' => '2026-01',
                        'gaji_pokok_lama' => 6000000,
                        'gaji_pokok_baru' => 6500000,
                        'total_lama' => 17000000,
                        'total_baru' => 17800000,
                        'selisih' => 800000,
                        'persentase' => 4.71,
                        'alasan' => 'Penyesuaian berkala tahunan 2026',
                    ],
                ],
            ],
            [
                'jenis_pegawai' => 'DOSEN',
                'nama' => 'Siti Rahmawati, M.T.',
                'nip_nik_yayasan' => 'UCIC-DSN-002',
                'nidn_nidk_nuptk' => '0421089102',
                'tgl_perolehan_nidn' => '2021-08-10',
                'tanggal_masuk' => '2021-02-01',
                'fakultas_master' => $fti,
                'prodi_master' => $si,
                'status_kepegawaian_master' => $stDtFull,
                'jenjang_master' => $s2,
                'jabatan_fungsional' => 'Lektor',
                'tgl_masuk_jad' => '2023-06-01', // 41 bln dari 36 bln -> sudah layak naik Lektor Kepala
                'pangkat_golongan' => 'Penata (III/c)',
                'jabatan_struktural' => 'Ketua Program Studi',
                'tugas_tambahan_fungsional' => 'Gugus Penjaminan Mutu (GPM)',
                'jenis_sk' => 'SK Jabatan Struktural',
                'nomor_sk' => 'SK/UCIC/2024/118',
                'sk_mulai_tanggal' => '2024-11-25',
                'sk_selesai_tanggal' => '2026-11-25', // Sudah habis 8 hari lalu
                'serdos' => 'Sudah',
                'tunjangan_serdos' => 3100000,
                'status_ptkp' => 'K/1',
                'npwp_nik' => '45.128.993.1-426.000',
                'gaji_pokok' => 5200000,
                'tunj_fungsional' => 1250000,
                'tunj_struktural' => 1750000,
                'tunj_kos' => 400000,
                'tunj_kehadiran' => 700000,
                'kelebihan_mengajar_sks' => 3,
                'kelebihan_mengajar_rincian' => [
                    ['keterangan' => 'Audit Sistem Informasi', 'sks' => 3, 'nominal' => 450000],
                ],
                'honor_kelebihan_mengajar' => 450000,
                'honor_bimbingan_penguji' => 600000,
                'tunj_lain' => 0,
                'pph21' => 280000,
                'koperasi' => 100000,
                'pinjaman_kasbon' => 250000,
                'potongan_absensi' => 0,
                'potongan_lain' => 0,
                'nama_bank' => 'BCA',
                'no_rekening' => '1345098712',
                'atas_nama_rekening' => 'Siti Rahmawati',
                'sample_review' => [
                    'status' => SalaryReviewService::STATUS_DIAJUKAN,
                    'gaji_pokok_saat_ini' => 5200000,
                    'gaji_pokok_usulan' => 5600000,
                    'tunjangan_saat_ini' => [
                        'tunjangan_jabatan' => 1750000,
                        'tunjangan_fungsional' => 1250000,
                        'tunjangan_kos' => 400000,
                        'tunjangan_kehadiran' => 700000,
                        'tunjangan_serdos' => 3100000,
                        'tunjangan_lainnya' => 0,
                    ],
                    'tunjangan_usulan' => [
                        'tunjangan_jabatan' => 2000000,
                        'tunjangan_fungsional' => 1250000,
                        'tunjangan_kos' => 400000,
                        'tunjangan_kehadiran' => 700000,
                        'tunjangan_serdos' => 3100000,
                        'tunjangan_lainnya' => 200000,
                    ],
                    'total_penghasilan_saat_ini' => 13450000,
                    'total_penghasilan_usulan' => 14300000,
                    'selisih_penghasilan' => 850000,
                    'persentase_perubahan' => 6.32,
                    'tanggal_berlaku' => '2027-01-01',
                    'alasan_peninjauan' => 'Kenaikan JAD Lektor & penambahan beban GPM',
                    'catatan' => 'Menunggu persetujuan akhir Rektor & Yayasan.',
                    'tanggal_pengajuan' => '2026-11-28 11:00:00',
                    'tanggal_persetujuan' => null,
                    'tanggal_penerapan' => null,
                ],
            ],
            [
                'jenis_pegawai' => 'DOSEN',
                'nama' => 'Budi Santoso, S.E., M.M.',
                'nip_nik_yayasan' => 'UCIC-DSN-003',
                'nidn_nidk_nuptk' => '0409118803',
                'tgl_perolehan_nidn' => '2024-01-20',
                'tanggal_masuk' => '2023-08-15',
                'fakultas_master' => $feb,
                'prodi_master' => $mnj,
                'status_kepegawaian_master' => $stDlb,
                'jenjang_master' => $s2,
                'jabatan_fungsional' => 'Asisten Ahli',
                'tgl_masuk_jad' => '2024-02-01', // 33 bln dari 36 bln -> sisa 3 bln menuju Lektor
                'pangkat_golongan' => 'Penata Muda Tk. I (III/b)',
                'jabatan_struktural' => null,
                'tugas_tambahan_fungsional' => null,
                'jenis_sk' => 'SK Pengangkatan Pegawai',
                'nomor_sk' => 'SK/UCIC/2023/209',
                'sk_mulai_tanggal' => null,
                'sk_selesai_tanggal' => null,
                'serdos' => 'Belum',
                'tunjangan_serdos' => 0,
                'status_ptkp' => 'TK/0',
                'npwp_nik' => '72.441.102.8-426.000',
                'gaji_pokok' => 3200000,
                'tunj_fungsional' => 500000,
                'tunj_struktural' => 0,
                'tunj_kos' => 0,
                'tunj_kehadiran' => 450000,
                'kelebihan_mengajar_sks' => 6,
                'kelebihan_mengajar_rincian' => [
                    ['keterangan' => 'Manajemen Strategis (2 Kelas)', 'sks' => 6, 'nominal' => 900000],
                ],
                'honor_kelebihan_mengajar' => 900000,
                'honor_bimbingan_penguji' => 350000,
                'tunj_lain' => 0,
                'pph21' => 115000,
                'koperasi' => 0,
                'pinjaman_kasbon' => 0,
                'potongan_absensi' => 50000,
                'potongan_lain' => 0,
                'nama_bank' => 'BNI',
                'no_rekening' => '0884123987',
                'atas_nama_rekening' => 'Budi Santoso',
            ],
            [
                'jenis_pegawai' => 'TENDIK',
                'nama' => 'Rizky Pratama, S.Kom.',
                'nip_nik_yayasan' => 'UCIC-TDK-001',
                'tanggal_masuk' => '2022-04-01',
                'unit_master' => $unitIt,
                'status_kepegawaian_master' => $stTetap,
                'jenjang_master' => $s1,
                'jabatan_struktural' => 'Staf',
                'tugas_tambahan_fungsional' => 'Koordinator AI Center & Riset',
                'jenis_sk' => 'SK Pengangkatan Pegawai',
                'nomor_sk' => 'SK/UCIC/2022/087',
                'sk_mulai_tanggal' => '2025-07-01',
                'sk_selesai_tanggal' => '2027-07-01', // Masih lama
                'status_ptkp' => 'TK/0',
                'npwp_nik' => '81.339.420.5-426.000',
                'gaji_pokok' => 4200000,
                'tunj_fungsional' => 400000,
                'tunj_struktural' => 0,
                'tunj_kos' => 350000,
                'tunj_kehadiran' => 650000,
                'tunj_lain' => 500000,
                'tunj_lain_rincian' => [['keterangan' => 'Insentif Maintenance Server & AI Lab', 'nominal' => 500000]],
                'pph21' => 95000,
                'koperasi' => 100000,
                'pinjaman_kasbon' => 0,
                'potongan_absensi' => 0,
                'potongan_lain' => 0,
                'nama_bank' => 'BCA',
                'no_rekening' => '1349981203',
                'atas_nama_rekening' => 'Rizky Pratama',
                'sample_review' => [
                    'status' => SalaryReviewService::STATUS_DRAFT,
                    'gaji_pokok_saat_ini' => 4200000,
                    'gaji_pokok_usulan' => 4600000,
                    'tunjangan_saat_ini' => [
                        'tunjangan_jabatan' => 0,
                        'tunjangan_fungsional' => 400000,
                        'tunjangan_kos' => 350000,
                        'tunjangan_kehadiran' => 650000,
                        'tunjangan_serdos' => 0,
                        'tunjangan_lainnya' => 500000,
                    ],
                    'tunjangan_usulan' => [
                        'tunjangan_jabatan' => 300000,
                        'tunjangan_fungsional' => 500000,
                        'tunjangan_kos' => 350000,
                        'tunjangan_kehadiran' => 650000,
                        'tunjangan_serdos' => 0,
                        'tunjangan_lainnya' => 500000,
                    ],
                    'total_penghasilan_saat_ini' => 6100000,
                    'total_penghasilan_usulan' => 6900000,
                    'selisih_penghasilan' => 800000,
                    'persentase_perubahan' => 13.11,
                    'tanggal_berlaku' => '2027-01-01',
                    'alasan_peninjauan' => 'Penyesuaian tugas tambahan pengelolaan AI Center',
                    'catatan' => 'Draft awal dari Bagian SDM.',
                    'tanggal_pengajuan' => null,
                    'tanggal_persetujuan' => null,
                    'tanggal_penerapan' => null,
                ],
            ],
            [
                'jenis_pegawai' => 'TENDIK',
                'nama' => 'Dewi Lestari, S.Ak.',
                'nip_nik_yayasan' => 'UCIC-TDK-002',
                'tanggal_masuk' => '2020-01-10',
                'unit_master' => $unitKeu,
                'status_kepegawaian_master' => $stKontrak,
                'jenjang_master' => $s1,
                'jabatan_struktural' => 'Kepala Bagian',
                'tugas_tambahan_fungsional' => null,
                'jenis_sk' => 'SK Jabatan Struktural',
                'nomor_sk' => 'SK/UCIC/2025/019',
                'sk_mulai_tanggal' => '2025-01-15',
                'sk_selesai_tanggal' => '2027-01-15', // Akan habis 43 hari lagi
                'status_ptkp' => 'K/0',
                'npwp_nik' => '63.991.772.4-426.000',
                'gaji_pokok' => 4800000,
                'tunj_fungsional' => 500000,
                'tunj_struktural' => 1000000,
                'tunj_kos' => 350000,
                'tunj_kehadiran' => 700000,
                'tunj_lain' => 250000,
                'pph21' => 145000,
                'koperasi' => 150000,
                'pinjaman_kasbon' => 0,
                'potongan_absensi' => 0,
                'potongan_lain' => 0,
                'nama_bank' => 'Bank Mandiri',
                'no_rekening' => '1340099182736',
                'atas_nama_rekening' => 'Dewi Lestari',
                'sample_history' => [
                    [
                        'tanggal_penerapan' => '2026-10-01 08:30:00',
                        'tanggal_berlaku' => '2026-10-01',
                        'periode_berlaku' => '2026-10',
                        'gaji_pokok_lama' => 4500000,
                        'gaji_pokok_baru' => 4800000,
                        'total_lama' => 7200000,
                        'total_baru' => 7600000,
                        'selisih' => 400000,
                        'persentase' => 5.56,
                        'alasan' => 'Promosi Kepala Bagian Keuangan',
                    ],
                ],
            ],
        ];

        foreach (['2026-10', '2026-11'] as $idx => $periodeCode) {
            foreach ($rows as $row) {
                $isDosen = $row['jenis_pegawai'] === 'DOSEN';
                $tunjKehadiran = $idx === 0 ? max(0, $row['tunj_kehadiran'] - 50000) : $row['tunj_kehadiran'];
                $honorBimbingan = $isDosen ? ($idx === 0 ? max(0, ($row['honor_bimbingan_penguji'] ?? 0) - 150000) : ($row['honor_bimbingan_penguji'] ?? 0)) : 0;

                $tanggalAcuan = $isDosen ? $row['tgl_perolehan_nidn'] : $row['tanggal_masuk'];
                $masaKerja = $workflow->computeMasaKerja($tanggalAcuan, $periodeCode);
                $tglMasukJad = $isDosen ? ($row['tgl_masuk_jad'] ?? null) : null;
                $masaJad = $tglMasukJad ? $workflow->computeMasaKerja($tglMasukJad, $periodeCode) : null;

                $calc = $calculator->calculate([
                    'gaji_pokok' => $row['gaji_pokok'],
                    'tunj_fungsional' => $row['tunj_fungsional'],
                    'tunj_struktural' => $row['tunj_struktural'],
                    'tunj_kos' => $row['tunj_kos'],
                    'tunj_kehadiran' => $tunjKehadiran,
                    'honor_kelebihan_mengajar' => $row['honor_kelebihan_mengajar'] ?? 0,
                    'honor_bimbingan_penguji' => $honorBimbingan,
                    'tunj_lain' => $row['tunj_lain'],
                    'tunjangan_serdos' => $row['tunjangan_serdos'] ?? 0,
                    'pph21' => $row['pph21'],
                    'koperasi' => $row['koperasi'],
                    'pinjaman_kasbon' => $row['pinjaman_kasbon'],
                    'potongan_absensi' => $row['potongan_absensi'],
                    'potongan_lain' => $row['potongan_lain'],
                ], (bool) $row['status_kepegawaian_master']->is_bpjs_eligible, $params, $row['jenis_pegawai']);

                DataPegawai::updateOrCreate(
                    [
                        'periode' => $periodeCode,
                        'nip_nik_yayasan' => $row['nip_nik_yayasan'],
                    ],
                    array_merge([
                        'jenis_pegawai' => $row['jenis_pegawai'],
                        'nama' => $row['nama'],
                        'nidn_nidk_nuptk' => $isDosen ? ($row['nidn_nidk_nuptk'] ?? null) : null,
                        'tanggal_masuk' => $row['tanggal_masuk'] ?? null,
                        'tgl_perolehan_nidn' => $isDosen ? ($row['tgl_perolehan_nidn'] ?? null) : null,
                        'masa_kerja' => $masaKerja,
                        'unit_master_id' => $isDosen ? null : $row['unit_master']->id,
                        'unit' => $isDosen ? null : $row['unit_master']->name,
                        'fakultas_master_id' => $isDosen ? $row['fakultas_master']->id : null,
                        'fakultas' => $isDosen ? $row['fakultas_master']->name : null,
                        'program_studi_master_id' => $isDosen ? $row['prodi_master']->id : null,
                        'program_studi' => $isDosen ? $row['prodi_master']->name : null,
                        'status_kepegawaian_master_id' => $row['status_kepegawaian_master']->id,
                        'status_kepegawaian' => $row['status_kepegawaian_master']->name,
                        'status_keaktifan_master_id' => $aktif->id,
                        'status_keaktifan' => $aktif->name,
                        'jenjang_pendidikan_master_id' => $row['jenjang_master']->id,
                        'jenjang_pendidikan' => $row['jenjang_master']->name,
                        'jabatan_fungsional' => $isDosen ? ($row['jabatan_fungsional'] ?? null) : null,
                        'tgl_masuk_jad' => $tglMasukJad,
                        'masa_jad' => $masaJad,
                        'pangkat_golongan' => $isDosen ? ($row['pangkat_golongan'] ?? null) : null,
                        'jabatan_struktural' => $row['jabatan_struktural'] ?? null,
                        'tugas_tambahan_fungsional' => $row['tugas_tambahan_fungsional'] ?? null,
                        'jenis_sk' => $row['jenis_sk'] ?? null,
                        'nomor_sk' => $row['nomor_sk'] ?? null,
                        'sk_mulai_tanggal' => $row['sk_mulai_tanggal'] ?? null,
                        'sk_selesai_tanggal' => $row['sk_selesai_tanggal'] ?? null,
                        'serdos' => $isDosen ? ($row['serdos'] ?? 'Belum') : null,
                        'status_ptkp' => $row['status_ptkp'] ?? null,
                        'npwp_nik' => $row['npwp_nik'] ?? null,
                        'kelebihan_mengajar_sks' => $isDosen ? ($row['kelebihan_mengajar_sks'] ?? 0) : 0,
                        'tunj_fungsional_rincian' => $row['tunj_fungsional_rincian'] ?? null,
                        'tunj_struktural_rincian' => $row['tunj_struktural_rincian'] ?? null,
                        'kelebihan_mengajar_rincian' => $isDosen ? ($row['kelebihan_mengajar_rincian'] ?? null) : null,
                        'honor_kelebihan_rincian' => null,
                        'honor_bimbingan_rincian' => $isDosen ? ($row['honor_bimbingan_rincian'] ?? null) : null,
                        'tunj_lain_rincian' => $row['tunj_lain_rincian'] ?? null,
                        'nama_bank' => $row['nama_bank'],
                        'no_rekening' => $row['no_rekening'],
                        'atas_nama_rekening' => $row['atas_nama_rekening'],
                        'rencana_peninjauan_gaji' => $idx === 1 ? ($row['sample_review'] ?? null) : null,
                        'histori_kenaikan_gaji' => $row['sample_history'] ?? null,
                        'created_by' => $actor?->id,
                        'updated_by' => $actor?->id,
                    ], $calc)
                );
            }
        }

        if ($actor) {
            AuditLog::create([
                'user_id' => $actor->id,
                'activity' => 'Inisialisasi data demo UCIC HRIS (JAD Standar Bulan & Monitoring SK Struktural)',
                'module' => 'pegawai',
                'details' => 'Seeded 10 record payroll + acuan JAD + sampel SK struktural akan habis',
                'ip_address' => '127.0.0.1',
            ]);
        }
    }
}