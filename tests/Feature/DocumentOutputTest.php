<?php

namespace Tests\Feature;

use App\Models\DataPegawai;
use App\Models\MasterData;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentOutputTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private DataPegawai $dosen;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::create(2026, 12, 3, 10, 0, 0));
        $this->withoutVite();
        $this->seed(MasterDataSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->forceFill(['is_active' => true])->save();

        Storage::fake('public');

        $fti = MasterData::where('category', 'fakultas')->where('code', 'FTI')->firstOrFail();
        $ti = MasterData::where('category', 'program_studi')->where('code', 'TI')->firstOrFail();
        $dtFull = MasterData::where('category', 'status_kepegawaian')->where('code', 'DT_FULL')->firstOrFail();
        $aktif = MasterData::where('category', 'status_keaktifan')->where('code', 'AKTIF')->firstOrFail();
        $s3 = MasterData::where('category', 'jenjang_pendidikan')->where('code', 'S3')->firstOrFail();

        $this->actingAs($this->admin)->post(route('pegawai.store'), [
            'jenis_pegawai' => 'DOSEN',
            'periode' => '2026-11',
            'nama' => 'Dr. Audit Dokumen, M.Kom.',
            'nip_nik_yayasan' => 'UCIC-DOC-001',
            'nidn_nidk_nuptk' => '0488776655',
            'tgl_perolehan_nidn' => '2020-01-15',
            'fakultas_master_id' => $fti->id,
            'program_studi_master_id' => $ti->id,
            'status_kepegawaian_master_id' => $dtFull->id,
            'status_keaktifan_master_id' => $aktif->id,
            'jenjang_pendidikan_master_id' => $s3->id,
            'jabatan_fungsional' => 'Lektor',
            'tgl_masuk_jad' => '2023-05-01',
            'jabatan_struktural_list' => ['Dekan'],
            'jenis_sk' => 'SK Jabatan Struktural',
            'nomor_sk' => 'SK/UCIC/2026/DOC1',
            'sk_mulai_tanggal' => '2026-01-01',
            'sk_selesai_tanggal' => '2028-01-01',
            'sk_file' => UploadedFile::fake()->create('sk-resmi-dekan.pdf', 120, 'application/pdf'),
            'serdos' => 'Sudah',
            'tunjangan_serdos' => 3200000,
            'gaji_pokok' => 6000000,
            'tunj_fungsional' => 1500000,
            'tunj_struktural' => 2000000,
            'tunj_kos' => 400000,
            'tunj_kehadiran' => 600000,
            'nama_bank' => 'Bank Mandiri',
            'no_rekening' => '1340011223344',
            'atas_nama_rekening' => 'Audit Dokumen',
        ])->assertSessionHasNoErrors();

        $this->dosen = DataPegawai::where('nip_nik_yayasan', 'UCIC-DOC-001')->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_semua_halaman_sisa_dapat_dibuka_tanpa_error(): void
    {
        $this->actingAs($this->admin)->get(route('laporan.index', ['periode' => '2026-11']))->assertOk();
        $this->actingAs($this->admin)->get(route('users.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('users.create'))->assertOk();
        $this->actingAs($this->admin)->get(route('account.password.edit'))->assertOk();
        $this->actingAs($this->admin)->get(route('audit-logs.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('master-data.index', ['category' => 'jabatan_fungsional']))->assertOk();
    }

    public function test_output_slip_gaji_pdf_dan_file_sk_berjalan_normal(): void
    {
        $pdfResponse = $this->actingAs($this->admin)
            ->get(route('pegawai.slip-pdf', $this->dosen));

        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));

        $skResponse = $this->actingAs($this->admin)
            ->get(route('pegawai.sk-file', $this->dosen));

        $skResponse->assertOk();
        $this->assertStringContainsString('sk-resmi-dekan.pdf', (string) $skResponse->headers->get('content-disposition'));
    }

    public function test_output_laporan_pdf_dan_export_excel_berjalan_normal(): void
    {
        $laporanPdf = $this->actingAs($this->admin)
            ->get(route('laporan.print', ['periode' => '2026-11']));

        $laporanPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $laporanPdf->headers->get('content-type'));

        $excelLaporan = $this->actingAs($this->admin)
            ->get(route('laporan.export-excel', ['periode' => '2026-11']));

        $excelLaporan->assertOk();
        $this->assertStringContainsString('.xlsx', (string) $excelLaporan->headers->get('content-disposition'));

        $excelPegawai = $this->actingAs($this->admin)
            ->get(route('pegawai.export-excel', ['periode' => '2026-11']));

        $excelPegawai->assertOk();
        $this->assertStringContainsString('.xlsx', (string) $excelPegawai->headers->get('content-disposition'));
    }
}