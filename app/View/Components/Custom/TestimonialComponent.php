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
        $author = $this->sanitize((string)($p['author'] ?? ''));
        $title = $this->sanitize((string)($p['title'] ?? ''));
        $comment = $this->sanitize((string)($p['comment'] ?? ''));
        $avatarUrl = $this->sanitize((string)($p['avatar_url'] ?? ''));

        $avatarHtml = $avatarUrl !== ''
            ? "<img src='{$avatarUrl}' alt='{$author}' class='w-10 h-10 rounded-full object-cover border border-border' />"
            : "<div class='w-10 h-10 rounded-full bg-primary/20 text-primary flex items-center justify-center font-bold text-sm'><i class='fa-solid fa-user'></i></div>";

        return "<div class='card p-5 mb-4 rounded-xl border border-border bg-surface shadow-sm'>"
            . "<div class='flex items-center gap-1 text-amber-400 text-xs mb-3'>"
            . "<i class='fa-solid fa-star'></i><i class='fa-solid fa-star'></i><i class='fa-solid fa-star'></i><i class='fa-solid fa-star'></i><i class='fa-solid fa-star'></i>"
            . "</div>"
            . "<p class='text-sm italic text-text leading-relaxed mb-4'>\"{$comment}\"</p>"
            . "<div class='flex items-center gap-3 pt-3 border-t border-border/50'>"
            . $avatarHtml
            . "<div>"
            . "<h5 class='font-bold text-xs text-text m-0'>{$author}</h5>"
            . "<span class='text-[10px] text-text-muted'>{$title}</span>"
            . "</div>"
            . "</div>"
            . "</div>";
    }
}
