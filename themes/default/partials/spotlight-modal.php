<?php

declare(strict_types=1);

$searchEndpoint = route('api.v1.get.search.instant');
$adminEndpoint = route('api.admin.spotlight');
$urlCategories = route('categories.show', ['slug' => ':slug', 'id' => ':id']);
$urlMembers = route('user.profile', ['username' => ':username', 'id' => ':id']);
$urlThreads = route('threads.show', ['id' => ':id']);
$hasAdminAccess = !empty($_SESSION['is_admin']) || !empty($_SESSION['permissions']['can_access_admin']);

$placeholder = (string)__('command_palette.placeholder');
$noResults = (string)__('command_palette.no_results');
$hint = (string)__('command_palette.shortcut_hint');
$topicsLabel = (string)__('command_palette.topics');
$categoriesLabel = (string)__('command_palette.categories');
$membersLabel = (string)__('command_palette.members');
$toolsLabel = (string)__('command_palette.tools');
$allLabel = (string)__('command_palette.all');
$closeLabel = (string)__('command_palette.close');
$escBadge = (string)__('command_palette.esc');
?>
<div id="spotlight-backdrop" class="spotlight-backdrop" role="dialog" aria-modal="true" aria-label="<?= sanitize($placeholder) ?>" hidden
     data-endpoint-search="<?= sanitize($searchEndpoint) ?>"
     data-endpoint-admin="<?= sanitize($adminEndpoint) ?>"
     data-url-categories="<?= sanitize($urlCategories) ?>"
     data-url-members="<?= sanitize($urlMembers) ?>"
     data-url-threads="<?= sanitize($urlThreads) ?>"
     data-has-admin="<?= $hasAdminAccess ? 'true' : 'false' ?>"
     data-no-results="<?= sanitize($noResults) ?>"
     data-topics="<?= sanitize($topicsLabel) ?>"
     data-categories="<?= sanitize($categoriesLabel) ?>"
     data-members="<?= sanitize($membersLabel) ?>"
     data-tools="<?= sanitize($toolsLabel) ?>"
     data-all="<?= sanitize($allLabel) ?>"
     data-close="<?= sanitize($closeLabel) ?>">
    <div class="spotlight-modal">
        <div class="spotlight-header">
            <i class="fa-solid fa-magnifying-glass spotlight-search-icon" aria-hidden="true"></i>
            <input type="text" id="spotlight-input" class="spotlight-input" placeholder="<?= sanitize($placeholder) ?>" aria-label="<?= sanitize($placeholder) ?>" autocomplete="off" spellcheck="false" aria-autocomplete="list" aria-controls="spotlight-results">
            <span class="spotlight-badge" id="spotlight-kbd-shortcut"><?= sanitize($escBadge) ?></span>
        </div>

        <div class="spotlight-filters" role="tablist">
            <button type="button" class="spotlight-filter-btn is-active" data-filter="all" role="tab" aria-selected="true"><?= sanitize($allLabel) ?></button>
            <button type="button" class="spotlight-filter-btn" data-filter="topics" role="tab" aria-selected="false"><?= sanitize($topicsLabel) ?></button>
            <button type="button" class="spotlight-filter-btn" data-filter="categories" role="tab" aria-selected="false"><?= sanitize($categoriesLabel) ?></button>
            <button type="button" class="spotlight-filter-btn" data-filter="members" role="tab" aria-selected="false"><?= sanitize($membersLabel) ?></button>
            <?php if ($hasAdminAccess): ?>
                <button type="button" class="spotlight-filter-btn" data-filter="tools" role="tab" aria-selected="false"><?= sanitize($toolsLabel) ?></button>
            <?php endif; ?>
        </div>

        <div id="spotlight-results" class="spotlight-results" role="listbox" tabindex="-1"></div>

        <div class="spotlight-footer">
            <div class="spotlight-hints">
                <span class="spotlight-hint-item"><span class="spotlight-hint-key">↑↓</span> <?= sanitize($hint) ?></span>
            </div>
            <button type="button" class="btn btn--ghost btn--xs" id="spotlight-close-btn" aria-label="<?= sanitize($closeLabel) ?>">
                <?= sanitize($closeLabel) ?>
            </button>
        </div>
    </div>
</div>
