<?php

namespace Tests\Feature;

use App\Models\MasterData;
use App\Models\User;
use App\Services\DashboardAnalyticsService;
use Carbon\Carbon;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DashboardJadAndFilterTest extends TestCase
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

    public function test_monitoring_jad_dan_sk_akan_habis_sesuai_batas_hari_master_data(): void
    {
        Storage::fake('public');

        $fti = MasterData::where('category', 'fakultas')->where('code', 'FTI')->firstOrFail();
        $ti = MasterData::where('category', 'program_studi')->where('code', 'TI')->firstOrFail();
        $feb = MasterData::where('category', 'fakultas')->where('code', 'FEB')->firstOrFail();
        $mnj = MasterData::where('category', 'program_studi')->where('code', 'MNJ')->firstOrFail();
        $unitIt = MasterData::where('category', 'unit')->where('code', 'IT')->firstOrFail();
        $dtFull = MasterData::where('category', 'status_kepegawaian')->where('code', 'DT_FULL')->firstOrFail();
        $tetap = MasterData::where('category', 'status_kepegawaian')->where('code', 'TETAP')->firstOrFail();
        $aktif = MasterData::where('category', 'status_keaktifan')->where('code', 'AKTIF')->firstOrFail();
        $s2 = MasterData::where('category', 'jenjang_pendidikan')->where('code', 'S2')->firstOrFail();

        // Dosen 1 (FTI/TI): Asisten Ahli (standar 36 bln, pengingat 30 hr) -> jatuh tempo 15 hari lagi (2026-12-18) => HARUS MASUK jadAlerts
        // SK Struktural selesai 20 hari lagi (2026-12-23) => HARUS MASUK skExpiringRows
        $this->actingAs($this->admin)->post(route('pegawai.store'), [
            'jenis_pegawai' => 'DOSEN',
            'periode' => '2026-11',
            'nama' => 'Dosen Hampir Naik JAD',
            'nip_nik_yayasan' => 'UCIC-JAD-01',
            'nidn_nidk_nuptk' => '0410101001',
            'tgl_perolehan_nidn' => '2022-01-01',
            'fakultas_master_id' => $fti->id,
            'program_studi_master_id' => $ti->id,
            'status_kepegawaian_master_id' => $dtFull->id,
            'status_keaktifan_master_id' => $aktif->id,
            'jenjang_pendidikan_master_id' => $s2->id,
            'jabatan_fungsional' => 'Asisten Ahli',
            'tgl_masuk_jad' => '2023-12-18',
            'jabatan_struktural_list' => ['Ketua Program Studi'],
            'nomor_sk' => 'SK/UCIC/2024/777',
            'sk_mulai_tanggal' => '2024-12-23',
            'sk_selesai_tanggal' => '2026-12-23',
            'sk_file' => UploadedFile::fake()->create('sk-kaprodi.pdf', 100, 'application/pdf'),
            'gaji_pokok' => 5000000,
        ])->assertSessionHasNoErrors();

        // Dosen 2 (FEB/MNJ): Asisten Ahli masih lama (baru 10 bln) => TIDAK masuk jadAlerts
        $this->actingAs($this->admin)->post(route('pegawai.store'), [
            'jenis_pegawai' => 'DOSEN',
            'periode' => '2026-11',
            'nama' => 'Dosen JAD Masih Lama',
            'nip_nik_yayasan' => 'UCIC-JAD-02',
            'nidn_nidk_nuptk' => '0410101002',
            'tgl_perolehan_nidn' => '2025-01-01',
            'fakultas_master_id' => $feb->id,
            'program_studi_master_id' => $mnj->id,
            'status_kepegawaian_master_id' => $dtFull->id,
            'status_keaktifan_master_id' => $aktif->id,
            'jenjang_pendidikan_master_id' => $s2->id,
            'jabatan_fungsional' => 'Asisten Ahli',
            'tgl_masuk_jad' => '2026-02-01',
            'gaji_pokok' => 4500000,
        ])->assertSessionHasNoErrors();

        // Tendik 1 (Unit IT) dengan SK masih lama (2028) => TIDAK masuk skExpiringRows
        $this->actingAs($this->admin)->post(route('pegawai.store'), [
            'jenis_pegawai' => 'TENDIK',
            'periode' => '2026-11',
            'nama' => 'Tendik Unit IT',
            'nip_nik_yayasan' => 'UCIC-TDK-99',
            'tanggal_masuk' => '2023-05-01',
            'unit_master_id' => $unitIt->id,
            'status_kepegawaian_master_id' => $tetap->id,
            'status_keaktifan_master_id' => $aktif->id,
            'jenjang_pendidikan_master_id' => $s2->id,
            'jabatan_struktural_list' => ['Staf'],
            'nomor_sk' => 'SK/UCIC/2026/888',
            'sk_mulai_tanggal' => '2026-01-01',
            'sk_selesai_tanggal' => '2028-01-01',
            'sk_file' => UploadedFile::fake()->create('sk-staf.pdf', 100, 'application/pdf'),
            'gaji_pokok' => 4000000,
        ])->assertSessionHasNoErrors();

        $analytics = app(DashboardAnalyticsService::class);

        // 1. Cek seluruh pegawai + alert JAD & SK
        $all = $analytics->build('2026-11', ['scope' => 'all']);
        $this->assertEquals(3, $all['kpis']['total_pegawai']);
        $this->assertCount(1, $all['jadAlerts']);
        $this->assertEquals('Dosen Hampir Naik JAD', $all['jadAlerts']->first()->nama);
        $this->assertCount(1, $all['skExpiringRows']);
        $this->assertEquals('Dosen Hampir Naik JAD', $all['skExpiringRows']->first()->nama);

        // 2. Cek filter tombol Dosen + Fakultas FTI + Prodi TI
        $onlyFti = $analytics->build('2026-11', [
            'scope' => 'DOSEN',
            'fakultas_id' => $fti->id,
            'prodi_id' => $ti->id,
        ]);
        $this->assertEquals(1, $onlyFti['kpis']['total_pegawai']);
        $this->assertCount(1, $onlyFti['dosenRows']);
        $this->assertCount(0, $onlyFti['tendikRows']);

        // 3. Cek filter tombol Tendik + Unit IT
        $onlyTendik = $analytics->build('2026-11', [
            'scope' => 'TENDIK',
            'unit_id' => $unitIt->id,
        ]);
        $this->assertEquals(1, $onlyTendik['kpis']['total_pegawai']);
        $this->assertCount(0, $onlyTendik['dosenRows']);
        $this->assertCount(1, $onlyTendik['tendikRows']);

        // 4. Pastikan halaman Dashboard HTTP 200 di semua scope
        $this->actingAs($this->admin)->get(route('dashboard', ['periode' => '2026-11', 'scope' => 'all']))->assertOk();
        $this->actingAs($this->admin)->get(route('dashboard', ['periode' => '2026-11', 'scope' => 'DOSEN', 'fakultas_id' => $fti->id]))->assertOk();
        $this->actingAs($this->admin)->get(route('dashboard', ['periode' => '2026-11', 'scope' => 'TENDIK', 'unit_id' => $unitIt->id]))->assertOk();
    }

    public function test_master_data_jad_simpan_durasi_dan_pengingat_serta_parameter_tidak_bisa_dihapus(): void
    {
        $aa = MasterData::where('category', 'jabatan_fungsional')->where('code', 'AA')->firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('master-data.update', $aa), [
                'category' => 'jabatan_fungsional',
                'code' => 'AA',
                'name' => 'Asisten Ahli',
                'durasi_bulan' => 24,
                'peringatan_hari' => 45,
                'description' => 'Standar baru 24 bulan',
                'is_active' => 1,
            ])
            ->assertRedirect(route('master-data.index', ['category' => 'jabatan_fungsional']));

        $aa->refresh();
        $this->assertEquals(24, $aa->durasi_bulan);
        $this->assertEquals(45, $aa->peringatan_hari);

        // Parameter sistem wajib terlindungi dari penghapusan
        $param = MasterData::where('category', 'parameter')->where('code', 'periode_aktif')->firstOrFail();
        $this->actingAs($this->admin)
            ->delete(route('master-data.destroy', $param))
            ->assertSessionHasErrors(['master']);

        $this->assertDatabaseHas('master_data', ['id' => $param->id, 'deleted_at' => null]);
    }
}