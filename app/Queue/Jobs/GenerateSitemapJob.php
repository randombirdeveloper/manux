<?php

declare(strict_types=1);

namespace App\Queue\Jobs;

use App\Queue\Job;
use App\Seo\SitemapGenerator;

class GenerateSitemapJob extends Job
{
    public function handle(): void
    {
        $generator = new SitemapGenerator();
        $generator->generate();
    }
}

