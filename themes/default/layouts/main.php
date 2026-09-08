<?php

declare(strict_types=1);

load_partial('header', get_defined_vars());
?>

<main class="site-main" id="main-content">
    <?= $content ?? '' ?>
</main>

<?php
if (!empty($showGlobalStats)) {
    load_partial('forum-statistics', get_defined_vars());
}
load_partial('theme-customizer', get_defined_vars());
load_partial('footer', get_defined_vars());
