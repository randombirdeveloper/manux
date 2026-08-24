<?php
$settingsMgr = new \App\Settings\SettingsSchemaManager();
$siteName = (string)$settingsMgr->getSetting('site_name', 'Enterprise Forum');
$siteDesc = (string)$settingsMgr->getSetting('site_description', 'Enterprise Forum Platform');
$siteKeywords = (string)$settingsMgr->getSetting('site_keywords', 'forum, php, enterprise');
$siteAuthor = (string)$settingsMgr->getSetting('site_author', 'Forum Admin');
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale ?? 'en') ?>" class="dark">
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

    <!-- Tailwind CSS Play CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      tailwind.config = {
        darkMode: 'class',
        theme: {
          extend: {
            fontFamily: {
              outfit: ['Outfit', 'sans-serif'],
            },
            colors: {
              brand: {
                DEFAULT: '#eb1536',
                hover: '#be123c',
                50: '#fff1f2',
                100: '#ffe4e6',
                500: '#f43f5e',
                600: '#eb1536',
                700: '#be123c',
                800: '#9f1239',
                900: '#881337',
              },
              dark: {
                bg: '#090a0f',
                surface: '#12141d',
                elevated: '#1a1d29',
                border: '#232738',
                hover: '#1e2130',
                text: '#f8fafc',
                muted: '#94a3b8',
              }
            }
          }
        }
      }
    </script>
</head>
<body class="bg-dark-bg text-dark-text font-outfit antialiased">
    <div class="flex min-h-screen bg-dark-bg">
        <!-- Sidebar (Classic DarkPan / HelpDesk Style) -->
        <aside id="sidebar" class="w-64 bg-dark-surface border-r border-dark-border transition-all duration-300 flex flex-col z-50">
            <!-- Brand Header -->
            <div class="px-5 py-4 flex items-center justify-between border-b border-dark-border bg-black/20">
                <a href="<?= url('/admin') ?>" class="flex items-center gap-3 text-brand-600 font-bold text-xl no-underline tracking-wide">
                    <i class="fa-solid fa-shield-halved text-2xl"></i>
                    <span class="brand-text">DarkPan</span>
                </a>
                <button type="button" id="sidebar-toggle" class="text-dark-muted hover:text-white p-1 text-lg">
                    <i class="fa-solid fa-bars"></i>
                </button>
            </div>

            <!-- User Profile Card in Sidebar (Matching DarkPan & CORONA reference) -->
            <div class="px-5 py-4 border-b border-dark-border flex items-center gap-3 bg-white/[0.02]">
                <div class="w-11 h-11 rounded-full bg-gradient-to-tr from-brand-700 to-brand-500 border-2 border-brand-600 text-white font-bold flex items-center justify-center relative flex-shrink-0 shadow-lg shadow-brand-600/30">
                    SA
                    <span class="w-3 h-3 bg-emerald-500 border-2 border-dark-surface rounded-full absolute bottom-0 right-0"></span>
                </div>
                <div class="overflow-hidden">
                    <h4 class="text-sm font-semibold text-white m-0 truncate">Admin User</h4>
                    <p class="text-xs text-dark-muted m-0 truncate">Super Admin</p>
                </div>
            </div>

            <!-- Sidebar Navigation Menu -->
            <nav class="flex-1 px-3 py-4 overflow-y-auto space-y-1">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 px-4 py-2"><?= __('admin.nav.general') ?></div>
                <a href="<?= url('/admin') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'dashboard' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
                    <i class="fa-solid fa-chart-line w-5 text-center text-base"></i>
                    <span><?= __('admin.nav.dashboard') ?></span>
                </a>
                <a href="<?= url('/admin/ui-showcase') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'ui_showcase' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
                    <i class="fa-solid fa-palette w-5 text-center text-base"></i>
                    <span><?= __('admin.nav.ui_showcase') ?></span>
                </a>

                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 px-4 py-2 mt-4"><?= __('admin.nav.content') ?></div>
                <a href="<?= url('/admin/categories') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'categories' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
                    <i class="fa-solid fa-folder-tree w-5 text-center text-base"></i>
                    <span><?= __('admin.nav.categories') ?></span>
                </a>
                <a href="<?= url('/admin/topics') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'topics' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
                    <i class="fa-solid fa-comments w-5 text-center text-base"></i>
                    <span><?= __('admin.nav.topics') ?></span>
                </a>

                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 px-4 py-2 mt-4"><?= __('admin.nav.members') ?></div>
                <a href="<?= url('/admin/members') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'members' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
                    <i class="fa-solid fa-users w-5 text-center text-base"></i>
                    <span><?= __('admin.nav.members_list') ?></span>
                </a>
                <a href="<?= url('/admin/roles') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'roles' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
                    <i class="fa-solid fa-user-shield w-5 text-center text-base"></i>
                    <span><?= __('admin.nav.roles') ?></span>
                </a>

                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 px-4 py-2 mt-4"><?= __('admin.nav.appearance') ?></div>
                <a href="<?= url('/admin/themes') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'themes' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
                    <i class="fa-solid fa-masks-theater w-5 text-center text-base"></i>
                    <span><?= __('admin.nav.themes') ?></span>
                </a>
                <a href="<?= url('/admin/plugins') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'plugins' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
                    <i class="fa-solid fa-puzzle-piece w-5 text-center text-base"></i>
                    <span><?= __('admin.nav.plugins') ?></span>
                </a>

                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 px-4 py-2 mt-4"><?= __('admin.nav.system') ?></div>
                <a href="<?= url('/admin/languages') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'languages' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
                    <i class="fa-solid fa-language w-5 text-center text-base"></i>
                    <span><?= __('admin.nav.languages') ?></span>
                </a>
                <a href="<?= url('/admin/contact') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'contact' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
                    <i class="fa-solid fa-headset w-5 text-center text-base"></i>
                    <span><?= __('admin.nav.contact') ?></span>
                </a>
                <a href="<?= url('/admin/social') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'social' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
                    <i class="fa-solid fa-share-nodes w-5 text-center text-base"></i>
                    <span><?= __('admin.nav.social') ?></span>
                </a>
                <a href="<?= url('/admin/private-messages') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'private_messages' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
                    <i class="fa-solid fa-paper-plane w-5 text-center text-base"></i>
                    <span><?= __('admin.nav.private_messages') ?></span>
                </a>
                <a href="<?= url('/admin/settings') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'settings' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
                    <i class="fa-solid fa-sliders w-5 text-center text-base"></i>
                    <span><?= __('admin.nav.settings') ?></span>
                </a>
            </nav>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 min-h-screen">
            <!-- Top Navigation Header -->
            <header class="h-16 bg-dark-surface border-b border-dark-border px-6 flex items-center justify-between sticky top-0 z-40">
                <div class="flex items-center gap-4">
                    <div class="relative hidden md:block w-72">
                        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-dark-muted text-sm"></i>
                        <input type="text" placeholder="Search Here.." class="w-full bg-dark-bg border border-dark-border rounded-full py-1.5 pl-10 pr-4 text-sm text-white placeholder:text-dark-muted focus:border-brand-600 outline-none transition-all">
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <button type="button" class="relative text-dark-muted hover:text-white p-2 rounded-lg hover:bg-dark-elevated transition-all">
                        <i class="fa-solid fa-envelope text-lg"></i>
                        <span class="w-4 h-4 bg-brand-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center absolute -top-1 -right-1">3</span>
                    </button>

                    <button type="button" class="relative text-dark-muted hover:text-white p-2 rounded-lg hover:bg-dark-elevated transition-all">
                        <i class="fa-solid fa-bell text-lg"></i>
                        <span class="w-4 h-4 bg-brand-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center absolute -top-1 -right-1">5</span>
                    </button>

                    <div class="flex items-center gap-3 pl-4 border-l border-dark-border">
                        <div class="w-9 h-9 rounded-full bg-brand-600 flex items-center justify-center text-xs font-bold text-white shadow-md">
                            SA
                        </div>
                        <span class="text-sm font-semibold text-white flex items-center gap-1">
                            Admin User
                            <i class="fa-solid fa-chevron-down text-xs text-dark-muted ml-1"></i>
                        </span>
                    </div>
                </div>
            </header>

            <!-- Main Page View Container -->
            <main class="flex-1 p-6 bg-dark-bg">
                <?= $content ?>
            </main>

            <!-- Footer -->
            <footer class="p-4 text-center text-xs text-dark-muted border-t border-dark-border bg-dark-surface">
                <p class="m-0">&copy; <?= date('Y') ?> Enterprise Forum Framework — Classic Tailwind DarkPan Admin</p>
            </footer>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const sidebar = document.getElementById('sidebar');
            const sidebarToggle = document.getElementById('sidebar-toggle');
            if (sidebarToggle && sidebar) {
                sidebarToggle.addEventListener('click', () => {
                    sidebar.classList.toggle('w-64');
                    sidebar.classList.toggle('w-20');
                });
            }
        });
    </script>
</body>
</html>
