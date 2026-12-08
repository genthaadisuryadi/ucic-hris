<?php

namespace Tests\Feature;

use App\Models\DataPegawai;
use App\Models\MasterData;
use App\Models\PayrollPeriod;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\ProductionSeeder;
use Database\Seeders\SimpegDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportPayrollPdfTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private string $activePeriode;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MasterDataSeeder::class);
        $this->seed(ProductionSeeder::class);
        $this->seed(SimpegDemoSeeder::class);

        $this->admin = User::where('email', 'keuangan@ucic.ac.id')->firstOrFail();
        $this->activePeriode = (string) MasterData::getParameterValue('periode_aktif', now()->format('Y-m'));
    }

    public function test_tombol_export_payroll_pdf_tampil_dan_menghasilkan_pdf(): void
    {
        // 1. Tombol "Export Payroll PDF" tampil di halaman Laporan
        $this->actingAs($this->admin)
            ->get(route('laporan.index', ['periode' => $this->activePeriode]))
            ->assertOk()
            ->assertSee('Export Payroll PDF');

        // 2. Endpoint Export Payroll PDF mengembalikan file PDF valid
        $response = $this->actingAs($this->admin)
            ->get(route('laporan.export-payroll-pdf', ['periode' => $this->activePeriode]));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));

        // 3. Cek template Blade memuat kolom Nama Pegawai, Nomor Rekening, Total (Take-Home Pay)
        $sample = DataPegawai::where('periode', $this->activePeriode)->orderBy('nama')->firstOrFail();
        $html = view('laporan.payroll-pdf', [
            'rows' => collect([(object) [
                'nama' => $sample->nama,
                'nama_bank' => $sample->nama_bank,
                'no_rekening' => $sample->no_rekening,
                'take_home_pay' => (float) $sample->take_home_pay,
            ]]),
            'periode' => $this->activePeriode,
            'periodeLabel' => $this->activePeriode,
            'jenisLabel' => 'Semua Pegawai',
            'sourceLabel' => 'Data Pegawai',
            'grandTotal' => (float) $sample->take_home_pay,
            'printedAt' => now()->format('d F Y H:i').' WIB',
        ])->render();

        $this->assertStringContainsString('Nama Pegawai', $html);
        $this->assertStringContainsString('Nomor Rekening', $html);
        $this->assertStringContainsString('Total', $html);
        $this->assertStringContainsString($sample->nama, $html);
        if ($sample->no_rekening) {
            $this->assertStringContainsString($sample->no_rekening, $html);
        }
        $this->assertStringContainsString(number_format((float) $sample->take_home_pay, 0, ',', '.'), $html);

        // 4. Uji Export Payroll PDF langsung dari halaman Perencanaan Penggajian
        $nextPeriode = Carbon::createFromFormat('Y-m', $this->activePeriode)->addMonth()->format('Y-m');
        $this->actingAs($this->admin)
            ->post(route('perencanaan-penggajian.store'), [
                'periode' => $nextPeriode,
                'source_mode' => 'data_pegawai',
            ])
            ->assertSessionHasNoErrors();

        $period = PayrollPeriod::where('periode', $nextPeriode)->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('perencanaan-penggajian.show', $period))
            ->assertOk()
            ->assertSee('Export Payroll PDF');

        $planPdfResponse = $this->actingAs($this->admin)
            ->get(route('laporan.export-payroll-pdf', ['payroll_period_id' => $period->id]));

        $planPdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $planPdfResponse->headers->get('content-type'));
    }
}