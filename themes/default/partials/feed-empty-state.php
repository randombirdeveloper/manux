<?php

declare(strict_types=1);

$homeUrl = function_exists('route') ? route('forum.index') : '/';
$emptyTitle = (string)(function_exists('__') ? __('feeds.empty_title') : '');
$emptyDesc = (string)(function_exists('__') ? __('feeds.empty_desc') : '');
$backToHome = (string)(function_exists('__') ? __('feeds.back_to_home') : '');
?>
<div id="feed-empty-state">
  <?= render_status_card([
    'variant' => 'info',
    'icon' => 'fa-solid fa-compass',
    'title' => $emptyTitle,
    'message' => $emptyDesc,
    'actions' => [
      [
        'label' => $backToHome,
        'url' => $homeUrl,
        'class' => 'btn btn--primary btn--sm',
        'icon' => 'fa-solid fa-house',
      ]
    ]
  ]) ?>
</div>

