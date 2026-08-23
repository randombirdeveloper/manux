<?php

declare(strict_types=1);

namespace App\Queue\Jobs;

use App\Queue\Job;
use App\Search\SearchManager;

class IndexThreadInSearchJob extends Job
{
    public function __construct(
        public int $threadId,
        public string $title,
        public string $content
    ) {}

    public function handle(): void
    {
        $search = new SearchManager();
        $search->index('threads', (string)$this->threadId, [
            'id' => $this->threadId,
            'title' => $this->title,
            'content' => $this->content,
        ]);
    }
}
