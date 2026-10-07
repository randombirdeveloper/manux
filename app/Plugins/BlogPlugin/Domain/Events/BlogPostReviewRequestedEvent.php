<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Events;

use App\Plugins\BlogPlugin\Domain\Entities\BlogPost;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPostRevision;

class BlogPostReviewRequestedEvent
{
    public function __construct(
        public readonly BlogPost $post,
        public readonly BlogPostRevision $revision
    ) {
    }
}
