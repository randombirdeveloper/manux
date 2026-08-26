<?php
use App\Form\FormBuilder;

$settingsForm = FormBuilder::create(route('admin.settings.store'), 'POST')
    ->setSubmitLabel(__('admin.common.save'));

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

        case 'role_select':
            $settingsForm->select($fieldName, $rolesOptions ?? [], [
                'label' => $label,
                'value' => (int)$val,
                'custom' => true,
                'icon' => 'fa-user-shield',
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
            <p class="text-xs text-dark-muted m-0 mt-1"><?= __('admin.modules.settings.subtitle') ?></p>
        </div>
    </div>

    <?php if (!empty($successMessage)): ?>
        <div data-swal-type="success" data-swal-toast="true" data-swal-title="<?= htmlspecialchars(__('admin.modules.settings.saved_success') ?? 'Başarılı') ?>" data-swal-text="<?= htmlspecialchars($successMessage) ?>" class="hidden"></div>
    <?php endif; ?>

    <?php if (!empty($errorMessage)): ?>
        <div data-swal-type="error" data-swal-title="<?= htmlspecialchars(__('messages.error') ?? 'Hata') ?>" data-swal-text="<?= htmlspecialchars($errorMessage) ?>" class="hidden"></div>
    <?php endif; ?>

    <!-- Settings Form Card via FormBuilder -->
    <div class="bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md">
        <?= $settingsForm->render() ?>
    </div>
</div>
