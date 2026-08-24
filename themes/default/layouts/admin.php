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

    <!-- Google Font: Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- FontAwesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <link rel="stylesheet" href="<?= htmlspecialchars(asset('assets/css/ui-framework.css')) ?>">

    <style>
        :root {
            --admin-bg: #0b0c10;
            --admin-surface: #141622;
            --admin-surface-hover: #1e2130;
            --admin-border: #222638;
            --admin-primary: #eb1536;
            --admin-primary-hover: #c40e2b;
            --admin-text-main: #f8fafc;
            --admin-text-muted: #94a3b8;
            --font-outfit: 'Outfit', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        body {
            background-color: var(--admin-bg);
            color: var(--admin-text-main);
            font-family: var(--font-outfit);
            margin: 0;
            padding: 0;
        }

        .admin-wrapper {
            display: flex;
            min-height: 100vh;
            background-color: var(--admin-bg);
        }

        /* Sidebar Styling (Classic DarkPan Style) */
        .sidebar {
            width: 16.5rem;
            background-color: var(--admin-surface);
            border-right: 1px solid var(--admin-border);
            transition: width 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            flex-direction: column;
            z-index: 100;
        }

        .sidebar.collapsed {
            width: 4.5rem;
        }

        .sidebar-header {
            padding: 1.25rem 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--admin-border);
            background-color: rgba(0, 0, 0, 0.2);
        }

        .sidebar-brand {
            font-weight: 700;
            color: var(--admin-primary);
            font-size: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.625rem;
            text-decoration: none;
            white-space: nowrap;
        }

        .sidebar-user-profile {
            padding: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.875rem;
            border-bottom: 1px solid var(--admin-border);
            background-color: rgba(255, 255, 255, 0.02);
        }

        .sidebar.collapsed .sidebar-user-profile {
            display: none;
        }

        .profile-avatar {
            width: 2.75rem;
            height: 2.75rem;
            border-radius: 50%;
            border: 2px solid var(--admin-primary);
            position: relative;
            background: linear-gradient(135deg, #eb1536, #881337);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: #ffffff;
        }

        .status-online {
            position: absolute;
            bottom: 2px;
            right: 2px;
            width: 0.625rem;
            height: 0.625rem;
            background-color: #10b981;
            border: 2px solid var(--admin-surface);
            border-radius: 50%;
        }

        .user-info .user-name {
            font-size: 0.9375rem;
            font-weight: 600;
            color: #ffffff;
            margin: 0;
            line-height: 1.2;
        }

        .user-info .user-role {
            font-size: 0.75rem;
            color: var(--admin-text-muted);
            margin: 0;
        }

        .sidebar-nav {
            padding: 1rem 0.75rem;
            flex: 1;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 0.375rem;
        }

        .sidebar-group-title {
            font-size: 0.6875rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            padding: 0.875rem 0.875rem 0.375rem 0.875rem;
            font-weight: 700;
        }

        .sidebar.collapsed .sidebar-group-title {
            display: none;
        }

        .sidebar-item {
            display: flex;
            align-items: center;
            gap: 0.875rem;
            padding: 0.75rem 1rem;
            border-radius: 9999px; /* Curved Pill Shape matching reference */
            color: var(--admin-text-muted);
            font-size: 0.9375rem;
            font-weight: 500;
            transition: all 0.2s ease;
            white-space: nowrap;
            text-decoration: none;
        }

        .sidebar-item:hover {
            background-color: var(--admin-surface-hover);
            color: #ffffff;
            text-decoration: none;
            transform: translateX(4px);
        }

        .sidebar-item.active {
            background-color: var(--admin-primary);
            color: #ffffff;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(235, 21, 54, 0.4);
        }

        .sidebar-item i {
            width: 1.25rem;
            font-size: 1.1rem;
            text-align: center;
            flex-shrink: 0;
        }

        .sidebar.collapsed .brand-text,
        .sidebar.collapsed .sidebar-item span:not(.sidebar-icon) {
            display: none;
        }

        /* Header Bar Styling */
        .header {
            height: 4.25rem;
            background-color: var(--admin-surface);
            border-bottom: 1px solid var(--admin-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.75rem;
            position: sticky;
            top: 0;
            z-index: 90;
        }

        .header-search {
            position: relative;
            width: 18rem;
        }

        .header-search input {
            width: 100%;
            background-color: var(--admin-bg);
            border: 1px solid var(--admin-border);
            border-radius: 9999px;
            padding: 0.5rem 1rem 0.5rem 2.5rem;
            color: #ffffff;
            font-size: 0.875rem;
            outline: none;
            transition: border-color 0.2s ease;
        }

        .header-search input:focus {
            border-color: var(--admin-primary);
        }

        .header-search i {
            position: absolute;
            left: 0.875rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--admin-text-muted);
            font-size: 0.875rem;
        }

        .main-content {
            flex: 1;
            padding: 1.75rem;
            background-color: var(--admin-bg);
        }

        .btn-primary, .btn--primary {
            background-color: var(--admin-primary) !important;
            border-color: var(--admin-primary) !important;
            color: #ffffff !important;
            border-radius: 9999px !important;
            font-family: var(--font-outfit) !important;
            font-weight: 600 !important;
        }

        .btn-primary:hover, .btn--primary:hover {
            background-color: var(--admin-primary-hover) !important;
            box-shadow: 0 4px 15px rgba(235, 21, 54, 0.35) !important;
        }

        .swatch-btn {
            width: 2rem;
            height: 2rem;
            border-radius: 50%;
            border: 2px solid var(--admin-border);
            cursor: pointer;
            transition: transform 0.15s ease;
        }
        .swatch-btn:hover { transform: scale(1.1); }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <!-- Classic Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <a href="<?= url('/admin') ?>" class="sidebar-brand">
                    <i class="fa-solid fa-shield-halved text-xl"></i>
                    <span class="brand-text">DarkPan</span>
                </a>
                <button type="button" id="sidebar-toggle" class="btn btn-ghost btn-sm text-muted">
                    <i class="fa-solid fa-bars"></i>
                </button>
            </div>

            <!-- Profile Info Widget in Sidebar -->
            <div class="sidebar-user-profile">
                <div class="profile-avatar">
                    SA
                    <div class="status-online"></div>
                </div>
                <div class="user-info">
                    <p class="user-name">Admin User</p>
                    <p class="user-role">Super Admin</p>
                </div>
            </div>

            <nav class="sidebar-nav">
                <div class="sidebar-group-title"><?= __('admin.nav.general') ?></div>
                <a href="<?= url('/admin') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'dashboard' ? 'active' : '' ?>">
                    <i class="fa-solid fa-chart-line"></i>
                    <span><?= __('admin.nav.dashboard') ?></span>
                </a>
                <a href="<?= url('/admin/ui-showcase') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'ui_showcase' ? 'active' : '' ?>">
                    <i class="fa-solid fa-palette"></i>
                    <span><?= __('admin.nav.ui_showcase') ?></span>
                </a>

                <div class="sidebar-group-title"><?= __('admin.nav.content') ?></div>
                <a href="<?= url('/admin/categories') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'categories' ? 'active' : '' ?>">
                    <i class="fa-solid fa-folder-tree"></i>
                    <span><?= __('admin.nav.categories') ?></span>
                </a>
                <a href="<?= url('/admin/topics') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'topics' ? 'active' : '' ?>">
                    <i class="fa-solid fa-comments"></i>
                    <span><?= __('admin.nav.topics') ?></span>
                </a>

                <div class="sidebar-group-title"><?= __('admin.nav.members') ?></div>
                <a href="<?= url('/admin/members') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'members' ? 'active' : '' ?>">
                    <i class="fa-solid fa-users"></i>
                    <span><?= __('admin.nav.members_list') ?></span>
                </a>
                <a href="<?= url('/admin/roles') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'roles' ? 'active' : '' ?>">
                    <i class="fa-solid fa-user-shield"></i>
                    <span><?= __('admin.nav.roles') ?></span>
                </a>

                <div class="sidebar-group-title"><?= __('admin.nav.appearance') ?></div>
                <a href="<?= url('/admin/themes') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'themes' ? 'active' : '' ?>">
                    <i class="fa-solid fa-masks-theater"></i>
                    <span><?= __('admin.nav.themes') ?></span>
                </a>
                <a href="<?= url('/admin/plugins') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'plugins' ? 'active' : '' ?>">
                    <i class="fa-solid fa-puzzle-piece"></i>
                    <span><?= __('admin.nav.plugins') ?></span>
                </a>

                <div class="sidebar-group-title"><?= __('admin.nav.system') ?></div>
                <a href="<?= url('/admin/languages') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'languages' ? 'active' : '' ?>">
                    <i class="fa-solid fa-language"></i>
                    <span><?= __('admin.nav.languages') ?></span>
                </a>
                <a href="<?= url('/admin/contact') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'contact' ? 'active' : '' ?>">
                    <i class="fa-solid fa-headset"></i>
                    <span><?= __('admin.nav.contact') ?></span>
                </a>
                <a href="<?= url('/admin/social') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'social' ? 'active' : '' ?>">
                    <i class="fa-solid fa-share-nodes"></i>
                    <span><?= __('admin.nav.social') ?></span>
                </a>
                <a href="<?= url('/admin/private-messages') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'private_messages' ? 'active' : '' ?>">
                    <i class="fa-solid fa-paper-plane"></i>
                    <span><?= __('admin.nav.private_messages') ?></span>
                </a>
                <a href="<?= url('/admin/settings') ?>" class="sidebar-item <?= ($activeRoute ?? '') === 'settings' ? 'active' : '' ?>">
                    <i class="fa-solid fa-sliders"></i>
                    <span><?= __('admin.nav.settings') ?></span>
                </a>
            </nav>
        </aside>

        <div class="flex-1 flex flex-col min-h-screen">
            <!-- Top Header -->
            <header class="header">
                <div class="flex items-center gap-4">
                    <div class="header-search hidden md:block">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" placeholder="Search system...">
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <button type="button" class="btn btn-ghost btn-sm text-muted relative" title="Messages">
                        <i class="fa-solid fa-envelope text-lg"></i>
                        <span class="badge badge--danger text-xs absolute -top-1 -right-1 px-1">3</span>
                    </button>
                    <button type="button" class="btn btn-ghost btn-sm text-muted relative" title="Notifications">
                        <i class="fa-solid fa-bell text-lg"></i>
                        <span class="badge badge--danger text-xs absolute -top-1 -right-1 px-1">5</span>
                    </button>

                    <button type="button" id="theme-widget-trigger" class="btn btn-ghost btn-sm text-muted" title="Theme Settings">
                        <i class="fa-solid fa-sliders text-lg"></i>
                    </button>

                    <div class="flex items-center gap-2 pl-3 border-l border-surface">
                        <div class="w-8 h-8 rounded-full bg-primary flex items-center justify-center text-xs font-bold text-white">SA</div>
                        <span class="text-sm font-medium text-main">Admin User <i class="fa-solid fa-chevron-down text-xs text-muted ml-1"></i></span>
                    </div>
                </div>
            </header>

            <main class="main-content">
                <?= $content ?>
            </main>

            <footer class="p-4 text-center text-xs text-muted border-t border-surface">
                <p class="m-0">&copy; <?= date('Y') ?> Enterprise Forum Framework — Classic DarkPan Admin Panel v2.5</p>
            </footer>
        </div>
    </div>

    <!-- Theme Settings Modal -->
    <div id="theme-widget-modal" class="modal-backdrop hidden">
        <div class="modal card card--glass p-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold m-0"><?= __('admin.theme_widget.title') ?></h3>
                <button type="button" id="theme-modal-close" class="btn btn-ghost btn-sm">✕</button>
            </div>
            <div class="flex flex-col gap-4">
                <div>
                    <label class="form-label mb-2 text-sm text-muted">Mode Theme</label>
                    <div class="flex gap-3">
                        <button type="button" id="toggle-dark" class="btn btn-secondary btn-sm">🌙 <?= __('admin.theme_widget.dark_mode') ?></button>
                        <button type="button" id="toggle-light" class="btn btn-secondary btn-sm">☀️ <?= __('admin.theme_widget.light_mode') ?></button>
                    </div>
                </div>
                <div>
                    <label class="form-label mb-2 text-sm text-muted">Primary Accent Colors</label>
                    <div class="flex gap-3">
                        <button type="button" class="swatch-btn" style="background-color: #eb1536;" data-color="#eb1536" title="Crimson Red"></button>
                        <button type="button" class="swatch-btn" style="background-color: #2563eb;" data-color="#2563eb" title="Cyber Blue"></button>
                        <button type="button" class="swatch-btn" style="background-color: #10b981;" data-color="#10b981" title="Emerald Green"></button>
                        <button type="button" class="swatch-btn" style="background-color: #f59e0b;" data-color="#f59e0b" title="Amber Gold"></button>
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-6">
                <button type="button" id="btn-session-theme" class="btn btn-ghost btn-sm"><?= __('admin.theme_widget.session_only') ?></button>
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
                    document.documentElement.style.setProperty('--admin-primary', color);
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
