<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_plan_items', function (Blueprint $table) {
            $table->json('baseline_snapshot')->nullable()->after('payroll_component_schedule');
            $table->json('tunjangan_tambahan')->nullable()->after('tunj_lain');
            $table->boolean('has_changes')->default(false)->after('catatan')->index();
            $table->string('alasan_perubahan', 500)->nullable()->after('has_changes');
            $table->json('change_details')->nullable()->after('alasan_perubahan');
            $table->boolean('is_applied')->default(false)->after('change_details')->index();
            $table->timestamp('applied_at')->nullable()->after('is_applied');
        });

        // Isi baseline_snapshot otomatis untuk data perencanaan yang sudah ada
        $rows = DB::table('payroll_plan_items')->get();

        foreach ($rows as $row) {
            $snapshot = [
                'gaji_pokok' => (float) ($row->gaji_pokok ?? 0),
                'tunj_fungsional' => (float) ($row->tunj_fungsional ?? 0),
                'tunj_struktural' => (float) ($row->tunj_struktural ?? 0),
                'tunj_kos' => (float) ($row->tunj_kos ?? 0),
                'tunj_kehadiran' => (float) ($row->tunj_kehadiran ?? 0),
                'honor_kelebihan_mengajar' => (float) ($row->honor_kelebihan_mengajar ?? 0),
                'honor_bimbingan_penguji' => (float) ($row->honor_bimbingan_penguji ?? 0),
                'tunjangan_serdos' => (float) ($row->tunjangan_serdos ?? 0),
                'tunj_lain' => (float) ($row->tunj_lain ?? 0),
                'pph21' => (float) ($row->pph21 ?? 0),
                'koperasi' => (float) ($row->koperasi ?? 0),
                'pinjaman_kasbon' => (float) ($row->pinjaman_kasbon ?? 0),
                'potongan_absensi' => (float) ($row->potongan_absensi ?? 0),
                'potongan_lain' => (float) ($row->potongan_lain ?? 0),
                'total_penghasilan' => (float) ($row->total_penghasilan ?? 0),
                'total_potongan' => (float) ($row->total_potongan ?? 0),
                'take_home_pay' => (float) ($row->take_home_pay ?? 0),
                'thp_reguler' => (float) ($row->thp_reguler ?? 0),
                'thp_tambahan' => (float) ($row->thp_tambahan ?? 0),
            ];

            DB::table('payroll_plan_items')
                ->where('id', $row->id)
                ->update(['baseline_snapshot' => json_encode($snapshot)]);
        }
    }

    public function down(): void
    {
        Schema::table('payroll_plan_items', function (Blueprint $table) {
            $table->dropIndex(['has_changes']);
            $table->dropIndex(['is_applied']);
            $table->dropColumn([
                'baseline_snapshot',
                'tunjangan_tambahan',
                'has_changes',
                'alasan_perubahan',
                'change_details',
                'is_applied',
                'applied_at',
            ]);
        });
    }
};