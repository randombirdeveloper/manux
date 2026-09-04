<?php

declare(strict_types=1);

return array (
  'modules' => 
  array (
    'antispam' => 
    array (
      'abuse_detection_help' => 'Analyzes suspicious user agents, rapid posting patterns, and spam keywords.',
      'abuse_threshold' => 'Abuse Score Threshold (0-100)',
      'captcha_driver' => 'Captcha Verification Engine',
      'captcha_gd2' => 'GD2 Server-Side Visual Captcha (Zero External Dependency)',
      'captcha_none' => 'Disabled (No Captcha)',
      'defense_modules' => 'Defense Modules & Captcha Settings',
      'enable_abuse_detection' => 'Enable Abuse & Bot Fingerprint Detection',
      'enable_rate_limit' => 'Enable Rate Limiting',
      'max_per_minute' => 'Max Requests Per Minute',
      'rate_limit_help' => 'Limits rapid sequential requests per IP and user.',
      'recaptcha_secret_key' => 'Google reCAPTCHA Secret Key',
      'recaptcha_site_key' => 'Google reCAPTCHA Site Key',
      'subtitle' => 'Configure multi-layer spam defenses, rate limits, and captcha generators.',
      'title' => 'Anti-Spam & Defense Suite',
    ),
  ),
);
