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
        $dashboardRoute = function_exists('route') ? route('admin.dashboard') : (function_exists('admin_url') ? admin_url() : '/admin');
        $messagesRoute = function_exists('route') ? route('admin.private_messages') : (function_exists('admin_url') ? admin_url('private-messages') : '/admin/private-messages');

        $searchPlaceholder = htmlspecialchars($this->translator->trans('admin.header.search_placeholder'));
        $messagesTitle = htmlspecialchars($this->translator->trans('admin.header.messages'));
        $adminPanelTitle = htmlspecialchars($this->translator->trans('admin.common.admin_panel'));

        $siteName = htmlspecialchars((string)(new \App\Settings\SettingsSchemaManager())->getSetting('site_name', 'MANUX'));
        $sessionUser = htmlspecialchars($_SESSION['user']['username'] ?? $_SESSION['admin_username'] ?? $this->translator->trans('admin.common.admin_user'));
        $userInitials = htmlspecialchars(strtoupper(substr($sessionUser, 0, 2)));

        $tabsHtml = $this->renderTabs($this->config->getTabs());

        return <<<HTML
<div id="mybb-header-nav" class="bg-dark-surface border-b border-dark-border shadow-lg z-40 sticky top-0">
    <!-- Top Utility Bar (Brand MANUX, Search, Popovers, User Profile) -->
    <div class="px-4 md:px-6 h-16 flex items-center justify-between border-b border-dark-border/60 gap-4">
        <!-- Brand / MANUX Logo -->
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

        <!-- Global Search -->
        <div class="flex-1 max-w-md relative" id="mybb-global-search-container">
            <div class="relative w-full h-9 flex items-center">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-dark-muted text-xs pointer-events-none z-10">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input type="text" name="q" id="mybb-global-search-input" placeholder="{$searchPlaceholder}" autocomplete="off" class="w-full h-9 bg-dark-bg border border-dark-border rounded-xl pl-9 pr-4 text-xs text-white placeholder:text-dark-muted focus:border-brand-600 outline-none transition-all">
            </div>
            <div id="mybb-global-search-results" class="hidden absolute top-11 left-0 right-0 z-50 bg-dark-surface border border-dark-border rounded-xl shadow-2xl overflow-hidden max-h-96 backdrop-blur-md"></div>
        </div>

        <!-- Right Side Icons & Profile -->
        <div class="flex items-center gap-3 flex-shrink-0">
            <!-- Language Switcher Dropdown (Flagcdn Icons) -->
            <div class="relative" id="mybb-language-container">
                <button type="button" id="mybb-language-toggle" data-mybb-dropdown-toggle="mybb-language-dropdown" class="w-9 h-9 rounded-xl border border-dark-border bg-dark-bg hover:bg-dark-hover text-dark-muted hover:text-white flex items-center justify-center transition-all relative no-underline cursor-pointer" title="Language / Dil">
                    <img src="https://flagcdn.com/w40/tr.png" class="w-5 h-3.5 object-cover rounded-sm shadow-sm" alt="Flag" />
                </button>
                <div id="mybb-language-dropdown" class="hidden mybb-dropdown-menu absolute right-0 top-11 w-44 z-50 bg-dark-surface border border-dark-border rounded-xl shadow-2xl p-1.5 space-y-1 backdrop-blur-md">
                    <a href="?lang=tr" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold text-white hover:bg-dark-hover transition-colors no-underline">
                        <img src="https://flagcdn.com/w40/tr.png" class="w-5 h-3.5 object-cover rounded-sm shadow-sm" alt="TR" />
                        <span>Türkçe (TR)</span>
                    </a>
                    <a href="?lang=en" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold text-white hover:bg-dark-hover transition-colors no-underline">
                        <img src="https://flagcdn.com/w40/us.png" class="w-5 h-3.5 object-cover rounded-sm shadow-sm" alt="US" />
                        <span>English (US)</span>
                    </a>
                    <a href="?lang=de" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold text-white hover:bg-dark-hover transition-colors no-underline">
                        <img src="https://flagcdn.com/w40/de.png" class="w-5 h-3.5 object-cover rounded-sm shadow-sm" alt="DE" />
                        <span>Deutsch (DE)</span>
                    </a>
                </div>
            </div>

            <!-- Messages -->
            <a href="{$messagesRoute}" class="w-9 h-9 rounded-xl border border-dark-border bg-dark-bg hover:bg-dark-hover text-dark-muted hover:text-white flex items-center justify-center transition-all relative no-underline" title="{$messagesTitle}">
                <i class="fa-solid fa-envelope text-xs"></i>
                <span class="w-4 h-4 bg-brand-600 text-white text-[9px] font-bold rounded-full flex items-center justify-center absolute -top-1 -right-1 shadow-md">3</span>
            </a>

            <!-- User Profile Avatar -->
            <div class="flex items-center gap-2 pl-2 border-l border-dark-border">
                <div class="w-8 h-8 rounded-lg bg-brand-600 flex items-center justify-center text-xs font-bold text-white shadow-md">
                    {$userInitials}
                </div>
                <span class="hidden lg:inline-block text-xs font-semibold text-white">{$sessionUser}</span>
            </div>
        </div>
    </div>

    <!-- MyBB Primary Horizontal Tab Navigation Bar (No overflow clipping for dropdowns) -->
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

        foreach ($tabs as $groupKey => $tab) {
            $hasChildren = isset($tab['children']) && is_array($tab['children']) && !empty($tab['children']);
            $isGroupActive = false;

            if ($hasChildren) {
                foreach ($tab['children'] as $child) {
                    $childKey = $child['key'] ?? '';
                    $childRoute = $child['route'] ?? '';
                    if ($childKey === $this->activeRoute || $childRoute === $this->activeRoute || str_replace(['admin.', 'admin_'], '', $childKey) === str_replace(['admin.', 'admin_'], '', $this->activeRoute)) {
                        $isGroupActive = true;
                        break;
                    }
                }
            } else {
                $tabKey = $tab['key'] ?? $groupKey;
                $tabRoute = $tab['route'] ?? '';
                $isGroupActive = ($tabKey === $this->activeRoute || $tabRoute === $this->activeRoute || str_replace(['admin.', 'admin_'], '', $tabKey) === str_replace(['admin.', 'admin_'], '', $this->activeRoute));
            }

            $label = htmlspecialchars($this->translator->trans($tab['label'] ?? ''));
            $icon = htmlspecialchars($tab['icon'] ?? 'fa-circle');

            if ($hasChildren) {
                $activeClass = $isGroupActive ? 'bg-brand-600/15 text-brand-400 border-brand-600/30' : 'text-dark-muted hover:text-white hover:bg-dark-surface border-transparent';
                
                $childrenHtml = '';
                foreach ($tab['children'] as $child) {
                    $childKey = $child['key'] ?? '';
                    $childRouteName = $child['route'] ?? 'admin.dashboard';
                    $childUrl = htmlspecialchars(route($childRouteName));
                    $isChildActive = ($childKey === $this->activeRoute || $childRouteName === $this->activeRoute || str_replace(['admin.', 'admin_'], '', $childKey) === str_replace(['admin.', 'admin_'], '', $this->activeRoute));
                    $childLabel = htmlspecialchars($this->translator->trans($child['label'] ?? ''));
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
                $url = htmlspecialchars(route($routeName));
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
