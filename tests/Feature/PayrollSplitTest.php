<?php

namespace Tests\Feature;

use App\Models\DataPegawai;
use App\Models\MasterData;
use App\Models\PayrollPeriod;
use App\Models\User;
use App\Services\PayrollCalculator;
use Carbon\Carbon;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollSplitTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private string $activePeriode;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MasterDataSeeder::class);
        $this->seed(ProductionSeeder::class);

        $this->admin = User::where('email', 'keuangan@ucic.ac.id')->firstOrFail();
        $this->activePeriode = (string) MasterData::getParameterValue('periode_aktif', now()->format('Y-m'));
    }

    public function test_payroll_reguler_dan_tambahan_terhitung_sesuai_pilihan_komponen(): void
    {
        $fakultas = MasterData::where('category', 'fakultas')->firstOrFail();
        $prodi = MasterData::where('category', 'program_studi')->where('parent_id', $fakultas->id)->firstOrFail();
        $statusTetap = MasterData::where('category', 'status_kepegawaian')->where('code', 'DT_FULL')->firstOrFail();
        $keaktifan = MasterData::where('category', 'status_keaktifan')->where('code', 'AKTIF')->firstOrFail();
        $jenjang = MasterData::where('category', 'jenjang_pendidikan')->where('code', 'S2')->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('pegawai.store'), [
                'jenis_pegawai' => 'DOSEN',
                'periode' => $this->activePeriode,
                'nama' => 'Dosen Uji Reguler Tambahan',
                'nip_nik_yayasan' => 'UCIC-SPLIT-001',
                'nidn_nidk_nuptk' => '0488880001',
                'tgl_perolehan_nidn' => '2020-01-01',
                'fakultas_master_id' => $fakultas->id,
                'program_studi_master_id' => $prodi->id,
                'status_kepegawaian_master_id' => $statusTetap->id,
                'status_keaktifan_master_id' => $keaktifan->id,
                'jenjang_pendidikan_master_id' => $jenjang->id,
                'serdos' => 'Sudah',
                'tunjangan_serdos' => 3000000,
                'gaji_pokok' => 5000000,
                'tunj_fungsional' => 1000000,
                'tunj_struktural' => 1500000,
                'tunj_kos' => 500000,
                'tunj_kehadiran' => 400000,
                'honor_kelebihan_mengajar' => 600000,
                'honor_bimbingan_penguji' => 300000,
                'tunj_lain' => 200000,
                'pph21' => 100000,
                'payroll_component_schedule' => [
                    'tunj_fungsional' => PayrollCalculator::SCHEDULE_REGULER,
                    'tunj_struktural' => PayrollCalculator::SCHEDULE_TAMBAHAN,
                    'tunj_kos' => PayrollCalculator::SCHEDULE_REGULER,
                    'tunj_kehadiran' => PayrollCalculator::SCHEDULE_TAMBAHAN,
                    'honor_kelebihan_mengajar' => PayrollCalculator::SCHEDULE_TAMBAHAN,
                    'honor_bimbingan_penguji' => PayrollCalculator::SCHEDULE_REGULER,
                    'tunjangan_serdos' => PayrollCalculator::SCHEDULE_TAMBAHAN,
                    'tunj_lain' => PayrollCalculator::SCHEDULE_TAMBAHAN,
                ],
            ])
            ->assertSessionHasNoErrors();

        $pegawai = DataPegawai::where('nip_nik_yayasan', 'UCIC-SPLIT-001')->firstOrFail();

        // Bruto Reguler = Gaji Pokok (5jt) + Fungsional (1jt) + Kos (500rb) + Bimbingan (300rb) = 6.800.000
        // Bruto Tambahan = Struktural (1.5jt) + Kehadiran (400rb) + Kelebihan (600rb) + Serdos (3jt) + Lain (200rb) = 5.700.000
        // BPJS Karyawan (1% + 2% + 1% = 4% dari 5jt = 200.000) + PPh21 (100.000) = 300.000
        $this->assertEquals(6800000.0, (float) $pegawai->total_payroll_reguler);
        $this->assertEquals(5700000.0, (float) $pegawai->total_payroll_tambahan);
        $this->assertEquals(6500000.0, (float) $pegawai->thp_reguler);
        $this->assertEquals(5700000.0, (float) $pegawai->thp_tambahan);
        $this->assertEquals((float) $pegawai->take_home_pay, (float) $pegawai->thp_reguler + (float) $pegawai->thp_tambahan);

        // Pastikan tampilan detail menampilkan pembagian Reguler & Tambahan
        $this->actingAs($this->admin)
            ->get(route('pegawai.show', $pegawai))
            ->assertOk()
            ->assertSee('Payroll Reguler (Akhir Bulan)')
            ->assertSee('Payroll Tambahan (Tgl 5 Bln Berikutnya)');

        // Pastikan saat buat Perencanaan Gaji, pembagian Reguler & Tambahan tersalin otomatis
        $nextPeriode = Carbon::createFromFormat('Y-m', $this->activePeriode)->addMonth()->format('Y-m');
        $this->actingAs($this->admin)
            ->post(route('perencanaan-penggajian.store'), [
                'periode' => $nextPeriode,
                'source_mode' => 'data_pegawai',
            ])
            ->assertSessionHasNoErrors();

        $period = PayrollPeriod::where('periode', $nextPeriode)->firstOrFail();
        $planItem = $period->items()->where('nip_nik_yayasan', 'UCIC-SPLIT-001')->firstOrFail();

        $this->assertEquals(6500000.0, (float) $planItem->thp_reguler);
        $this->assertEquals(5700000.0, (float) $planItem->thp_tambahan);
    }
}