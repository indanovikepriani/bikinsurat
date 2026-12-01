<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $password = config('app.demo_user_password', 'SuratKilat@2026');

        User::updateOrCreate(
            ['username' => 'user'],
            [
                'name' => 'Pengguna Demo',
                'email' => null,
                'password' => Hash::make($password),
                'role' => 'user',
            ]
        );

        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator',
                'email' => null,
                'password' => Hash::make($password),
                'role' => 'admin',
            ]
        );
    }
}
