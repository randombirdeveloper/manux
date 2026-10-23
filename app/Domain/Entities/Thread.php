<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class Thread
{
    public ?int $id = null;
    public ?int $tenant_id = null;
    public int $category_id = 0;
    public int $user_id = 0;
    public string $title = '';
    public string $slug = '';
    public string $content = '';
    public bool $is_locked = false;
    public bool $is_pinned = false;
    public int $views = 0;
    public string $created_at = '';
    public string $updated_at = '';
    public ?string $deleted_at = null;
    public ?int $prefix_id = null;
    public int $version = 1;
    public bool $is_private = false;
    public ?string $participants = null;
    public ?string $author_name = null;
    public ?string $author_username = null;
    public ?string $author_avatar = null;
    public ?string $role_name = null;
    public ?string $username = null;
    public ?int $reply_count = 0;
    public bool $is_solved = false;
    public ?string $last_post_at = null;
    public ?string $locked_at = null;
    public ?string $lock_reason = null;
    public string $publication_status = 'published';
    public ?string $publish_at = null;
    public ?string $published_at = null;
    public int $rating_sum = 0;
    public int $rating_count = 0;
    public float $bayesian_rating = 0.0;
    public string $content_format = 'legacy_auto';
    public string $thread_type = 'discussion';
    public int $suggestion_votes = 0;
    public string $suggestion_status = 'open';
    public ?string $custom_fields = null;
    public ?int $solution_post_id = null;
    public ?int $first_post_id = null;
    public ?int $last_post_id = null;
    public ?int $last_post_user_id = null;
    public ?string $last_post_username = null;

    public function __construct(array $attributes = [])
    {
        foreach ($attributes as $key => $val) {
            if (property_exists($this, $key)) {
                if (in_array($key, ['is_locked', 'is_pinned', 'is_private', 'is_solved'], true) && $val !== null) {
                    $this->{$key} = (bool)$val;
                } elseif ($key === 'bayesian_rating' && $val !== null) {
                    $this->{$key} = (float)$val;
                } elseif (in_array($key, ['id', 'tenant_id', 'category_id', 'user_id', 'views', 'prefix_id', 'version', 'reply_count', 'rating_sum', 'rating_count', 'suggestion_votes', 'solution_post_id', 'first_post_id', 'last_post_id', 'last_post_user_id'], true) && $val !== null) {
                    $this->{$key} = (int)$val;
                } else {
                    $this->{$key} = $val;
                }
            }
        }
        if (empty($this->created_at)) {
            $this->created_at = date('Y-m-d H:i:s');
        }
        if (empty($this->updated_at)) {
            $this->updated_at = date('Y-m-d H:i:s');
        }
    }

    public function getIsLocked(): bool
    {
        return $this->is_locked;
    }

    public function setIsLocked(bool $is_locked): self
    {
        $this->is_locked = $is_locked;
        return $this;
    }

    public function getDeletedAt(): ?string
    {
        return $this->deleted_at;
    }

    public function setDeletedAt(?string $deleted_at): self
    {
        $this->deleted_at = $deleted_at;
        return $this;
    }

    public function getTitle(?string $locale = null): string
    {
        return function_exists('localized_value') ? localized_value($this->title, $locale) : $this->title;
    }

    public function getContent(?string $locale = null): string
    {
        return function_exists('localized_value') ? localized_value($this->content, $locale) : $this->content;
    }
}
