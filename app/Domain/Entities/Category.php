<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\TranslatableTrait;

class Category
{
    use TranslatableTrait;
    public ?int $id = null;
    public ?int $tenant_id = null;
    public ?string $stable_key = null;
    public ?string $section_key = null;
    public string $name = '';
    public string $slug = '';
    public ?string $description = null;
    public ?int $parent_id = null;
    public ?string $icon = 'fa-folder';
    public ?string $image = null;
    public ?string $banner_image = null;
    public ?string $image_alt = null;
    public string $allowed_content_types = 'forum,blog,list';
    public bool $is_adult = false;
    public string $icon_type = 'emoji';
    public string $layout_type = 'large';
    public int $order_position = 0;
    public int $sort_order = 0;
    public int $depth = 0;
    public ?string $color = null;
    public string $access_type = 'whitelist';
    public bool $is_active = true;
    public bool $is_qa_mode = false;
    public bool $is_popular = false;
    public bool $show_on_homepage = false;
    public int $homepage_order = 0;
    public string $homepage_variant = 'standard';
    public ?string $homepage_label = null;
    public int $auto_close_after_days = 0;
    public string $node_type = 'discussion';
    public ?string $link_url = null;
    public int $threads_count = 0;
    public int $posts_count = 0;
    public ?int $last_thread_id = null;
    public ?string $last_thread_title = null;
    public ?string $last_thread_slug = null;
    public ?int $last_post_id = null;
    public ?string $last_post_at = null;
    public ?int $last_post_user_id = null;
    public ?string $last_post_username = null;
    public ?string $last_post_author = null;
    public bool $has_checked_last_thread = false;
    public string $created_at = '';
    public string $updated_at = '';
    public ?string $deleted_at = null;

    public function __construct(array $attributes = [])
    {
        foreach ($attributes as $key => $val) {
            if (property_exists($this, $key)) {
                $this->{$key} = $val;
            }
        }
        if (empty($this->created_at)) {
            $this->created_at = date('Y-m-d H:i:s');
        }
        if (empty($this->updated_at)) {
            $this->updated_at = date('Y-m-d H:i:s');
        }
    }

    public function getName(?string $locale = null): string
    {
        return $this->getTranslation('name', $locale);
    }

    public function getDescription(?string $locale = null): ?string
    {
        if ($this->description === null) {
            return null;
        }
        $trans = $this->getTranslation('description', $locale);
        return $trans !== '' ? $trans : $this->description;
    }
}
