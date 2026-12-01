<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('admin_users')->updateOrInsert(
            ['username' => 'admin'],
            [
                'username' => 'admin',
                'password' => Hash::make('SuratKilat@2026'),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}
