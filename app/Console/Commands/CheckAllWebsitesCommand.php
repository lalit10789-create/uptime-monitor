<?php

namespace App\Console\Commands;

use App\Jobs\CheckWebsiteJob;
use App\Models\Website;
use Illuminate\Console\Command;

/**
 * Dispatches a CheckWebsiteJob for every monitored website.
 *
 * Runs every 15 minutes via Laravel's task scheduler (routes/console.php).
 * By dispatching individual queued jobs, checks run concurrently across
 * multiple Redis queue workers — crucial for scaling to hundreds of clients.
 */
class CheckAllWebsitesCommand extends Command
{
    protected $signature   = 'monitor:check-all';
    protected $description = 'Dispatch jobs to check all monitored websites';

    public function handle(): int
    {
        $count = 0;

        // Eager-load client to avoid N+1 inside CheckWebsiteJob
        Website::with('client')->chunk(100, function ($websites) use (&$count) {
            foreach ($websites as $website) {
                CheckWebsiteJob::dispatch($website)->onQueue('monitoring');
                $count++;
            }
        });

        $this->info("Dispatched {$count} website check jobs.");

        return self::SUCCESS;
    }
}
