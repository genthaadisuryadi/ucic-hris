<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_pegawai', function (Blueprint $table) {
            $table->json('sk_struktural_list')->nullable()->after('sk_file_name');
        });

        // Migrasi otomatis data SK lama ke format per-jabatan agar data eksisting langsung terbaca
        $rows = DB::table('data_pegawai')
            ->whereNotNull('jabatan_struktural')
            ->where('jabatan_struktural', '!=', '')
            ->get([
                'id',
                'jabatan_struktural',
                'jenis_sk',
                'nomor_sk',
                'sk_mulai_tanggal',
                'sk_selesai_tanggal',
                'sk_file_path',
                'sk_file_name',
            ]);

        foreach ($rows as $row) {
            $jabatans = array_values(array_filter(array_map('trim', explode(',', (string) $row->jabatan_struktural))));
            if (empty($jabatans)) {
                continue;
            }

            $list = [];
            foreach ($jabatans as $jab) {
                $list[] = [
                    'jabatan' => $jab,
                    'jenis_sk' => $row->jenis_sk ?: 'SK Jabatan Struktural',
                    'nomor_sk' => $row->nomor_sk,
                    'sk_mulai_tanggal' => $row->sk_mulai_tanggal,
                    'sk_selesai_tanggal' => $row->sk_selesai_tanggal,
                    'sk_file_path' => $row->sk_file_path,
                    'sk_file_name' => $row->sk_file_name,
                ];
            }

            DB::table('data_pegawai')
                ->where('id', $row->id)
                ->update(['sk_struktural_list' => json_encode($list)]);
        }
    }

    public function down(): void
    {
        Schema::table('data_pegawai', function (Blueprint $table) {
            $table->dropColumn('sk_struktural_list');
        });
    }
};