<?php

declare(strict_types=1);

namespace App\Mail\Domain\Layouts;

use App\Mail\Domain\ValueObjects\MailContext;

final class MinimalLayout extends AbstractMailLayout
{
    public function getIdentifier(): string
    {
        return 'minimal';
    }

    public function getName(): string
    {
        return __('mail_templates.layouts.minimal.name');
    }

    public function getDescription(): string
    {
        return __('mail_templates.layouts.minimal.description');
    }

    protected function renderHeader(MailContext $context): string
    {
        $branding = $context->branding;
        $siteName = htmlspecialchars($branding->siteName, ENT_QUOTES, 'UTF-8');
        $siteUrl = htmlspecialchars($branding->siteUrl, ENT_QUOTES, 'UTF-8');
        $primary = htmlspecialchars($branding->primaryColor, ENT_QUOTES, 'UTF-8');
        $text = htmlspecialchars($branding->textColor, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<tr>
    <td align="left" style="padding: 16px 0 24px 0; border-bottom: 2px solid {$primary};">
        <a href="{$siteUrl}" target="_blank" style="text-decoration: none; font-size: 20px; font-weight: 700; color: {$text}; letter-spacing: -0.01em;">
            {$siteName}
        </a>
    </td>
</tr>
HTML;
    }

    protected function renderContainer(MailContext $context, string $contentHtml): string
    {
        $branding = $context->branding;
        $text = htmlspecialchars($branding->textColor, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<tr>
    <td style="padding: 28px 0; color: {$text}; font-size: 15px; line-height: 1.6;">
        {$contentHtml}
    </td>
</tr>
HTML;
    }

    protected function renderFooter(MailContext $context): string
    {
        $branding = $context->branding;
        $textMuted = htmlspecialchars($branding->textMutedColor, ENT_QUOTES, 'UTF-8');
        $border = htmlspecialchars($branding->borderColor, ENT_QUOTES, 'UTF-8');
        $siteName = htmlspecialchars($branding->siteName, ENT_QUOTES, 'UTF-8');
        $siteUrl = htmlspecialchars($branding->siteUrl, ENT_QUOTES, 'UTF-8');
        $footerText = htmlspecialchars($branding->footerText !== '' ? $branding->footerText : "© " . date('Y') . " {$siteName}. " . __('mail.footer_text', ['app_name' => $siteName]), ENT_QUOTES, 'UTF-8');

        return <<<HTML
<tr>
    <td align="left" style="padding: 20px 0 0 0; border-top: 1px solid {$border}; font-size: 12px; line-height: 1.5; color: {$textMuted};">
        <div>{$footerText}</div>
    </td>
</tr>
HTML;
    }
}
