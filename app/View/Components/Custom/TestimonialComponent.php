<?php

declare(strict_types=1);

namespace App\View\Components\Custom;

use App\View\Components\AbstractComponent;

class TestimonialComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'custom-testimonial';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'fa-comment-dots';
    }

    public function getDefaultProps(): array
    {
        return [
            'author' => function_exists('__') ? (string)__('custom_components.testimonial_author') : 'Community Member',
            'title' => function_exists('__') ? (string)__('custom_components.testimonial_title') : 'Top Contributor',
            'comment' => function_exists('__') ? (string)__('custom_components.testimonial_comment') : 'This forum is the most helpful and welcoming place I have found online!',
            'avatar_url' => '',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'author' => 'text',
            'title' => 'text',
            'comment' => 'textarea',
            'avatar_url' => 'text',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        return $this->renderView('theme.default.block.custom.testimonial', [
            'author' => $this->sanitize((string)($p['author'] ?? '')),
            'title' => $this->sanitize((string)($p['title'] ?? '')),
            'comment' => $this->sanitize((string)($p['comment'] ?? '')),
            'avatarUrl' => $this->sanitize((string)($p['avatar_url'] ?? '')),
        ]);
    }
}
