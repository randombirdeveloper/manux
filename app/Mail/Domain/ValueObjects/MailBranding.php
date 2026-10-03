<?php

declare(strict_types=1);

namespace App\Mail\Domain\ValueObjects;

final readonly class MailBranding
{
    public function __construct(
        public string $siteName,
        public string $siteUrl,
        public ?string $logoUrl = null,
        public string $primaryColor = '#E11D48',
        public string $surfaceColor = '#151A23',
        public string $backgroundColor = '#0D1016',
        public string $textColor = '#F1F5F9',
        public string $textMutedColor = '#A8B3C5',
        public string $borderColor = '#2B3443',
        public string $footerText = '',
        public string $mode = 'dark',
        public string $accent = 'crimson'
    ) {
    }

    public static function default(): self
    {
        return new self(
            siteName: 'Forum',
            siteUrl: 'http://localhost:8080',
            logoUrl: null,
            primaryColor: '#E11D48',
            surfaceColor: '#151A23',
            backgroundColor: '#0D1016',
            textColor: '#F1F5F9',
            textMutedColor: '#A8B3C5',
            borderColor: '#2B3443',
            footerText: ''
        );
    }

    public function toArray(): array
    {
        return [
            'siteName' => $this->siteName,
            'siteUrl' => $this->siteUrl,
            'logoUrl' => $this->logoUrl,
            'primaryColor' => $this->primaryColor,
            'surfaceColor' => $this->surfaceColor,
            'backgroundColor' => $this->backgroundColor,
            'textColor' => $this->textColor,
            'textMutedColor' => $this->textMutedColor,
            'borderColor' => $this->borderColor,
            'footerText' => $this->footerText,
            'mode' => $this->mode,
            'accent' => $this->accent,
        ];
    }
}
