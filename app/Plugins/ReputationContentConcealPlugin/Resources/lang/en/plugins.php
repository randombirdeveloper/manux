<?php

declare(strict_types=1);

return array (
  'reputation_conceal' => 
  array (
    'admin_subtitle' => 'Configure default score thresholds and hide rules.',
    'admin_title' => 'Content Conceal Settings',
    'author' => 'Content Lab',
    'default_min_score' => 'Default Required Reputation Score',
    'default_min_score_help' => 'Score applied when no score attribute is explicitly specified in [hide].',
    'description' => 'Conceal sensitive content blocks behind [hide score="X"] shortcodes unlocked by reputation points.',
    'locked_message' => 'You need :required reputation points to view this content. You currently have :current RP.',
    'locked_title' => 'Hidden Content Restricted',
    'name' => 'Reputation-Based Content Conceal',
    'rules_title' => 'Conceal Rules & Thresholds',
    'unlocked_badge' => 'Exclusive Content Unlocked',
  ),
);
