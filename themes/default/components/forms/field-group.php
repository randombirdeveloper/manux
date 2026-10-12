<?php

declare(strict_types=1);

$field = $field ?? [];
if (empty($field)) {
    return;
}

$id = sanitize((string)($field['id'] ?? uniqid('field_', false)));
$name = sanitize((string)($field['name'] ?? $id));
$type = sanitize((string)($field['type'] ?? 'text'));
$label = sanitize((string)($field['label'] ?? ''));
$value = sanitize((string)($field['value'] ?? ''));
$placeholder = sanitize((string)($field['placeholder'] ?? ''));
$helpText = sanitize((string)($field['helpText'] ?? ''));
$error = sanitize((string)($field['error'] ?? ''));
$required = !empty($field['required']);
$disabled = !empty($field['disabled']);
$options = (array)($field['options'] ?? []);
?>
<div class="form-group flex flex-col gap-1.5 mb-4" data-field-group="<?= $id ?>">
    <?php if ($label !== ''): ?>
        <label for="<?= $id ?>" class="form-label text-sm font-semibold text-text">
            <?= $label ?>
            <?php if ($required): ?>
                <span class="text-danger required-tooltip" aria-hidden="true" data-tooltip="<?= sanitize((string)__('errors.required_field')) ?>">*</span>
            <?php endif; ?>
        </label>
    <?php endif; ?>

    <?php if ($type === 'textarea'): ?>
        <textarea id="<?= $id ?>" name="<?= $name ?>" class="form-control form-textarea rounded-xl border border-border bg-surface px-3 py-2 text-sm text-text focus:border-primary focus:outline-none" placeholder="<?= $placeholder ?>" rows="<?= (int)($field['rows'] ?? 4) ?>"<?= $required ? ' required' : '' ?><?= $disabled ? ' disabled' : '' ?>><?= $value ?></textarea>
    <?php elseif ($type === 'select'): ?>
        <select id="<?= $id ?>" name="<?= $name ?>" class="form-control form-select rounded-xl border border-border bg-surface px-3 py-2 text-sm text-text focus:border-primary focus:outline-none"<?= $required ? ' required' : '' ?><?= $disabled ? ' disabled' : '' ?>>
            <?php foreach ($options as $optVal => $optLabel): ?>
                <?php $sVal = sanitize((string)$optVal); ?>
                <option value="<?= $sVal ?>"<?= $sVal === $value ? ' selected' : '' ?>><?= sanitize((string)$optLabel) ?></option>
            <?php endforeach; ?>
        </select>
    <?php elseif ($type === 'checkbox'): ?>
        <label class="inline-flex items-center gap-2 text-sm text-text cursor-pointer">
            <input type="checkbox" id="<?= $id ?>" name="<?= $name ?>" value="<?= $value !== '' ? $value : '1' ?>" class="form-checkbox rounded border-border text-primary focus:ring-primary"<?= !empty($field['checked']) ? ' checked' : '' ?><?= $disabled ? ' disabled' : '' ?>>
            <span><?= $placeholder !== '' ? $placeholder : $label ?></span>
        </label>
    <?php else: ?>
        <input type="<?= $type ?>" id="<?= $id ?>" name="<?= $name ?>" value="<?= $value ?>" class="form-control form-input rounded-xl border border-border bg-surface px-3 py-2 text-sm text-text focus:border-primary focus:outline-none" placeholder="<?= $placeholder ?>"<?= $required ? ' required' : '' ?><?= $disabled ? ' disabled' : '' ?>>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p class="form-error text-xs text-danger" role="alert"><?= $error ?></p>
    <?php elseif ($helpText !== ''): ?>
        <p class="form-help text-xs text-muted"><?= $helpText ?></p>
    <?php endif; ?>
</div>
