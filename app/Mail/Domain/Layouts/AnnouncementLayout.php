<?php

declare(strict_types=1);

namespace App\Mail\Domain\Layouts;

use App\Mail\Domain\ValueObjects\MailContext;

final class AnnouncementLayout extends AbstractMailLayout
{
    public function getIdentifier(): string
    {
        return 'announcement';
    }

    public function getName(): string
    {
        return __('mail_templates.layouts.announcement.name');
    }

    public function getDescription(): string
    {
        return __('mail_templates.layouts.announcement.description');
    }

    protected function renderHeader(MailContext $context): string
    {
        $branding = $context->branding;
        $siteName = htmlspecialchars($branding->siteName, ENT_QUOTES, 'UTF-8');
        $siteUrl = htmlspecialchars($branding->siteUrl, ENT_QUOTES, 'UTF-8');
        $primary = htmlspecialchars($branding->primaryColor, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<tr>
    <td align="center" style="background-color: {$primary}; padding: 32px 24px; border-top-left-radius: 10px; border-top-right-radius: 10px;">
        <a href="{$siteUrl}" target="_blank" style="text-decoration: none; color: #FFFFFF; font-size: 24px; font-weight: 800; letter-spacing: -0.02em;">
            {$siteName}
        </a>
    </td>
</tr>
HTML;
    }

    protected function renderContainer(MailContext $context, string $contentHtml): string
    {
        $branding = $context->branding;
        $surface = htmlspecialchars($branding->surfaceColor, ENT_QUOTES, 'UTF-8');
        $border = htmlspecialchars($branding->borderColor, ENT_QUOTES, 'UTF-8');
        $text = htmlspecialchars($branding->textColor, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<tr>
    <td style="background-color: {$surface}; border-left: 1px solid {$border}; border-right: 1px solid {$border}; border-bottom: 1px solid {$border}; border-bottom-left-radius: 10px; border-bottom-right-radius: 10px; padding: 40px 32px; color: {$text}; font-size: 16px; line-height: 1.65;">
        {$contentHtml}
    </td>
</tr>
HTML;
    }

    protected function renderFooter(MailContext $context): string
    {
        $branding = $context->branding;
        $textMuted = htmlspecialchars($branding->textMutedColor, ENT_QUOTES, 'UTF-8');
        $siteName = htmlspecialchars($branding->siteName, ENT_QUOTES, 'UTF-8');
        $siteUrl = htmlspecialchars($branding->siteUrl, ENT_QUOTES, 'UTF-8');
        $footerText = htmlspecialchars($branding->footerText !== '' ? $branding->footerText : "© " . date('Y') . " {$siteName}. " . __('mail.footer_text', ['app_name' => $siteName]), ENT_QUOTES, 'UTF-8');

        return <<<HTML
<tr>
    <td align="center" style="padding: 24px 16px; font-size: 12px; line-height: 1.5; color: {$textMuted}; text-align: center;">
        <div>{$footerText}</div>
        <div style="margin-top: 8px;">
            <a href="{$siteUrl}" target="_blank" style="color: {$textMuted}; text-decoration: underline;">{$siteName}</a>
        </div>
    </td>
</tr>
HTML;
    }
}
