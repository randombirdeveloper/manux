<?php

declare(strict_types=1);

namespace App\Navigation;

class SidebarBuilder
{
    private SidebarConfig $config;
    private string $activeRoute;
    private array $userProfile;

    public function __construct(string $activeRoute = '', ?SidebarConfig $config = null, array $userProfile = [])
    {
        $this->activeRoute = $activeRoute;
        $this->config = $config ?? new SidebarConfig();
        $this->userProfile = array_merge([
            'initials' => 'SA',
            'name' => 'Admin User',
            'role' => 'Super Admin',
        ], $userProfile);
    }

    public static function create(string $activeRoute = ''): self
    {
        return new self($activeRoute);
    }

    public function setConfig(SidebarConfig $config): self
    {
        $this->config = $config;
        return $this;
    }

    public function setUserProfile(string $name, string $role, string $initials = 'SA'): self
    {
        $this->userProfile = [
            'initials' => $initials,
            'name' => $name,
            'role' => $role,
        ];
        return $this;
    }

    public function renderBrandHeader(): string
    {
        $dashboardUrl = function_exists('route') ? route('admin.dashboard') : '/admin';
        return "
    <div class='px-5 py-4 flex items-center justify-between border-b border-dark-border bg-black/20'>
        <a href='{$dashboardUrl}' class='flex items-center gap-3 text-brand-600 font-bold text-xl no-underline tracking-wide'>
            <span class='w-9 h-9 rounded-full bg-brand-600/15 border border-brand-600/30 flex items-center justify-center flex-shrink-0 text-brand-600 text-lg'>
                <i class='fa-solid fa-shield-halved'></i>
            </span>
            <span class='brand-text'>DarkPan</span>
        </a>
        <button type='button' id='sidebar-toggle' class='text-dark-muted hover:text-white p-1 text-lg'>
            <i class='fa-solid fa-bars'></i>
        </button>
    </div>";
    }

    public function renderUserProfile(): string
    {
        $initials = htmlspecialchars($this->userProfile['initials']);
        $name = htmlspecialchars($this->userProfile['name']);
        $role = htmlspecialchars($this->userProfile['role']);

        return "
    <div class='px-5 py-4 border-b border-dark-border flex items-center gap-3 bg-white/[0.02]'>
        <div class='w-11 h-11 rounded-full bg-gradient-to-tr from-brand-700 to-brand-500 border-2 border-brand-600 text-white font-bold flex items-center justify-center relative flex-shrink-0 shadow-lg shadow-brand-600/30'>
            {$initials}
            <span class='w-3 h-3 bg-emerald-500 border-2 border-dark-surface rounded-full absolute bottom-0 right-0'></span>
        </div>
        <div class='overflow-hidden user-profile-info'>
            <h4 class='text-sm font-semibold text-white m-0 truncate'>{$name}</h4>
            <p class='text-xs text-dark-muted m-0 truncate'>{$role}</p>
        </div>
    </div>";
    }

    public function renderNavigation(): string
    {
        $html = "<nav class='flex-1 px-3 py-4 overflow-y-auto space-y-1'>";
        $sections = $this->config->getSections();

        foreach ($sections as $sectionKey => $section) {
            $sectionTitle = function_exists('__') ? __($section['title']) : ucfirst($sectionKey);
            $mtClass = $sectionKey !== array_key_first($sections) ? 'mt-4' : '';

            $html .= "<div class='text-[11px] font-bold uppercase tracking-wider text-slate-500 px-4 py-2 {$mtClass}'>";
            $html .= htmlspecialchars($sectionTitle);
            $html .= "</div>";

            foreach ($section['items'] as $item) {
                $isActive = $this->activeRoute === $item['key'];
                $itemUrl = function_exists('route') ? route($item['route']) : '#';
                $itemLabel = function_exists('__') ? __($item['label']) : ucfirst($item['key']);
                $iconClass = htmlspecialchars($item['icon']);

                $activeClass = $isActive
                    ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30'
                    : 'text-dark-muted hover:bg-dark-hover hover:text-white';

                $circleClass = $isActive
                    ? 'bg-white/20 text-white'
                    : 'bg-white/5 group-hover:bg-white/10 text-dark-muted group-hover:text-white border border-white/5';

                $html .= "<a href='{$itemUrl}' class='group flex items-center gap-3 px-3 py-2 rounded-full text-sm font-medium transition-all {$activeClass}'>";
                $html .= "<span class='w-8 h-8 rounded-full {$circleClass} flex items-center justify-center flex-shrink-0 text-xs transition-all'>";
                $html .= "<i class='fa-solid {$iconClass}'></i>";
                $html .= "</span>";
                $html .= "<span class='truncate'>" . htmlspecialchars($itemLabel) . "</span>";
                $html .= "</a>";
            }
        }

        $html .= "</nav>";
        return $html;
    }

    public function render(): string
    {
        $html = "<aside id='sidebar' class='fixed inset-y-0 left-0 -translate-x-full md:translate-x-0 md:static md:inset-auto w-64 bg-dark-surface border-r border-dark-border transition-all duration-300 flex flex-col z-50'>";
        $html .= $this->renderBrandHeader();
        $html .= $this->renderUserProfile();
        $html .= $this->renderNavigation();
        $html .= "</aside>";

        return $html;
    }
}
