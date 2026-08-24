<?php
$settingsMgr = new \App\Settings\SettingsSchemaManager();
$siteName = (string)$settingsMgr->getSetting('site_name', 'Enterprise Forum');
$siteDesc = (string)$settingsMgr->getSetting('site_description', 'Enterprise Forum Platform');
$siteKeywords = (string)$settingsMgr->getSetting('site_keywords', 'forum, php, enterprise');
$siteAuthor = (string)$settingsMgr->getSetting('site_author', 'Forum Admin');
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale ?? 'en') ?>" data-theme="<?= htmlspecialchars($themeMode ?? 'dark') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars($siteDesc) ?>">
    <meta name="keywords" content="<?= htmlspecialchars($siteKeywords) ?>">
    <meta name="author" content="<?= htmlspecialchars($siteAuthor) ?>">
    <title><?= htmlspecialchars(($pageTitle ?? __('admin.title')) . ' | ' . $siteName) ?></title>
    <link rel="stylesheet" href="<?= htmlspecialchars(asset('assets/css/ui-framework.css')) ?>">
    <style>
        body { background-color: var(--color-bg); color: var(--color-text-main); font-family: var(--font-family-base); margin: 0; }
        .admin-wrapper { display: flex; min-height: 100vh; background-color: var(--color-bg); }
        .sidebar { width: 16rem; background-color: var(--color-surface); border-right: 1px solid var(--color-border); transition: width 0.2s ease; display: flex; flex-direction: column; }
        .sidebar.collapsed { width: 4.5rem; }
        .sidebar-header { padding: 1.25rem 1rem; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--color-border); background-color: var(--color-bg-alt); }
        .sidebar-brand { font-weight: 700; color: var(--color-primary); font-size: 1.125rem; display: flex; align-items: center; gap: 0.5rem; white-space: nowrap; text-decoration: none; }
        .sidebar-nav { padding: 1rem 0.5rem; flex: 1; overflow-y: auto; display: flex; flex-direction: column; gap: 0.25rem; }
        .sidebar-group-title { font-size: 0.6875rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--color-text-dim); padding: 0.875rem 0.75rem 0.25rem 0.75rem; font-weight: 700; }
        .sidebar-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.625rem 0.875rem; border-radius: var(--radius-md); color: var(--color-text-muted); font-size: 0.875rem; font-weight: 500; transition: all 0.2s ease; white-space: nowrap; text-decoration: none; }
        .sidebar-item:hover { background-color: var(--color-surface-hover); color: var(--color-text-main); text-decoration: none; transform: translateX(2px); }
        .sidebar-item.active { background-color: var(--color-primary); color: #ffffff; font-weight: 600; box-shadow: var(--shadow-glow); }
        .sidebar-icon { width: 1.25rem; height: 1.25rem; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; }
        .header { height: 4rem; background-color: var(--color-surface); border-bottom: 1px solid var(--color-border); display: flex; align-items: center; justify-content: space-between; padding: 0 1.5rem; position: sticky; top: 0; z-index: 100; }
        .main-content { flex: 1; padding: 1.75rem; background-color: var(--color-bg); }
        .swatch-btn { width: 2rem; height: 2rem; border-radius: 50%; border: 2px solid var(--color-border); cursor: pointer; transition: transform 0.15s ease; }
        .swatch-btn:hover { transform: scale(1.1); }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <a href="<?= url('/admin') ?>" class="sidebar-brand">
                    <span class="sidebar-icon">🛡️</span>
                    <span class="brand-text"><?= __('admin.title') ?></span>
                </a>
                <button type="button" id="sidebar-toggle" class="btn btn-ghost btn-sm">☰</button>
            </div>
            <nav class="sidebar-nav">
                <div class="sidebar-group-title"><?= __('admin.nav.general') ?></div>
                <a href="<?= url('/admin') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'dashboard' ? 'active' : '' ?>">
                    <span class="sidebar-icon">📊</span>
                    <span><?= __('admin.nav.dashboard') ?></span>
                </a>
                <a href="<?= url('/admin/ui-showcase') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'ui_showcase' ? 'active' : '' ?>">
                    <span class="sidebar-icon">🎨</span>
                    <span><?= __('admin.nav.ui_showcase') ?></span>
                </a>

                <div class="sidebar-group-title"><?= __('admin.nav.content') ?></div>
                <a href="<?= url('/admin/categories') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'categories' ? 'active' : '' ?>">
                    <span class="sidebar-icon">📁</span>
                    <span><?= __('admin.nav.categories') ?></span>
                </a>
                <a href="<?= url('/admin/topics') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'topics' ? 'active' : '' ?>">
                    <span class="sidebar-icon">💬</span>
                    <span><?= __('admin.nav.topics') ?></span>
                </a>

                <div class="sidebar-group-title"><?= __('admin.nav.members') ?></div>
                <a href="<?= url('/admin/members') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'members' ? 'active' : '' ?>">
                    <span class="sidebar-icon">👥</span>
                    <span><?= __('admin.nav.members_list') ?></span>
                </a>
                <a href="<?= url('/admin/roles') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'roles' ? 'active' : '' ?>">
                    <span class="sidebar-icon">🔑</span>
                    <span><?= __('admin.nav.roles') ?></span>
                </a>

                <div class="sidebar-group-title"><?= __('admin.nav.appearance') ?></div>
                <a href="<?= url('/admin/themes') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'themes' ? 'active' : '' ?>">
                    <span class="sidebar-icon">🎭</span>
                    <span><?= __('admin.nav.themes') ?></span>
                </a>
                <a href="<?= url('/admin/plugins') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'plugins' ? 'active' : '' ?>">
                    <span class="sidebar-icon">🧩</span>
                    <span><?= __('admin.nav.plugins') ?></span>
                </a>

                <div class="sidebar-group-title"><?= __('admin.nav.system') ?></div>
                <a href="<?= url('/admin/languages') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'languages' ? 'active' : '' ?>">
                    <span class="sidebar-icon">🌐</span>
                    <span><?= __('admin.nav.languages') ?></span>
                </a>
                <a href="<?= url('/admin/contact') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'contact' ? 'active' : '' ?>">
                    <span class="sidebar-icon">📞</span>
                    <span><?= __('admin.nav.contact') ?></span>
                </a>
                <a href="<?= url('/admin/social') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'social' ? 'active' : '' ?>">
                    <span class="sidebar-icon">🔗</span>
                    <span><?= __('admin.nav.social') ?></span>
                </a>
                <a href="<?= url('/admin/private-messages') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'private_messages' ? 'active' : '' ?>">
                    <span class="sidebar-icon">✉️</span>
                    <span><?= __('admin.nav.private_messages') ?></span>
                </a>
                <a href="<?= url('/admin/settings') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'settings' ? 'active' : '' ?>">
                    <span class="sidebar-icon">⚙️</span>
                    <span><?= __('admin.nav.settings') ?></span>
                </a>
            </nav>
        </aside>

        <div class="flex-1 flex flex-col min-h-screen">
            <header class="header">
                <div class="flex items-center gap-3">
                    <h2 class="text-lg font-semibold m-0"><?= htmlspecialchars($pageTitle ?? __('admin.title')) ?></h2>
                </div>
                <div class="flex items-center gap-3">
                    <button type="button" id="theme-widget-trigger" class="btn btn-secondary btn-sm">
                        <span>🎨</span>
                        <span><?= __('admin.theme_widget.title') ?></span>
                    </button>
                    <div class="avatar">SA</div>
                </div>
            </header>

            <main class="main-content">
                <?= $content ?>
            </main>

            <footer class="p-4 text-center text-xs text-muted border-t">
                <p class="m-0">&copy; <?= date('Y') ?> Enterprise Forum Framework — Admin Panel v2.5 (Clean Architecture)</p>
            </footer>
        </div>
    </div>

    <div id="theme-widget-modal" class="modal-backdrop hidden">
        <div class="modal">
            <div class="card-header">
                <h3 class="text-base font-semibold m-0"><?= __('admin.theme_widget.title') ?></h3>
                <button type="button" id="theme-modal-close" class="btn btn-ghost btn-sm">✕</button>
            </div>
            <div class="card-body flex flex-col gap-4">
                <div>
                    <label class="label mb-2">Mode & Palette Theme</label>
                    <div class="flex gap-3 items-center">
                        <button type="button" id="toggle-dark" class="btn btn-secondary btn-sm">🌙 <?= __('admin.theme_widget.dark_mode') ?></button>
                        <button type="button" id="toggle-light" class="btn btn-secondary btn-sm">☀️ <?= __('admin.theme_widget.light_mode') ?></button>
                    </div>
                </div>
                <div>
                    <label class="label mb-2">Primary Color Swatches (Solid Red Default)</label>
                    <div class="flex gap-3">
                        <button type="button" class="swatch-btn" style="background-color: #E0233F;" data-color="#E0233F" title="Solid Red"></button>
                        <button type="button" class="swatch-btn" style="background-color: #2563EB;" data-color="#2563EB" title="Cyber Blue"></button>
                        <button type="button" class="swatch-btn" style="background-color: #059669;" data-color="#059669" title="Emerald Green"></button>
                        <button type="button" class="swatch-btn" style="background-color: #D97706;" data-color="#D97706" title="Amber Gold"></button>
                    </div>
                </div>
            </div>
            <div class="card-footer flex justify-end gap-2">
                <button type="button" id="btn-session-theme" class="btn btn-secondary btn-sm"><?= __('admin.theme_widget.session_only') ?></button>
                <button type="button" id="btn-save-theme" class="btn btn-primary btn-sm"><?= __('admin.theme_widget.save_db') ?></button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const sidebar = document.getElementById('sidebar');
            const sidebarToggle = document.getElementById('sidebar-toggle');
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', () => sidebar.classList.toggle('collapsed'));
            }

            const modal = document.getElementById('theme-widget-modal');
            const trigger = document.getElementById('theme-widget-trigger');
            const closeBtn = document.getElementById('theme-modal-close');

            if (trigger) trigger.addEventListener('click', () => modal.classList.remove('hidden'));
            if (closeBtn) closeBtn.addEventListener('click', () => modal.classList.add('hidden'));

            document.getElementById('toggle-dark')?.addEventListener('click', () => document.documentElement.setAttribute('data-theme', 'dark'));
            document.getElementById('toggle-light')?.addEventListener('click', () => document.documentElement.setAttribute('data-theme', 'light'));

            document.querySelectorAll('.swatch-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    const color = btn.getAttribute('data-color');
                    document.documentElement.style.setProperty('--color-primary', color);
                });
            });

            document.getElementById('btn-session-theme')?.addEventListener('click', () => {
                sessionStorage.setItem('theme_mode', document.documentElement.getAttribute('data-theme'));
                modal.classList.add('hidden');
            });

            document.getElementById('btn-save-theme')?.addEventListener('click', () => {
                localStorage.setItem('theme_mode', document.documentElement.getAttribute('data-theme'));
                modal.classList.add('hidden');
            });
        });
    </script>
</body>
</html>
