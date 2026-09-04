<?php

declare(strict_types=1);

return array (
  'modules' => 
  array (
    'antispam' => 
    array (
      'abuse_detection_help' => 'Analysiert auffällige Browser-Header, Seriennachrichten und Spam-Schlüsselwörter.',
      'abuse_threshold' => 'Schwellenwert für Missbrauchswert (0-100)',
      'captcha_driver' => 'Captcha-Verifizierungsmodul',
      'captcha_gd2' => 'GD2 Server-Side Visual Captcha (Ohne externe Abhängigkeit)',
      'captcha_none' => 'Deaktiviert (Kein Captcha)',
      'defense_modules' => 'Abwehrmodule & Captcha-Einstellungen',
      'enable_abuse_detection' => 'Bot- & Missbrauchsmuster-Erkennung aktivieren',
      'enable_rate_limit' => 'Ratenbegrenzung (Rate Limiting) aktivieren',
      'max_per_minute' => 'Maximale Anfragen pro Minute',
      'rate_limit_help' => 'Begrenzt aufeinanderfolgende Anfragen pro IP und Benutzer.',
      'recaptcha_secret_key' => 'Google reCAPTCHA Secret-Key',
      'recaptcha_site_key' => 'Google reCAPTCHA Site-Key',
      'subtitle' => 'Mehrschichtige Abwehr, Anfrageratenbegrenzungen und Captcha-Generatoren konfigurieren.',
      'title' => 'Anti-Spam & Schutz-Suite',
    ),
  ),
);
