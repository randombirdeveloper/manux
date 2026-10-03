<?php

declare(strict_types=1);

namespace App\Mail\Domain\Layouts;

use App\Mail\Domain\ValueObjects\MailContext;

final class CardLayout extends AbstractMailLayout
{
    public function getIdentifier(): string
    {
        return 'card';
    }

    public function getName(): string
    {
        return __('mail_templates.layouts.card.name');
    }

    public function getDescription(): string
    {
        return __('mail_templates.layouts.card.description');
    }

    protected function renderHeader(MailContext $context): string
    {
        $branding = $context->branding;
        $siteName = htmlspecialchars($branding->siteName, ENT_QUOTES, 'UTF-8');
        $siteUrl = htmlspecialchars($branding->siteUrl, ENT_QUOTES, 'UTF-8');
        $logoUrl = $branding->logoUrl ? htmlspecialchars($branding->logoUrl, ENT_QUOTES, 'UTF-8') : null;
        $text = htmlspecialchars($branding->textColor, ENT_QUOTES, 'UTF-8');

        $brandContent = $logoUrl
            ? "<img src=\"{$logoUrl}\" alt=\"{$siteName}\" style=\"max-height: 38px; width: auto; display: inline-block; vertical-align: middle; border: 0;\">"
            : "<span style=\"font-size: 19px; font-weight: 700; color: {$text};\">{$siteName}</span>";

        return <<<HTML
<tr>
    <td align="center" style="padding: 16px 0 24px 0;">
        <a href="{$siteUrl}" target="_blank" style="text-decoration: none;">
            {$brandContent}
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
    <td style="background-color: {$surface}; border: 1px solid {$border}; border-radius: 12px; box-shadow: 0 4px 16px rgba(0, 0, 0, 0.25); padding: 36px 32px; color: {$text}; font-size: 15px; line-height: 1.6;">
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
        $footerText = htmlspecialchars($branding->footerText !== '' ? $branding->footerText : "© " . date('Y') . " {$siteName}. " . __('mail.footer_text', ['app_name' => $siteName]), ENT_QUOTES, 'UTF-8');

        return <<<HTML
<tr>
    <td align="center" style="padding: 24px 16px 8px 16px; font-size: 12px; line-height: 1.5; color: {$textMuted}; text-align: center;">
        <div>{$footerText}</div>
    </td>
</tr>
HTML;
    }
}
