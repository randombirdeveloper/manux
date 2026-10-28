<?php

declare(strict_types=1);

namespace App\Modules\Operations\Application\Service;

use App\Settings\DefaultSettingsSchema;

final class AdminDeepSearchService
{
    private array $entries = [];

    public function __construct(bool $autoIndexDefaults = true)
    {
        if ($autoIndexDefaults) {
            $this->indexDefaultSettings(DefaultSettingsSchema::DEFINITIONS);
        }
    }

    public function indexDefaultSettings(array $definitions): void
    {
        foreach ($definitions as $key => $meta) {
            if (!is_array($meta)) {
                continue;
            }
            $group = (string)($meta['group'] ?? 'general');
            $label = (string)($meta['label'] ?? $key);
            $desc = (string)($meta['description'] ?? '');

            $this->entries['setting:' . $key] = [
                'type' => 'setting',
                'key' => (string)$key,
                'title' => $this->humanizeKey($label !== '' ? $label : (string)$key),
                'raw_label' => $label,
                'description' => $desc,
                'group' => $group,
                'url' => admin_url('settings?tab=' . rawurlencode($group) . '&highlight=' . rawurlencode((string)$key)),
                'tab' => $group,
                'focus_selector' => "[data-setting-key=\"{$key}\"], [name=\"{$key}\"]",
            ];
        }
    }

    public function registerExtensionSettings(
        string $extensionId,
        string $extensionName,
        array $settingsSchema
    ): void {
        foreach ($settingsSchema as $key => $meta) {
            if (!is_array($meta)) {
                continue;
            }
            $fullKey = $extensionId . '.' . $key;
            $label = (string)($meta['label'] ?? $key);
            $desc = (string)($meta['description'] ?? '');

            $this->entries['ext_setting:' . $fullKey] = [
                'type' => 'extension_setting',
                'key' => $fullKey,
                'title' => $extensionName . ' — ' . $label,
                'raw_label' => $label,
                'description' => $desc,
                'group' => $extensionId,
                'url' => admin_url('extensions/' . rawurlencode($extensionId) . '/settings?highlight=' . rawurlencode((string)$key)),
                'tab' => 'settings',
                'focus_selector' => "[data-setting-key=\"{$fullKey}\"]",
            ];
        }
    }

    public function registerNavigationItems(array $items): void
    {
        foreach ($items as $idx => $item) {
            if (!is_array($item)) {
                continue;
            }
            $url = (string)($item['url'] ?? '');
            $title = (string)($item['title'] ?? ($item['label'] ?? ''));
            if ($url === '' || $title === '') {
                continue;
            }
            $group = (string)($item['group'] ?? 'navigation');
            $key = (string)($item['key'] ?? ('nav_' . $idx));

            $this->entries['nav:' . $key] = [
                'type' => 'navigation',
                'key' => $key,
                'title' => $title,
                'raw_label' => $title,
                'description' => (string)($item['description'] ?? $url),
                'group' => $group,
                'url' => $url,
                'tab' => null,
                'focus_selector' => null,
            ];
        }
    }

    public function registerPermissions(array $permissions): void
    {
        foreach ($permissions as $slug => $meta) {
            $permKey = is_int($slug) ? (string)(is_array($meta) ? ($meta['slug'] ?? '') : $meta) : (string)$slug;
            if ($permKey === '') {
                continue;
            }
            $label = is_array($meta) ? (string)($meta['label'] ?? $permKey) : $this->humanizeKey($permKey);
            $group = is_array($meta) ? (string)($meta['group'] ?? 'permissions') : 'permissions';
            $this->entries['perm:' . $permKey] = [
                'type' => 'permission',
                'key' => $permKey,
                'title' => $label,
                'raw_label' => $label,
                'description' => is_array($meta) ? (string)($meta['description'] ?? $permKey) : $permKey,
                'group' => $group,
                'url' => admin_url('roles/permissions?highlight=' . rawurlencode($permKey)),
                'tab' => $group,
                'focus_selector' => "[data-permission-slug=\"{$permKey}\"]",
            ];
        }
    }

    public function registerTemplates(array $templates): void
    {
        foreach ($templates as $idx => $tpl) {
            $name = is_array($tpl) ? (string)($tpl['name'] ?? '') : (string)$tpl;
            if ($name === '') {
                continue;
            }
            $this->entries['tpl:' . $name] = [
                'type' => 'template',
                'key' => $name,
                'title' => $name,
                'raw_label' => $name,
                'description' => is_array($tpl) ? (string)($tpl['description'] ?? ('Template #' . $idx)) : 'Twig Template',
                'group' => 'templates',
                'url' => admin_url('themes/templates?file=' . rawurlencode($name)),
                'tab' => 'templates',
                'focus_selector' => null,
            ];
        }
    }

    public function registerPhrases(array $phrases): void
    {
        foreach ($phrases as $phraseKey => $value) {
            $k = (string)$phraseKey;
            if ($k === '' || !is_scalar($value)) {
                continue;
            }
            $text = (string)$value;
            $group = explode('.', $k)[0] ?: 'phrases';
            $this->entries['phrase:' . $k] = [
                'type' => 'phrase',
                'key' => $k,
                'title' => $k,
                'raw_label' => $text,
                'description' => $text,
                'group' => $group,
                'url' => admin_url('languages/phrases?search=' . rawurlencode($k)),
                'tab' => $group,
                'focus_selector' => "[data-phrase-key=\"{$k}\"]",
            ];
        }
    }

    public function registerQuickActions(array $actions): void
    {
        foreach ($actions as $idx => $act) {
            if (!is_array($act)) {
                continue;
            }
            $key = (string)($act['key'] ?? ('action_' . $idx));
            $title = (string)($act['title'] ?? $key);
            $url = (string)($act['url'] ?? admin_url());
            $this->entries['action:' . $key] = [
                'type' => 'quick_action',
                'key' => $key,
                'title' => $title,
                'raw_label' => $title,
                'description' => (string)($act['description'] ?? ''),
                'group' => 'quick_actions',
                'url' => $url,
                'tab' => null,
                'focus_selector' => null,
            ];
        }
    }

    public function search(string $query, int $limit = 15): array
    {
        $needle = strtolower(trim($query));
        if ($needle === '') {
            return [];
        }

        $tokens = array_values(array_filter(preg_split('/\s+/', $needle) ?: []));
        $scored = [];

        foreach ($this->entries as $entry) {
            $keyLower = strtolower((string)$entry['key']);
            $titleLower = strtolower((string)$entry['title']);
            $rawLower = strtolower((string)$entry['raw_label']);
            $descLower = strtolower((string)$entry['description']);
            $groupLower = strtolower((string)$entry['group']);
            $haystack = $keyLower . ' ' . $titleLower . ' ' . $rawLower . ' ' . $descLower . ' ' . $groupLower;

            $allTokensMatch = true;
            foreach ($tokens as $tok) {
                if (!str_contains($haystack, $tok)) {
                    $allTokensMatch = false;
                    break;
                }
            }

            if (!$allTokensMatch) {
                continue;
            }

            $score = 10;
            if ($keyLower === $needle || $titleLower === $needle) {
                $score += 100;
            } elseif (str_starts_with($keyLower, $needle) || str_starts_with($titleLower, $needle)) {
                $score += 75;
            } elseif (str_contains($keyLower, $needle) || str_contains($titleLower, $needle)) {
                $score += 50;
            } elseif (str_contains($descLower, $needle)) {
                $score += 25;
            }

            $entry['score'] = $score;
            $scored[] = $entry;
        }

        usort($scored, static function (array $a, array $b): int {
            $cmp = ((int)$b['score']) <=> ((int)$a['score']);
            return $cmp !== 0 ? $cmp : strcmp((string)$a['key'], (string)$b['key']);
        });

        return array_slice($scored, 0, max(1, $limit));
    }

    public function searchGrouped(string $query, int $limitPerGroup = 5): array
    {
        $results = $this->search($query, 100);
        $grouped = [];
        $cap = max(1, $limitPerGroup);

        foreach ($results as $item) {
            $type = (string)($item['type'] ?? 'other');
            if (!isset($grouped[$type])) {
                $grouped[$type] = [];
            }
            if (count($grouped[$type]) < $cap) {
                $grouped[$type][] = $item;
            }
        }

        return $grouped;
    }

    private function humanizeKey(string $value): string
    {
        $clean = preg_replace('/^(admin|settings|messages)\./', '', $value) ?: $value;
        return ucwords(str_replace(['_', '.', '-'], ' ', $clean));
    }
}
