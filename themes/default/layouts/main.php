<?php

declare(strict_types=1);

load_partial('header', get_defined_vars());
?>

<main class="site-main" id="main-content">
    <?= $content ?? '' ?>
</main>

<?php
$statsRendered = !empty($has_stats_rendered);
if ((!isset($showGlobalStats) || (bool)$showGlobalStats) && !$statsRendered && (!isset($hideGlobalStats) || !(bool)$hideGlobalStats)) {
    load_partial('forum-statistics', get_defined_vars());
}
load_partial('theme-customizer', get_defined_vars());
load_partial('footer', get_defined_vars());
