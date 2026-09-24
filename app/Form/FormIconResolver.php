<?php

declare(strict_types=1);

namespace App\Form;

final class FormIconResolver
{
    private const array EXCLUDED_CONTROL_TYPES = [
        'checkbox',
        'radio',
        'toggle',
        'switch',
        'color',
        'range',
        'file',
        'hidden',
    ];

    private const array TYPE_ICONS = [
        'search' => 'fa-magnifying-glass',
        'email' => 'fa-envelope',
        'password' => 'fa-lock',
        'tel' => 'fa-phone',
        'url' => 'fa-link',
        'number' => 'fa-hashtag',
        'date' => 'fa-calendar-days',
        'datetime-local' => 'fa-calendar-days',
        'time' => 'fa-clock',
        'textarea' => 'fa-align-left',
    ];

    private const array PRIORITY_SEMANTICS = [
        'token' => 'fa-key',
        'api_key' => 'fa-key',
        'key' => 'fa-key',
        'password' => 'fa-lock',
        'pass' => 'fa-lock',
        'secret' => 'fa-lock',
        'pin' => 'fa-lock',
        'email' => 'fa-envelope',
        'mail' => 'fa-envelope',
        'phone' => 'fa-phone',
        'tel' => 'fa-phone',
        'mobile' => 'fa-phone',
        'search' => 'fa-magnifying-glass',
        'filter' => 'fa-magnifying-glass',
        'query' => 'fa-magnifying-glass',
        'keyword' => 'fa-magnifying-glass',
        'url' => 'fa-link',
        'link' => 'fa-link',
        'website' => 'fa-link',
        'domain' => 'fa-link',
        'slug' => 'fa-link',
        'href' => 'fa-link',
        'date' => 'fa-calendar-days',
        'time' => 'fa-clock',
        'schedule' => 'fa-calendar-days',
        'created_at' => 'fa-calendar-days',
        'updated_at' => 'fa-calendar-days',
        'start_at' => 'fa-calendar-days',
        'end_at' => 'fa-calendar-days',
        'expires_at' => 'fa-calendar-days',
        'count' => 'fa-hashtag',
        'amount' => 'fa-hashtag',
        'price' => 'fa-hashtag',
        'qty' => 'fa-hashtag',
        'quantity' => 'fa-hashtag',
        'order' => 'fa-hashtag',
        'sort' => 'fa-hashtag',
        'limit' => 'fa-hashtag',
        'total' => 'fa-hashtag',
        'role' => 'fa-shield-halved',
        'permission' => 'fa-shield-halved',
        'guard' => 'fa-shield-halved',
        'privilege' => 'fa-shield-halved',
        'group' => 'fa-shield-halved',
        'category' => 'fa-folder',
        'forum' => 'fa-folder',
        'channel' => 'fa-folder',
        'board' => 'fa-folder',
        'section' => 'fa-folder',
        'title' => 'fa-heading',
        'subject' => 'fa-heading',
        'headline' => 'fa-heading',
        'topic' => 'fa-heading',
        'content' => 'fa-align-left',
        'body' => 'fa-align-left',
        'message' => 'fa-align-left',
        'description' => 'fa-align-left',
        'bio' => 'fa-align-left',
        'notes' => 'fa-align-left',
        'comment' => 'fa-align-left',
        'reason' => 'fa-align-left',
        'text' => 'fa-align-left',
        'user' => 'fa-user',
        'username' => 'fa-user',
        'author' => 'fa-user',
        'creator' => 'fa-user',
        'member' => 'fa-user',
        'customer' => 'fa-user',
        'account' => 'fa-user',
        'lang' => 'fa-language',
        'language' => 'fa-language',
        'locale' => 'fa-language',
        'tag' => 'fa-tag',
        'tags' => 'fa-tags',
        'ip' => 'fa-network-wired',
        'ip_address' => 'fa-network-wired',
        'icon' => 'fa-icons',
        'status' => 'fa-toggle-on',
    ];

    public static function resolve(string $name, string $type, string|false|null $explicitIcon = null): ?string
    {
        if ($explicitIcon === false) {
            return null;
        }

        if (is_string($explicitIcon) && trim($explicitIcon) !== '') {
            return self::normalizeIcon($explicitIcon);
        }

        $typeNormalized = strtolower(trim($type));
        if (in_array($typeNormalized, self::EXCLUDED_CONTROL_TYPES, true)) {
            return null;
        }

        if (isset(self::TYPE_ICONS[$typeNormalized])) {
            return self::TYPE_ICONS[$typeNormalized];
        }

        $cleanName = strtolower(trim($name));
        $cleanName = (string)preg_replace('/\[.*?\]/', '', $cleanName);
        $cleanName = trim($cleanName);

        if ($cleanName === 'q') {
            return 'fa-magnifying-glass';
        }

        $tokens = preg_split('/[_\-\s]+/', $cleanName);
        $tokenList = is_array($tokens) ? $tokens : [];

        foreach (self::PRIORITY_SEMANTICS as $keyword => $icon) {
            if (in_array($keyword, $tokenList, true)) {
                return $icon;
            }
        }

        foreach (self::PRIORITY_SEMANTICS as $keyword => $icon) {
            if (str_contains($cleanName, $keyword)) {
                return $icon;
            }
        }

        return null;
    }

    public static function normalizeIcon(string $icon): string
    {
        $trimmed = trim($icon);
        if ($trimmed === '') {
            return '';
        }

        $tokens = preg_split('/\s+/', $trimmed);
        if (is_array($tokens) && count($tokens) > 1) {
            foreach ($tokens as $tok) {
                $tok = strtolower($tok);
                if (str_starts_with($tok, 'fa-') && !in_array($tok, ['fa-solid', 'fa-regular', 'fa-brands', 'fa-light', 'fa-thin', 'fa-duotone'], true)) {
                    return $tok;
                }
            }
        }

        if (str_starts_with($trimmed, 'fa-')) {
            return strtolower($trimmed);
        }

        return 'fa-' . strtolower($trimmed);
    }
}
