<?php

declare(strict_types=1);

namespace App\Mail\Domain\Layouts;

use App\Mail\Domain\ValueObjects\MailContext;

final class NewsletterLayout extends AbstractMailLayout
{
    public function getIdentifier(): string
    {
        return 'newsletter';
    }

    public function getName(): string
    {
        return __('mail_templates.layouts.newsletter.name');
    }

    public function getDescription(): string
    {
        return __('mail_templates.layouts.newsletter.description');
    }

    protected function renderHeader(MailContext $context): string
    {
        $branding = $context->branding;
        $siteName = htmlspecialchars($branding->siteName, ENT_QUOTES, 'UTF-8');
        $siteUrl = htmlspecialchars($branding->siteUrl, ENT_QUOTES, 'UTF-8');
        $logoUrl = $branding->logoUrl ? htmlspecialchars($branding->logoUrl, ENT_QUOTES, 'UTF-8') : null;
        $text = htmlspecialchars($branding->textColor, ENT_QUOTES, 'UTF-8');
        $textMuted = htmlspecialchars($branding->textMutedColor, ENT_QUOTES, 'UTF-8');
        $border = htmlspecialchars($branding->borderColor, ENT_QUOTES, 'UTF-8');
        $surface = htmlspecialchars($branding->surfaceColor, ENT_QUOTES, 'UTF-8');

        $brandContent = $logoUrl
            ? "<img src=\"{$logoUrl}\" alt=\"{$siteName}\" style=\"max-height: 40px; width: auto; display: block; border: 0;\">"
            : "<span style=\"font-size: 20px; font-weight: 700; color: {$text};\">{$siteName}</span>";

        $dateStr = date('d F Y');

        return <<<HTML
<tr>
    <td style="background-color: {$surface}; border: 1px solid {$border}; border-bottom: 0; border-top-left-radius: 8px; border-top-right-radius: 8px; padding: 20px 28px;">
        <table border="0" cellpadding="0" cellspacing="0" width="100%">
            <tr>
                <td align="left" valign="middle">
                    <a href="{$siteUrl}" target="_blank" style="text-decoration: none;">
                        {$brandContent}
                    </a>
                </td>
                <td align="right" valign="middle" style="font-size: 13px; color: {$textMuted};">
                    {$dateStr}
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
    <td style="background-color: {$surface}; border: 1px solid {$border}; border-bottom-left-radius: 8px; border-bottom-right-radius: 8px; padding: 28px; color: {$text}; font-size: 15px; line-height: 1.6;">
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
        $unsubUrl = $context->getVariable('unsubscribe_url', '');
        $footerText = htmlspecialchars($branding->footerText !== '' ? $branding->footerText : "© " . date('Y') . " {$siteName}.", ENT_QUOTES, 'UTF-8');

        $unsubHtml = '';
        if ($unsubUrl !== '') {
            $unsubEscaped = htmlspecialchars((string)$unsubUrl, ENT_QUOTES, 'UTF-8');
            $unsubLabel = htmlspecialchars(__('mail.unsubscribe_text'), ENT_QUOTES, 'UTF-8');
            $unsubHtml = "<div style=\"margin-top: 6px;\"><a href=\"{$unsubEscaped}\" target=\"_blank\" style=\"color: {$textMuted}; text-decoration: underline;\">{$unsubLabel}</a></div>";
        }

        return <<<HTML
<tr>
    <td align="center" style="padding: 24px 16px; font-size: 12px; line-height: 1.5; color: {$textMuted}; text-align: center;">
        <div>{$footerText}</div>
        <div style="margin-top: 6px;">
            <a href="{$siteUrl}" target="_blank" style="color: {$textMuted}; text-decoration: underline;">{$siteName}</a>
        </div>
        {$unsubHtml}
    </td>
</tr>
HTML;
    }
}
