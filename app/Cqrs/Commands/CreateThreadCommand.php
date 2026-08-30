<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

class CreateThreadCommand
{
    public int $category_id;
    public int $user_id;
    public string $title;
    public string $content;
    public ?int $prefix_id = null;

    public function __construct(
        int $category_id,
        int $user_id,
        string $title,
        string $content,
        string|int|null $contentOrPrefix = null,
        ?int $prefix_id = null
    ) {
        $this->category_id = $category_id;
        $this->user_id = $user_id;
        $this->title = $title;

        if (is_string($contentOrPrefix)) {
            $this->content = $contentOrPrefix;
            $this->prefix_id = $prefix_id;
        } else {
            $this->content = $content;
            $this->prefix_id = is_int($contentOrPrefix) ? $contentOrPrefix : $prefix_id;
        }
    }
}

