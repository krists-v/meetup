<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\BadgeService;
use Illuminate\Console\Command;

class SyncBadges extends Command
{
    protected $signature = 'badges:sync';

    protected $description = 'Award badges from games people already played or hosted';

    public function handle(BadgeService $badges): int
    {
        $awarded = 0;

        User::query()->orderBy('id')->chunkById(100, function ($users) use ($badges, &$awarded): void {
            foreach ($users as $user) {
                $awarded += $badges->sync($user)->count();
            }
        });

        $this->info('Awarded '.$awarded.' badges.');

        return self::SUCCESS;
    }
}
