<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_periods', function (Blueprint $table) {
            $table->string('status_pembayaran_reguler', 30)->default('BELUM_DIBAYARKAN')->after('status_pembayaran');
            $table->timestamp('paid_reguler_at')->nullable()->after('status_pembayaran_reguler');
            $table->string('status_pembayaran_tambahan', 30)->default('BELUM_DIBAYARKAN')->after('paid_reguler_at');
            $table->timestamp('paid_tambahan_at')->nullable()->after('status_pembayaran_tambahan');
        });

        // Sinkronisasi data periode lama yang sudah terlanjur berstatus SUDAH_DIBAYARKAN
        DB::table('payroll_periods')
            ->where('status_pembayaran', 'SUDAH_DIBAYARKAN')
            ->update([
                'status_pembayaran_reguler' => 'SUDAH_DIBAYARKAN',
                'paid_reguler_at' => DB::raw('paid_at'),
                'status_pembayaran_tambahan' => 'SUDAH_DIBAYARKAN',
                'paid_tambahan_at' => DB::raw('paid_at'),
            ]);
    }

    public function down(): void
    {
        Schema::table('payroll_periods', function (Blueprint $table) {
            $table->dropColumn([
                'status_pembayaran_reguler',
                'paid_reguler_at',
                'status_pembayaran_tambahan',
                'paid_tambahan_at',
            ]);
        });
    }
};