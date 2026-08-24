<?php
$settingsMgr = new \App\Settings\SettingsSchemaManager();
$siteName = (string)$settingsMgr->getSetting('site_name', 'Enterprise Forum');
$siteDesc = (string)$settingsMgr->getSetting('site_description', 'Enterprise Forum Platform');
$siteKeywords = (string)$settingsMgr->getSetting('site_keywords', 'forum, php, enterprise');
$siteAuthor = (string)$settingsMgr->getSetting('site_author', 'Forum Admin');

$themeManager = new \App\View\ThemeManager();
$sidebarPartial = $themeManager->resolveTemplate('admin/partials/sidebar');
$headerPartial = $themeManager->resolveTemplate('admin/partials/header');
$footerPartial = $themeManager->resolveTemplate('admin/partials/footer');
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
        <!-- Sidebar Modular Component -->
        <?php if (file_exists($sidebarPartial)) include $sidebarPartial; ?>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 min-h-screen">
            <!-- Header Modular Component -->
            <?php if (file_exists($headerPartial)) include $headerPartial; ?>

            <!-- Content Area -->
            <main class="flex-1 p-6 bg-dark-bg">
                <?= $content ?>
            </main>

            <!-- Footer Modular Component -->
            <?php if (file_exists($footerPartial)) include $footerPartial; ?>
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
