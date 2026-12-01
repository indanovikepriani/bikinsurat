<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PrepareVercelDeployment extends Command
{
    protected $signature = 'vercel:prepare';

    protected $description = 'Run migrations and seed the demo data only once for Vercel deployments';

    public function handle(): int
    {
        $this->call('migrate', ['--force' => true]);

        if (! Schema::hasTable('users') || DB::table('users')->count() === 0) {
            $this->call('db:seed', ['--force' => true]);
        } else {
            $this->info('Data demo sudah ada, seeding dilewati agar data pengguna tidak terhapus.');
        }

        return self::SUCCESS;
    }
}
