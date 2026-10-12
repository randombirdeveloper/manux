<?php

declare(strict_types=1);

namespace App\View;

use App\Core\Config;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;

final class PageTitleResolver
{
    private static ?self $instance = null;
    private ?Translator $translator = null;

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function resolve(?string $title = null, array $context = []): string
    {
        $siteName = $this->getSiteName();

        if ($title !== null && trim($title) !== '' && trim($title) !== $siteName) {
            $cleaned = trim(localized_value($title));
            if (str_contains($cleaned, ' | ') || str_contains($cleaned, ' - ')) {
                return $cleaned;
            }
            return $this->format($cleaned, $siteName);
        }

        if (isset($context['thread']) && $context['thread'] instanceof Thread) {
            return $this->format(localized_value((string)$context['thread']->title), $siteName);
        }

        if (isset($context['category']) && $context['category'] instanceof Category) {
            return $this->format($context['category']->getName(), $siteName);
        }

        if (isset($context['user']) && $context['user'] instanceof User) {
            $userTitle = (string)$context['user']->username;
            return $this->format($userTitle, $siteName);
        }

        if (isset($context['search_query']) && is_string($context['search_query']) && $context['search_query'] !== '') {
            return $this->format($context['search_query'], $siteName);
        }

        if (isset($context['active_route'])) {
            $routeTitle = $this->resolveByRouteName((string)$context['active_route']);
            if ($routeTitle !== '') {
                return $this->format($routeTitle, $siteName);
            }
        }

        return $siteName;
    }

    public function format(string $pageTitle, ?string $siteName = null): string
    {
        $site = $siteName ?? $this->getSiteName();
        $trimmedPage = trim($pageTitle);

        if ($trimmedPage === '' || $trimmedPage === $site) {
            return $site;
        }

        return $trimmedPage . ' | ' . $site;
    }

    public function getSiteName(): string
    {
        if (function_exists('app') && app()->has(SettingsSchemaManager::class)) {
            $settings = app()->get(SettingsSchemaManager::class);
            $forumName = $settings->getSetting('forum_name', '');
            if (is_string($forumName) && trim($forumName) !== '') {
                return trim($forumName);
            }
        }

        $configName = Config::get('app.name', '');
        if (is_string($configName) && trim($configName) !== '') {
            return trim($configName);
        }

        if (defined('APP_NAME') && is_string(APP_NAME) && trim(APP_NAME) !== '') {
            return trim(APP_NAME);
        }

        return 'Manux Forum';
    }

    private function resolveByRouteName(string $routeName): string
    {
        return match ($routeName) {
            'login', 'auth.login' => $this->trans('auth.login_title'),
            'register', 'auth.register' => $this->trans('auth.register_title'),
            'forgot_password' => $this->trans('auth.forgot_password_title'),
            'reset_password' => $this->trans('auth.reset_password_heading'),
            'admin.dashboard', 'admin.path' => $this->trans('admin.dashboard.title'),
            'moderation.index', 'moderation.dashboard' => $this->trans('moderation.dashboard'),
            'moderation.threads.index', 'moderation.threads' => $this->trans('moderation.threads'),
            'moderation.posts.index', 'moderation.posts' => $this->trans('moderation.posts'),
            'moderation.reports.index', 'moderation.reports' => $this->trans('moderation.reports'),
            'moderation.warnings.index', 'moderation.warnings' => $this->trans('moderation.warnings'),
            'moderation.bans.index', 'moderation.bans' => $this->trans('moderation.bans'),
            'moderation.audit.index', 'moderation.audit' => $this->trans('moderation.audit'),
            default => '',
        };
    }

    private function trans(string $key, array $replace = []): string
    {
        if ($this->translator === null) {
            $this->translator = function_exists('app') && app()->has(Translator::class)
                ? app()->get(Translator::class)
                : new Translator();
        }
        return $this->translator->trans($key, $replace);
    }
}
