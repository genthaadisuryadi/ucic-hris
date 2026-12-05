<?php

namespace Tests\Feature;

use App\Models\DataPegawai;
use App\Models\MasterData;
use App\Models\PayrollPeriod;
use App\Models\PayrollPlanItem;
use App\Models\User;
use App\Services\SalaryReviewService;
use Carbon\Carbon;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\ProductionSeeder;
use Database\Seeders\SimpegDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollPlanningTest extends TestCase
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

    public function test_perencanaan_gaji_pakai_tabel_terpisah_dan_tidak_mengubah_data_pegawai(): void
    {
        $nextPeriode = Carbon::createFromFormat('Y-m', $this->activePeriode)->addMonth()->format('Y-m');
        $initialDataPegawaiCount = DataPegawai::count();

        // 1. Buat perencanaan baru dengan mode default (tarik dari tabel Data Pegawai)
        $this->actingAs($this->admin)
            ->post(route('perencanaan-penggajian.store'), [
                'periode' => $nextPeriode,
                'source_mode' => 'data_pegawai',
                'catatan' => 'Perencanaan terpisah Januari 2027',
            ])
            ->assertSessionHasNoErrors();

        $period = PayrollPeriod::where('periode', $nextPeriode)->firstOrFail();

        // Data masuk ke tabel terpisah payroll_plan_items (19 pegawai aktif), tabel data_pegawai TIDAK bertambah
        $this->assertEquals(19, $period->items()->count());
        $this->assertEquals($initialDataPegawaiCount, DataPegawai::count());

        // 2. Ubah status pembayaran menjadi Sudah Dibayarkan
        $this->actingAs($this->admin)
            ->patch(route('perencanaan-penggajian.update-status', $period), [
                'status_pembayaran' => PayrollPeriod::STATUS_SUDAH,
            ])
            ->assertSessionHasNoErrors();

        $period->refresh();
        $this->assertEquals(PayrollPeriod::STATUS_SUDAH, $period->status_pembayaran);

        // 3. Edit gaji di tabel perencanaan -> TIDAK mengubah gaji pokok di tabel data_pegawai
        $planItem = $period->items()->where('nip_nik_yayasan', 'UCIC-DSN-002')->firstOrFail();
        $masterPegawai = DataPegawai::where('nip_nik_yayasan', 'UCIC-DSN-002')->firstOrFail();
        $originalMasterGapok = (float) $masterPegawai->gaji_pokok;

        $this->actingAs($this->admin)
            ->put(route('perencanaan-penggajian.update-item', [$period, $planItem]), [
                'gaji_pokok' => 11000000,
                'tunj_fungsional' => 3000000,
                'tunj_struktural' => 4500000,
                'tunj_kos' => 600000,
                'tunj_kehadiran' => 600000,
                'tunjangan_serdos' => 5000000,
                'tunj_lain' => 500000,
                'pph21' => 850000,
                'koperasi' => 200000,
            ])
            ->assertSessionHasNoErrors();

        $planItem->refresh();
        $masterPegawai->refresh();
        $this->assertEquals(11000000.0, (float) $planItem->gaji_pokok);
        $this->assertEquals($originalMasterGapok, (float) $masterPegawai->gaji_pokok);

        // 4. Dashboard & Detail Pegawai membaca riwayat dari tabel perencanaan
        $this->actingAs($this->admin)
            ->get(route('dashboard', ['periode' => $nextPeriode]))
            ->assertOk()
            ->assertSee('Sudah Dibayarkan');

        $this->actingAs($this->admin)
            ->get(route('pegawai.show', $masterPegawai))
            ->assertOk()
            ->assertSee('Riwayat Penggajian Pegawai')
            ->assertSee($nextPeriode);

        // 5. Hapus item di tabel perencanaan -> master data_pegawai tetap utuh
        $this->actingAs($this->admin)
            ->delete(route('perencanaan-penggajian.destroy-item', [$period, $planItem]))
            ->assertSessionHasNoErrors();

        $this->assertEquals(18, PayrollPlanItem::where('payroll_period_id', $period->id)->count());
        $this->assertEquals($initialDataPegawaiCount, DataPegawai::count());
    }

    public function test_peninjauan_gaji_dengan_tambah_tunjangan_dan_langsung_terapkan(): void
    {
        $pegawai = DataPegawai::where('periode', $this->activePeriode)
            ->where('nip_nik_yayasan', 'UCIC-DSN-002')
            ->firstOrFail();

        $nextDate = Carbon::createFromFormat('Y-m', $this->activePeriode)->addMonth()->startOfMonth();

        $this->actingAs($this->admin)
            ->post(route('peninjauan-gaji.save', $pegawai), [
                'gaji_pokok_usulan' => 10000000,
                'tunjangan_lainnya_usulan' => 500000,
                'tunjangan_tambahan' => [
                    ['keterangan' => 'Tunjangan Riset Unggulan', 'nominal' => 750000],
                    ['keterangan' => 'Tunjangan Akreditasi', 'nominal' => 250000],
                ],
                'tanggal_berlaku' => $nextDate->format('Y-m-d'),
                'alasan_peninjauan' => 'Kenaikan gaji & penambahan tunjangan riset',
            ])
            ->assertSessionHasNoErrors();

        $pegawai->refresh();
        $this->assertEquals(SalaryReviewService::STATUS_DIAJUKAN, $pegawai->review_status);
        $this->assertEquals(1000000.0, (float) ($pegawai->rencana_peninjauan_gaji['total_tunjangan_tambahan'] ?? 0));

        // Langsung Terapkan
        $this->actingAs($this->admin)
            ->post(route('peninjauan-gaji.apply', $pegawai))
            ->assertSessionHasNoErrors();

        // Tunjangan Lain di periode berlaku = 500.000 + 750.000 + 250.000 = 1.500.000
        $this->assertDatabaseHas('data_pegawai', [
            'periode' => $nextDate->format('Y-m'),
            'nip_nik_yayasan' => 'UCIC-DSN-002',
            'gaji_pokok' => 10000000,
            'tunj_lain' => 1500000,
        ]);
    }
}