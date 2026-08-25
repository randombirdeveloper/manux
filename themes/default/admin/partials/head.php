<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="<?= htmlspecialchars($siteDesc ?? 'Enterprise Forum Admin') ?>">
<meta name="keywords" content="<?= htmlspecialchars($siteKeywords ?? 'forum, php, enterprise') ?>">
<meta name="author" content="<?= htmlspecialchars($siteAuthor ?? 'Forum Admin') ?>">
<meta name="csrf-token" content="<?= \App\Http\Middlewares\CsrfMiddleware::getToken() ?>">
<title><?= htmlspecialchars(($pageTitle ?? __('admin.title')) . ' | ' . ($siteName ?? 'Enterprise Forum')) ?></title>

<!-- Google Font: Outfit -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<!-- FontAwesome 6 Icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />

<!-- External Admin Custom CSS -->
<link rel="stylesheet" href="<?= url('/assets/css/admin.css') ?>">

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
