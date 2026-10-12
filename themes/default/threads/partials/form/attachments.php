<?php

declare(strict_types=1);

?>
<div class="attachment-uploader"
     data-attachment-uploader
     data-upload-url="<?= sanitize(endpoint_url('api.v1.post.attachments')) ?>"
     data-max-files="<?= (int)($attachmentSettings['max_files'] ?? 5) ?>"
     data-max-bytes="<?= (int)(($attachmentSettings['max_size_mb'] ?? 5) * 1024 * 1024) ?>"
     data-allowed-exts="<?= sanitize((string)($attachmentSettings['allowed_exts'] ?? 'png,jpg,jpeg,webp,gif,pdf,zip,txt')) ?>"
     data-msg-too-large="<?= sanitize((string)__('plugins.attachment.file_too_large', ['max' => ':max'])) ?>"
     data-msg-invalid-ext="<?= sanitize((string)__('plugins.attachment.invalid_extension', ['ext' => ':ext'])) ?>"
     data-msg-limit-reached="<?= sanitize((string)__('plugins.attachment.upload_count_limit', ['max' => ':max'])) ?>"
     data-msg-upload-error="<?= sanitize((string)__('theme.postbit.operation_failed')) ?>"
     data-msg-confirm-delete="<?= sanitize((string)__('admin.modules.media.confirm_delete')) ?>"
     data-msg-login-required="<?= sanitize((string)__('plugins.attachment.login_required_to_upload')) ?>">

    <label class="thread-composer__label">
        <i class="fa-solid fa-paperclip text-primary" aria-hidden="true"></i>
        <span><?= sanitize((string)__('plugins.attachment.attached_files')) ?></span>
    </label>

    <?php if ((current_user_id() ?? 0) <= 0): ?>
        <div class="attachment-uploader__guest-notice rounded-xl border border-dashed border-border-default bg-surface-subtle p-5 text-center my-3">
            <div class="flex flex-col items-center justify-center gap-2 text-text-muted">
                <i class="fa-solid fa-lock text-2xl text-text-muted" aria-hidden="true"></i>
                <p class="text-sm font-medium text-text-muted">
                    <?= sanitize((string)__('plugins.attachment.guest_upload_disabled')) ?>
                </p>
                <a href="<?= sanitize(route_path('login')) ?>" class="text-xs font-semibold text-primary hover:underline">
                    <?= sanitize((string)__('auth.login')) ?>
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="attachment-dropzone" data-dropzone>
            <input type="file" multiple class="hidden" data-file-input accept="<?= sanitize(implode(',', array_map(static fn ($e) => '.' . trim($e), explode(',', (string)($attachmentSettings['allowed_exts'] ?? 'png,jpg,jpeg,webp,gif,pdf,zip,txt'))))) ?>">
            <div class="attachment-dropzone-icon">
                <i class="fa-solid fa-cloud-arrow-up"></i>
            </div>
            <p class="attachment-dropzone-text">
                <?= sanitize((string)__('plugins.attachment.upload_drag_drop')) ?>
                <span class="attachment-dropzone-browse"><?= sanitize((string)__('plugins.attachment.upload_browse')) ?></span>
            </p>
            <span class="attachment-dropzone-hint">
                <?= sanitize((string)__('plugins.attachment.upload_limits_hint', [
                    'max' => (string)($attachmentSettings['max_size_mb'] ?? 5),
                    'exts' => (string)($attachmentSettings['allowed_exts'] ?? 'png,jpg,jpeg,webp,gif,pdf,zip,txt'),
                ])) ?>
            </span>
        </div>
    <?php endif; ?>

    <div class="attachment-items-grid" data-attachment-list>
        <?php if (!empty($threadAttachments)): ?>
            <?php foreach ($threadAttachments as $att): ?>
                <div class="attachment-item" data-attachment-item data-attachment-id="<?= (int)$att->id ?>">
                    <div class="attachment-thumb-icon">
                        <?php if ($att->isImage()): ?>
                            <img class="attachment-thumb" src="/attachments/<?= (int)$att->id ?>/image/320.webp" alt="">
                        <?php else: ?>
                            <i class="fa-solid fa-file"></i>
                        <?php endif; ?>
                    </div>
                    <div class="attachment-info">
                        <span class="attachment-name" title="<?= sanitize((string)$att->file_name) ?>"><?= sanitize((string)$att->file_name) ?></span>
                        <div class="attachment-meta">
                            <span><?= round((int)$att->file_size / 1024, 1) . ' KB' ?></span>
                        </div>
                    </div>
                    <button type="button" class="attachment-remove-btn" data-remove-btn aria-label="<?= sanitize((string)__('plugins.attachment.remove_attachment')) ?>">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                    <input type="hidden" name="attachment_ids[]" value="<?= (int)$att->id ?>" data-attachment-input="<?= (int)$att->id ?>">
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
