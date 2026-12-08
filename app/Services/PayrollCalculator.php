<?php

namespace App\Services;

use App\Models\MasterData;

class PayrollCalculator
{
    public const SCHEDULE_REGULER = 'REGULER';

    public const SCHEDULE_TAMBAHAN = 'TAMBAHAN';

    public const DEFAULT_COMPONENT_SCHEDULE = [
        'tunj_fungsional' => self::SCHEDULE_REGULER,
        'tunj_struktural' => self::SCHEDULE_REGULER,
        'tunj_kos' => self::SCHEDULE_REGULER,
        'tunj_kehadiran' => self::SCHEDULE_REGULER,
        'honor_kelebihan_mengajar' => self::SCHEDULE_TAMBAHAN,
        'honor_bimbingan_penguji' => self::SCHEDULE_TAMBAHAN,
        'tunjangan_serdos' => self::SCHEDULE_REGULER,
        'tunj_lain' => self::SCHEDULE_TAMBAHAN,
    ];

    public static function normalizeSchedule(?array $schedule = null): array
    {
        $normalized = self::DEFAULT_COMPONENT_SCHEDULE;

        if (! is_array($schedule)) {
            return $normalized;
        }

        foreach (self::DEFAULT_COMPONENT_SCHEDULE as $key => $default) {
            $val = strtoupper(trim((string) ($schedule[$key] ?? $default)));
            $normalized[$key] = in_array($val, [self::SCHEDULE_REGULER, self::SCHEDULE_TAMBAHAN], true)
                ? $val
                : $default;
        }

        return $normalized;
    }

    public function calculate(array $data, bool $isBpjsEligible, ?array $parameters = null, string $jenisPegawai = 'DOSEN'): array
    {
        $params = $parameters ?? MasterData::getPayrollParameters();
        $schedule = self::normalizeSchedule($data['payroll_component_schedule'] ?? null);

        $gajiPokok = round((float) ($data['gaji_pokok'] ?? 0), 2);
        $tunjFungsional = round((float) ($data['tunj_fungsional'] ?? 0), 2);
        $tunjStruktural = round((float) ($data['tunj_struktural'] ?? 0), 2);
        $tunjKos = round((float) ($data['tunj_kos'] ?? 0), 2);
        $tunjKehadiran = round((float) ($data['tunj_kehadiran'] ?? 0), 2);
        $honorKelebihan = $jenisPegawai === 'DOSEN' ? round((float) ($data['honor_kelebihan_mengajar'] ?? 0), 2) : 0.0;
        $honorBimbingan = $jenisPegawai === 'DOSEN' ? round((float) ($data['honor_bimbingan_penguji'] ?? 0), 2) : 0.0;
        $tunjLain = round((float) ($data['tunj_lain'] ?? 0), 2);

        // Pemisahan Total Penghasilan Internal (CIC) & SERDOS
        $totalInternal = round(
            $gajiPokok
            + $tunjFungsional
            + $tunjStruktural
            + $tunjKos
            + $tunjKehadiran
            + $honorKelebihan
            + $honorBimbingan
            + $tunjLain,
            2
        );

        $tunjanganSerdos = $jenisPegawai === 'DOSEN'
            ? round((float) ($data['tunjangan_serdos'] ?? 0), 2)
            : 0.0;

        $totalSerdos = $tunjanganSerdos;
        $totalPenghasilan = round($totalInternal + $totalSerdos, 2);

        // Pemisahan Payroll Reguler (Akhir Bulan) vs Payroll Tambahan (Tgl 5 Bulan Berikutnya)
        $components = [
            'tunj_fungsional' => $tunjFungsional,
            'tunj_struktural' => $tunjStruktural,
            'tunj_kos' => $tunjKos,
            'tunj_kehadiran' => $tunjKehadiran,
            'honor_kelebihan_mengajar' => $honorKelebihan,
            'honor_bimbingan_penguji' => $honorBimbingan,
            'tunjangan_serdos' => $tunjanganSerdos,
            'tunj_lain' => $tunjLain,
        ];

        $totalPayrollReguler = $gajiPokok;
        $totalPayrollTambahan = 0.0;

        foreach ($components as $key => $amount) {
            if ($schedule[$key] === self::SCHEDULE_TAMBAHAN) {
                $totalPayrollTambahan += $amount;
            } else {
                $totalPayrollReguler += $amount;
            }
        }

        $totalPayrollReguler = round($totalPayrollReguler, 2);
        $totalPayrollTambahan = round($totalPayrollTambahan, 2);

        // Iuran BPJS Karyawan & Yayasan (0 jika status tidak eligible)
        if ($isBpjsEligible) {
            $bpjsKesKaryawan = round($gajiPokok * ((float) $params['bpjs_kes_karyawan'] / 100), 2);
            $bpjsJhtKaryawan = round($gajiPokok * ((float) $params['jht_karyawan'] / 100), 2);
            $bpjsJpKaryawan = round($gajiPokok * ((float) $params['jp_karyawan'] / 100), 2);

            $iuranBpjsKesYayasan = round($gajiPokok * ((float) $params['bpjs_kes_yayasan'] / 100), 2);
            $iuranJhtYayasan = round($gajiPokok * ((float) $params['jht_yayasan'] / 100), 2);
            $iuranJpYayasan = round($gajiPokok * ((float) $params['jp_yayasan'] / 100), 2);
            $iuranJkkYayasan = round($gajiPokok * ((float) $params['jkk_yayasan'] / 100), 2);
            $iuranJkmYayasan = round($gajiPokok * ((float) $params['jkm_yayasan'] / 100), 2);
        } else {
            $bpjsKesKaryawan = 0.0;
            $bpjsJhtKaryawan = 0.0;
            $bpjsJpKaryawan = 0.0;

            $iuranBpjsKesYayasan = 0.0;
            $iuranJhtYayasan = 0.0;
            $iuranJpYayasan = 0.0;
            $iuranJkkYayasan = 0.0;
            $iuranJkmYayasan = 0.0;
        }

        $pph21 = round((float) ($data['pph21'] ?? 0), 2);
        $koperasi = round((float) ($data['koperasi'] ?? 0), 2);
        $pinjamanKasbon = round((float) ($data['pinjaman_kasbon'] ?? 0), 2);
        $potonganAbsensi = round((float) ($data['potongan_absensi'] ?? 0), 2);
        $potonganLain = round((float) ($data['potongan_lain'] ?? 0), 2);

        $totalPotongan = round(
            $bpjsKesKaryawan
            + $bpjsJhtKaryawan
            + $bpjsJpKaryawan
            + $pph21
            + $koperasi
            + $pinjamanKasbon
            + $potonganAbsensi
            + $potonganLain,
            2
        );

        $takeHomePay = round($totalPenghasilan - $totalPotongan, 2);
        $thpReguler = round($totalPayrollReguler - $totalPotongan, 2);
        $thpTambahan = $totalPayrollTambahan;

        $totalIuranYayasan = round(
            $iuranBpjsKesYayasan
            + $iuranJhtYayasan
            + $iuranJpYayasan
            + $iuranJkkYayasan
            + $iuranJkmYayasan,
            2
        );

        $totalBiayaPegawai = round($totalPenghasilan + $totalIuranYayasan, 2);

        return [
            'payroll_component_schedule' => $schedule,
            'gaji_pokok' => $gajiPokok,
            'tunj_fungsional' => $tunjFungsional,
            'tunj_struktural' => $tunjStruktural,
            'tunj_kos' => $tunjKos,
            'tunj_kehadiran' => $tunjKehadiran,
            'honor_kelebihan_mengajar' => $honorKelebihan,
            'honor_bimbingan_penguji' => $honorBimbingan,
            'tunj_lain' => $tunjLain,
            'tunjangan_serdos' => $tunjanganSerdos,
            'total_penghasilan_internal' => $totalInternal,
            'total_serdos' => $totalSerdos,
            'total_penghasilan' => $totalPenghasilan,
            'total_penghasilan_bruto' => $totalPenghasilan,
            'total_payroll_reguler' => $totalPayrollReguler,
            'total_payroll_tambahan' => $totalPayrollTambahan,
            'bpjs_kesehatan_1' => $bpjsKesKaryawan,
            'bpjs_jht_2' => $bpjsJhtKaryawan,
            'bpjs_jp_1' => $bpjsJpKaryawan,
            'pph21' => $pph21,
            'koperasi' => $koperasi,
            'pinjaman_kasbon' => $pinjamanKasbon,
            'potongan_absensi' => $potonganAbsensi,
            'potongan_lain' => $potonganLain,
            'total_potongan' => $totalPotongan,
            'take_home_pay' => $takeHomePay,
            'thp_reguler' => $thpReguler,
            'thp_tambahan' => $thpTambahan,
            'iuran_bpjs_kesehatan_4' => $iuranBpjsKesYayasan,
            'iuran_jht_37' => $iuranJhtYayasan,
            'iuran_jp_2' => $iuranJpYayasan,
            'iuran_jkk_024' => $iuranJkkYayasan,
            'iuran_jkm_03' => $iuranJkmYayasan,
            'total_iuran_yayasan' => $totalIuranYayasan,
            'total_biaya_pegawai' => $totalBiayaPegawai,
        ];
    }
}