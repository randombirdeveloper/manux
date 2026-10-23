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
            'title' => (string)__('theme.community.announcements'),
            'content' => (string)__('theme.community.announcement_welcome'),
            'badge' => (string)__('theme.community.announcements'),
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
        $rawTitle = trim((string)($p['title'] ?? ''));
        $rawContent = trim((string)($p['content'] ?? ''));
        $rawBadge = trim((string)($p['badge'] ?? ''));

        $defaultTitles = [];
        $defaultContents = [];
        foreach (['tr', 'en', 'de'] as $loc) {
            $defaultTitles[] = (string)__('theme.community.announcements', [], $loc);
            $defaultContents[] = (string)__('theme.community.announcement_welcome', [], $loc);
        }

        if ($rawTitle === '' || in_array($rawTitle, $defaultTitles, true)) {
            $rawTitle = (string)__('theme.community.announcements');
        }
        if ($rawContent === '' || in_array($rawContent, $defaultContents, true)) {
            $rawContent = (string)__('theme.community.announcement_welcome');
        }
        if ($rawBadge !== '' && in_array($rawBadge, $defaultTitles, true)) {
            $rawBadge = (string)__('theme.community.announcements');
        }

        $title = $this->sanitize($rawTitle);
        $content = $this->sanitize($rawContent);
        $badge = $this->sanitize($rawBadge);

        $isLong = mb_strlen($content, 'UTF-8') > 130;
        $readMoreText = $this->sanitize((string)__('components.announcement.read_more'));
        $readLessText = $this->sanitize((string)__('components.announcement.read_less'));
        $textClass = $isLong ? 'community-widget__text community-widget__text--clamped' : 'community-widget__text';

        $widgetId = (string)($slots['widget_id'] ?? uniqid('ann_', false));
        $bodyId = "announcement-body-{$widgetId}";
        $collapseLabel = (string)__('theme.sections.collapse');
        $expandLabel = (string)__('theme.sections.expand');
        $storageKey = "collapse_ann_{$widgetId}";

        return $this->renderView('theme.default.block.forum.announcement', [
            'title' => $title,
            'content' => $content,
            'badge' => $badge,
            'isLong' => $isLong,
            'readMoreText' => $readMoreText,
            'readLessText' => $readLessText,
            'textClass' => $textClass,
            'bodyId' => $bodyId,
            'collapseLabel' => $collapseLabel,
            'expandLabel' => $expandLabel,
            'storageKey' => $storageKey,
        ]);
    }
}
