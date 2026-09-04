<?php

declare(strict_types=1);

?>
<div class="space-y-6 max-w-4xl">
    <div><h1 class="text-2xl font-bold text-white m-0"><?= htmlspecialchars(__('plugins.ai_assistant.settings_title'), ENT_QUOTES, 'UTF-8') ?></h1><p class="text-sm text-dark-muted mt-1"><?= htmlspecialchars(__('plugins.ai_assistant.settings_description'), ENT_QUOTES, 'UTF-8') ?></p></div>
    <form action="<?= htmlspecialchars(route('admin.ai_assistant.save'), ENT_QUOTES, 'UTF-8') ?>" method="POST" class="card p-6 space-y-5">
        <?= csrf_field() ?>
        <label class="flex items-center gap-3 text-sm text-white"><input type="checkbox" name="enabled" value="1" <?= $settings['enabled'] ? 'checked' : '' ?>><?= htmlspecialchars(__('plugins.ai_assistant.enabled'), ENT_QUOTES, 'UTF-8') ?></label>
        <label class="flex items-center gap-3 text-sm text-white"><input type="checkbox" name="auto_tag_enabled" value="1" <?= $settings['auto_tag_enabled'] ? 'checked' : '' ?>><?= htmlspecialchars(__('plugins.ai_assistant.auto_tag_enabled'), ENT_QUOTES, 'UTF-8') ?></label>
        <label class="block text-sm text-white"><span class="block mb-2"><?= htmlspecialchars(__('plugins.ai_assistant.provider'), ENT_QUOTES, 'UTF-8') ?></span><select name="provider" class="w-full rounded-xl bg-dark-bg border border-dark-border p-3"><option value="ollama" <?= $settings['provider'] === 'ollama' ? 'selected' : '' ?>><?= htmlspecialchars(__('plugins.ai_assistant.provider_ollama'), ENT_QUOTES, 'UTF-8') ?></option><option value="openai" <?= $settings['provider'] === 'openai' ? 'selected' : '' ?>><?= htmlspecialchars(__('plugins.ai_assistant.provider_openai'), ENT_QUOTES, 'UTF-8') ?></option><option value="claude" <?= $settings['provider'] === 'claude' ? 'selected' : '' ?>><?= htmlspecialchars(__('plugins.ai_assistant.provider_claude'), ENT_QUOTES, 'UTF-8') ?></option></select></label>
        <label class="block text-sm text-white"><span class="block mb-2"><?= htmlspecialchars(__('plugins.ai_assistant.model'), ENT_QUOTES, 'UTF-8') ?></span><input type="text" name="model" value="<?= htmlspecialchars($settings['model'], ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-xl bg-dark-bg border border-dark-border p-3"></label>
        <label class="block text-sm text-white"><span class="block mb-2"><?= htmlspecialchars(__('plugins.ai_assistant.endpoint'), ENT_QUOTES, 'UTF-8') ?></span><input type="url" name="endpoint" value="<?= htmlspecialchars($settings['endpoint'], ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-xl bg-dark-bg border border-dark-border p-3"></label>
        <label class="block text-sm text-white"><span class="block mb-2"><?= htmlspecialchars(__('plugins.ai_assistant.api_key'), ENT_QUOTES, 'UTF-8') ?></span><input type="password" name="api_key" autocomplete="new-password" placeholder="<?= htmlspecialchars($settings['has_api_key'] ? __('plugins.ai_assistant.api_key_saved') : '', ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-xl bg-dark-bg border border-dark-border p-3"></label>
        <button type="submit" class="btn btn--primary"><?= htmlspecialchars(__('admin.common.save'), ENT_QUOTES, 'UTF-8') ?></button>
    </form>
</div>
