<?php

declare(strict_types=1);

namespace App\Queue\Jobs;

use App\Queue\Job;
use App\Search\SearchManager;
use App\Search\SemanticTextVectorizer;

class IndexThreadInSearchJob extends Job
{
    public function __construct(
        public int $threadId,
        public string $title,
        public string $content
    ) {
    }

    public function handle(): void
    {
        $vectorizer = new SemanticTextVectorizer();
        $search = new SearchManager();
        $search->index('threads', [[
            'id' => $this->threadId,
            'title' => $this->title,
            'content' => $this->content,
            'semantic_vector' => $vectorizer->embed($this->title . ' ' . $this->content),
        ]]);
    }
}
