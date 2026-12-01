<?php

namespace Database\Seeders;

use App\Models\SystemErrorLog;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SystemErrorLogSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (SystemErrorLog::query()->exists()) {
            return;
        }

        $logs = [
            ['level' => 'info', 'message' => 'Pembersihan cache harian selesai tanpa kendala.', 'source' => 'scheduler', 'resolved' => true, 'minutes_ago' => 180],
            ['level' => 'warning', 'message' => 'Mode fallback lokal aktif karena GEMINI_API_KEY belum diisi.', 'source' => 'gemini', 'resolved' => false, 'minutes_ago' => 95],
            ['level' => 'warning', 'message' => 'Mode simulasi QRIS aktif karena MIDTRANS_SERVER_KEY belum diisi.', 'source' => 'midtrans', 'resolved' => false, 'minutes_ago' => 70],
            ['level' => 'error', 'message' => 'Contoh log error: koneksi layanan eksternal timeout setelah 30 detik.', 'source' => 'integration', 'resolved' => false, 'minutes_ago' => 18],
        ];

        foreach ($logs as $log) {
            SystemErrorLog::forceCreate([
                'level' => $log['level'],
                'message' => $log['message'],
                'source' => $log['source'],
                'resolved' => $log['resolved'],
                'created_at' => now()->subMinutes($log['minutes_ago']),
                'updated_at' => now()->subMinutes($log['minutes_ago']),
            ]);
        }
    }
}
