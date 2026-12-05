<?php

namespace Tests\Feature;

use App\Models\DataPegawai;
use App\Models\MasterData;
use App\Models\User;
use App\Services\SalaryReviewService;
use Carbon\Carbon;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalaryReviewWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::create(2026, 12, 3, 10, 0, 0));
        $this->withoutVite();
        $this->seed(MasterDataSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->forceFill(['is_active' => true])->save();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_alur_peninjauan_gaji_lengkap_tidak_menimpa_periode_historis(): void
    {
        $pegawai = $this->seedSingleTendik('2026-11', 4000000);

        // 1. Simpan DRAFT — gaji pokok aktif periode 2026-11 tidak boleh berubah
        $this->actingAs($this->admin)
            ->post(route('peninjauan-gaji.save', $pegawai), [
                'gaji_pokok_usulan' => 4800000,
                'tunjangan_jabatan_usulan' => 500000,
                'tunjangan_fungsional_usulan' => 500000,
                'tunjangan_kos_usulan' => 300000,
                'tunjangan_kehadiran_usulan' => 500000,
                'tunjangan_lainnya_usulan' => 200000,
                'tanggal_berlaku' => '2026-12-01',
                'alasan_peninjauan' => 'Kenaikan berkala tahunan',
                'catatan' => 'Usulan SDM',
            ])
            ->assertSessionHasNoErrors();

        $pegawai->refresh();
        $this->assertEquals(4000000.0, (float) $pegawai->gaji_pokok);
        $this->assertEquals(SalaryReviewService::STATUS_DIAJUKAN, $pegawai->review_status);

        // 2. Submit (DRAFT -> DIAJUKAN)
        $this->actingAs($this->admin)->post(route('peninjauan-gaji.submit', $pegawai))->assertSessionHasNoErrors();
        $pegawai->refresh();
        $this->assertEquals(SalaryReviewService::STATUS_DIAJUKAN, $pegawai->review_status);

        // 3. Approve (DIAJUKAN -> DISETUJUI)
        $this->actingAs($this->admin)->post(route('peninjauan-gaji.approve', $pegawai))->assertSessionHasNoErrors();
        $pegawai->refresh();
        $this->assertEquals(SalaryReviewService::STATUS_DISETUJUI, $pegawai->review_status);

        // 4. Apply (DISETUJUI -> DITERAPKAN) pada periode berlaku 2026-12
        $this->actingAs($this->admin)->post(route('peninjauan-gaji.apply', $pegawai))->assertSessionHasNoErrors();

        $pegawai->refresh();
        // Data periode lama (2026-11) tetap utuh Rp 4.000.000
        $this->assertEquals(4000000.0, (float) $pegawai->gaji_pokok);
        $this->assertEquals(SalaryReviewService::STATUS_DITERAPKAN, $pegawai->review_status);

        // Data periode baru (2026-12) memakai gaji pokok baru Rp 4.800.000 + mencatat histori kenaikan
        $target = DataPegawai::where('periode', '2026-12')
            ->where('nip_nik_yayasan', $pegawai->nip_nik_yayasan)
            ->firstOrFail();

        $this->assertEquals(4800000.0, (float) $target->gaji_pokok);
        $this->assertNotEmpty($target->histori_kenaikan_gaji);
    }

    public function test_peninjauan_gaji_ditolak_tidak_mengubah_gaji_aktif(): void
    {
        $pegawai = $this->seedSingleTendik('2026-11', 4200000);

        $this->actingAs($this->admin)->post(route('peninjauan-gaji.save', $pegawai), [
            'gaji_pokok_usulan' => 5000000,
            'tanggal_berlaku' => '2026-12-01',
            'alasan_peninjauan' => 'Usulan penyesuaian',
        ]);

        $this->actingAs($this->admin)->post(route('peninjauan-gaji.submit', $pegawai));
        $this->actingAs($this->admin)->post(route('peninjauan-gaji.reject', $pegawai), [
            'alasan_penolakan' => 'Anggaran belum tersedia di kuartal ini',
        ]);

        $pegawai->refresh();
        $this->assertEquals(SalaryReviewService::STATUS_DITOLAK, $pegawai->review_status);
        $this->assertEquals(4200000.0, (float) $pegawai->gaji_pokok);
        $this->assertFalse(DataPegawai::where('periode', '2026-12')->where('nip_nik_yayasan', $pegawai->nip_nik_yayasan)->exists());
    }

    private function seedSingleTendik(string $periode, float $gajiPokok): DataPegawai
    {
        $unit = MasterData::where('category', 'unit')->where('code', 'IT')->firstOrFail();
        $tetap = MasterData::where('category', 'status_kepegawaian')->where('code', 'TETAP')->firstOrFail();
        $aktif = MasterData::where('category', 'status_keaktifan')->where('code', 'AKTIF')->firstOrFail();
        $s1 = MasterData::where('category', 'jenjang_pendidikan')->where('code', 'S1')->firstOrFail();

        $this->actingAs($this->admin)->post(route('pegawai.store'), [
            'jenis_pegawai' => 'TENDIK',
            'periode' => $periode,
            'nama' => 'Staf Uji Review',
            'nip_nik_yayasan' => 'UCIC-REV-001',
            'tanggal_masuk' => '2022-01-10',
            'unit_master_id' => $unit->id,
            'status_kepegawaian_master_id' => $tetap->id,
            'status_keaktifan_master_id' => $aktif->id,
            'jenjang_pendidikan_master_id' => $s1->id,
            'gaji_pokok' => $gajiPokok,
            'tunj_fungsional' => 400000,
            'tunj_struktural' => 0,
            'tunj_kos' => 300000,
            'tunj_kehadiran' => 500000,
            'tunj_lain' => 0,
        ]);

        return DataPegawai::where('nip_nik_yayasan', 'UCIC-REV-001')->firstOrFail();
    }
}