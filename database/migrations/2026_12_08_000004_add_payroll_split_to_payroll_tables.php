<?php

use App\Services\PayrollCalculator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_pegawai', function (Blueprint $table) {
            $table->json('payroll_component_schedule')->nullable()->after('tunj_lain_rincian');
            $table->decimal('total_payroll_reguler', 15, 2)->default(0)->after('total_penghasilan_bruto');
            $table->decimal('total_payroll_tambahan', 15, 2)->default(0)->after('total_payroll_reguler');
            $table->decimal('thp_reguler', 15, 2)->default(0)->after('take_home_pay');
            $table->decimal('thp_tambahan', 15, 2)->default(0)->after('thp_reguler');
        });

        Schema::table('payroll_plan_items', function (Blueprint $table) {
            $table->json('payroll_component_schedule')->nullable()->after('is_bpjs_eligible');
            $table->decimal('total_payroll_reguler', 15, 2)->default(0)->after('total_penghasilan');
            $table->decimal('total_payroll_tambahan', 15, 2)->default(0)->after('total_payroll_reguler');
            $table->decimal('thp_reguler', 15, 2)->default(0)->after('take_home_pay');
            $table->decimal('thp_tambahan', 15, 2)->default(0)->after('thp_reguler');
        });

        $defaultSchedule = PayrollCalculator::DEFAULT_COMPONENT_SCHEDULE;

        foreach (['data_pegawai', 'payroll_plan_items'] as $tableName) {
            $rows = DB::table($tableName)->get();

            foreach ($rows as $row) {
                $isDosen = ($row->jenis_pegawai ?? 'DOSEN') === 'DOSEN';
                $components = [
                    'tunj_fungsional' => (float) ($row->tunj_fungsional ?? 0),
                    'tunj_struktural' => (float) ($row->tunj_struktural ?? 0),
                    'tunj_kos' => (float) ($row->tunj_kos ?? 0),
                    'tunj_kehadiran' => (float) ($row->tunj_kehadiran ?? 0),
                    'honor_kelebihan_mengajar' => $isDosen ? (float) ($row->honor_kelebihan_mengajar ?? 0) : 0.0,
                    'honor_bimbingan_penguji' => $isDosen ? (float) ($row->honor_bimbingan_penguji ?? 0) : 0.0,
                    'tunjangan_serdos' => $isDosen ? (float) ($row->tunjangan_serdos ?? 0) : 0.0,
                    'tunj_lain' => (float) ($row->tunj_lain ?? 0),
                ];

                $reguler = round((float) ($row->gaji_pokok ?? 0), 2);
                $tambahan = 0.0;

                foreach ($components as $key => $amount) {
                    if (($defaultSchedule[$key] ?? PayrollCalculator::SCHEDULE_REGULER) === PayrollCalculator::SCHEDULE_TAMBAHAN) {
                        $tambahan += $amount;
                    } else {
                        $reguler += $amount;
                    }
                }

                $reguler = round($reguler, 2);
                $tambahan = round($tambahan, 2);
                $totalPotongan = round((float) ($row->total_potongan ?? 0), 2);

                DB::table($tableName)
                    ->where('id', $row->id)
                    ->update([
                        'payroll_component_schedule' => json_encode($defaultSchedule),
                        'total_payroll_reguler' => $reguler,
                        'total_payroll_tambahan' => $tambahan,
                        'thp_reguler' => round($reguler - $totalPotongan, 2),
                        'thp_tambahan' => $tambahan,
                    ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('payroll_plan_items', function (Blueprint $table) {
            $table->dropColumn([
                'payroll_component_schedule',
                'total_payroll_reguler',
                'total_payroll_tambahan',
                'thp_reguler',
                'thp_tambahan',
            ]);
        });

        Schema::table('data_pegawai', function (Blueprint $table) {
            $table->dropColumn([
                'payroll_component_schedule',
                'total_payroll_reguler',
                'total_payroll_tambahan',
                'thp_reguler',
                'thp_tambahan',
            ]);
        });
    }
};