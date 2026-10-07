<?php

declare(strict_types=1);

$trustedKeys = $extensionTrustedKeys ?? [
    ['key_id' => 'manux-official-key-1', 'algorithm' => 'Ed25519', 'publisher' => 'Manux Security Core', 'created_at' => '2026-01-01'],
];
$unsignedOverrides = $extensionUnsignedOverrides ?? [];
?>

<div class="space-y-8">
    <div class="admin-panel p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-dark-border/60 mb-4">
            <div>
                <h2 class="text-base font-bold text-white"><?= sanitize(__('admin.modules.plugins.trusted_keys')) ?></h2>
                <p class="text-xs text-dark-muted mt-0.5"><?= sanitize(__('admin.modules.plugins.trust_management')) ?></p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-dark-muted">
                <thead class="text-[11px] uppercase tracking-wider bg-dark-bg/60 text-dark-muted border-b border-dark-border">
                    <tr>
                        <th class="py-3 px-4"><?= sanitize(__('admin.modules.plugins.key_id')) ?></th>
                        <th class="py-3 px-4"><?= sanitize(__('admin.modules.plugins.algorithm')) ?></th>
                        <th class="py-3 px-4"><?= sanitize(__('admin.modules.plugins.author')) ?></th>
                        <th class="py-3 px-4"><?= sanitize(__('admin.common.status')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dark-border/40">
                    <?php foreach ($trustedKeys as $key): ?>
                        <tr class="hover:bg-dark-bg/30 transition-colors">
                            <td class="py-3 px-4 font-mono font-bold text-white">
                                <i class="fa-solid fa-key mr-1.5 text-brand-400"></i>
                                <?= sanitize((string)($key['key_id'] ?? '')) ?>
                            </td>
                            <td class="py-3 px-4 font-mono text-[11px]">
                                <?= sanitize((string)($key['algorithm'] ?? 'Ed25519')) ?>
                            </td>
                            <td class="py-3 px-4 text-white">
                                <?= sanitize((string)($key['publisher'] ?? 'Official')) ?>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                                    <i class="fa-solid fa-shield-check mr-1"></i>
                                    <?= sanitize(__('admin.modules.plugins.trust_verified')) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if (!empty($unsignedOverrides)): ?>
        <div class="admin-panel p-6">
            <h2 class="text-base font-bold text-white mb-4"><?= sanitize(__('admin.modules.plugins.unsigned_overrides')) ?></h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-dark-muted">
                    <thead class="text-[11px] uppercase tracking-wider bg-dark-bg/60 text-dark-muted border-b border-dark-border">
                        <tr>
                            <th class="py-3 px-4"><?= sanitize(__('admin.modules.plugins.name')) ?></th>
                            <th class="py-3 px-4"><?= sanitize(__('admin.modules.plugins.payload_digest')) ?></th>
                            <th class="py-3 px-4"><?= sanitize(__('admin.modules.plugins.authorized_by')) ?></th>
                            <th class="py-3 px-4"><?= sanitize(__('admin.modules.plugins.justification')) ?></th>
                            <th class="py-3 px-4"><?= sanitize(__('admin.modules.plugins.created_at')) ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dark-border/40">
                        <?php foreach ($unsignedOverrides as $ov): ?>
                            <tr class="hover:bg-dark-bg/30 transition-colors">
                                <td class="py-3 px-4 font-bold text-white"><?= sanitize((string)($ov['extension_id'] ?? '')) ?></td>
                                <td class="py-3 px-4 font-mono text-[11px]"><?= sanitize(substr((string)($ov['package_digest'] ?? ''), 0, 16)) ?>...</td>
                                <td class="py-3 px-4"><?= sanitize(__('admin.modules.plugins.user_id_label', ['id' => (string)($ov['user_id'] ?? 1)])) ?></td>
                                <td class="py-3 px-4 text-dark-muted"><?= sanitize((string)($ov['justification'] ?? '')) ?></td>
                                <td class="py-3 px-4 whitespace-nowrap"><?= sanitize((string)($ov['created_at'] ?? '')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
