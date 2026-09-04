<?php

declare(strict_types=1);

?>
<script src="<?= asset('js/admin-utils.js') ?>"></script>
<script src="<?= asset('js/csp-style-registry.js') ?>"></script>
<script src="<?= asset('js/admin-sidebar.js') ?>" defer></script>
<script src="<?= asset('js/admin-header-popovers.js') ?>" defer></script>
<script src="<?= asset('js/admin-custom-select.js') ?>" defer></script>
<script src="<?= asset('js/admin-table-export.js') ?>" defer></script>
<script src="<?= asset('js/admin-upload-fields.js') ?>" defer></script>
<script src="<?= asset('js/admin-theme-customizer.js') ?>" defer></script>
<script src="<?= asset('js/admin.js') ?>" defer></script>
<?php if (($activeRoute ?? '') === 'roles'): ?>
<script src="<?= asset('js/admin-roles.js') ?>" defer></script>
<?php endif; ?>
<?php if (in_array(($activeRoute ?? ''), ['categories', 'members', 'topics', 'roles', 'logs', 'audit', 'announcements', 'queue', 'plugins', 'themes', 'languages', 'tags', 'prefixes', 'badges', 'webhooks', 'social'], true)): ?>
<script src="<?= asset('js/table-bulk.js') ?>" defer></script>
<?php endif; ?>
<?php if (($activeRoute ?? '') === 'analytics'): ?>
<script src="<?= asset('js/analytics-dashboard.js') ?>" defer></script>
<?php endif; ?>
