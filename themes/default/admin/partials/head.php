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
      data-swal-unauthorized="<?= htmlspecialchars(__('auth.unauthorized')) ?>"
      data-swal-forbidden="<?= htmlspecialchars(__('auth.forbidden')) ?>"
      data-select-placeholder="<?= htmlspecialchars(__('admin.common.select')) ?>"
      data-select-search-placeholder="<?= htmlspecialchars(__('admin.common.search')) ?>"
      data-selected-template="<?= htmlspecialchars(__('admin.common.selected', ['count' => ':count'])) ?>"
      data-no-options="<?= htmlspecialchars(__('admin.common.no_options')) ?>"
      data-searching="<?= htmlspecialchars(__('admin.header.searching')) ?>"
      data-search-no-results="<?= htmlspecialchars(__('admin.header.search_no_results', ['query' => ':query'])) ?>"
      data-search-failed="<?= htmlspecialchars(__('admin.header.search_failed')) ?>"
      data-unread-template="<?= htmlspecialchars(__('admin.popover.unread', ['count' => ':count'])) ?>"
      data-no-messages="<?= htmlspecialchars(__('admin.popover.no_messages')) ?>"
      data-no-notifications="<?= htmlspecialchars(__('admin.popover.no_notifications')) ?>"
      data-system-sender="<?= htmlspecialchars(__('admin.popover.system_sender')) ?>"
      data-private-message-initials="<?= htmlspecialchars(__('admin.popover.private_message_initials')) ?>"
      data-export-report-title="<?= htmlspecialchars(__('admin.common.export_report_title')) ?>"
      data-export-table-heading="<?= htmlspecialchars(__('admin.common.export_table_heading')) ?>"
      data-export-created-at="<?= htmlspecialchars(__('admin.common.export_created_at', ['date' => ':date'])) ?>"
      data-drop-here="<?= htmlspecialchars(__('admin.common.drop_here')) ?>"
      data-reorder-saved="<?= htmlspecialchars(__('admin.common.reorder_saved')) ?>"
      data-reorder-failed="<?= htmlspecialchars(__('admin.common.reorder_failed')) ?>"
      data-reorder-network-error="<?= htmlspecialchars(__('admin.common.reorder_network_error')) ?>"
      data-connection-error="<?= htmlspecialchars(__('admin.common.connection_error')) ?>"
      data-category-parent-failed="<?= htmlspecialchars(__('admin.common.category_parent_failed')) ?>"
      data-bulk-transfer-title="<?= htmlspecialchars(__('admin.bulk_dialogs.transfer_title')) ?>"
      data-bulk-transfer-text="<?= htmlspecialchars(__('admin.bulk_dialogs.transfer_text')) ?>"
      data-bulk-new-owner="<?= htmlspecialchars(__('admin.bulk_dialogs.new_owner')) ?>"
      data-bulk-transfer-confirm="<?= htmlspecialchars(__('admin.bulk_dialogs.transfer_confirm')) ?>"
      data-bulk-select-user-validation="<?= htmlspecialchars(__('admin.bulk_dialogs.select_user_validation')) ?>"
      data-bulk-root-category="<?= htmlspecialchars(__('admin.bulk_dialogs.root_category')) ?>"
      data-bulk-parent-title="<?= htmlspecialchars(__('admin.bulk_dialogs.parent_title')) ?>"
      data-bulk-parent-text="<?= htmlspecialchars(__('admin.bulk_dialogs.parent_text')) ?>"
      data-bulk-parent-label="<?= htmlspecialchars(__('admin.bulk_dialogs.parent_label')) ?>"
      data-bulk-parent-confirm="<?= htmlspecialchars(__('admin.bulk_dialogs.parent_confirm')) ?>"
      data-bulk-roles-title="<?= htmlspecialchars(__('admin.bulk_dialogs.roles_title')) ?>"
      data-bulk-roles-text="<?= htmlspecialchars(__('admin.bulk_dialogs.roles_text')) ?>"
      data-bulk-whitelist="<?= htmlspecialchars(__('admin.bulk_dialogs.whitelist')) ?>"
      data-bulk-blacklist="<?= htmlspecialchars(__('admin.bulk_dialogs.blacklist')) ?>"
      data-bulk-administrator-role="<?= htmlspecialchars(__('admin.bulk_dialogs.administrator_role')) ?>"
      data-bulk-moderator-role="<?= htmlspecialchars(__('admin.bulk_dialogs.moderator_role')) ?>"
      data-bulk-member-role="<?= htmlspecialchars(__('admin.bulk_dialogs.member_role')) ?>"
      data-bulk-roles-open-help="<?= htmlspecialchars(__('admin.bulk_dialogs.roles_open_help')) ?>"
      data-bulk-roles-confirm="<?= htmlspecialchars(__('admin.bulk_dialogs.roles_confirm')) ?>"
      data-bulk-delete-mode-title="<?= htmlspecialchars(__('admin.bulk_dialogs.delete_mode_title')) ?>"
      data-bulk-delete-mode-text="<?= htmlspecialchars(__('admin.bulk_dialogs.delete_mode_text')) ?>"
      data-bulk-delete-reassign-title="<?= htmlspecialchars(__('admin.bulk_dialogs.delete_reassign_title')) ?>"
      data-bulk-delete-reassign-help="<?= htmlspecialchars(__('admin.bulk_dialogs.delete_reassign_help')) ?>"
      data-bulk-delete-cascade-title="<?= htmlspecialchars(__('admin.bulk_dialogs.delete_cascade_title')) ?>"
      data-bulk-delete-cascade-help="<?= htmlspecialchars(__('admin.bulk_dialogs.delete_cascade_help')) ?>"
      data-bulk-delete-categories-confirm="<?= htmlspecialchars(__('admin.bulk_dialogs.delete_categories_confirm')) ?>"
      data-bulk-generic-confirm-apply="<?= htmlspecialchars(__('admin.bulk_dialogs.generic_confirm_apply')) ?>"
      data-bulk-category-delete-title="<?= htmlspecialchars(__('admin.bulk_dialogs.category_delete_title', ['name' => ':name'])) ?>"
      data-bulk-category-delete-cascade-help="<?= htmlspecialchars(__('admin.bulk_dialogs.category_delete_cascade_help')) ?>"
      data-bulk-category-delete-confirm="<?= htmlspecialchars(__('admin.bulk_dialogs.category_delete_confirm')) ?>"
      data-bulk-single-delete-text="<?= htmlspecialchars(__('admin.bulk_dialogs.single_delete_text', ['count' => ':count'])) ?>"
      data-bulk-single-reassign-help="<?= htmlspecialchars(__('admin.bulk_dialogs.single_reassign_help')) ?>">
<title><?= htmlspecialchars(($pageTitle ?? __('admin.title')) . ' | ' . ($siteName ?? __('admin.common.default_site_name'))) ?></title>
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 512 512%22 fill=%22%236366f1%22><path d=%22M512 240c0 114.9-114.6 208-256 208c-37.1 0-72.3-6.4-104.1-17.9c-11.9 8.7-31.3 20.6-54.3 30.6C73.6 471.1 44.5 480 16 480c-6.5 0-12.3-3.9-14.8-9.9c-2.5-6-1.1-12.8 3.4-17.4l0 0 0 0 0 0 0 0c.3-.3 .8-.7 1.3-1.2c2.2-1.9 5.8-5 10.1-9.3c8.7-8.7 19.3-21.7 27.5-38.3c-28.7-38.4-43.5-84.3-43.5-133.2C0 125.1 114.6 32 256 32s256 93.1 256 208z%22/></svg>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
<link rel="stylesheet" href="<?= htmlspecialchars(asset('css/tailwind.css')) ?>">
<link rel="stylesheet" href="<?= htmlspecialchars(asset('css/admin.css')) ?>">
<link rel="stylesheet" href="<?= htmlspecialchars(asset('css/admin-search.css')) ?>">
<?php if (($activeRoute ?? '') === 'roles'): ?>
<link rel="stylesheet" href="<?= htmlspecialchars(asset('css/admin-roles.css')) ?>">
<?php endif; ?>
<?php if (in_array(($activeRoute ?? ''), ['categories', 'members', 'topics', 'roles', 'logs', 'audit', 'announcements', 'queue', 'plugins', 'themes', 'languages', 'tags', 'prefixes', 'badges', 'webhooks', 'social'], true)): ?>
<link rel="stylesheet" href="<?= htmlspecialchars(asset('css/table-bulk.css')) ?>">
<?php endif; ?>
<script src="<?= htmlspecialchars(asset('js/admin-theme-bootstrap.js')) ?>"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
