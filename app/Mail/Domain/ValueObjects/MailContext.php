<?php

declare(strict_types=1);

namespace App\Mail\Domain\ValueObjects;

final readonly class MailContext
{
    public function __construct(
        public string $tenantId,
        public string $locale,
        public MailBranding $branding,
        public string $purpose,
        public array $variables = [],
        public bool $isPreview = false,
        public bool $isPlainText = false
    ) {
    }

    public function getVariable(string $key, mixed $default = ''): mixed
    {
        return $this->variables[$key] ?? $default;
    }

    public function interpolate(string $text): string
    {
        $vars = array_merge([
            'app_name' => $this->branding->siteName,
            'site_name' => $this->branding->siteName,
            'site_url' => $this->branding->siteUrl,
        ], $this->variables);

        return (string)preg_replace_callback('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', function (array $matches) use ($vars): string {
            $key = $matches[1];
            if (isset($vars[$key])) {
                return (string)$vars[$key];
            }
            return $matches[0];
        }, $text);
    }
}
