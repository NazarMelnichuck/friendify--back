<?php

use Illuminate\Console\Scheduling\Schedule;
use App\Jobs\UpdateSitemapJob;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        $schedule->job(new UpdateSitemapJob)->everyMinute();
    }

    protected function commands(): void
    {
    }
}
