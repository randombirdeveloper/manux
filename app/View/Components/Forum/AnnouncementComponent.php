<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\View\Components\AbstractComponent;

class AnnouncementComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'announcement';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'bullhorn';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => 'Topluluk Duyurusu',
            'content' => 'Topluluğumuza hoş geldiniz! Yeni tartışmalara katılabilir, deneyimlerinizi paylaşabilir ve sorularınızı sorabilirsiniz.',
            'badge' => 'Duyuru',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'content' => 'textarea',
            'badge' => 'text',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $title = $this->sanitize((string)($p['title'] ?? 'Topluluk Duyurusu'));
        $content = $this->sanitize((string)($p['content'] ?? ''));
        $badge = $this->sanitize((string)($p['badge'] ?? ''));
        $badgeHtml = $badge !== '' ? "<span class='badge badge--primary'>{$badge}</span>" : '';

        $isLong = mb_strlen($content, 'UTF-8') > 130;
        $readMoreText = $this->sanitize((string)__('components.announcement.read_more'));
        $readLessText = $this->sanitize((string)__('components.announcement.read_less'));
        $textClass = $isLong ? 'community-widget__text community-widget__text--clamped' : 'community-widget__text';
        $expandBtn = $isLong
            ? "<button type='button' class='community-widget__expand-btn' data-announcement-toggle aria-expanded='false' data-text-more='{$readMoreText}' data-text-less='{$readLessText}'><span>{$readMoreText}</span> <i class='fa-solid fa-chevron-down'></i></button>"
            : '';

        $widgetId = (string)($slots['widget_id'] ?? uniqid('ann_', false));
        $bodyId = "announcement-body-{$widgetId}";
        $collapseLabel = (string)__('theme.sections.collapse');
        $expandLabel = (string)__('theme.sections.expand');
        $storageKey = "collapse_ann_{$widgetId}";

        return "<div class='panel forum-card community-widget' data-widget-id='announcement'>
            <div class='panel__header'>
                <h3 class='panel__title'>
                    <span class='panel__title-icon'><i class='fa-solid fa-bullhorn text-primary'></i></span>
                    <span>{$title}</span>
                </h3>
                <div class='panel__actions'>
                    {$badgeHtml}
                    <button type='button' class='panel__collapse-btn' data-collapse-target='#{$bodyId}' aria-controls='{$bodyId}' data-collapse-storage='{$storageKey}' aria-expanded='true' aria-label='{$collapseLabel}' data-collapse-expand-label='{$expandLabel}' data-collapse-collapse-label='{$collapseLabel}'>
                        <i class='fa-solid fa-chevron-up panel__collapse-icon'></i>
                    </button>
                </div>
            </div>
            <div id='{$bodyId}' class='panel__body'>
                <p class='{$textClass}'>{$content}</p>
                {$expandBtn}
            </div>
        </div>";
    }
}
