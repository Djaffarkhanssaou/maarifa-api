<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class SeedIfEmpty extends Command
{
    protected $signature = 'app:seed-if-empty';

    protected $description = 'Seed the demo data only when the database is still empty (used on deploy)';

    public function handle(): int
    {
        if (User::query()->exists()) {
            $this->info('Database already has data, skipping seeders.');

            return self::SUCCESS;
        }

        return $this->call('db:seed', ['--force' => true]);
    }
}
