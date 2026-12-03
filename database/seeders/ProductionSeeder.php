<?php

namespace Database\Seeders;

use App\Models\MasterData;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed seluruh 13 kategori Master Data resmi UCIC (Fakultas, Prodi, Unit, JAD, Parameter)
        $this->call(MasterDataSeeder::class);

        // 2. Sesuaikan periode aktif default ke bulan berjalan saat deploy produksi
        MasterData::where('category', 'parameter')
            ->where('code', 'periode_aktif')
            ->update(['description' => now()->format('Y-m')]);

        // 3. Buat akun SUPER USER resmi (password awal dapat diatur via .env SEED_ADMIN_PASSWORD)
        $defaultPassword = (string) env('SEED_ADMIN_PASSWORD', 'UcicHris#2026!');

        $officialAdmins = [
            [
                'email' => 'keuangan@ucic.ac.id',
                'name' => 'Tim Keuangan & SDM UCIC',
            ],
            [
                'email' => 'rektor@ucic.ac.id',
                'name' => 'Pimpinan / Rektorat UCIC',
            ],
        ];

        foreach ($officialAdmins as $admin) {
            User::updateOrCreate(
                ['email' => $admin['email']],
                [
                    'name' => $admin['name'],
                    'password' => Hash::make($defaultPassword),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}