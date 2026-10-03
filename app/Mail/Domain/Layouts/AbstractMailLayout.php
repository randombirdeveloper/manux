<?php

declare(strict_types=1);

namespace App\Mail\Domain\Layouts;

use App\Mail\Domain\Contracts\MailLayoutInterface;
use App\Mail\Domain\ValueObjects\MailContext;

abstract class AbstractMailLayout implements MailLayoutInterface
{
    public function render(MailContext $context, string $contentHtml): string
    {
        $branding = $context->branding;
        $customStyles = $this->getCustomStyles($context);
        $headerHtml = $this->renderHeader($context);
        $containerHtml = $this->renderContainer($context, $contentHtml);
        $footerHtml = $this->renderFooter($context);

        $bg = htmlspecialchars($branding->backgroundColor, ENT_QUOTES, 'UTF-8');
        $text = htmlspecialchars($branding->textColor, ENT_QUOTES, 'UTF-8');
        $siteName = htmlspecialchars($branding->siteName, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html lang="{$context->locale}" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="x-apple-disable-message-reformatting">
    <title>{$siteName}</title>
    <style>
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { -ms-interpolation-mode: bicubic; border: 0; height: auto; line-height: 100%; outline: none; text-decoration: none; }
        body { margin: 0; padding: 0; width: 100% !important; height: 100% !important; background-color: {$bg}; color: {$text}; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; }
        .mail-wrapper { width: 100%; background-color: {$bg}; }
        .mail-table { width: 100%; max-width: 600px; margin: 0 auto; }
        a { color: inherit; text-decoration: none; }
        {$customStyles}
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: {$bg}; color: {$text};">
    <table border="0" cellpadding="0" cellspacing="0" width="100%" class="mail-wrapper" style="background-color: {$bg};">
        <tr>
            <td align="center" style="padding: 24px 12px;">
                <table border="0" cellpadding="0" cellspacing="0" width="100%" class="mail-table" style="max-width: 600px;">
                    {$headerHtml}
                    {$containerHtml}
                    {$footerHtml}
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }

    protected function renderHeader(MailContext $context): string
    {
        $branding = $context->branding;
        $siteName = htmlspecialchars($branding->siteName, ENT_QUOTES, 'UTF-8');
        $siteUrl = htmlspecialchars($branding->siteUrl, ENT_QUOTES, 'UTF-8');
        $logoUrl = $branding->logoUrl ? htmlspecialchars($branding->logoUrl, ENT_QUOTES, 'UTF-8') : null;
        $primary = htmlspecialchars($branding->primaryColor, ENT_QUOTES, 'UTF-8');
        $text = htmlspecialchars($branding->textColor, ENT_QUOTES, 'UTF-8');

        $brandContent = $logoUrl
            ? "<img src=\"{$logoUrl}\" alt=\"{$siteName}\" style=\"max-height: 40px; width: auto; display: inline-block; vertical-align: middle; border: 0;\">"
            : "<span style=\"font-size: 20px; font-weight: 700; color: {$text}; letter-spacing: -0.02em;\">{$siteName}</span>";

        return <<<HTML
<tr>
    <td align="center" style="padding: 12px 0 20px 0;">
        <a href="{$siteUrl}" target="_blank" style="text-decoration: none; display: inline-block;">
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
    <td style="background-color: {$surface}; border: 1px solid {$border}; border-radius: 8px; padding: 32px 28px; color: {$text}; font-size: 15px; line-height: 1.6;">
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
    <td align="center" style="padding: 24px 12px 0 12px; font-size: 12px; line-height: 1.5; color: {$textMuted}; text-align: center;">
        <div>{$footerText}</div>
        <div style="margin-top: 8px;">
            <a href="{$siteUrl}" target="_blank" style="color: {$textMuted}; text-decoration: underline;">{$siteName}</a>
        </div>
    </td>
</tr>
HTML;
    }

    protected function getCustomStyles(MailContext $context): string
    {
        return '';
    }

    public function getCapabilities(): array
    {
        return [
            'supports_header_image' => true,
            'supports_card_mode' => true,
            'supports_custom_branding' => true,
        ];
    }
}
