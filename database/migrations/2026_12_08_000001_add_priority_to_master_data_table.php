<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_data', function (Blueprint $table) {
            $table->unsignedInteger('priority')->default(100)->after('name')->index();
        });

        // Isi priority awal otomatis untuk data yang sudah ada di database
        $defaults = [
            'jabatan_fungsional' => [
                'GB' => 1,
                'LK' => 2,
                'L' => 3,
                'AA' => 4,
                'TP' => 5,
            ],
            'jenjang_pendidikan' => [
                'S3' => 1,
                'S2' => 2,
                'S1' => 3,
                'D3' => 4,
                'SMA' => 5,
            ],
            'pangkat_golongan' => [
                'IV_B' => 1,
                'IV_A' => 2,
                'III_D' => 3,
                'III_C' => 4,
                'III_B' => 5,
                'III_A' => 6,
            ],
            'jabatan_struktural' => [
                'REKTOR' => 1,
                'WAREK' => 2,
                'DEKAN' => 3,
                'KAPRODI' => 4,
                'KABAG' => 5,
                'KALAB' => 6,
                'STAFF' => 7,
            ],
            'status_kepegawaian' => [
                'DT_FULL' => 1,
                'DTK' => 2,
                'TETAP' => 3,
                'KONTRAK' => 4,
                'PERCOBAAN' => 5,
                'DLB' => 6,
            ],
            'status_keaktifan' => [
                'AKTIF' => 1,
                'TUGAS_BELAJAR' => 2,
                'CUTI' => 3,
                'NONAKTIF' => 4,
            ],
        ];

        foreach ($defaults as $category => $codes) {
            foreach ($codes as $code => $priority) {
                DB::table('master_data')
                    ->where('category', $category)
                    ->where('code', $code)
                    ->update(['priority' => $priority]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('master_data', function (Blueprint $table) {
            $table->dropIndex(['priority']);
            $table->dropColumn('priority');
        });
    }
};