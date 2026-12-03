<?php

namespace Tests\Unit;

use App\Services\PayrollCalculator;
use PHPUnit\Framework\TestCase;

class PayrollCalculatorTest extends TestCase
{
    private PayrollCalculator $calculator;

    private array $params;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new PayrollCalculator();
        $this->params = [
            'bpjs_kes_karyawan' => 1.0,
            'bpjs_kes_yayasan' => 4.0,
            'jht_karyawan' => 2.0,
            'jht_yayasan' => 3.7,
            'jp_karyawan' => 1.0,
            'jp_yayasan' => 2.0,
            'jkk_yayasan' => 0.24,
            'jkm_yayasan' => 0.3,
            'tarif_sks_kelebihan' => 150000.0,
        ];
    }

    public function test_kalkulasi_dosen_wajib_bpjs_dengan_serdos(): void
    {
        $result = $this->calculator->calculate([
            'gaji_pokok' => 5000000,
            'tunj_fungsional' => 1000000,
            'tunj_struktural' => 1500000,
            'tunj_kos' => 500000,
            'tunj_kehadiran' => 500000,
            'honor_kelebihan_mengajar' => 600000,
            'honor_bimbingan_penguji' => 400000,
            'tunj_lain' => 0,
            'tunjangan_serdos' => 3000000,
            'pph21' => 250000,
            'koperasi' => 100000,
            'pinjaman_kasbon' => 0,
            'potongan_absensi' => 0,
            'potongan_lain' => 0,
        ], true, $this->params, 'DOSEN');

        $this->assertEquals(9500000.0, (float) $result['total_penghasilan_internal']);
        $this->assertEquals(3000000.0, (float) $result['total_serdos']);
        $this->assertEquals(12500000.0, (float) $result['total_penghasilan']);

        // Potongan BPJS Karyawan (1% + 2% + 1% dari Gaji Pokok 5jt)
        $this->assertEquals(50000.0, (float) $result['bpjs_kesehatan_1']);
        $this->assertEquals(100000.0, (float) $result['bpjs_jht_2']);
        $this->assertEquals(50000.0, (float) $result['bpjs_jp_1']);
        $this->assertEquals(550000.0, (float) $result['total_potongan']);

        // Take-Home Pay
        $this->assertEquals(11950000.0, (float) $result['take_home_pay']);

        // Iuran BPJS Yayasan (4% + 3.7% + 2% + 0.24% + 0.3% dari 5jt = 512.000)
        $this->assertEquals(200000.0, (float) $result['iuran_bpjs_kesehatan_4']);
        $this->assertEquals(185000.0, (float) $result['iuran_jht_37']);
        $this->assertEquals(100000.0, (float) $result['iuran_jp_2']);
        $this->assertEquals(12000.0, (float) $result['iuran_jkk_024']);
        $this->assertEquals(15000.0, (float) $result['iuran_jkm_03']);
        $this->assertEquals(512000.0, (float) $result['total_iuran_yayasan']);

        // Total Biaya Pegawai = Bruto + Iuran Yayasan
        $this->assertEquals(13012000.0, (float) $result['total_biaya_pegawai']);
    }

    public function test_kalkulasi_dosen_non_bpjs_dlb_menghasilkan_bpjs_nol(): void
    {
        $result = $this->calculator->calculate([
            'gaji_pokok' => 3000000,
            'tunj_fungsional' => 500000,
            'tunj_struktural' => 0,
            'tunj_kos' => 0,
            'tunj_kehadiran' => 300000,
            'honor_kelebihan_mengajar' => 450000,
            'honor_bimbingan_penguji' => 0,
            'tunj_lain' => 0,
            'tunjangan_serdos' => 0,
            'pph21' => 100000,
            'koperasi' => 0,
            'pinjaman_kasbon' => 0,
            'potongan_absensi' => 50000,
            'potongan_lain' => 0,
        ], false, $this->params, 'DOSEN');

        $this->assertEquals(0.0, (float) $result['bpjs_kesehatan_1']);
        $this->assertEquals(0.0, (float) $result['bpjs_jht_2']);
        $this->assertEquals(0.0, (float) $result['bpjs_jp_1']);
        $this->assertEquals(0.0, (float) $result['total_iuran_yayasan']);
        $this->assertEquals(4250000.0, (float) $result['total_penghasilan']);
        $this->assertEquals(150000.0, (float) $result['total_potongan']);
        $this->assertEquals(4100000.0, (float) $result['take_home_pay']);
        $this->assertEquals(4250000.0, (float) $result['total_biaya_pegawai']);
    }

    public function test_kalkulasi_tendik_mengabaikan_serdos_dan_menghitung_bpjs(): void
    {
        $result = $this->calculator->calculate([
            'gaji_pokok' => 4000000,
            'tunj_fungsional' => 400000,
            'tunj_struktural' => 600000,
            'tunj_kos' => 300000,
            'tunj_kehadiran' => 500000,
            'honor_kelebihan_mengajar' => 0,
            'honor_bimbingan_penguji' => 0,
            'tunj_lain' => 200000,
            'tunjangan_serdos' => 2500000, // Tetap harus 0 untuk TENDIK
            'pph21' => 100000,
            'koperasi' => 100000,
            'pinjaman_kasbon' => 0,
            'potongan_absensi' => 0,
            'potongan_lain' => 0,
        ], true, $this->params, 'TENDIK');

        $this->assertEquals(0.0, (float) $result['total_serdos']);
        $this->assertEquals(6000000.0, (float) $result['total_penghasilan']);
        $this->assertEquals(160000.0, (float) $result['bpjs_kesehatan_1'] + (float) $result['bpjs_jht_2'] + (float) $result['bpjs_jp_1']);
        $this->assertEquals(360000.0, (float) $result['total_potongan']);
        $this->assertEquals(5640000.0, (float) $result['take_home_pay']);
    }
}