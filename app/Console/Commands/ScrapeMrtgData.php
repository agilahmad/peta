<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\MrtgScraperService;

class ScrapeMrtgData extends Command
{
    protected $signature = 'mrtg:scrape {--all}';
    protected $description = 'Scrape MRTG data for all services';

    protected MrtgScraperService $scraper;

    public function __construct(MrtgScraperService $scraper)
    {
        parent::__construct();
        $this->scraper = $scraper;
    }

    public function handle()
    {
        $this->info('Starting MRTG scraping...');

        if ($this->option('all')) {
            $result = $this->scraper->scrapeAndStoreAllServices();

            $this->info("Done.");
            $this->info("Success: {$result['success']}");
            $this->info("Failed: {$result['failed']}");
            $this->info("Total: {$result['total']}");
        } else {
            $this->warn('Use --all option');
        }
    }
}
