<?php

declare(strict_types=1);

?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="<?= sanitize($siteDesc ?? '') ?>">
<meta name="keywords" content="<?= sanitize($siteKeywords ?? '') ?>">
<meta name="author" content="<?= sanitize($siteAuthor ?? '') ?>">
<meta name="csrf-token" content="<?= sanitize(\App\Http\Middlewares\CsrfMiddleware::getToken()) ?>">
<meta name="admin-base-url" content="<?= sanitize(admin_url('')) ?>">
<meta name="admin-dashboard-url" content="<?= sanitize(route('admin.dashboard')) ?>">
<meta data-swal-config
      data-swal-ok="<?= sanitize(__('admin.common.ok')) ?>"
      data-swal-cancel="<?= sanitize(__('admin.common.cancel')) ?>"
      data-swal-confirm-yes="<?= sanitize(__('admin.common.confirm_yes')) ?>"
      data-swal-confirm-no="<?= sanitize(__('admin.common.confirm_no')) ?>"
      data-swal-unsaved-title="<?= sanitize(__('admin.common.unsaved_changes_title')) ?>"
      data-swal-unsaved-text="<?= sanitize(__('admin.common.unsaved_changes_text')) ?>"
      data-swal-unsaved-leave="<?= sanitize(__('admin.common.unsaved_changes_leave')) ?>"
      data-swal-unsaved-stay="<?= sanitize(__('admin.common.unsaved_changes_stay')) ?>"
      data-swal-success="<?= sanitize(__('admin.common.success')) ?>"
      data-swal-error="<?= sanitize(__('admin.common.error')) ?>"
      data-swal-warning="<?= sanitize(__('admin.common.warning')) ?>"
      data-swal-info="<?= sanitize(__('admin.common.info')) ?>"
      data-swal-unauthorized="<?= sanitize(__('auth.unauthorized')) ?>"
      data-swal-forbidden="<?= sanitize(__('auth.forbidden')) ?>"
      data-swal-login-success="<?= sanitize(__('admin.login.login_success')) ?>"
      data-swal-login-success-title="<?= sanitize(__('admin.login.login_success_title')) ?>"
      data-swal-login-failed-title="<?= sanitize(__('admin.login.login_failed_title')) ?>"
      data-swal-login-processing="<?= sanitize(__('admin.login.login_processing')) ?>"
      data-swal-validation-required="<?= sanitize(__('admin.login.validation_required')) ?>"
      data-select-placeholder="<?= sanitize(__('admin.common.select')) ?>"
      data-select-search-placeholder="<?= sanitize(__('admin.common.search')) ?>"
      data-selected-template="<?= sanitize(__('admin.common.selected', ['count' => ':count'])) ?>"
      data-no-options="<?= sanitize(__('admin.common.no_options')) ?>"
      data-searching="<?= sanitize(__('admin.header.searching')) ?>"
      data-search-no-results="<?= sanitize(__('admin.header.search_no_results', ['query' => ':query'])) ?>"
      data-search-failed="<?= sanitize(__('admin.header.search_failed')) ?>"
      data-unread-template="<?= sanitize(__('admin.popover.unread', ['count' => ':count'])) ?>"
      data-no-messages="<?= sanitize(__('admin.popover.no_messages')) ?>"
      data-no-notifications="<?= sanitize(__('admin.popover.no_notifications')) ?>"
      data-system-sender="<?= sanitize(__('admin.popover.system_sender')) ?>"
      data-private-message-initials="<?= sanitize(__('admin.popover.private_message_initials')) ?>"
      data-export-report-title="<?= sanitize(__('admin.common.export_report_title')) ?>"
      data-export-table-heading="<?= sanitize(__('admin.common.export_table_heading')) ?>"
      data-export-created-at="<?= sanitize(__('admin.common.export_created_at', ['date' => ':date'])) ?>"
      data-drop-here="<?= sanitize(__('admin.common.drop_here')) ?>"
      data-reorder-saved="<?= sanitize(__('admin.common.reorder_saved')) ?>"
      data-reorder-failed="<?= sanitize(__('admin.common.reorder_failed')) ?>"
      data-reorder-network-error="<?= sanitize(__('admin.common.reorder_network_error')) ?>"
      data-connection-error="<?= sanitize(__('admin.common.connection_error')) ?>"
      data-category-parent-failed="<?= sanitize(__('admin.common.category_parent_failed')) ?>"
      data-bulk-transfer-title="<?= sanitize(__('admin.bulk_dialogs.transfer_title')) ?>"
      data-bulk-transfer-text="<?= sanitize(__('admin.bulk_dialogs.transfer_text')) ?>"
      data-bulk-new-owner="<?= sanitize(__('admin.bulk_dialogs.new_owner')) ?>"
      data-bulk-transfer-confirm="<?= sanitize(__('admin.bulk_dialogs.transfer_confirm')) ?>"
      data-bulk-select-user-validation="<?= sanitize(__('admin.bulk_dialogs.select_user_validation')) ?>"
      data-bulk-root-category="<?= sanitize(__('admin.bulk_dialogs.root_category')) ?>"
      data-bulk-parent-title="<?= sanitize(__('admin.bulk_dialogs.parent_title')) ?>"
      data-bulk-parent-text="<?= sanitize(__('admin.bulk_dialogs.parent_text')) ?>"
      data-bulk-parent-label="<?= sanitize(__('admin.bulk_dialogs.parent_label')) ?>"
      data-bulk-parent-confirm="<?= sanitize(__('admin.bulk_dialogs.parent_confirm')) ?>"
      data-bulk-roles-title="<?= sanitize(__('admin.bulk_dialogs.roles_title')) ?>"
      data-bulk-roles-text="<?= sanitize(__('admin.bulk_dialogs.roles_text')) ?>"
      data-bulk-whitelist="<?= sanitize(__('admin.bulk_dialogs.whitelist')) ?>"
      data-bulk-blacklist="<?= sanitize(__('admin.bulk_dialogs.blacklist')) ?>"
      data-bulk-administrator-role="<?= sanitize(__('admin.bulk_dialogs.administrator_role')) ?>"
      data-bulk-moderator-role="<?= sanitize(__('admin.bulk_dialogs.moderator_role')) ?>"
      data-bulk-member-role="<?= sanitize(__('admin.bulk_dialogs.member_role')) ?>"
      data-bulk-roles-open-help="<?= sanitize(__('admin.bulk_dialogs.roles_open_help')) ?>"
      data-bulk-roles-confirm="<?= sanitize(__('admin.bulk_dialogs.roles_confirm')) ?>"
      data-bulk-delete-mode-title="<?= sanitize(__('admin.bulk_dialogs.delete_mode_title')) ?>"
      data-bulk-delete-mode-text="<?= sanitize(__('admin.bulk_dialogs.delete_mode_text')) ?>"
      data-bulk-delete-reassign-title="<?= sanitize(__('admin.bulk_dialogs.delete_reassign_title')) ?>"
      data-bulk-delete-reassign-help="<?= sanitize(__('admin.bulk_dialogs.delete_reassign_help')) ?>"
      data-bulk-delete-cascade-title="<?= sanitize(__('admin.bulk_dialogs.delete_cascade_title')) ?>"
      data-bulk-delete-cascade-help="<?= sanitize(__('admin.bulk_dialogs.delete_cascade_help')) ?>"
      data-bulk-delete-categories-confirm="<?= sanitize(__('admin.bulk_dialogs.delete_categories_confirm')) ?>"
      data-bulk-generic-confirm-apply="<?= sanitize(__('admin.bulk_dialogs.generic_confirm_apply')) ?>"
      data-bulk-category-delete-title="<?= sanitize(__('admin.bulk_dialogs.category_delete_title', ['name' => ':name'])) ?>"
      data-bulk-category-delete-cascade-help="<?= sanitize(__('admin.bulk_dialogs.category_delete_cascade_help')) ?>"
      data-bulk-category-delete-confirm="<?= sanitize(__('admin.bulk_dialogs.category_delete_confirm')) ?>"
      data-bulk-single-delete-text="<?= sanitize(__('admin.bulk_dialogs.single_delete_text', ['count' => ':count'])) ?>"
      data-bulk-single-reassign-help="<?= sanitize(__('admin.bulk_dialogs.single_reassign_help')) ?>">
<title><?= sanitize(($pageTitle ?? __('admin.title')) . ' | ' . ($siteName ?? __('admin.common.default_site_name'))) ?></title>
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 512 512%22 fill=%22%236366f1%22><path d=%22M512 240c0 114.9-114.6 208-256 208c-37.1 0-72.3-6.4-104.1-17.9c-11.9 8.7-31.3 20.6-54.3 30.6C73.6 471.1 44.5 480 16 480c-6.5 0-12.3-3.9-14.8-9.9c-2.5-6-1.1-12.8 3.4-17.4l0 0 0 0 0 0 0 0c.3-.3 .8-.7 1.3-1.2c2.2-1.9 5.8-5 10.1-9.3c8.7-8.7 19.3-21.7 27.5-38.3c-28.7-38.4-43.5-84.3-43.5-133.2C0 125.1 114.6 32 256 32s256 93.1 256 208z%22/></svg>">
<?php
$settingsManager = new \App\Settings\SettingsSchemaManager();
$spaAdminEnabled = (bool)($settingsManager->getSetting('spa_navigation_admin_enabled', true));
$effectiveScope = (string)($styleScope ?? \App\Domain\Enums\RouteScope::ADMIN->value);
$styleLoader = \App\View\Theme\StyleLoader::getInstance()->loadDefaults($effectiveScope);
if (!$spaAdminEnabled) {
    $styleLoader->dequeue('admin_spa_navigation_js');
}
if ($effectiveScope === \App\Domain\Enums\RouteScope::ADMIN->value) {
    if (($activeRoute ?? '') === 'roles') {
        $styleLoader->enqueue('admin_roles_js');
    }
    if (in_array(($activeRoute ?? ''), ['categories', 'members', 'topics', 'roles', 'logs', 'audit', 'announcements', 'queue', 'plugins', 'themes', 'languages', 'tags', 'prefixes', 'badges', 'webhooks', 'social'], true)) {
        $styleLoader->enqueue('table_bulk_js');
    }
    if (($activeRoute ?? '') === 'analytics') {
        $styleLoader->enqueue('analytics_dashboard_js');
    }
    if (($activeRoute ?? '') === 'localization') {
        $styleLoader->enqueue('admin_localization_js');
    }
    if (($activeRoute ?? '') === 'themes') {
        $styleLoader->enqueue('admin_theme_edit_js');
    }
}
?>
<?= $styleLoader->renderStyles() ?>
<?= $styleLoader->renderScripts(false) ?>
<?= $styleLoader->renderNavigationManifest() ?>
