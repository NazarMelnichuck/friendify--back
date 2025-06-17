<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class UpdateSitemapJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $front_url = env("FRONTEND_URL");

        Http::withHeaders([
            'x-api-key' => env("SITEMAP_SECRET"),
        ])->post($front_url . 'api/sitemap');

        \Log::info('✅ Sitemap update job executed at: ' . now());
    }
}
