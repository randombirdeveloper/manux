<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Shared\Application\Bus\CommandInterface;

class CreateThreadCommand implements CommandInterface
{
    public int $category_id;
    public int $user_id;
    public string $title;
    public string $content;
    public ?int $prefix_id = null;
    public bool $is_private = false;
    public ?string $participants = null;
    public ?string $guest_nickname = null;
    public ?string $publish_at = null;

    public function __construct(
        int $category_id,
        int $user_id,
        string $title,
        string $content,
        string|int|null $contentOrPrefix = null,
        ?int $prefix_id = null,
        bool $is_private = false,
        ?string $participants = null,
        ?string $guest_nickname = null,
        ?string $publish_at = null
    ) {
        $this->is_private = $is_private;
        $this->participants = $participants;
        $this->guest_nickname = $guest_nickname;
        $this->publish_at = $publish_at;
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
