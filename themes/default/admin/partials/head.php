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
      data-swal-info="<?= htmlspecialchars(__('admin.common.info')) ?>">
<title><?= htmlspecialchars(($pageTitle ?? __('admin.title')) . ' | ' . ($siteName ?? __('admin.common.default_site_name'))) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<link rel="stylesheet" href="<?= htmlspecialchars(url('/assets/css/admin.css')) ?>">
<script src="<?= htmlspecialchars(url('/assets/js/admin-theme-bootstrap.js')) ?>"></script>
<script src="<?= htmlspecialchars(url('/assets/js/tailwind-config.js')) ?>"></script>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
