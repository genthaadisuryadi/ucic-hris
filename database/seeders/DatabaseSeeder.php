<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'keuangan@ucic.ac.id'],
            [
                'name' => 'Tim Keuangan & SDM UCIC',
                'password' => Hash::make('UcicFinance#2026!'),
                'role' => UserRole::SUPER_USER->value,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'rektor@ucic.ac.id'],
            [
                'name' => 'Rektor Universitas CIC',
                'password' => Hash::make('UcicRektor#2026!'),
                'role' => UserRole::SUPER_USER->value,
                'is_active' => true,
            ]
        );

        $this->call([
            MasterDataSeeder::class,
            SimpegDemoSeeder::class,
        ]);
    }
}