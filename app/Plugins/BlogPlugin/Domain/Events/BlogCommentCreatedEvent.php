<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Events;

use App\Plugins\BlogPlugin\Domain\Entities\BlogComment;

class BlogCommentCreatedEvent
{
    public function __construct(
        public readonly BlogComment $comment
    ) {
    }
}
