<?php

declare(strict_types=1);

return [
    'verdict_approved' => 'Content approved by moderation system',
    'verdict_flagged' => 'Content flagged for manual moderator review',
    'verdict_quarantined' => 'Content quarantined due to policy violation risk',
    'verdict_rejected' => 'Content rejected due to severe policy violation',
    'quarantine_resolved' => 'Quarantined item status has been resolved.',
    'feedback_saved' => 'Moderator calibration feedback successfully recorded.',
    'rules' => [
        'excessive_links' => 'Contains excessive external hyperlinks',
        'excessive_caps' => 'Contains excessive uppercase characters',
        'spam_keyword_match' => 'Spam keyword pattern detected',
        'profanity_detected' => 'Profanity or harassment pattern detected',
        'negative_sentiment' => 'Strong hostile or toxic tone detected',
    ],
];
