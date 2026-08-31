<?php

declare(strict_types=1);

?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="<?= htmlspecialchars($siteDesc ?? '') ?>">
<meta name="keywords" content="<?= htmlspecialchars($siteKeywords ?? '') ?>">
<meta name="author" content="<?= htmlspecialchars($siteAuthor ?? '') ?>">
<meta name="csrf-token" content="<?= htmlspecialchars(\App\Http\Middlewares\CsrfMiddleware::getToken()) ?>">
<meta data-swal-config
      data-swal-ok="<?= htmlspecialchars(__('admin.common.ok')) ?>"
      data-swal-cancel="<?= htmlspecialchars(__('admin.common.cancel')) ?>"
      data-swal-confirm-yes="<?= htmlspecialchars(__('admin.common.confirm_yes')) ?>"
      data-swal-confirm-no="<?= htmlspecialchars(__('admin.common.confirm_no')) ?>"
      data-swal-success="<?= htmlspecialchars(__('admin.common.success')) ?>"
      data-swal-error="<?= htmlspecialchars(__('admin.common.error')) ?>"
      data-swal-warning="<?= htmlspecialchars(__('admin.common.warning')) ?>"
      data-swal-info="<?= htmlspecialchars(__('admin.common.info')) ?>"
      data-select-placeholder="<?= htmlspecialchars(__('admin.common.select')) ?>"
      data-selected-template="<?= htmlspecialchars(__('admin.common.selected', ['count' => ':count'])) ?>"
      data-no-options="<?= htmlspecialchars(__('admin.common.no_options')) ?>"
      data-searching="<?= htmlspecialchars(__('admin.header.searching')) ?>"
      data-search-no-results="<?= htmlspecialchars(__('admin.header.search_no_results', ['query' => ':query'])) ?>"
      data-search-failed="<?= htmlspecialchars(__('admin.header.search_failed')) ?>"
      data-unread-template="<?= htmlspecialchars(__('admin.popover.unread', ['count' => ':count'])) ?>"
      data-no-messages="<?= htmlspecialchars(__('admin.popover.no_messages')) ?>"
      data-no-notifications="<?= htmlspecialchars(__('admin.popover.no_notifications')) ?>"
      data-system-sender="<?= htmlspecialchars(__('admin.popover.system_sender')) ?>"
      data-private-message-initials="<?= htmlspecialchars(__('admin.popover.private_message_initials')) ?>">
<title><?= htmlspecialchars(($pageTitle ?? __('admin.title')) . ' | ' . ($siteName ?? __('admin.common.default_site_name'))) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
<?php $isDebugTailwind = (isset($_ENV['APP_DEBUG']) && $_ENV['APP_DEBUG'] === 'true') || (\App\Core\Config::get('app.debug', false)); ?>
<?php if ($isDebugTailwind): ?>
<script src="https://cdn.tailwindcss.com"></script>
<script src="<?= htmlspecialchars(asset('js/tailwind-config.js')) ?>"></script>
<?php else: ?>
<link rel="stylesheet" href="<?= htmlspecialchars(asset('css/tailwind.css')) ?>">
<?php endif; ?>
<link rel="stylesheet" href="<?= htmlspecialchars(asset('css/admin.css')) ?>">
<link rel="stylesheet" href="<?= htmlspecialchars(asset('css/admin-roles.css')) ?>">
<link rel="stylesheet" href="<?= htmlspecialchars(asset('css/table-bulk.css')) ?>">
<script src="<?= htmlspecialchars(asset('js/admin-theme-bootstrap.js')) ?>"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
