<?php

declare(strict_types=1);

namespace App\Domain\Specifications;

use App\Domain\Entities\Post;

final class SpamPostSpecification extends AbstractSpecification
{
    private int $maxLinks;

    public function __construct(int $maxLinks = 3)
    {
        $this->maxLinks = $maxLinks;
    }

    public function isSatisfiedBy(object $candidate): bool
    {
        if (!$candidate instanceof Post) {
            return false;
        }

        $content = $candidate->getContent();
        $linkCount = preg_match_all('/https?:\/\/[^\s]+/', $content);

        return $linkCount > $this->maxLinks;
    }
}

