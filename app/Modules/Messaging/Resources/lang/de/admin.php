<?php

declare(strict_types=1);

return  [
  'modules' =>
   [
    'notification_templates' =>
     [
      'body_template' => 'Nachrichtentext',
      'channel' => 'Kanal (E-Mail/Datenbank)',
      'channel_mail' => 'E-Mail (SMTP)',
      'channel_database' => 'Datenbank-Benachrichtigung',
      'channel_broadcast' => 'Echtzeit-Broadcast',
      'confirm_delete' => 'Möchten Sie diese Benachrichtigungsvorlage wirklich löschen?',
      'create_template' => 'Vorlage erstellen',
      'edit_template' => 'Vorlage bearbeiten',
      'event_key' => 'Ereignisschlüssel',
      'stat_database' => 'In-App-Vorlagen',
      'stat_mail' => 'E-Mail-Vorlagen',
      'stat_total' => 'Benachrichtigungsvorlagen',
      'subject' => 'Betreffzeile',
      'title' => 'Benachrichtigungsvorlagen',
    ],
    'private_messages' =>
     [
      'content' => 'Auszug',
      'receiver' => 'Empfänger',
      'sender' => 'Absender',
      'sent_at' => 'Gesendet am',
      'stat_read' => 'Gelesene Nachrichten',
      'stat_total' => 'Gesamte private Nachrichten',
      'stat_unread' => 'Ungelesene Nachrichten',
      'title' => 'Private Nachrichten - Überwachungsprotokoll',
    ],
  ],
];
