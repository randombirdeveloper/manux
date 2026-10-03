<?php

declare(strict_types=1);

namespace App\Mail\Application\Services;

use App\Mail\Domain\Contracts\MailBrandingProviderInterface;
use App\Mail\Domain\Contracts\MailRendererInterface;
use App\Mail\Domain\ValueObjects\MailContext;
use App\Mail\Domain\ValueObjects\MailRenderRequest;
use App\Mail\Domain\ValueObjects\RenderedMail;

class MailRenderer implements MailRendererInterface
{
    public function __construct(
        private readonly MailRegistry $registry,
        private readonly MailBrandingProviderInterface $brandingProvider
    ) {
    }

    public function render(MailRenderRequest $request): RenderedMail
    {
        $branding = $this->brandingProvider->getBranding($request->tenantId);

        $context = new MailContext(
            tenantId: $request->tenantId,
            locale: $request->locale,
            branding: $branding,
            purpose: $request->purpose,
            variables: $request->variables,
            isPreview: $request->isPreview,
            isPlainText: false
        );

        $layout = $this->registry->getLayout($request->layoutId);

        $purposeObj = $this->registry->hasPurpose($request->purpose)
            ? $this->registry->getPurpose($request->purpose)
            : null;

        $subjectTemplate = $request->subject !== null && $request->subject !== ''
            ? $request->subject
            : ($purposeObj?->getDefaultSubject($request->locale) ?? '{{ app_name }}');
        $subject = $context->interpolate($subjectTemplate);

        $preheaderTemplate = $request->preheader ?? $purposeObj?->getDefaultPreheader($request->locale);
        $preheader = $preheaderTemplate !== null ? $context->interpolate($preheaderTemplate) : null;

        $blocksHtml = [];
        $blocksPlainText = [];

        foreach ($request->document as $blockItem) {
            if (!is_array($blockItem)) {
                continue;
            }

            $type = (string)($blockItem['type'] ?? '');
            $props = is_array($blockItem['props'] ?? null) ? $blockItem['props'] : [];

            if (!$this->registry->hasBlock($type)) {
                continue;
            }

            $block = $this->registry->getBlock($type);
            $blocksHtml[] = $block->render($props, $context);
            $blocksPlainText[] = $block->renderPlainText($props, $context);
        }

        $contentHtml = implode("\n", $blocksHtml);
        $plainTextContent = implode("", $blocksPlainText);

        $fullHtml = $layout->render($context, $contentHtml);

        if ($preheader !== null && $preheader !== '') {
            $preheaderEscaped = htmlspecialchars($preheader, ENT_QUOTES, 'UTF-8');
            $preheaderSnippet = <<<HTML
<div style="display: none; max-height: 0px; overflow: hidden; font-size: 1px; line-height: 1px; max-width: 0px; opacity: 0; mso-hide: all;">
    {$preheaderEscaped}
    &#847; &zwnj; &nbsp; &#8199; &shy; &#847; &zwnj; &nbsp; &#8199; &shy; &#847; &zwnj; &nbsp; &#8199; &shy;
</div>
HTML;
            $fullHtml = preg_replace('/<body([^>]*)>/i', "<body$1>\n{$preheaderSnippet}", $fullHtml, 1) ?? $fullHtml;
        }

        $plainTextBody = $subject . "\n" . str_repeat('=', max(4, mb_strlen($subject, 'UTF-8'))) . "\n\n";
        if ($preheader !== null && $preheader !== '') {
            $plainTextBody .= $preheader . "\n\n";
        }
        $plainTextBody .= $plainTextContent;
        $plainTextBody .= "\n---\n" . ($branding->footerText !== '' ? $branding->footerText : $branding->siteName);

        return new RenderedMail(
            subject: $subject,
            preheader: $preheader,
            htmlBody: $fullHtml,
            plainTextBody: $plainTextBody
        );
    }
}
