<?php

declare(strict_types=1);

return [
    'episode_discussion' => [
        'name' => 'Episodendiskussionen',
        'description' => 'Automatische Erstellung von Diskussionsthemen basierend auf Ausstrahlungsplänen.',
        'author' => 'Forum-Team',
        'episode' => 'Episode',
        'airing_today' => 'Wird heute ausgestrahlt',
        'no_upcoming' => 'Keine anstehenden Episoden geplant.',
        'default_title_template' => '[Episodendiskussion] {title} - Episode {episode}',
        'default_body_template' => 'Episode **{episode}** von **{title}** ist jetzt verfügbar! Teilt eure Gedanken, Theorien und Bewertungen in diesem Thema.',
        'settings_title' => 'Einstellungen für automatische Diskussionen',
        'bot_account' => 'Bot-Konto',
        'target_category' => 'Zielkategorie',
        'delay_label' => 'Ausstrahlungsverzögerung (Minuten)',
    ],
];
