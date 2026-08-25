<?php
use App\Form\FormBuilder;

$settingsForm = FormBuilder::create(route('admin.settings.store'), 'POST')
    ->setSubmitLabel(__('admin.common.save') . ' Settings');

foreach ($schema as $key => $meta) {
    $fieldName = "settings[{$key}]";
    $label = __($meta['label']);
    $type = $meta['type'];
    $val = $meta['value'];

    switch ($type) {
        case 'boolean':
            $settingsForm->toggle($fieldName, [
                'label' => $label,
                'checked' => (bool)$val,
            ]);
            break;

        case 'number':
            $settingsForm->number($fieldName, [
                'label' => $label,
                'value' => $val,
                'icon' => 'fa-hashtag',
            ]);
            break;

        case 'textarea':
            $settingsForm->textarea($fieldName, [
                'label' => $label,
                'value' => (string)$val,
                'rows' => 3,
            ]);
            break;

        default:
            $settingsForm->text($fieldName, [
                'label' => $label,
                'value' => (string)$val,
                'icon' => 'fa-gear',
            ]);
            break;
    }
}
?>

<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-sliders text-brand-600"></i>
                <span><?= __('admin.modules.settings.title') ?></span>
            </h1>
            <p class="text-xs text-dark-muted m-0 mt-1">Configure global site settings, custom 404 page, and system modes.</p>
        </div>
    </div>

    <?php if (!empty($successMessage)): ?>
        <div class="p-4 bg-emerald-500/15 border border-emerald-500/30 rounded-xl text-emerald-400 text-sm font-semibold flex items-center gap-3">
            <i class="fa-solid fa-circle-check text-lg"></i>
            <span><?= htmlspecialchars($successMessage) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($errorMessage)): ?>
        <div class="p-4 bg-rose-500/15 border border-rose-500/30 rounded-xl text-rose-400 text-sm font-semibold flex items-center gap-3">
            <i class="fa-solid fa-triangle-exclamation text-lg"></i>
            <span><?= htmlspecialchars($errorMessage) ?></span>
        </div>
    <?php endif; ?>

    <!-- Settings Form Card via FormBuilder -->
    <div class="bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md">
        <?= $settingsForm->render() ?>
    </div>
</div>
