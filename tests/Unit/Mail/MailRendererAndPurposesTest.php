<?php

declare(strict_types=1);

namespace Tests\Unit\Mail;

use App\Mail\Application\Services\MailAutoDiscoverer;
use App\Mail\Application\Services\MailBrandingResolver;
use App\Mail\Application\Services\MailRegistry;
use App\Mail\Application\Services\MailRenderer;
use App\Mail\Domain\ValueObjects\MailRenderRequest;
use PHPUnit\Framework\TestCase;

final class MailRendererAndPurposesTest extends TestCase
{
    private MailRegistry $registry;
    private MailRenderer $renderer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->registry = new MailRegistry();
        $discoverer = new MailAutoDiscoverer();
        $discoverer->discover($this->registry);

        $brandingResolver = new MailBrandingResolver();
        $this->renderer = new MailRenderer($this->registry, $brandingResolver);
    }

    public function testRendererInterpolatesVariablesInSubjectAndDocument(): void
    {
        $request = new MailRenderRequest(
            layoutId: 'minimal',
            document: [
                [
                    'id' => 'b1',
                    'type' => 'heading',
                    'props' => ['text' => 'Hello {{ username }}', 'level' => 'h1'],
                ],
                [
                    'id' => 'b2',
                    'type' => 'button',
                    'props' => ['text' => 'Reset Password', 'url' => '{{ reset_url }}'],
                ],
            ],
            purpose: 'password_reset',
            variables: [
                'username' => 'JohnDoe',
                'reset_url' => 'https://forum.test/reset?token=abc',
                'app_name' => 'DemoForum',
            ],
            locale: 'tr',
            tenantId: 'default',
            subject: 'Password Reset for {{ username }}'
        );

        $result = $this->renderer->render($request);

        self::assertSame('Password Reset for JohnDoe', $result->subject);
        self::assertStringContainsString('Hello JohnDoe', $result->htmlBody);
        self::assertStringContainsString('https://forum.test/reset?token=abc', $result->htmlBody);
        self::assertStringContainsString('Hello JohnDoe', $result->plainTextBody);
        self::assertStringContainsString('https://forum.test/reset?token=abc', $result->plainTextBody);
    }

    public function testRendererFallsBackToMinimalLayoutWhenUnknown(): void
    {
        $request = new MailRenderRequest(
            layoutId: 'completely_unknown_layout',
            document: [
                ['id' => 'b1', 'type' => 'rich_text', 'props' => ['content' => '<p>Fallback text</p>']],
            ],
            purpose: 'notification',
            variables: ['app_name' => 'Forum'],
            locale: 'en',
            tenantId: 'default'
        );

        $result = $this->renderer->render($request);

        self::assertStringContainsString('Fallback text', $result->htmlBody);
        self::assertStringContainsString('Fallback text', $result->plainTextBody);
    }

    public function testRendererRendersAllSevenPurposesInMultipleLocales(): void
    {
        $purposes = ['password_reset', 'email_verification', 'email_change', 'newsletter', 'notification', 'digest', 'mail_test'];
        $locales = ['tr', 'en', 'de'];

        foreach ($purposes as $purposeId) {
            $purpose = $this->registry->getPurpose($purposeId);
            self::assertNotNull($purpose);

            foreach ($locales as $locale) {
                $sampleData = $purpose->getSampleData($locale);
                $doc = $purpose->getDefaultDocument($locale);
                $subject = $purpose->getDefaultSubject($locale);
                $preheader = $purpose->getDefaultPreheader($locale);

                $request = new MailRenderRequest(
                    layoutId: $purpose->getDefaultLayoutId(),
                    document: $doc,
                    purpose: $purposeId,
                    variables: $sampleData,
                    locale: $locale,
                    tenantId: 'default',
                    subject: $subject,
                    preheader: $preheader
                );

                $rendered = $this->renderer->render($request);

                self::assertNotEmpty($rendered->subject, "Subject empty for {$purposeId} in {$locale}");
                self::assertNotEmpty($rendered->htmlBody, "HTML body empty for {$purposeId} in {$locale}");
                self::assertNotEmpty($rendered->plainTextBody, "Plain text empty for {$purposeId} in {$locale}");
                self::assertStringContainsString('<!DOCTYPE html>', $rendered->htmlBody);
            }
        }
    }
}
