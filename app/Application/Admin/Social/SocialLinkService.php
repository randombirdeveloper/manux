<?php

declare(strict_types=1);

namespace App\Application\Admin\Social;

use App\Domain\Enums\SocialPlatform;
use App\Settings\SettingsSchemaManager;

final class SocialLinkService
{
    public function __construct(
        private readonly SettingsSchemaManager $settingsManager
    ) {
    }

    public function getLinks(): array
    {
        $raw = $this->settingsManager->getSetting('social_links_data', '');
        $links = [];
        $isExplicitlySet = false;

        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $links = $decoded;
                $isExplicitlySet = true;
            }
        }

        if (!$isExplicitlySet && empty($links)) {
            $githubUrl = trim((string)$this->settingsManager->getSetting('social_github', ''));
            if ($githubUrl === '') {
                $githubUrl = 'https://github.com/enterprise-forum';
            }
            $twitterUrl = trim((string)$this->settingsManager->getSetting('social_twitter', ''));
            if ($twitterUrl === '') {
                $twitterUrl = 'https://x.com/forum_official';
            }
            $linkedinUrl = trim((string)$this->settingsManager->getSetting('social_linkedin', ''));
            if ($linkedinUrl === '') {
                $linkedinUrl = 'https://linkedin.com/company/forum-tech';
            }

            $links = [
                ['id' => 'soc_github', 'platform' => 'github', 'url' => $githubUrl, 'sort_order' => 1],
                ['id' => 'soc_twitter', 'platform' => 'x', 'url' => $twitterUrl, 'sort_order' => 2],
                ['id' => 'soc_linkedin', 'platform' => 'linkedin', 'url' => $linkedinUrl, 'sort_order' => 3],
            ];
        }

        usort($links, static fn (array $a, array $b): int => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));

        $result = [];
        foreach ($links as $item) {
            $platformKey = strtolower((string)($item['platform'] ?? 'website'));
            $platformEnum = SocialPlatform::tryFrom($platformKey) ?? SocialPlatform::Website;

            $result[] = [
                'id' => (string)($item['id'] ?? ('soc_' . md5($platformKey . ($item['url'] ?? '')))),
                'platform' => $platformEnum->value,
                'label' => $platformEnum->label(),
                'icon' => $platformEnum->iconClass(),
                'color' => $platformEnum->color(),
                'textColor' => $platformEnum->textColor(),
                'url' => (string)($item['url'] ?? ''),
                'sort_order' => (int)($item['sort_order'] ?? 0),
                'is_active' => array_key_exists('is_active', $item) ? !empty($item['is_active']) : true,
            ];
        }

        return $result;
    }

    public function saveLinks(array $links): void
    {
        usort($links, static fn (array $a, array $b): int => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));

        $sanitized = [];
        $order = 1;
        $syncLegacy = [];

        foreach ($links as $link) {
            $platformKey = strtolower(trim((string)($link['platform'] ?? '')));
            if (!SocialPlatform::isValid($platformKey)) {
                continue;
            }

            $url = trim((string)($link['url'] ?? ''));

            $id = trim((string)($link['id'] ?? ''));
            if ($id === '') {
                $id = 'soc_' . bin2hex(random_bytes(6));
            }

            $sanitized[] = [
                'id' => $id,
                'platform' => $platformKey,
                'url' => $url,
                'sort_order' => $order++,
                'is_active' => array_key_exists('is_active', $link) ? !empty($link['is_active']) : true,
            ];

            if ($platformKey === 'github') {
                $syncLegacy['social_github'] = $url;
            } elseif ($platformKey === 'x' || $platformKey === 'twitter') {
                $syncLegacy['social_twitter'] = $url;
            } elseif ($platformKey === 'linkedin') {
                $syncLegacy['social_linkedin'] = $url;
            }
        }

        $this->settingsManager->updateSetting('social_links_data', (string)json_encode($sanitized, JSON_UNESCAPED_UNICODE));
        if (!empty($syncLegacy)) {
            $this->settingsManager->updateSettings($syncLegacy);
        }
    }

    public function addLink(string $platform, string $url, ?int $sortOrder, bool $isActive): void
    {
        $links = $this->getLinks();
        $finalSortOrder = ($sortOrder !== null && $sortOrder > 0) ? $sortOrder : (count($links) + 1);

        $links[] = [
            'id' => 'soc_' . bin2hex(random_bytes(6)),
            'platform' => strtolower($platform),
            'url' => $url,
            'sort_order' => $finalSortOrder,
            'is_active' => $isActive,
        ];

        $this->saveLinks($links);
    }

    public function updateLink(string $id, string $platform, string $url, ?int $sortOrder, bool $isActive): bool
    {
        $links = $this->getLinks();
        $foundIndex = null;

        foreach ($links as $idx => $link) {
            if ($link['id'] === $id) {
                $foundIndex = $idx;
                break;
            }
        }

        if ($foundIndex === null) {
            return false;
        }

        $finalSortOrder = $sortOrder !== null ? $sortOrder : $links[$foundIndex]['sort_order'];

        $links[$foundIndex]['platform'] = strtolower($platform);
        $links[$foundIndex]['url'] = $url;
        $links[$foundIndex]['sort_order'] = $finalSortOrder;
        $links[$foundIndex]['is_active'] = $isActive;

        $this->saveLinks($links);
        return true;
    }

    public function deleteLink(string $id): bool
    {
        $links = $this->getLinks();
        $filtered = array_values(array_filter($links, static fn (array $item): bool => $item['id'] !== $id));
        $this->saveLinks($filtered);
        return true;
    }

    public function reorderDirection(string $id, string $direction): bool
    {
        $links = $this->getLinks();
        $index = null;
        foreach (array_values($links) as $idx => $link) {
            if ($link['id'] === $id) {
                $index = $idx;
                break;
            }
        }

        if ($index === null) {
            return false;
        }

        if ($direction === 'up' && $index > 0) {
            $temp = $links[$index];
            $links[$index] = $links[$index - 1];
            $links[$index - 1] = $temp;
        } elseif ($direction === 'down' && $index < count($links) - 1) {
            $temp = $links[$index];
            $links[$index] = $links[$index + 1];
            $links[$index + 1] = $temp;
        }

        foreach ($links as $k => $item) {
            $links[$k]['sort_order'] = $k + 1;
        }

        $this->saveLinks($links);
        return true;
    }

    public function reorderOrderIds(array $orderIds): void
    {
        $links = $this->getLinks();
        $linkMap = [];
        foreach ($links as $link) {
            $linkMap[$link['id']] = $link;
        }

        $reordered = [];
        $order = 1;

        foreach ($orderIds as $id) {
            $id = (string)$id;
            if (isset($linkMap[$id])) {
                $item = $linkMap[$id];
                $item['sort_order'] = $order++;
                $reordered[] = $item;
                unset($linkMap[$id]);
            }
        }

        foreach ($linkMap as $item) {
            $item['sort_order'] = $order++;
            $reordered[] = $item;
        }

        $this->saveLinks($reordered);
    }

    public function bulkAction(string $action, array $ids): void
    {
        $links = $this->getLinks();
        $idSet = array_flip(array_map('strval', $ids));

        $filtered = [];
        foreach ($links as $link) {
            $linkId = (string)($link['id'] ?? '');
            if (isset($idSet[$linkId])) {
                if ($action === 'activate') {
                    $link['is_active'] = true;
                    $filtered[] = $link;
                } elseif ($action === 'deactivate') {
                    $link['is_active'] = false;
                    $filtered[] = $link;
                } elseif ($action === 'trash' || $action === 'delete') {
                    continue;
                } else {
                    $filtered[] = $link;
                }
            } else {
                $filtered[] = $link;
            }
        }

        $this->saveLinks($filtered);
    }
}
