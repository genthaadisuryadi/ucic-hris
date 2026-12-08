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

        $this->actingAs($this->admin)
            ->post(route('perencanaan-penggajian.store'), [
                'periode' => $nextPeriode,
                'source_mode' => 'data_pegawai',
                'catatan' => 'Perencanaan terpisah Januari 2027',
            ])
            ->assertSessionHasNoErrors();

        $period = PayrollPeriod::where('periode', $nextPeriode)->firstOrFail();

        $this->assertEquals(19, $period->items()->count());
        $this->assertEquals($initialDataPegawaiCount, DataPegawai::count());

        $this->actingAs($this->admin)
            ->patch(route('perencanaan-penggajian.update-status', $period), [
                'status_pembayaran' => PayrollPeriod::STATUS_SUDAH,
            ])
            ->assertSessionHasNoErrors();

        $period->refresh();
        $this->assertEquals(PayrollPeriod::STATUS_SUDAH, $period->status_pembayaran);
        $this->assertEquals(PayrollPeriod::STATUS_SUDAH, $period->status_pembayaran_reguler);
        $this->assertEquals(PayrollPeriod::STATUS_SUDAH, $period->status_pembayaran_tambahan);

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

        $this->actingAs($this->admin)
            ->get(route('dashboard', ['periode' => $nextPeriode]))
            ->assertOk()
            ->assertSee('Sudah Dibayarkan');

        $this->actingAs($this->admin)
            ->get(route('pegawai.show', $masterPegawai))
            ->assertOk()
            ->assertSee('Riwayat Penggajian Pegawai')
            ->assertSee($nextPeriode);

        $this->actingAs($this->admin)
            ->delete(route('perencanaan-penggajian.destroy-item', [$period, $planItem]))
            ->assertSessionHasNoErrors();

        $this->assertEquals(18, PayrollPlanItem::where('payroll_period_id', $period->id)->count());
        $this->assertEquals($initialDataPegawaiCount, DataPegawai::count());
    }

    public function test_dual_status_pembayaran_reguler_dan_tambahan_terpisah(): void
    {
        $nextPeriode = Carbon::createFromFormat('Y-m', $this->activePeriode)->addMonths(2)->format('Y-m');

        $this->actingAs($this->admin)
            ->post(route('perencanaan-penggajian.store'), [
                'periode' => $nextPeriode,
                'source_mode' => 'data_pegawai',
            ])
            ->assertSessionHasNoErrors();

        $period = PayrollPeriod::where('periode', $nextPeriode)->firstOrFail();

        $this->assertFalse($period->isRegulerPaid());
        $this->assertFalse($period->isTambahanPaid());
        $this->assertFalse($period->isPaid());

        $this->actingAs($this->admin)
            ->patch(route('perencanaan-penggajian.update-status', $period), [
                'payment_type' => PayrollPeriod::PAYMENT_REGULER,
                'status_pembayaran' => PayrollPeriod::STATUS_SUDAH,
            ])
            ->assertSessionHasNoErrors();

        $period->refresh();
        $this->assertTrue($period->isRegulerPaid());
        $this->assertFalse($period->isTambahanPaid());
        $this->assertEquals(PayrollPeriod::STATUS_BELUM, $period->status_pembayaran);

        $this->actingAs($this->admin)
            ->patch(route('perencanaan-penggajian.update-status', $period), [
                'payment_type' => PayrollPeriod::PAYMENT_TAMBAHAN,
                'status_pembayaran' => PayrollPeriod::STATUS_SUDAH,
            ])
            ->assertSessionHasNoErrors();

        $period->refresh();
        $this->assertTrue($period->isRegulerPaid());
        $this->assertTrue($period->isTambahanPaid());
        $this->assertTrue($period->isPaid());
        $this->assertEquals(PayrollPeriod::STATUS_SUDAH, $period->status_pembayaran);

        $this->actingAs($this->admin)
            ->patch(route('perencanaan-penggajian.update-status', $period), [
                'payment_type' => PayrollPeriod::PAYMENT_REGULER,
                'status_pembayaran' => PayrollPeriod::STATUS_BELUM,
            ])
            ->assertSessionHasNoErrors();

        $period->refresh();
        $this->assertFalse($period->isRegulerPaid());
        $this->assertTrue($period->isTambahanPaid());
        $this->assertEquals(PayrollPeriod::STATUS_BELUM, $period->status_pembayaran);
    }

    public function test_rencanakan_perubahan_reset_dan_terapkan_semua_perubahan_periode_ini(): void
    {
        $nextPeriode = Carbon::createFromFormat('Y-m', $this->activePeriode)->addMonths(3)->format('Y-m');

        $this->actingAs($this->admin)
            ->post(route('perencanaan-penggajian.store'), [
                'periode' => $nextPeriode,
                'source_mode' => 'data_pegawai',
            ])
            ->assertSessionHasNoErrors();

        $period = PayrollPeriod::where('periode', $nextPeriode)->firstOrFail();
        $items = $period->items()->orderBy('nama')->take(3)->get();
        [$itemA, $itemB, $itemC] = [$items[0], $items[1], $items[2]];

        $origA = DataPegawai::where('periode', $this->activePeriode)
            ->where('nip_nik_yayasan', $itemA->nip_nik_yayasan)
            ->firstOrFail();
        $origGapokA = (float) $origA->gaji_pokok;

        // 1. Rencanakan ubah pegawai A (naik gaji pokok + tambah tunjangan baru)
        $this->actingAs($this->admin)
            ->put(route('perencanaan-penggajian.update-item', [$period, $itemA]), [
                'gaji_pokok' => $origGapokA + 1000000,
                'tunj_fungsional' => $itemA->tunj_fungsional,
                'tunj_struktural' => $itemA->tunj_struktural,
                'tunj_kos' => $itemA->tunj_kos,
                'tunj_kehadiran' => $itemA->tunj_kehadiran,
                'honor_kelebihan_mengajar' => $itemA->honor_kelebihan_mengajar,
                'honor_bimbingan_penguji' => $itemA->honor_bimbingan_penguji,
                'tunjangan_serdos' => $itemA->tunjangan_serdos,
                'tunj_lain' => $itemA->tunj_lain,
                'tunjangan_tambahan' => [
                    ['keterangan' => 'Kunjungan Luar Kota', 'nominal' => 500000],
                ],
                'pph21' => $itemA->pph21,
                'koperasi' => $itemA->koperasi,
                'pinjaman_kasbon' => $itemA->pinjaman_kasbon,
                'potongan_absensi' => $itemA->potongan_absensi,
                'potongan_lain' => $itemA->potongan_lain,
                'alasan_perubahan' => 'Kenaikan berkala & dinas luar kota',
            ])
            ->assertSessionHasNoErrors();

        // 2. Rencanakan ubah pegawai B
        $this->actingAs($this->admin)
            ->put(route('perencanaan-penggajian.update-item', [$period, $itemB]), [
                'gaji_pokok' => $itemB->gaji_pokok + 500000,
                'tunj_fungsional' => $itemB->tunj_fungsional,
                'tunj_struktural' => $itemB->tunj_struktural,
                'tunj_kos' => $itemB->tunj_kos,
                'tunj_kehadiran' => $itemB->tunj_kehadiran,
                'honor_kelebihan_mengajar' => $itemB->honor_kelebihan_mengajar,
                'honor_bimbingan_penguji' => $itemB->honor_bimbingan_penguji,
                'tunjangan_serdos' => $itemB->tunjangan_serdos,
                'tunj_lain' => $itemB->tunj_lain,
                'pph21' => $itemB->pph21,
                'koperasi' => $itemB->koperasi,
                'pinjaman_kasbon' => $itemB->pinjaman_kasbon,
                'potongan_absensi' => $itemB->potongan_absensi,
                'potongan_lain' => $itemB->potongan_lain,
                'alasan_perubahan' => 'Penyesuaian kinerja',
            ])
            ->assertSessionHasNoErrors();

        // 3. Rencanakan ubah pegawai C lalu Reset ke gaji dasar
        $this->actingAs($this->admin)
            ->put(route('perencanaan-penggajian.update-item', [$period, $itemC]), [
                'gaji_pokok' => $itemC->gaji_pokok + 300000,
                'alasan_perubahan' => 'Batal diubah',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)
            ->post(route('perencanaan-penggajian.reset-item', [$period, $itemC]))
            ->assertSessionHasNoErrors();

        $itemA->refresh();
        $itemB->refresh();
        $itemC->refresh();

        $this->assertTrue($itemA->has_changes);
        $this->assertFalse($itemA->is_applied);
        $this->assertEquals('Kenaikan berkala & dinas luar kota', $itemA->alasan_perubahan);
        $this->assertNotEmpty($itemA->change_details);
        $this->assertTrue($itemB->has_changes);
        $this->assertFalse($itemC->has_changes);

        // Tab Ringkasan Perubahan menampilkan A & B serta tombol Terapkan Semua
        $this->actingAs($this->admin)
            ->get(route('perencanaan-penggajian.show', ['payrollPeriod' => $period, 'tab' => 'perubahan']))
            ->assertOk()
            ->assertSee($itemA->nama)
            ->assertSee($itemB->nama)
            ->assertSee('Terapkan Semua Perubahan Periode Ini');

        // 4. Klik Terapkan Semua Perubahan Periode Ini
        $this->actingAs($this->admin)
            ->post(route('perencanaan-penggajian.apply-all', $period))
            ->assertSessionHasNoErrors();

        $itemA->refresh();
        $itemB->refresh();
        $origA->refresh();

        $this->assertTrue($itemA->is_applied);
        $this->assertTrue($itemB->is_applied);

        // Data historis periode lama tetap utuh
        $this->assertEquals($origGapokA, (float) $origA->gaji_pokok);

        // Data baru di periode target tercatat dengan gaji baru & histori perubahan detail
        $appliedRecordA = DataPegawai::where('periode', $nextPeriode)
            ->where('nip_nik_yayasan', $itemA->nip_nik_yayasan)
            ->firstOrFail();

        $this->assertEquals($origGapokA + 1000000, (float) $appliedRecordA->gaji_pokok);
        $this->assertNotEmpty($appliedRecordA->histori_kenaikan_gaji);

        $this->assertDatabaseHas('data_pegawai', [
            'periode' => $nextPeriode,
            'nip_nik_yayasan' => $itemB->nip_nik_yayasan,
            'gaji_pokok' => $itemB->gaji_pokok,
        ]);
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

        $this->actingAs($this->admin)
            ->post(route('peninjauan-gaji.apply', $pegawai))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('data_pegawai', [
            'periode' => $nextDate->format('Y-m'),
            'nip_nik_yayasan' => 'UCIC-DSN-002',
            'gaji_pokok' => 10000000,
            'tunj_lain' => 1500000,
        ]);
    }
}