<?php

declare(strict_types=1);

namespace App\Navigation;

use App\I18n\Translator;

class MybbHeaderBuilder
{
    private string $activeRoute;
    private Translator $translator;
    private MybbHeaderConfig $config;

    public function __construct(string $activeRoute = 'dashboard', ?Translator $translator = null, ?MybbHeaderConfig $config = null)
    {
        $this->activeRoute = $activeRoute;
        $this->translator = $translator ?? new Translator();
        $this->config = $config ?? new MybbHeaderConfig();
    }

    public static function create(string $activeRoute = 'dashboard', ?Translator $translator = null, ?MybbHeaderConfig $config = null): self
    {
        return new self($activeRoute, $translator, $config);
    }

    public function setConfig(MybbHeaderConfig $config): self
    {
        $this->config = $config;
        return $this;
    }

    public function render(): string
    {
        $rawSessionUser = (string)($_SESSION['user']['username'] ?? $_SESSION['user']['user_name'] ?? $_SESSION['username'] ?? $_SESSION['user_name'] ?? $_SESSION['admin_username'] ?? $this->translator->trans('admin.common.admin_user'));
        $rawAvatar = function_exists('current_user_avatar') ? current_user_avatar() : \App\Http\Helpers\WebAuthHelper::getUserAvatar();
        $locale = strtolower(\App\Domain\LocaleContext::get() ?: ($_SESSION['locale'] ?? 'tr'));
        $languages = function_exists('supported_languages') ? supported_languages($locale) : [];
        $currentLang = $languages[$locale] ?? (function_exists('current_language') ? current_language() : null);

        $preparedLanguages = [];
        foreach ($languages as $lang) {
            $preparedLanguages[] = [
                'code' => sanitize((string)($lang['code'] ?? '')),
                'name' => sanitize((string)($lang['name'] ?? '')),
                'flag' => sanitize((string)($lang['flag'] ?? '')),
                'url' => sanitize((string)($lang['url'] ?? '')),
            ];
        }

        return trim(\App\Core\FileLoader::capture('theme.default.admin.navigation_mybb_header', [
            'mybbMode' => 'header',
            'dashboardRoute' => route('admin.dashboard'),
            'messagesRoute' => route('admin.private_messages'),
            'notificationsRoute' => route('notifications.index'),
            'settingsRoute' => route('admin.settings'),
            'rolesRoute' => route('admin.roles'),
            'logoutRoute' => route('admin.logout'),
            'siteUrl' => route('forum.index'),
            'searchPlaceholder' => sanitize($this->translator->trans('admin.header.search_placeholder')),
            'messagesTitle' => sanitize($this->translator->trans('admin.popover.private_messages')),
            'notificationsTitle' => sanitize($this->translator->trans('admin.popover.notifications')),
            'markAllReadText' => sanitize($this->translator->trans('admin.popover.mark_all_read')),
            'viewAllMessagesText' => sanitize($this->translator->trans('admin.popover.view_all_messages')),
            'viewAllNotificationsText' => sanitize($this->translator->trans('admin.popover.view_all_notifications')),
            'superAdminText' => sanitize($this->translator->trans('admin.common.super_admin')),
            'viewSiteText' => sanitize($this->translator->trans('admin.header.view_site')),
            'systemSettingsText' => sanitize($this->translator->trans('admin.nav.settings')),
            'rolesPermissionsText' => sanitize($this->translator->trans('admin.nav.roles')),
            'themeSettingsText' => sanitize($this->translator->trans('admin.nav.themes')),
            'logoutText' => sanitize($this->translator->trans('admin.header.sign_out')),
            'adminPanelTitle' => sanitize($this->translator->trans('admin.common.admin_panel')),
            'siteName' => sanitize((string)(new \App\Settings\SettingsSchemaManager())->getSetting('site_name', 'MANUX')),
            'sessionUser' => sanitize($rawSessionUser),
            'sessionEmail' => sanitize((string)($_SESSION['user']['email'] ?? '')),
            'userInitials' => sanitize(mb_strtoupper(mb_substr($rawSessionUser, 0, 2, 'UTF-8'), 'UTF-8')),
            'userAvatar' => sanitize((string)$rawAvatar),
            'tabsHtml' => $this->renderTabs($this->config->getTabs()),
            'notifUrl' => route('api.v1.get.notifications'),
            'convUrl' => route('api.v1.get.conversations'),
            'viewMsgUrl' => route('admin.private_messages.view', ['id' => 0]),
            'flagSrc' => (string)($currentLang['flag'] ?? "https://flagcdn.com/w40/{$locale}.png"),
            'languages' => $preparedLanguages,
            'searchLiveUrl' => route('admin.search.live'),
        ]));
    }

    private function renderTabs(array $tabs): string
    {
        return (new MybbHeaderTabsRenderer($this->translator))->render($tabs, $this->activeRoute);
    }
}
