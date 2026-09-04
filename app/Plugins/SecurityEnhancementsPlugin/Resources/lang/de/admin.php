<?php

declare(strict_types=1);

return array (
  'modules' => 
  array (
    'security_center' => 
    array (
      'ban_ip' => 'IP / CIDR sperren',
      'banned_at' => 'Gesperrt am',
      'confirm_unban' => 'Möchten Sie die Sperre für diese IP-Adresse wirklich aufheben?',
      'csp_desc' => 'Content-Security-Policy schützt vor Cross-Site-Scripting (XSS).',
      'csp_header' => 'Content Security Policy (CSP)',
      'firewall_rules' => 'Firewall-Regeln',
      'hsts_desc' => 'HSTS erzwingt verschlüsselte HTTPS-Verbindungen in allen Browsern.',
      'hsts_header' => 'HTTP Strict Transport Security (HSTS)',
      'ip_address' => 'IP-Adresse / CIDR',
      'no_banned_ips' => 'Keine gesperrten IP-Adressen gefunden.',
      'reason' => 'Sperrgrund',
      'security_checklist' => 'Sicherheits-Checkliste',
      'session_desc' => 'Sitzungscookies sind mit HttpOnly und SameSite-Schutz konfiguriert.',
      'session_flags' => 'Sichere Sitzungscookies',
      'ssl_active' => 'SSL / HTTPS Aktiv',
      'ssl_desc' => 'TLS/SSL-Zertifikatsverschlüsselungsstatus auf dem Server-Endpunkt.',
      'status_passed' => 'Bestanden',
      'status_warning' => 'Warnung',
      'title' => 'Sicherheits- & Firewall-Zentrum',
      'unban_ip' => 'Sperre aufheben',
    ),
  ),
);
