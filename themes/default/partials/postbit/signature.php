<?php

declare(strict_types=1);

if ($signatureVisible && $postSignature !== ''):
    ?>
<div class="postbit__signature-wrap">
    <div class="postbit__signature" id="signature-<?= $postId ?>">
        <?= nl2br(sanitize($postSignature)) ?>
    </div>
    <?php if (mb_strlen($postSignature) > 120 || substr_count($postSignature, "\n") >= 3): ?>
        <button type="button" class="postbit__signature-toggle" data-action="toggle-signature" data-target="signature-<?= $postId ?>" aria-expanded="false">
            <span class="signature-toggle-text"><?= sanitize((string)__('threads.expand_signature')) ?></span>
            <i class="fa-solid fa-chevron-down text-[10px] ml-1" aria-hidden="true"></i>
        </button>
    <?php endif; ?>
</div>
<?php endif; ?>
