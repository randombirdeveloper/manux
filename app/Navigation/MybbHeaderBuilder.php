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
        $dashboardRoute = route('admin.dashboard');
        $messagesRoute = route('admin.private_messages');
        $notificationsRoute = route('notifications.index');
        $settingsRoute = route('admin.settings');
        $rolesRoute = route('admin.roles');
        $logoutRoute = route('admin.logout');
        $siteUrl = route('forum.index');

        $searchPlaceholder = sanitize($this->translator->trans('admin.header.search_placeholder'));
        $messagesTitle = sanitize($this->translator->trans('admin.popover.private_messages'));
        $notificationsTitle = sanitize($this->translator->trans('admin.popover.notifications'));
        $markAllReadText = sanitize($this->translator->trans('admin.popover.mark_all_read'));
        $viewAllMessagesText = sanitize($this->translator->trans('admin.popover.view_all_messages'));
        $viewAllNotificationsText = sanitize($this->translator->trans('admin.popover.view_all_notifications'));
        $superAdminText = sanitize($this->translator->trans('admin.common.super_admin'));
        $viewSiteText = sanitize($this->translator->trans('admin.header.view_site'));
        $systemSettingsText = sanitize($this->translator->trans('admin.nav.settings'));
        $rolesPermissionsText = sanitize($this->translator->trans('admin.nav.roles'));
        $themeSettingsText = sanitize($this->translator->trans('admin.nav.themes'));
        $logoutText = sanitize($this->translator->trans('admin.header.sign_out'));
        $adminPanelTitle = sanitize($this->translator->trans('admin.common.admin_panel'));

        $siteName = sanitize((string)(new \App\Settings\SettingsSchemaManager())->getSetting('site_name', 'MANUX'));
        $rawSessionUser = (string)($_SESSION['user']['username'] ?? $_SESSION['user']['user_name'] ?? $_SESSION['username'] ?? $_SESSION['user_name'] ?? $_SESSION['admin_username'] ?? $this->translator->trans('admin.common.admin_user'));
        $sessionUser = sanitize($rawSessionUser);
        $sessionEmail = sanitize($_SESSION['user']['email'] ?? '');
        $userInitials = sanitize(mb_strtoupper(mb_substr($rawSessionUser, 0, 2, 'UTF-8'), 'UTF-8'));
        $rawAvatar = function_exists('current_user_avatar') ? current_user_avatar() : \App\Http\Helpers\WebAuthHelper::getUserAvatar();
        $userAvatar = sanitize((string)$rawAvatar);
        $userAvatarBtnHtml = $userAvatar !== ''
            ? "<img src=\"{$userAvatar}\" alt=\"{$sessionUser}\" class=\"w-full h-full object-cover rounded-lg admin-avatar\" data-no-data-saver=\"true\" />"
            : $userInitials;
        $userAvatarDropHtml = $userAvatar !== ''
            ? "<img src=\"{$userAvatar}\" alt=\"{$sessionUser}\" class=\"w-full h-full object-cover rounded-xl admin-avatar\" data-no-data-saver=\"true\" />"
            : $userInitials;

        $tabsHtml = $this->renderTabs($this->config->getTabs());

        $notifUrl = route('api.v1.get.notifications');
        $convUrl = route('api.v1.get.conversations');
        $viewMsgUrl = route('admin.private_messages.view', ['id' => 0]);

        $locale = strtolower(\App\Domain\LocaleContext::get() ?: ($_SESSION['locale'] ?? 'tr'));
        $languages = function_exists('supported_languages') ? supported_languages($locale) : [];
        $currentLang = $languages[$locale] ?? (function_exists('current_language') ? current_language() : null);
        $flagSrc = $currentLang['flag'] ?? "https://flagcdn.com/w40/{$locale}.png";

        $languageItemsHtml = '';
        foreach ($languages as $lang) {
            $lCode = sanitize($lang['code']);
            $lName = sanitize($lang['name']);
            $lFlag = sanitize($lang['flag']);
            $lUrl = sanitize($lang['url']);
            $languageItemsHtml .= <<<ITEM
                    <a href="{$lUrl}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold text-white hover:bg-dark-hover transition-colors no-underline">
                        <img src="{$lFlag}" class="w-5 h-3.5 object-cover rounded-sm shadow-sm" alt="{$lCode}" />
                        <span>{$lName}</span>
                    </a>
ITEM;
        }

        $searchLiveUrl = route('admin.search.live');

        return <<<HTML
<div id="mybb-header-nav" class="bg-dark-surface border-b border-dark-border shadow-lg z-40 sticky top-0">
    <div class="px-4 md:px-6 h-16 flex items-center justify-between border-b border-dark-border/60 gap-4">
        <div class="flex items-center gap-3 flex-shrink-0">
            <a href="{$dashboardRoute}" class="flex items-center gap-2.5 no-underline">
                <div class="w-9 h-9 rounded-xl bg-brand-600 flex items-center justify-center text-white text-lg shadow-md shadow-brand-600/30">
                    <i class="fa-solid fa-fire"></i>
                </div>
                <div class="block">
                    <span class="text-base font-black text-white tracking-wider uppercase block leading-tight">{$siteName}</span>
                    <span class="text-[9px] text-brand-400 font-bold tracking-widest uppercase block">{$adminPanelTitle}</span>
                </div>
            </a>
        </div>

        <div class="flex-1 max-w-md relative" id="mybb-global-search-container" data-search-url="{$searchLiveUrl}">
            <div class="relative w-full h-9 flex items-center">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-dark-muted text-xs pointer-events-none z-10">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input type="text" name="q" id="mybb-global-search-input" placeholder="{$searchPlaceholder}" autocomplete="off" class="w-full h-9 bg-dark-bg border border-dark-border rounded-xl pl-9 pr-4 text-xs text-white placeholder:text-dark-muted focus:border-brand-600 outline-none transition-all">
            </div>
            <div id="mybb-global-search-results" class="hidden absolute top-11 left-0 right-0 z-50 bg-dark-surface border border-dark-border rounded-xl shadow-2xl overflow-hidden max-h-96 backdrop-blur-md"></div>
        </div>

        <div class="flex items-center gap-2.5 md:gap-3 flex-shrink-0 h-10">
            <div class="relative" id="mybb-language-container">
                <button type="button" id="mybb-language-toggle" data-mybb-dropdown-toggle="mybb-language-dropdown" class="w-9 h-9 rounded-xl border border-dark-border bg-dark-bg hover:bg-dark-hover text-dark-muted hover:text-white flex items-center justify-center transition-all relative no-underline cursor-pointer" title="{$adminPanelTitle}">
                    <img src="{$flagSrc}" class="w-5 h-3.5 object-cover rounded-sm shadow-sm" alt="Flag" />
                </button>
                <div id="mybb-language-dropdown" class="hidden mybb-dropdown-menu absolute right-0 top-11 w-44 z-50 bg-dark-surface border border-dark-border rounded-xl shadow-2xl p-1.5 space-y-1 backdrop-blur-md">
                    {$languageItemsHtml}
                </div>
            </div>

            <div class="relative" id="mybb-messages-container" data-conversations-url="{$convUrl}" data-view-message-url="{$viewMsgUrl}">
                <button type="button" id="mybb-messages-toggle" class="w-9 h-9 rounded-xl border border-dark-border bg-dark-bg hover:bg-dark-hover text-dark-muted hover:text-white flex items-center justify-center transition-all relative flex-shrink-0 cursor-pointer" title="{$messagesTitle}">
                    <i class="fa-solid fa-envelope text-xs"></i>
                    <span id="mybb-messages-badge" class="w-4 h-4 bg-brand-600 text-white text-[9px] font-bold rounded-full flex items-center justify-center absolute -top-1 -right-1 shadow-md shadow-brand-600/40 hidden">0</span>
                </button>

                <div id="mybb-messages-dropdown" class="hidden absolute right-0 top-11 w-80 sm:w-96 z-50 bg-dark-surface border border-dark-border rounded-xl shadow-2xl shadow-black/80 overflow-hidden backdrop-blur-md transition-all">
                    <div class="flex items-center justify-between px-4 py-3 border-b border-dark-border bg-black/20">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-envelope text-brand-600 text-xs"></i>
                            <h4 class="text-xs font-bold text-white uppercase tracking-wider m-0">{$messagesTitle}</h4>
                            <span id="mybb-messages-unread-count" class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-brand-600/15 text-brand-400 border border-brand-600/30">0</span>
                        </div>
                        <button type="button" id="mybb-messages-mark-all" class="text-[11px] font-semibold text-dark-muted hover:text-brand-600 transition-colors">{$markAllReadText}</button>
                    </div>
                    <div id="mybb-messages-list" class="divide-y border-dark-border max-h-80 overflow-y-auto"></div>
                    <div class="p-2.5 bg-black/30 border-t border-dark-border text-center">
                        <a href="{$messagesRoute}" class="block w-full py-2 px-3 rounded-lg text-xs font-semibold text-white bg-dark-bg hover:bg-dark-hover border border-dark-border text-center transition-all no-underline">
                            {$viewAllMessagesText} <i class="fa-solid fa-arrow-right text-[10px] ml-1 text-dark-muted"></i>
                        </a>
                    </div>
                </div>
            </div>

            <div class="relative" id="mybb-notifications-container" data-notifications-url="{$notifUrl}">
                <button type="button" id="mybb-notifications-toggle" class="w-9 h-9 rounded-xl border border-dark-border bg-dark-bg hover:bg-dark-hover text-dark-muted hover:text-white flex items-center justify-center transition-all relative flex-shrink-0 cursor-pointer" title="{$notificationsTitle}">
                    <i class="fa-solid fa-bell text-xs"></i>
                    <span id="mybb-notifications-badge" class="w-4 h-4 bg-brand-600 text-white text-[9px] font-bold rounded-full flex items-center justify-center absolute -top-1 -right-1 shadow-md shadow-brand-600/40 hidden">0</span>
                </button>

                <div id="mybb-notifications-dropdown" class="hidden absolute right-0 top-11 w-80 sm:w-96 z-50 bg-dark-surface border border-dark-border rounded-xl shadow-2xl shadow-black/80 overflow-hidden backdrop-blur-md transition-all">
                    <div class="flex items-center justify-between px-4 py-3 border-b border-dark-border bg-black/20">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-bell text-brand-600 text-xs"></i>
                            <h4 class="text-xs font-bold text-white uppercase tracking-wider m-0">{$notificationsTitle}</h4>
                            <span id="mybb-notifications-unread-count" class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-brand-600/15 text-brand-400 border border-brand-600/30">0</span>
                        </div>
                        <button type="button" id="mybb-notifications-mark-all" class="text-[11px] font-semibold text-dark-muted hover:text-brand-600 transition-colors">{$markAllReadText}</button>
                    </div>
                    <div id="mybb-notifications-list" class="divide-y border-dark-border max-h-80 overflow-y-auto"></div>
                    <div class="p-2.5 bg-black/30 border-t border-dark-border text-center">
                        <a href="{$notificationsRoute}" class="block w-full py-2 px-3 rounded-lg text-xs font-semibold text-white bg-dark-bg hover:bg-dark-hover border border-dark-border text-center transition-all no-underline">
                            {$viewAllNotificationsText} <i class="fa-solid fa-arrow-right text-[10px] ml-1 text-dark-muted"></i>
                        </a>
                    </div>
                </div>
            </div>

            <button type="button" id="mybb-btn-open-theme-customizer" data-theme-customizer-toggle aria-expanded="false" aria-controls="theme-customizer-panel" class="admin-icon-button" title="{$themeSettingsText}" aria-label="{$themeSettingsText}">
                <i class="fa-solid fa-palette"></i>
            </button>

            <div class="relative pl-2 border-l border-dark-border h-9 flex items-center" id="mybb-user-container">
                <button type="button" id="mybb-user-toggle" class="flex items-center gap-2.5 px-2.5 py-1 rounded-xl border border-dark-border bg-dark-bg hover:bg-dark-hover transition-all outline-none cursor-pointer h-9 flex-shrink-0">
                    <div class="w-7 h-7 rounded-lg bg-brand-600 flex items-center justify-center text-[11px] font-bold text-white shadow-md flex-shrink-0 overflow-hidden">
                        {$userAvatarBtnHtml}
                    </div>
                    <div class="hidden sm:flex items-center gap-2 text-left">
                        <span class="text-xs font-semibold text-white truncate max-w-[120px]">{$sessionUser}</span>
                        <i class="fa-solid fa-chevron-down text-[10px] text-dark-muted transition-transform duration-200" id="mybb-user-chevron"></i>
                    </div>
                </button>

                <div id="mybb-user-dropdown" class="hidden absolute right-0 top-11 w-64 z-50 bg-dark-surface border border-dark-border rounded-xl shadow-2xl shadow-black/80 overflow-hidden backdrop-blur-md transition-all">
                    <div class="p-3.5 border-b border-dark-border bg-black/20 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-brand-600 flex items-center justify-center text-xs font-bold text-white shadow-md flex-shrink-0 overflow-hidden">
                            {$userAvatarDropHtml}
                        </div>
                        <div class="overflow-hidden">
                            <h4 class="text-xs font-bold text-white m-0 truncate">{$sessionUser}</h4>
                            <p class="text-[11px] text-dark-muted m-0 truncate">{$sessionEmail}</p>
                            <span class="inline-block mt-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-brand-600/15 text-brand-400 border border-brand-600/30 uppercase">{$superAdminText}</span>
                        </div>
                    </div>

                    <div class="p-1.5 space-y-0.5">
                        <a href="{$siteUrl}" target="_blank" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium text-dark-muted hover:text-white hover:bg-dark-hover transition-colors no-underline">
                            <i class="fa-solid fa-arrow-up-right-from-square text-brand-500 w-4 text-center"></i>
                            <span>{$viewSiteText}</span>
                        </a>
                        <a href="{$settingsRoute}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium text-dark-muted hover:text-white hover:bg-dark-hover transition-colors no-underline">
                            <i class="fa-solid fa-sliders text-indigo-400 w-4 text-center"></i>
                            <span>{$systemSettingsText}</span>
                        </a>
                        <button type="button" data-theme-customizer-toggle class="admin-user-menu__button">
                            <i class="fa-solid fa-palette"></i>
                            <span>{$themeSettingsText}</span>
                        </button>
                        <a href="{$rolesRoute}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium text-dark-muted hover:text-white hover:bg-dark-hover transition-colors no-underline">
                            <i class="fa-solid fa-user-shield text-emerald-400 w-4 text-center"></i>
                            <span>{$rolesPermissionsText}</span>
                        </a>
                    </div>

                    <div class="p-1.5 border-t border-dark-border bg-black/20">
                        <a href="{$logoutRoute}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold text-rose-400 hover:text-white hover:bg-rose-600/20 transition-colors no-underline">
                            <i class="fa-solid fa-right-from-bracket w-4 text-center"></i>
                            <span>{$logoutText}</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="px-4 md:px-6 bg-dark-bg/60 relative z-30">
        <nav class="flex flex-wrap items-center gap-1 py-1">
            {$tabsHtml}
        </nav>
    </div>
</div>
HTML;
    }

    private function renderTabs(array $tabs): string
    {
        return (new MybbHeaderTabsRenderer($this->translator))->render($tabs, $this->activeRoute);
    }
}
