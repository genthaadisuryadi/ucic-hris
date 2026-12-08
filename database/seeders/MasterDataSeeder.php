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
            ['name' => 'Fakultas Teknologi Informasi', 'priority' => 1, 'is_active' => true]
        );
        $feb = MasterData::updateOrCreate(
            ['category' => 'fakultas', 'code' => 'FEB'],
            ['name' => 'Fakultas Ekonomi dan Bisnis', 'priority' => 2, 'is_active' => true]
        );

        foreach ([
            ['parent_id' => $fti->id, 'code' => 'TI', 'name' => 'Teknik Informatika', 'priority' => 1],
            ['parent_id' => $fti->id, 'code' => 'SI', 'name' => 'Sistem Informasi', 'priority' => 2],
            ['parent_id' => $fti->id, 'code' => 'DKV', 'name' => 'Desain Komunikasi Visual', 'priority' => 3],
            ['parent_id' => $fti->id, 'code' => 'MI', 'name' => 'Manajemen Informatika', 'priority' => 4],
            ['parent_id' => $feb->id, 'code' => 'MNJ', 'name' => 'Manajemen', 'priority' => 5],
            ['parent_id' => $feb->id, 'code' => 'AKT', 'name' => 'Akuntansi', 'priority' => 6],
            ['parent_id' => $feb->id, 'code' => 'BD', 'name' => 'Bisnis Digital', 'priority' => 7],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'program_studi', 'code' => $item['code']],
                [
                    'parent_id' => $item['parent_id'],
                    'name' => $item['name'],
                    'priority' => $item['priority'],
                    'is_active' => true,
                ]
            );
        }

        // 2. Unit Kerja
        foreach ([
            ['code' => 'BAU', 'name' => 'Biro Administrasi Umum', 'priority' => 1],
            ['code' => 'BAAK', 'name' => 'Biro Administrasi Akademik & Kemahasiswaan', 'priority' => 2],
            ['code' => 'KEU', 'name' => 'Bagian Keuangan & SDM', 'priority' => 3],
            ['code' => 'IT', 'name' => 'Unit IT Support & AI Center', 'priority' => 4],
            ['code' => 'PERPUS', 'name' => 'Perpustakaan', 'priority' => 5],
            ['code' => 'PMB', 'name' => 'Marketing & PMB', 'priority' => 6],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'unit', 'code' => $item['code']],
                ['name' => $item['name'], 'priority' => $item['priority'], 'is_active' => true]
            );
        }

        // 3. Status Kepegawaian
        foreach ([
            ['code' => 'DT_FULL', 'name' => 'DT FULL', 'priority' => 1, 'is_bpjs_eligible' => true],
            ['code' => 'DTK', 'name' => 'DTK', 'priority' => 2, 'is_bpjs_eligible' => true],
            ['code' => 'TETAP', 'name' => 'TETAP', 'priority' => 3, 'is_bpjs_eligible' => true],
            ['code' => 'KONTRAK', 'name' => 'KONTRAK', 'priority' => 4, 'is_bpjs_eligible' => true],
            ['code' => 'PERCOBAAN', 'name' => 'PERCOBAAN', 'priority' => 5, 'is_bpjs_eligible' => true],
            ['code' => 'DLB', 'name' => 'DLB (HB)', 'priority' => 6, 'is_bpjs_eligible' => false],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'status_kepegawaian', 'code' => $item['code']],
                [
                    'name' => $item['name'],
                    'priority' => $item['priority'],
                    'is_bpjs_eligible' => $item['is_bpjs_eligible'],
                    'is_active' => true,
                ]
            );
        }

        // 4. Status Keaktifan
        foreach ([
            ['code' => 'AKTIF', 'name' => 'Aktif', 'priority' => 1],
            ['code' => 'TUGAS_BELAJAR', 'name' => 'Tugas Belajar', 'priority' => 2],
            ['code' => 'CUTI', 'name' => 'Cuti', 'priority' => 3],
            ['code' => 'NONAKTIF', 'name' => 'Nonaktif', 'priority' => 4],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'status_keaktifan', 'code' => $item['code']],
                ['name' => $item['name'], 'priority' => $item['priority'], 'is_active' => true]
            );
        }

        // 5. Jenjang Pendidikan (1 = tertinggi: S3)
        foreach ([
            ['code' => 'S3', 'name' => 'S3', 'priority' => 1],
            ['code' => 'S2', 'name' => 'S2', 'priority' => 2],
            ['code' => 'S1', 'name' => 'S1', 'priority' => 3],
            ['code' => 'D3', 'name' => 'D3', 'priority' => 4],
            ['code' => 'SMA', 'name' => 'SMA', 'priority' => 5],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'jenjang_pendidikan', 'code' => $item['code']],
                ['name' => $item['name'], 'priority' => $item['priority'], 'is_active' => true]
            );
        }

        // 6. Jabatan Akademik Dosen (JAD) — 1 = tertinggi (Guru Besar)
        foreach ([
            ['code' => 'GB', 'name' => 'Guru Besar', 'priority' => 1, 'durasi_bulan' => null, 'peringatan_hari' => null, 'description' => 'Jenjang Jabatan Akademik Puncak'],
            ['code' => 'LK', 'name' => 'Lektor Kepala', 'priority' => 2, 'durasi_bulan' => 48, 'peringatan_hari' => 30, 'description' => 'Standar 48 bulan (4 tahun) menuju Guru Besar'],
            ['code' => 'L', 'name' => 'Lektor', 'priority' => 3, 'durasi_bulan' => 36, 'peringatan_hari' => 30, 'description' => 'Standar 36 bulan (3 tahun) menuju Lektor Kepala'],
            ['code' => 'AA', 'name' => 'Asisten Ahli', 'priority' => 4, 'durasi_bulan' => 36, 'peringatan_hari' => 30, 'description' => 'Standar 36 bulan (3 tahun) menuju Lektor'],
            ['code' => 'TP', 'name' => 'Tenaga Pengajar', 'priority' => 5, 'durasi_bulan' => 12, 'peringatan_hari' => 30, 'description' => 'Target kenaikan berikutnya: Asisten Ahli'],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'jabatan_fungsional', 'code' => $item['code']],
                [
                    'name' => $item['name'],
                    'priority' => $item['priority'],
                    'durasi_bulan' => $item['durasi_bulan'],
                    'peringatan_hari' => $item['peringatan_hari'],
                    'description' => $item['description'],
                    'is_active' => true,
                ]
            );
        }

        // 7. Pangkat / Golongan — 1 = tertinggi (IV/b)
        foreach ([
            ['code' => 'IV_B', 'name' => 'Pembina Tk. I (IV/b)', 'priority' => 1],
            ['code' => 'IV_A', 'name' => 'Pembina (IV/a)', 'priority' => 2],
            ['code' => 'III_D', 'name' => 'Penata Tk. I (III/d)', 'priority' => 3],
            ['code' => 'III_C', 'name' => 'Penata (III/c)', 'priority' => 4],
            ['code' => 'III_B', 'name' => 'Penata Muda Tk. I (III/b)', 'priority' => 5],
            ['code' => 'III_A', 'name' => 'Penata Muda (III/a)', 'priority' => 6],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'pangkat_golongan', 'code' => $item['code']],
                ['name' => $item['name'], 'priority' => $item['priority'], 'is_active' => true]
            );
        }

        // 8. Jabatan Struktural — 1 = tertinggi (Rektor)
        foreach ([
            ['code' => 'REKTOR', 'name' => 'Rektor', 'priority' => 1],
            ['code' => 'WAREK', 'name' => 'Wakil Rektor', 'priority' => 2],
            ['code' => 'DEKAN', 'name' => 'Dekan', 'priority' => 3],
            ['code' => 'KAPRODI', 'name' => 'Ketua Program Studi', 'priority' => 4],
            ['code' => 'KABAG', 'name' => 'Kepala Bagian', 'priority' => 5],
            ['code' => 'KALAB', 'name' => 'Kepala Laboratorium', 'priority' => 6],
            ['code' => 'STAFF', 'name' => 'Staf', 'priority' => 7],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'jabatan_struktural', 'code' => $item['code']],
                ['name' => $item['name'], 'priority' => $item['priority'], 'is_active' => true]
            );
        }

        // 9. Tugas Tambahan Fungsional
        foreach ([
            ['code' => 'PEMBINA_UKM', 'name' => 'Pembina UKM & Kemahasiswaan', 'priority' => 1],
            ['code' => 'TIM_AKREDITASI', 'name' => 'Tim Akreditasi Institusi / Prodi', 'priority' => 2],
            ['code' => 'KOORD_PKL', 'name' => 'Koordinator Kerja Praktik & Skripsi', 'priority' => 3],
            ['code' => 'GUGUS_MUTU', 'name' => 'Gugus Penjaminan Mutu (GPM)', 'priority' => 4],
            ['code' => 'PIC_AI_CENTER', 'name' => 'Koordinator AI Center & Riset', 'priority' => 5],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'tugas_tambahan_fungsional', 'code' => $item['code']],
                ['name' => $item['name'], 'priority' => $item['priority'], 'is_active' => true]
            );
        }

        // 10. Komponen Penggajian
        foreach ([
            ['code' => 'GAJI_POKOK', 'name' => 'Gaji Pokok', 'priority' => 1, 'description' => 'Penghasilan Internal (CIC)'],
            ['code' => 'TUNJ_FUNGSIONAL', 'name' => 'Tunjangan Fungsional', 'priority' => 2, 'description' => 'Penghasilan Internal (CIC)'],
            ['code' => 'TUNJ_STRUKTURAL', 'name' => 'Tunjangan Struktural', 'priority' => 3, 'description' => 'Penghasilan Internal (CIC)'],
            ['code' => 'TUNJ_KOS', 'name' => 'Tunjangan Kos / Transport', 'priority' => 4, 'description' => 'Penghasilan Internal (CIC)'],
            ['code' => 'TUNJ_KEHADIRAN', 'name' => 'Tunjangan Kehadiran', 'priority' => 5, 'description' => 'Penghasilan Internal (CIC)'],
            ['code' => 'TUNJ_SERDOS', 'name' => 'Tunjangan SERDOS', 'priority' => 6, 'description' => 'Penghasilan SERDOS (Khusus Dosen)'],
            ['code' => 'HONOR_SKS', 'name' => 'Honor Kelebihan Mengajar SKS', 'priority' => 7, 'description' => 'Penghasilan Internal (Khusus Dosen)'],
            ['code' => 'HONOR_BIMBINGAN', 'name' => 'Honor Bimbingan & Penguji', 'priority' => 8, 'description' => 'Penghasilan Internal (Khusus Dosen)'],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'komponen_penggajian', 'code' => $item['code']],
                [
                    'name' => $item['name'],
                    'priority' => $item['priority'],
                    'description' => $item['description'],
                    'is_active' => true,
                ]
            );
        }

        // 11. Jenis SK
        foreach ([
            ['code' => 'SK_PENGANGKATAN', 'name' => 'SK Pengangkatan Pegawai', 'priority' => 1],
            ['code' => 'SK_STRUKTURAL', 'name' => 'SK Jabatan Struktural', 'priority' => 2],
            ['code' => 'SK_KENAIKAN_GAJI', 'name' => 'SK Penyesuaian / Kenaikan Gaji', 'priority' => 3],
            ['code' => 'SK_TUGAS_TAMBAHAN', 'name' => 'SK Tugas Tambahan Fungsional', 'priority' => 4],
            ['code' => 'SK_SERDOS', 'name' => 'SK Sertifikasi Dosen (SERDOS)', 'priority' => 5],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'jenis_sk', 'code' => $item['code']],
                ['name' => $item['name'], 'priority' => $item['priority'], 'is_active' => true]
            );
        }

        // 12. Parameter Tarif & Sistem
        foreach ([
            ['code' => 'periode_aktif', 'name' => 'Periode Penggajian Aktif (YYYY-MM)', 'priority' => 1, 'description' => '2026-11'],
            ['code' => 'bpjs_kes_karyawan', 'name' => 'BPJS Kesehatan Karyawan (%)', 'priority' => 2, 'description' => '1'],
            ['code' => 'bpjs_kes_yayasan', 'name' => 'BPJS Kesehatan Yayasan (%)', 'priority' => 3, 'description' => '4'],
            ['code' => 'jht_karyawan', 'name' => 'BPJS JHT Karyawan (%)', 'priority' => 4, 'description' => '2'],
            ['code' => 'jht_yayasan', 'name' => 'BPJS JHT Yayasan (%)', 'priority' => 5, 'description' => '3.7'],
            ['code' => 'jp_karyawan', 'name' => 'BPJS JP Karyawan (%)', 'priority' => 6, 'description' => '1'],
            ['code' => 'jp_yayasan', 'name' => 'BPJS JP Yayasan (%)', 'priority' => 7, 'description' => '2'],
            ['code' => 'jkk_yayasan', 'name' => 'BPJS JKK Yayasan (%)', 'priority' => 8, 'description' => '0.24'],
            ['code' => 'jkm_yayasan', 'name' => 'BPJS JKM Yayasan (%)', 'priority' => 9, 'description' => '0.3'],
            ['code' => 'tarif_sks_kelebihan', 'name' => 'Tarif SKS Kelebihan Mengajar (Rp)', 'priority' => 10, 'description' => '150000'],
        ] as $item) {
            MasterData::updateOrCreate(
                ['category' => 'parameter', 'code' => $item['code']],
                [
                    'name' => $item['name'],
                    'priority' => $item['priority'],
                    'description' => $item['description'],
                    'is_active' => true,
                ]
            );
        }
    }
}