<?php

declare(strict_types=1);

namespace App\Mail\Domain\Layouts;

use App\Mail\Domain\ValueObjects\MailContext;

final class CorporateLayout extends AbstractMailLayout
{
    public function getIdentifier(): string
    {
        return 'corporate';
    }

    public function getName(): string
    {
        return __('mail_templates.layouts.corporate.name');
    }

    public function getDescription(): string
    {
        return __('mail_templates.layouts.corporate.description');
    }

    protected function renderHeader(MailContext $context): string
    {
        $branding = $context->branding;
        $siteName = htmlspecialchars($branding->siteName, ENT_QUOTES, 'UTF-8');
        $siteUrl = htmlspecialchars($branding->siteUrl, ENT_QUOTES, 'UTF-8');
        $logoUrl = $branding->logoUrl ? htmlspecialchars($branding->logoUrl, ENT_QUOTES, 'UTF-8') : null;
        $primary = htmlspecialchars($branding->primaryColor, ENT_QUOTES, 'UTF-8');
        $surface = htmlspecialchars($branding->surfaceColor, ENT_QUOTES, 'UTF-8');
        $text = htmlspecialchars($branding->textColor, ENT_QUOTES, 'UTF-8');
        $border = htmlspecialchars($branding->borderColor, ENT_QUOTES, 'UTF-8');

        $brandContent = $logoUrl
            ? "<img src=\"{$logoUrl}\" alt=\"{$siteName}\" style=\"max-height: 42px; width: auto; display: block; border: 0;\">"
            : "<span style=\"font-size: 22px; font-weight: 800; color: {$text}; text-transform: uppercase; letter-spacing: 0.05em;\">{$siteName}</span>";

        return <<<HTML
<tr>
    <td style="height: 6px; background-color: {$primary}; border-top-left-radius: 6px; border-top-right-radius: 6px;"></td>
</tr>
<tr>
    <td style="background-color: {$surface}; padding: 24px 32px; border-left: 1px solid {$border}; border-right: 1px solid {$border}; border-bottom: 1px solid {$border};">
        <table border="0" cellpadding="0" cellspacing="0" width="100%">
            <tr>
                <td align="left">
                    <a href="{$siteUrl}" target="_blank" style="text-decoration: none;">
                        {$brandContent}
                    </a>
                </td>
            </tr>
        </table>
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
    <td style="background-color: {$surface}; border-left: 1px solid {$border}; border-right: 1px solid {$border}; border-bottom: 1px solid {$border}; border-bottom-left-radius: 6px; border-bottom-right-radius: 6px; padding: 36px 32px; color: {$text}; font-size: 15px; line-height: 1.6;">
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
    <td align="center" style="padding: 24px 16px; font-size: 12px; line-height: 1.6; color: {$textMuted}; text-align: center;">
        <div style="font-weight: 600; color: {$textMuted}; margin-bottom: 4px;">{$siteName}</div>
        <div>{$footerText}</div>
        <div style="margin-top: 8px;">
            <a href="{$siteUrl}" target="_blank" style="color: {$textMuted}; text-decoration: underline;">{$siteUrl}</a>
        </div>
    </td>
</tr>
HTML;
    }
}
