<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\DataPegawai;
use App\Models\MasterData;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PegawaiAndSkValidationTest extends TestCase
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

    public function test_tamu_diarahkan_ke_login_dan_user_nonaktif_ditolak(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $inactiveUser = User::factory()->create();
        $inactiveUser->forceFill(['is_active' => false])->save();

        $this->actingAs($inactiveUser)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_input_dosen_dengan_jabatan_struktural_wajib_upload_sk_dan_tanggal(): void
    {
        Storage::fake('public');

        $payload = $this->baseDosenPayload([
            'jabatan_struktural_list' => ['Dekan'],
            'nomor_sk' => '',
            'sk_mulai_tanggal' => '',
            'sk_selesai_tanggal' => '',
        ]);

        $this->actingAs($this->admin)
            ->post(route('pegawai.store'), $payload)
            ->assertSessionHasErrors(['nomor_sk', 'sk_mulai_tanggal', 'sk_selesai_tanggal', 'sk_file']);

        // Tanggal selesai lebih awal dari tanggal mulai wajib ditolak
        $invalidDatePayload = $this->baseDosenPayload([
            'jabatan_struktural_list' => ['Dekan'],
            'nomor_sk' => 'SK/UCIC/2026/001',
            'sk_mulai_tanggal' => '2026-12-01',
            'sk_selesai_tanggal' => '2026-11-01',
            'sk_file' => UploadedFile::fake()->create('sk-dekan.pdf', 120, 'application/pdf'),
        ]);

        $this->actingAs($this->admin)
            ->post(route('pegawai.store'), $invalidDatePayload)
            ->assertSessionHasErrors(['sk_selesai_tanggal']);

        // Input valid dengan upload SK PDF berhasil tersimpan
        $validPayload = $this->baseDosenPayload([
            'jabatan_struktural_list' => ['Dekan'],
            'nomor_sk' => 'SK/UCIC/2026/001',
            'sk_mulai_tanggal' => '2026-01-01',
            'sk_selesai_tanggal' => '2028-01-01',
            'sk_file' => UploadedFile::fake()->create('sk-dekan.pdf', 150, 'application/pdf'),
        ]);

        $response = $this->actingAs($this->admin)->post(route('pegawai.store'), $validPayload);
        $pegawai = DataPegawai::where('nip_nik_yayasan', 'UCIC-TEST-001')->firstOrFail();

        $response->assertRedirect(route('pegawai.show', $pegawai));
        $this->assertEquals('Dekan', $pegawai->jabatan_struktural);
        $this->assertNotNull($pegawai->masa_jad);
        $this->assertNotNull($pegawai->sk_file_path);
        Storage::disk('public')->assertExists($pegawai->sk_file_path);
        $this->assertTrue(AuditLog::where('module', 'pegawai')->where('record_id', $pegawai->id)->exists());
    }

    public function test_ubah_jabatan_struktural_wajib_upload_sk_dan_mengarsipkan_sk_lama(): void
    {
        Storage::fake('public');

        $oldFile = UploadedFile::fake()->create('sk-lama.pdf', 100, 'application/pdf');
        $this->actingAs($this->admin)->post(route('pegawai.store'), $this->baseDosenPayload([
            'jabatan_struktural_list' => ['Ketua Program Studi'],
            'nomor_sk' => 'SK/UCIC/2024/099',
            'sk_mulai_tanggal' => '2024-12-01',
            'sk_selesai_tanggal' => '2026-12-15',
            'sk_file' => $oldFile,
        ]));

        $pegawai = DataPegawai::where('nip_nik_yayasan', 'UCIC-TEST-001')->firstOrFail();

        // Gagal jika tidak upload file SK terbaru
        $this->actingAs($this->admin)
            ->post(route('pegawai.ubah-jabatan-struktural', $pegawai), [
                'jabatan_struktural_list' => ['Dekan'],
                'nomor_sk' => 'SK/UCIC/2026/205',
                'sk_mulai_tanggal' => '2026-12-16',
                'sk_selesai_tanggal' => '2028-12-15',
            ])
            ->assertSessionHasErrors(['sk_file']);

        // Berhasil jika upload SK terbaru, dan SK lama masuk histori_sk_struktural
        $newFile = UploadedFile::fake()->create('sk-baru-dekan.pdf', 140, 'application/pdf');
        $this->actingAs($this->admin)
            ->post(route('pegawai.ubah-jabatan-struktural', $pegawai), [
                'jabatan_struktural_list' => ['Dekan'],
                'jenis_sk' => 'SK Jabatan Struktural',
                'nomor_sk' => 'SK/UCIC/2026/205',
                'sk_mulai_tanggal' => '2026-12-16',
                'sk_selesai_tanggal' => '2028-12-15',
                'sk_file' => $newFile,
            ])
            ->assertSessionHasNoErrors();

        $pegawai->refresh();

        $this->assertEquals('Dekan', $pegawai->jabatan_struktural);
        $this->assertEquals('SK/UCIC/2026/205', $pegawai->nomor_sk);
        $this->assertEquals('sk-baru-dekan.pdf', $pegawai->sk_file_name);
        Storage::disk('public')->assertExists($pegawai->sk_file_path);

        $this->assertIsArray($pegawai->histori_sk_struktural);
        $this->assertCount(1, $pegawai->histori_sk_struktural);
        $this->assertEquals('Ketua Program Studi', $pegawai->histori_sk_struktural[0]['jabatan_struktural']);
        $this->assertEquals('SK/UCIC/2024/099', $pegawai->histori_sk_struktural[0]['nomor_sk']);
    }

    public function test_salin_periode_hanya_menyalin_pegawai_aktif_dan_melewati_duplikat(): void
    {
        $aktif = MasterData::where('category', 'status_keaktifan')->where('code', 'AKTIF')->firstOrFail();
        $nonaktif = MasterData::where('category', 'status_keaktifan')->where('code', 'NONAKTIF')->firstOrFail();

        // Buat 1 dosen aktif dan 1 dosen nonaktif pada periode 2026-11
        $this->actingAs($this->admin)->post(route('pegawai.store'), $this->baseDosenPayload([
            'nip_nik_yayasan' => 'UCIC-CLONE-01',
            'nidn_nidk_nuptk' => '0411111101',
            'status_keaktifan_master_id' => $aktif->id,
        ]));

        $this->actingAs($this->admin)->post(route('pegawai.store'), $this->baseDosenPayload([
            'nip_nik_yayasan' => 'UCIC-CLONE-02',
            'nidn_nidk_nuptk' => '0411111102',
            'status_keaktifan_master_id' => $nonaktif->id,
        ]));

        $this->actingAs($this->admin)
            ->post(route('pegawai.clone-period'), [
                'source_periode' => '2026-11',
                'target_periode' => '2026-12',
            ])
            ->assertRedirect(route('pegawai.index', ['periode' => '2026-12']));

        $this->assertTrue(DataPegawai::where('periode', '2026-12')->where('nip_nik_yayasan', 'UCIC-CLONE-01')->exists());
        $this->assertFalse(DataPegawai::where('periode', '2026-12')->where('nip_nik_yayasan', 'UCIC-CLONE-02')->exists());
    }

    private function baseDosenPayload(array $overrides = []): array
    {
        $fti = MasterData::where('category', 'fakultas')->where('code', 'FTI')->firstOrFail();
        $ti = MasterData::where('category', 'program_studi')->where('code', 'TI')->firstOrFail();
        $dtFull = MasterData::where('category', 'status_kepegawaian')->where('code', 'DT_FULL')->firstOrFail();
        $aktif = MasterData::where('category', 'status_keaktifan')->where('code', 'AKTIF')->firstOrFail();
        $s2 = MasterData::where('category', 'jenjang_pendidikan')->where('code', 'S2')->firstOrFail();

        return array_merge([
            'jenis_pegawai' => 'DOSEN',
            'periode' => '2026-11',
            'nama' => 'Dr. Uji Sistem, M.Kom.',
            'nip_nik_yayasan' => 'UCIC-TEST-001',
            'nidn_nidk_nuptk' => '0499887766',
            'tgl_perolehan_nidn' => '2021-01-10',
            'tanggal_masuk' => '2020-09-01',
            'fakultas_master_id' => $fti->id,
            'program_studi_master_id' => $ti->id,
            'status_kepegawaian_master_id' => $dtFull->id,
            'status_keaktifan_master_id' => $aktif->id,
            'jenjang_pendidikan_master_id' => $s2->id,
            'jabatan_fungsional' => 'Asisten Ahli',
            'tgl_masuk_jad' => '2024-01-01',
            'serdos' => 'Belum',
            'tunjangan_serdos' => 0,
            'gaji_pokok' => 5000000,
            'tunj_fungsional' => 1000000,
            'tunj_struktural' => 0,
            'tunj_kos' => 300000,
            'tunj_kehadiran' => 500000,
        ], $overrides);
    }
}