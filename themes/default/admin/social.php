<?php
use App\Form\FormBuilder;
use App\Table\TableBuilder;

// Build Social Links Form via FormBuilder
$socialForm = FormBuilder::create(route('admin.social'), 'POST')
    ->setSubmitLabel(__('admin.common.save'));

foreach ($socialLinks as $index => $item) {
    $platformName = ucfirst((string)$item['platform']);
    $icon = match(strtolower((string)$item['platform'])) {
        'github' => 'fa-brands fa-github',
        'twitter', 'x' => 'fa-brands fa-x-twitter',
        'facebook' => 'fa-brands fa-facebook',
        'youtube' => 'fa-brands fa-youtube',
        'linkedin' => 'fa-brands fa-linkedin',
        default => 'fa-globe',
    };

    $socialForm->text("social[{$index}][url]", [
        'label' => $platformName . ' URL',
        'value' => $item['url'] ?? '',
        'icon' => $icon,
        'placeholder' => 'https://' . strtolower($platformName) . '.com/...',
    ]);
}
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-share-nodes text-brand-600"></i>
                <span><?= __('admin.modules.social.title') ?></span>
            </h1>
            <p class="text-xs text-dark-muted m-0 mt-1">Configure external social media links for forum header & footer.</p>
        </div>
    </div>

    <!-- Social Links Form Card via FormBuilder -->
    <div class="bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md">
        <?= $socialForm->render() ?>
    </div>
</div>
