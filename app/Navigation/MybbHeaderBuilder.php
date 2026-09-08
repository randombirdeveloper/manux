<?php

declare(strict_types=1);

namespace App\Navigation;

use App\I18n\Translator;
use App\Plugins\PluginManager;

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
        $dashboardRoute = function_exists('route') ? route('admin.dashboard') : (function_exists('admin_url') ? admin_url() : '/admin');
        $messagesRoute = function_exists('route') ? route('admin.private_messages') : (function_exists('admin_url') ? admin_url('private-messages') : '/admin/private-messages');
        $settingsRoute = function_exists('route') ? route('admin.settings') : '/admin/settings';
        $rolesRoute = function_exists('route') ? route('admin.roles') : '/admin/roles';
        $logoutRoute = function_exists('route') ? route('admin.logout') : '/admin/logout';
        $siteUrl = function_exists('route') ? route('forum.index') : '/';

        $searchPlaceholder = htmlspecialchars($this->translator->trans('admin.header.search_placeholder'));
        $messagesTitle = htmlspecialchars($this->translator->trans('admin.popover.private_messages'));
        $notificationsTitle = htmlspecialchars($this->translator->trans('admin.popover.notifications'));
        $markAllReadText = htmlspecialchars($this->translator->trans('admin.popover.mark_all_read'));
        $viewAllMessagesText = htmlspecialchars($this->translator->trans('admin.popover.view_all_messages'));
        $viewAllNotificationsText = htmlspecialchars($this->translator->trans('admin.popover.view_all_notifications'));
        $superAdminText = htmlspecialchars($this->translator->trans('admin.common.super_admin'));
        $viewSiteText = htmlspecialchars($this->translator->trans('admin.header.view_site'));
        $systemSettingsText = htmlspecialchars($this->translator->trans('admin.nav.settings'));
        $rolesPermissionsText = htmlspecialchars($this->translator->trans('admin.nav.roles'));
        $logoutText = htmlspecialchars($this->translator->trans('admin.header.sign_out'));
        $adminPanelTitle = htmlspecialchars($this->translator->trans('admin.common.admin_panel'));

        $siteName = htmlspecialchars((string)(new \App\Settings\SettingsSchemaManager())->getSetting('site_name', 'MANUX'));
        $sessionUser = htmlspecialchars($_SESSION['user']['username'] ?? $_SESSION['admin_username'] ?? $this->translator->trans('admin.common.admin_user'));
        $sessionEmail = htmlspecialchars($_SESSION['user']['email'] ?? '');
        $userInitials = htmlspecialchars(mb_strtoupper(mb_substr($sessionUser, 0, 2, 'UTF-8'), 'UTF-8'));

        $tabsHtml = $this->renderTabs($this->config->getTabs());

        $notifUrl = function_exists('url') ? url('/api/v1/notifications') : '/api/v1/notifications';
        $convUrl = function_exists('url') ? url('/api/v1/conversations') : '/api/v1/conversations';
        $viewMsgUrl = function_exists('route') ? route('admin.private_messages.view', ['id' => 0]) : '/admin/ozel-mesajlar/view/0';

        $locale = strtolower(\App\Domain\LocaleContext::get() ?: ($_SESSION['locale'] ?? 'tr'));
        $languages = function_exists('supported_languages') ? supported_languages($locale) : [];
        $currentLang = $languages[$locale] ?? (function_exists('current_language') ? current_language() : null);
        $flagSrc = $currentLang['flag'] ?? "https://flagcdn.com/w40/{$locale}.png";

        $languageItemsHtml = '';
        foreach ($languages as $lang) {
            $lCode = htmlspecialchars($lang['code']);
            $lName = htmlspecialchars($lang['name']);
            $lFlag = htmlspecialchars($lang['flag']);
            $lUrl = htmlspecialchars($lang['url']);
            $languageItemsHtml .= <<<ITEM
                    <a href="{$lUrl}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold text-white hover:bg-dark-hover transition-colors no-underline">
                        <img src="{$lFlag}" class="w-5 h-3.5 object-cover rounded-sm shadow-sm" alt="{$lCode}" />
                        <span>{$lName}</span>
                    </a>
ITEM;
        }

        $searchLiveUrl = function_exists('route') ? route('admin.search.live') : '/admin/search/live';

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

        <div class="flex-1 max-w-md relative" id="global-search-container" data-search-url="{$searchLiveUrl}">
            <div class="relative w-full h-9 flex items-center">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-dark-muted text-xs pointer-events-none z-10">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input type="text" name="q" id="global-search-input" placeholder="{$searchPlaceholder}" autocomplete="off" class="w-full h-9 bg-dark-bg border border-dark-border rounded-xl pl-9 pr-4 text-xs text-white placeholder:text-dark-muted focus:border-brand-600 outline-none transition-all">
            </div>
            <div id="global-search-results" class="hidden absolute top-11 left-0 right-0 z-50 bg-dark-surface border border-dark-border rounded-xl shadow-2xl overflow-hidden max-h-96 backdrop-blur-md"></div>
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

            <div class="relative" id="header-messages-container" data-conversations-url="{$convUrl}" data-view-message-url="{$viewMsgUrl}">
                <button type="button" id="header-messages-toggle" class="w-9 h-9 rounded-xl border border-dark-border bg-dark-bg hover:bg-dark-hover text-dark-muted hover:text-white flex items-center justify-center transition-all relative flex-shrink-0 cursor-pointer" title="{$messagesTitle}">
                    <i class="fa-solid fa-envelope text-xs"></i>
                    <span id="header-messages-badge" class="w-4 h-4 bg-brand-600 text-white text-[9px] font-bold rounded-full flex items-center justify-center absolute -top-1 -right-1 shadow-md shadow-brand-600/40 hidden">0</span>
                </button>

                <div id="header-messages-dropdown" class="hidden absolute right-0 top-11 w-80 sm:w-96 z-50 bg-dark-surface border border-dark-border rounded-xl shadow-2xl shadow-black/80 overflow-hidden backdrop-blur-md transition-all">
                    <div class="flex items-center justify-between px-4 py-3 border-b border-dark-border bg-black/20">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-envelope text-brand-600 text-xs"></i>
                            <h4 class="text-xs font-bold text-white uppercase tracking-wider m-0">{$messagesTitle}</h4>
                            <span id="header-messages-unread-count" class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-brand-600/15 text-brand-400 border border-brand-600/30">0</span>
                        </div>
                        <button type="button" id="header-messages-mark-all" class="text-[11px] font-semibold text-dark-muted hover:text-brand-600 transition-colors">{$markAllReadText}</button>
                    </div>
                    <div id="header-messages-list" class="divide-y border-dark-border max-h-80 overflow-y-auto"></div>
                    <div class="p-2.5 bg-black/30 border-t border-dark-border text-center">
                        <a href="{$messagesRoute}" class="block w-full py-2 px-3 rounded-lg text-xs font-semibold text-white bg-dark-bg hover:bg-dark-hover border border-dark-border text-center transition-all no-underline">
                            {$viewAllMessagesText} <i class="fa-solid fa-arrow-right text-[10px] ml-1 text-dark-muted"></i>
                        </a>
                    </div>
                </div>
            </div>

            <div class="relative" id="header-notifications-container" data-notifications-url="{$notifUrl}">
                <button type="button" id="header-notifications-toggle" class="w-9 h-9 rounded-xl border border-dark-border bg-dark-bg hover:bg-dark-hover text-dark-muted hover:text-white flex items-center justify-center transition-all relative flex-shrink-0 cursor-pointer" title="{$notificationsTitle}">
                    <i class="fa-solid fa-bell text-xs"></i>
                    <span id="header-notifications-badge" class="w-4 h-4 bg-brand-600 text-white text-[9px] font-bold rounded-full flex items-center justify-center absolute -top-1 -right-1 shadow-md shadow-brand-600/40 hidden">0</span>
                </button>

                <div id="header-notifications-dropdown" class="hidden absolute right-0 top-11 w-80 sm:w-96 z-50 bg-dark-surface border border-dark-border rounded-xl shadow-2xl shadow-black/80 overflow-hidden backdrop-blur-md transition-all">
                    <div class="flex items-center justify-between px-4 py-3 border-b border-dark-border bg-black/20">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-bell text-brand-600 text-xs"></i>
                            <h4 class="text-xs font-bold text-white uppercase tracking-wider m-0">{$notificationsTitle}</h4>
                            <span id="header-notifications-unread-count" class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-brand-600/15 text-brand-400 border border-brand-600/30">0</span>
                        </div>
                        <button type="button" id="header-notifications-mark-all" class="text-[11px] font-semibold text-dark-muted hover:text-brand-600 transition-colors">{$markAllReadText}</button>
                    </div>
                    <div id="header-notifications-list" class="divide-y border-dark-border max-h-80 overflow-y-auto"></div>
                    <div class="p-2.5 bg-black/30 border-t border-dark-border text-center">
                        <a href="{$messagesRoute}" class="block w-full py-2 px-3 rounded-lg text-xs font-semibold text-white bg-dark-bg hover:bg-dark-hover border border-dark-border text-center transition-all no-underline">
                            {$viewAllNotificationsText} <i class="fa-solid fa-arrow-right text-[10px] ml-1 text-dark-muted"></i>
                        </a>
                    </div>
                </div>
            </div>

            <div class="relative pl-2 border-l border-dark-border h-9 flex items-center" id="header-user-container">
                <button type="button" id="header-user-toggle" class="flex items-center gap-2.5 px-2.5 py-1 rounded-xl border border-dark-border bg-dark-bg hover:bg-dark-hover transition-all outline-none cursor-pointer h-9 flex-shrink-0">
                    <div class="w-7 h-7 rounded-lg bg-brand-600 flex items-center justify-center text-[11px] font-bold text-white shadow-md flex-shrink-0">
                        {$userInitials}
                    </div>
                    <div class="hidden sm:flex items-center gap-2 text-left">
                        <span class="text-xs font-semibold text-white truncate max-w-[120px]">{$sessionUser}</span>
                        <i class="fa-solid fa-chevron-down text-[10px] text-dark-muted transition-transform duration-200" id="header-user-chevron"></i>
                    </div>
                </button>

                <div id="header-user-dropdown" class="hidden absolute right-0 top-11 w-64 z-50 bg-dark-surface border border-dark-border rounded-xl shadow-2xl shadow-black/80 overflow-hidden backdrop-blur-md transition-all">
                    <div class="p-3.5 border-b border-dark-border bg-black/20 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-brand-600 flex items-center justify-center text-xs font-bold text-white shadow-md flex-shrink-0">
                            {$userInitials}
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
        $html = '';

        static $routeRegistry = null;
        if ($routeRegistry === null) {
            $routeRegistryFile = dirname(__DIR__, 2) . '/routes/route_registry.php';
            if (file_exists($routeRegistryFile)) {
                $routeRegistry = require $routeRegistryFile;
            } else {
                $routeRegistry = [];
            }
        }

        $activeClean = str_replace(['admin.', 'admin_'], '', $this->activeRoute);

        foreach ($tabs as $groupKey => $tab) {
            $hasChildren = isset($tab['children']) && is_array($tab['children']) && !empty($tab['children']);

            if ($hasChildren) {
                $visibleChildren = [];
                foreach ($tab['children'] as $child) {
                    $childRouteKey = (string)($child['route'] ?? '');
                    $childPlugin = $child['plugin'] ?? ($routeRegistry[$childRouteKey]['plugin'] ?? null);
                    if (is_string($childPlugin) && $childPlugin !== '' && !PluginManager::isPluginAttached($childPlugin)) {
                        continue;
                    }
                    $visibleChildren[] = $child;
                }
                if (empty($visibleChildren)) {
                    continue;
                }
                $tab['children'] = $visibleChildren;

                $isGroupActive = false;
                foreach ($tab['children'] as $child) {
                    $childKey = $child['key'] ?? '';
                    $childRoute = $child['route'] ?? '';
                    $cKeyClean = str_replace(['admin.', 'admin_'], '', $childKey);
                    $cRouteClean = str_replace(['admin.', 'admin_'], '', $childRoute);

                    if ($this->activeRoute === $childKey || $this->activeRoute === $childRoute || $activeClean === $cKeyClean || $activeClean === $cRouteClean) {
                        $isGroupActive = true;
                        break;
                    }
                }
            } else {
                $tabRouteKey = (string)($tab['route'] ?? '');
                $tabPlugin = $tab['plugin'] ?? ($routeRegistry[$tabRouteKey]['plugin'] ?? null);
                if (is_string($tabPlugin) && $tabPlugin !== '' && !PluginManager::isPluginAttached($tabPlugin)) {
                    continue;
                }

                $tabKey = $tab['key'] ?? $groupKey;
                $tabRoute = $tab['route'] ?? '';
                $tKeyClean = str_replace(['admin.', 'admin_'], '', $tabKey);
                $tRouteClean = str_replace(['admin.', 'admin_'], '', $tabRoute);
                $isGroupActive = ($this->activeRoute === $tabKey || $this->activeRoute === $tabRoute || $activeClean === $tKeyClean || $activeClean === $tRouteClean);
            }

            $rawLabel = $tab['label'] ?? '';
            $label = htmlspecialchars(function_exists('__') ? __($rawLabel) : $this->translator->trans($rawLabel));
            $icon = htmlspecialchars($tab['icon'] ?? 'fa-circle');

            if ($hasChildren) {
                $activeClass = $isGroupActive ? 'bg-brand-600/15 text-brand-400 border-brand-600/30' : 'text-dark-muted hover:text-white hover:bg-dark-surface border-transparent';

                $childrenHtml = '';
                foreach ($tab['children'] as $child) {
                    $childKey = $child['key'] ?? '';
                    $childRouteName = $child['route'] ?? 'admin.dashboard';
                    try {
                        $childUrl = htmlspecialchars(route($childRouteName));
                    } catch (\Throwable) {
                        $childUrl = '#';
                    }

                    $cKeyClean = str_replace(['admin.', 'admin_'], '', $childKey);
                    $cRouteClean = str_replace(['admin.', 'admin_'], '', $childRouteName);
                    $isChildActive = ($this->activeRoute === $childKey || $this->activeRoute === $childRouteName || $activeClean === $cKeyClean || $activeClean === $cRouteClean);

                    $rawChildLabel = $child['label'] ?? '';
                    $childLabel = htmlspecialchars(function_exists('__') ? __($rawChildLabel) : $this->translator->trans($rawChildLabel));
                    $childIcon = htmlspecialchars($child['icon'] ?? 'fa-circle');
                    $childActiveClass = $isChildActive ? 'bg-brand-600 text-white font-semibold' : 'text-dark-muted hover:text-white hover:bg-dark-hover';

                    $childrenHtml .= <<<HTML
                        <a href="{$childUrl}" class="mybb-dropdown-item flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium no-underline transition-colors {$childActiveClass}">
                            <i class="fa-solid {$childIcon} text-xs w-4 text-center"></i>
                            <span>{$childLabel}</span>
                        </a>
HTML;
                }

                $dropdownId = "mybb-dropdown-menu-{$groupKey}";

                $html .= <<<HTML
                <div class="relative mybb-tab-group py-1" data-mybb-tab-group="{$groupKey}">
                    <button type="button" data-mybb-dropdown-toggle="{$dropdownId}" class="px-4 py-2 rounded-lg text-xs font-semibold flex items-center gap-2 transition-all cursor-pointer border {$activeClass}">
                        <i class="fa-solid {$icon} text-xs"></i>
                        <span>{$label}</span>
                        <i class="fa-solid fa-chevron-down text-[9px] opacity-70 transition-transform mybb-chevron"></i>
                    </button>
                    <div id="{$dropdownId}" class="hidden mybb-dropdown-menu absolute left-0 top-full pt-1.5 z-50 w-52">
                        <div class="bg-dark-surface border border-dark-border rounded-xl shadow-2xl p-1.5 space-y-1 backdrop-blur-md">
                            {$childrenHtml}
                        </div>
                    </div>
                </div>
HTML;
            } else {
                $routeName = $tab['route'] ?? 'admin.dashboard';
                try {
                    $url = htmlspecialchars(route($routeName));
                } catch (\Throwable) {
                    $url = '#';
                }
                $activeClass = $isGroupActive ? 'bg-brand-600/15 text-brand-400 border-brand-600/30' : 'text-dark-muted hover:text-white hover:bg-dark-surface border-transparent';

                $html .= <<<HTML
                <div class="py-1">
                    <a href="{$url}" class="px-4 py-2 rounded-lg text-xs font-semibold flex items-center gap-2 transition-all no-underline border {$activeClass}">
                        <i class="fa-solid {$icon} text-xs"></i>
                        <span>{$label}</span>
                    </a>
                </div>
HTML;
            }
        }

        return $html;
    }
}
