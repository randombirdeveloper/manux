<?php

declare(strict_types=1);

$targetBodyId = $targetBodyId ?? '';
$content = $content ?? '';
?>
<div id="<?= sanitize($targetBodyId) ?>" class="content-shield-masked content-shield-masked--hidden">
    <?= $content ?>
</div>
