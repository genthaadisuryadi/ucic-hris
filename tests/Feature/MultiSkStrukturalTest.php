<?php

namespace Tests\Feature;

use App\Models\DataPegawai;
use App\Models\MasterData;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\ProductionSeeder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MultiSkStrukturalTest extends TestCase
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

    public function test_pegawai_rangkap_jabatan_struktural_wajib_upload_sk_per_jabatan(): void
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::fake('public');

        $fakultas = MasterData::where('category', 'fakultas')->firstOrFail();
        $prodi = MasterData::where('category', 'program_studi')->where('parent_id', $fakultas->id)->firstOrFail();
        $statusTetap = MasterData::where('category', 'status_kepegawaian')->where('code', 'DT_FULL')->firstOrFail();
        $keaktifan = MasterData::where('category', 'status_keaktifan')->where('code', 'AKTIF')->firstOrFail();
        $jenjang = MasterData::where('category', 'jenjang_pendidikan')->where('code', 'S2')->firstOrFail();

        // 1. Gagal jika jabatan ke-2 tidak melampirkan file SK
        $this->actingAs($this->admin)
            ->post(route('pegawai.store'), [
                'jenis_pegawai' => 'DOSEN',
                'periode' => $this->activePeriode,
                'nama' => 'Dr. Rangkap Jabatan',
                'nip_nik_yayasan' => 'UCIC-TEST-MULTI-1',
                'nidn_nidk_nuptk' => '0499990001',
                'tgl_perolehan_nidn' => '2020-01-01',
                'fakultas_master_id' => $fakultas->id,
                'program_studi_master_id' => $prodi->id,
                'status_kepegawaian_master_id' => $statusTetap->id,
                'status_keaktifan_master_id' => $keaktifan->id,
                'jenjang_pendidikan_master_id' => $jenjang->id,
                'gaji_pokok' => 7000000,
                'sk_struktural_items' => [
                    [
                        'jabatan' => 'Dekan',
                        'jenis_sk' => 'SK Jabatan Struktural',
                        'nomor_sk' => 'SK/UCIC/2026/DEKAN-01',
                        'sk_mulai_tanggal' => '2026-01-01',
                        'sk_selesai_tanggal' => '2028-01-01',
                        'sk_file' => UploadedFile::fake()->create('sk-dekan.pdf', 100, 'application/pdf'),
                    ],
                    [
                        'jabatan' => 'Kepala Laboratorium',
                        'jenis_sk' => 'SK Jabatan Struktural',
                        'nomor_sk' => 'SK/UCIC/2026/KALAB-01',
                        'sk_mulai_tanggal' => '2026-02-01',
                        'sk_selesai_tanggal' => '2027-02-01',
                    ],
                ],
            ])
            ->assertSessionHasErrors('sk_struktural_items.1.sk_file');

        // 2. Berhasil jika kedua jabatan melampirkan file SK masing-masing
        $this->actingAs($this->admin)
            ->post(route('pegawai.store'), [
                'jenis_pegawai' => 'DOSEN',
                'periode' => $this->activePeriode,
                'nama' => 'Dr. Rangkap Jabatan',
                'nip_nik_yayasan' => 'UCIC-TEST-MULTI-1',
                'nidn_nidk_nuptk' => '0499990001',
                'tgl_perolehan_nidn' => '2020-01-01',
                'fakultas_master_id' => $fakultas->id,
                'program_studi_master_id' => $prodi->id,
                'status_kepegawaian_master_id' => $statusTetap->id,
                'status_keaktifan_master_id' => $keaktifan->id,
                'jenjang_pendidikan_master_id' => $jenjang->id,
                'gaji_pokok' => 7000000,
                'sk_struktural_items' => [
                    [
                        'jabatan' => 'Dekan',
                        'jenis_sk' => 'SK Jabatan Struktural',
                        'nomor_sk' => 'SK/UCIC/2026/DEKAN-01',
                        'sk_mulai_tanggal' => '2026-01-01',
                        'sk_selesai_tanggal' => '2028-01-01',
                        'sk_file' => UploadedFile::fake()->create('sk-dekan.pdf', 100, 'application/pdf'),
                    ],
                    [
                        'jabatan' => 'Kepala Laboratorium',
                        'jenis_sk' => 'SK Jabatan Struktural',
                        'nomor_sk' => 'SK/UCIC/2026/KALAB-01',
                        'sk_mulai_tanggal' => '2026-02-01',
                        'sk_selesai_tanggal' => '2027-02-01',
                        'sk_file' => UploadedFile::fake()->create('sk-kalab.pdf', 100, 'application/pdf'),
                    ],
                ],
            ])
            ->assertSessionHasNoErrors();

        $pegawai = DataPegawai::where('nip_nik_yayasan', 'UCIC-TEST-MULTI-1')->firstOrFail();

        $this->assertEquals('Dekan, Kepala Laboratorium', $pegawai->jabatan_struktural);
        $this->assertCount(2, $pegawai->sk_struktural_list);
        $disk->assertExists($pegawai->sk_struktural_list[0]['sk_file_path']);
        $disk->assertExists($pegawai->sk_struktural_list[1]['sk_file_path']);

        // 3. Masing-masing file SK dapat diakses berdasarkan index-nya
        $this->actingAs($this->admin)
            ->get(route('pegawai.sk-file', ['pegawai' => $pegawai->id, 'index' => 0]))
            ->assertOk();

        $this->actingAs($this->admin)
            ->get(route('pegawai.sk-file', ['pegawai' => $pegawai->id, 'index' => 1]))
            ->assertOk();

        // 4. Ubah jabatan: pertahankan Dekan (tanpa re-upload), ganti Kepala Laboratorium -> Ketua Program Studi
        $this->actingAs($this->admin)
            ->post(route('pegawai.ubah-jabatan-struktural', $pegawai), [
                'sk_struktural_items' => [
                    [
                        'jabatan' => 'Dekan',
                        'jenis_sk' => 'SK Jabatan Struktural',
                        'nomor_sk' => 'SK/UCIC/2026/DEKAN-01',
                        'sk_mulai_tanggal' => '2026-01-01',
                        'sk_selesai_tanggal' => '2028-01-01',
                    ],
                    [
                        'jabatan' => 'Ketua Program Studi',
                        'jenis_sk' => 'SK Jabatan Struktural',
                        'nomor_sk' => 'SK/UCIC/2026/KAPRODI-02',
                        'sk_mulai_tanggal' => '2026-06-01',
                        'sk_selesai_tanggal' => '2028-06-01',
                        'sk_file' => UploadedFile::fake()->create('sk-kaprodi.pdf', 100, 'application/pdf'),
                    ],
                ],
            ])
            ->assertSessionHasNoErrors();

        $pegawai->refresh();
        $this->assertEquals('Dekan, Ketua Program Studi', $pegawai->jabatan_struktural);
        $this->assertCount(2, $pegawai->sk_struktural_list);
        $this->assertNotEmpty($pegawai->histori_sk_struktural);
        $this->assertEquals('Kepala Laboratorium', $pegawai->histori_sk_struktural[0]['jabatan_struktural']);
    }
}