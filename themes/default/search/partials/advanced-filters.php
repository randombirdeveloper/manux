<?php

declare(strict_types=1);

$author = (string)($author ?? '');
$dateFrom = (string)($dateFrom ?? ($date_from ?? ''));
$dateTo = (string)($dateTo ?? ($date_to ?? ''));
$hasSolution = !empty($hasSolution ?? $has_solution);
$unanswered = !empty($unanswered);
$hasAttachments = !empty($hasAttachments ?? $has_attachments);
$searchAction = (string)($searchAction ?? route('search.results'));
$query = (string)($query ?? '');
?>
<div class="search-advanced-filters" id="search-advanced-filters" hidden>
    <div class="search-advanced-filters__grid">
        <div class="search-field-group">
            <label for="search-filter-author" class="search-field-label"><?= sanitize((string)__('search_engine.filter_author')) ?></label>
            <div class="input-icon-wrapper">
                <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-user"></i></span>
                <input type="text" name="author" id="search-filter-author" value="<?= sanitize($author) ?>" class="search-filter-input input-with-icon" />
            </div>
        </div>
        <div class="search-field-group">
            <label for="search-filter-date-from" class="search-field-label"><?= sanitize((string)__('search_engine.filter_date_from')) ?></label>
            <div class="input-icon-wrapper">
                <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-calendar-days"></i></span>
                <input type="date" name="date_from" id="search-filter-date-from" value="<?= sanitize($dateFrom) ?>" class="search-filter-input input-with-icon" />
            </div>
        </div>
        <div class="search-field-group">
            <label for="search-filter-date-to" class="search-field-label"><?= sanitize((string)__('search_engine.filter_date_to')) ?></label>
            <div class="input-icon-wrapper">
                <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-calendar-days"></i></span>
                <input type="date" name="date_to" id="search-filter-date-to" value="<?= sanitize($dateTo) ?>" class="search-filter-input input-with-icon" />
            </div>
        </div>
    </div>
    <div class="search-advanced-filters__checkboxes">
        <label class="search-checkbox-label">
            <input type="checkbox" name="has_solution" value="1" class="form-checkbox" <?= $hasSolution ? 'checked' : '' ?> />
            <span><?= sanitize((string)__('search_engine.filter_has_solution')) ?></span>
        </label>
        <label class="search-checkbox-label">
            <input type="checkbox" name="unanswered" value="1" class="form-checkbox" <?= $unanswered ? 'checked' : '' ?> />
            <span><?= sanitize((string)__('search_engine.filter_unanswered')) ?></span>
        </label>
        <label class="search-checkbox-label">
            <input type="checkbox" name="has_attachments" value="1" class="form-checkbox" <?= $hasAttachments ? 'checked' : '' ?> />
            <span><?= sanitize((string)__('search_engine.filter_has_attachments')) ?></span>
        </label>
    </div>
    <div class="search-advanced-filters__actions">
        <button type="submit" class="btn btn--primary btn--sm">
            <i class="fa-solid fa-check mr-1" aria-hidden="true"></i>
            <span><?= sanitize((string)__('search_engine.filter_apply')) ?></span>
        </button>
        <a href="<?= sanitize($searchAction . '?q=' . urlencode($query)) ?>" class="btn btn--ghost btn--sm">
            <span><?= sanitize((string)__('search_engine.filter_reset')) ?></span>
        </a>
    </div>
</div>
