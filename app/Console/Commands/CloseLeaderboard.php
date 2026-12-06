<?php

namespace App\Console\Commands;

use App\Services\Leaderboard;
use Illuminate\Console\Command;

class CloseLeaderboard extends Command
{
    protected $signature = 'leaderboard:close';

    protected $description = 'Award last month\'s champion badges';

    public function handle(Leaderboard $board): int
    {
        $month = now('Europe/Riga')->subMonth()->startOfMonth();
        $awarded = $board->close($month);

        $this->info('Awarded '.$awarded.' champion badges for '.$month->timezone('Europe/Riga')->format('M Y').'.');

        return self::SUCCESS;
    }
}
