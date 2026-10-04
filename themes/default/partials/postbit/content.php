<?php

declare(strict_types=1);

?>
<div class="postbit__message">
    <?= $renderedContent ?>
</div>

<?php if ($postAttachmentsHtml !== ''): ?>
    <div class="postbit__attachments"><?= $postAttachmentsHtml ?></div>
<?php endif; ?>
