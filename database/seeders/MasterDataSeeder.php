<?php

namespace Database\Seeders;

use App\Models\MasterData;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Fakultas & Program Studi
        $fti = MasterData::updateOrCreate(
            ['category' => 'fakultas', 'code' => 'FTI'],
            ['name' => 'Fakultas Teknologi Informasi', 'is_active' => true]
        );
        $feb = MasterData::updateOrCreate(
            ['category' => 'fakultas', 'code' => 'FEB'],
            ['name' => 'Fakultas Ekonomi dan Bisnis', 'is_active' => true]
        );

        foreach ([
            ['parent_id' => $fti->id, 'code' => 'TI', 'name' => 'Teknik Informatika'],
            ['parent_id' => $fti->id, 'code' => 'SI', 'name' => 'Sistem Informasi'],
            ['parent_id' => $fti->id, 'code' => 'DKV', 'name' => 'Desain Komunikasi Visual'],
            ['parent_id' => $fti->id, 'code' => 'MI', 'name' => 'Manajemen Informatika'],
            ['parent_id' => $feb->id, 'code' => 'MNJ', 'name' => 'Manajemen'],
            ['parent_id' => $feb->id, 'code' => 'AKT', 'name' => 'Akuntansi'],
            ['parent_id' => $feb->id, 'code' => 'BD', 'name' => 'Bisnis Digital'],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'program_studi', 'code' => $item['code']],
                ['parent_id' => $item['parent_id'], 'name' => $item['name'], 'is_active' => true]
            );
        }

        // 2. Unit Kerja
        foreach ([
            ['code' => 'BAU', 'name' => 'Biro Administrasi Umum'],
            ['code' => 'BAAK', 'name' => 'Biro Administrasi Akademik & Kemahasiswaan'],
            ['code' => 'KEU', 'name' => 'Bagian Keuangan & SDM'],
            ['code' => 'IT', 'name' => 'Unit IT Support & AI Center'],
            ['code' => 'PERPUS', 'name' => 'Perpustakaan'],
            ['code' => 'PMB', 'name' => 'Marketing & PMB'],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'unit', 'code' => $item['code']],
                ['name' => $item['name'], 'is_active' => true]
            );
        }

        // 3. Status Kepegawaian
        foreach ([
            ['code' => 'DT_FULL', 'name' => 'DT FULL', 'is_bpjs_eligible' => true],
            ['code' => 'DTK', 'name' => 'DTK', 'is_bpjs_eligible' => true],
            ['code' => 'TETAP', 'name' => 'TETAP', 'is_bpjs_eligible' => true],
            ['code' => 'KONTRAK', 'name' => 'KONTRAK', 'is_bpjs_eligible' => true],
            ['code' => 'PERCOBAAN', 'name' => 'PERCOBAAN', 'is_bpjs_eligible' => true],
            ['code' => 'DLB', 'name' => 'DLB (HB)', 'is_bpjs_eligible' => false],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'status_kepegawaian', 'code' => $item['code']],
                ['name' => $item['name'], 'is_bpjs_eligible' => $item['is_bpjs_eligible'], 'is_active' => true]
            );
        }

        // 4. Status Keaktifan
        foreach ([
            ['code' => 'AKTIF', 'name' => 'Aktif'],
            ['code' => 'TUGAS_BELAJAR', 'name' => 'Tugas Belajar'],
            ['code' => 'CUTI', 'name' => 'Cuti'],
            ['code' => 'NONAKTIF', 'name' => 'Nonaktif'],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'status_keaktifan', 'code' => $item['code']],
                ['name' => $item['name'], 'is_active' => true]
            );
        }

        // 5. Jenjang Pendidikan
        foreach (['SMA', 'D3', 'S1', 'S2', 'S3'] as $jenjang) {
            MasterData::updateOrCreate(
                ['category' => 'jenjang_pendidikan', 'code' => $jenjang],
                ['name' => $jenjang, 'is_active' => true]
            );
        }

        // 6. Jabatan Akademik Dosen (JAD) + Standar Acuan Bulan & Pengingat Hari
        foreach ([
            ['code' => 'TP', 'name' => 'Tenaga Pengajar', 'durasi_bulan' => 12, 'peringatan_hari' => 30, 'description' => 'Target kenaikan berikutnya: Asisten Ahli'],
            ['code' => 'AA', 'name' => 'Asisten Ahli', 'durasi_bulan' => 36, 'peringatan_hari' => 30, 'description' => 'Standar 36 bulan (3 tahun) menuju Lektor'],
            ['code' => 'L', 'name' => 'Lektor', 'durasi_bulan' => 36, 'peringatan_hari' => 30, 'description' => 'Standar 36 bulan (3 tahun) menuju Lektor Kepala'],
            ['code' => 'LK', 'name' => 'Lektor Kepala', 'durasi_bulan' => 48, 'peringatan_hari' => 30, 'description' => 'Standar 48 bulan (4 tahun) menuju Guru Besar'],
            ['code' => 'GB', 'name' => 'Guru Besar', 'durasi_bulan' => null, 'peringatan_hari' => null, 'description' => 'Jenjang Jabatan Akademik Puncak'],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'jabatan_fungsional', 'code' => $item['code']],
                [
                    'name' => $item['name'],
                    'durasi_bulan' => $item['durasi_bulan'],
                    'peringatan_hari' => $item['peringatan_hari'],
                    'description' => $item['description'],
                    'is_active' => true,
                ]
            );
        }

        // 7. Pangkat / Golongan
        foreach ([
            ['code' => 'III_A', 'name' => 'Penata Muda (III/a)'],
            ['code' => 'III_B', 'name' => 'Penata Muda Tk. I (III/b)'],
            ['code' => 'III_C', 'name' => 'Penata (III/c)'],
            ['code' => 'III_D', 'name' => 'Penata Tk. I (III/d)'],
            ['code' => 'IV_A', 'name' => 'Pembina (IV/a)'],
            ['code' => 'IV_B', 'name' => 'Pembina Tk. I (IV/b)'],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'pangkat_golongan', 'code' => $item['code']],
                ['name' => $item['name'], 'is_active' => true]
            );
        }

        // 8. Jabatan Struktural
        foreach ([
            ['code' => 'REKTOR', 'name' => 'Rektor'],
            ['code' => 'WAREK', 'name' => 'Wakil Rektor'],
            ['code' => 'DEKAN', 'name' => 'Dekan'],
            ['code' => 'KAPRODI', 'name' => 'Ketua Program Studi'],
            ['code' => 'KABAG', 'name' => 'Kepala Bagian'],
            ['code' => 'KALAB', 'name' => 'Kepala Laboratorium'],
            ['code' => 'STAFF', 'name' => 'Staf'],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'jabatan_struktural', 'code' => $item['code']],
                ['name' => $item['name'], 'is_active' => true]
            );
        }

        // 9. Tugas Tambahan Fungsional
        foreach ([
            ['code' => 'PEMBINA_UKM', 'name' => 'Pembina UKM & Kemahasiswaan'],
            ['code' => 'TIM_AKREDITASI', 'name' => 'Tim Akreditasi Institusi / Prodi'],
            ['code' => 'KOORD_PKL', 'name' => 'Koordinator Kerja Praktik & Skripsi'],
            ['code' => 'GUGUS_MUTU', 'name' => 'Gugus Penjaminan Mutu (GPM)'],
            ['code' => 'PIC_AI_CENTER', 'name' => 'Koordinator AI Center & Riset'],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'tugas_tambahan_fungsional', 'code' => $item['code']],
                ['name' => $item['name'], 'is_active' => true]
            );
        }

        // 10. Komponen Penggajian
        foreach ([
            ['code' => 'GAJI_POKOK', 'name' => 'Gaji Pokok', 'description' => 'Penghasilan Internal (CIC)'],
            ['code' => 'TUNJ_FUNGSIONAL', 'name' => 'Tunjangan Fungsional', 'description' => 'Penghasilan Internal (CIC)'],
            ['code' => 'TUNJ_STRUKTURAL', 'name' => 'Tunjangan Struktural', 'description' => 'Penghasilan Internal (CIC)'],
            ['code' => 'TUNJ_KOS', 'name' => 'Tunjangan Kos / Transport', 'description' => 'Penghasilan Internal (CIC)'],
            ['code' => 'TUNJ_KEHADIRAN', 'name' => 'Tunjangan Kehadiran', 'description' => 'Penghasilan Internal (CIC)'],
            ['code' => 'TUNJ_SERDOS', 'name' => 'Tunjangan SERDOS', 'description' => 'Penghasilan SERDOS (Khusus Dosen)'],
            ['code' => 'HONOR_SKS', 'name' => 'Honor Kelebihan Mengajar SKS', 'description' => 'Penghasilan Internal (Khusus Dosen)'],
            ['code' => 'HONOR_BIMBINGAN', 'name' => 'Honor Bimbingan & Penguji', 'description' => 'Penghasilan Internal (Khusus Dosen)'],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'komponen_penggajian', 'code' => $item['code']],
                ['name' => $item['name'], 'description' => $item['description'], 'is_active' => true]
            );
        }

        // 11. Jenis SK
        foreach ([
            ['code' => 'SK_PENGANGKATAN', 'name' => 'SK Pengangkatan Pegawai'],
            ['code' => 'SK_STRUKTURAL', 'name' => 'SK Jabatan Struktural'],
            ['code' => 'SK_KENAIKAN_GAJI', 'name' => 'SK Penyesuaian / Kenaikan Gaji'],
            ['code' => 'SK_TUGAS_TAMBAHAN', 'name' => 'SK Tugas Tambahan Fungsional'],
            ['code' => 'SK_SERDOS', 'name' => 'SK Sertifikasi Dosen (SERDOS)'],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'jenis_sk', 'code' => $item['code']],
                ['name' => $item['name'], 'is_active' => true]
            );
        }

        // 12. Parameter Tarif & Sistem
        foreach ([
            ['code' => 'periode_aktif', 'name' => 'Periode Penggajian Aktif (YYYY-MM)', 'description' => '2026-11'],
            ['code' => 'bpjs_kes_karyawan', 'name' => 'BPJS Kesehatan Karyawan (%)', 'description' => '1'],
            ['code' => 'bpjs_kes_yayasan', 'name' => 'BPJS Kesehatan Yayasan (%)', 'description' => '4'],
            ['code' => 'jht_karyawan', 'name' => 'BPJS JHT Karyawan (%)', 'description' => '2'],
            ['code' => 'jht_yayasan', 'name' => 'BPJS JHT Yayasan (%)', 'description' => '3.7'],
            ['code' => 'jp_karyawan', 'name' => 'BPJS JP Karyawan (%)', 'description' => '1'],
            ['code' => 'jp_yayasan', 'name' => 'BPJS JP Yayasan (%)', 'description' => '2'],
            ['code' => 'jkk_yayasan', 'name' => 'BPJS JKK Yayasan (%)', 'description' => '0.24'],
            ['code' => 'jkm_yayasan', 'name' => 'BPJS JKM Yayasan (%)', 'description' => '0.3'],
            ['code' => 'tarif_sks_kelebihan', 'name' => 'Tarif SKS Kelebihan Mengajar (Rp)', 'description' => '150000'],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'parameter', 'code' => $item['code']],
                ['name' => $item['name'], 'description' => $item['description'], 'is_active' => true]
            );
        }
    }
}