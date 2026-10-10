<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use App\Security\HoneypotProtection;
use PHPUnit\Framework\TestCase;

class HoneypotProtectionTest extends TestCase
{
    private HoneypotProtection $honeypot;

    protected function setUp(): void
    {
        $this->honeypot = new HoneypotProtection('test_honey', '_test_time', '_test_sig', 2, 3600, 'test-secret-key');
    }

    public function testGenerateFormFieldsProducesValidInputs(): void
    {
        $html = $this->honeypot->generateFormFields();
        $this->assertStringContainsString('name="test_honey"', $html);
        $this->assertStringContainsString('name="_test_time"', $html);
        $this->assertStringContainsString('name="_test_sig"', $html);
    }

    public function testSpamDetectionWhenHoneyFieldFilled(): void
    {
        $data = [
            'test_honey' => 'bot-value',
            '_test_time' => (string)(time() - 10),
            '_test_sig' => hash_hmac('sha256', (string)(time() - 10), 'test-secret-key'),
        ];

        $this->assertTrue($this->honeypot->isSpam($data));
    }

    public function testSpamDetectionWhenSubmittedTooQuickly(): void
    {
        $time = time();
        $data = [
            'test_honey' => '',
            '_test_time' => (string)$time,
            '_test_sig' => hash_hmac('sha256', (string)$time, 'test-secret-key'),
        ];

        $this->assertTrue($this->honeypot->isSpam($data));
    }

    public function testSpamDetectionWhenSignatureInvalid(): void
    {
        $time = time() - 10;
        $data = [
            'test_honey' => '',
            '_test_time' => (string)$time,
            '_test_sig' => 'invalid-forged-signature',
        ];

        $this->assertTrue($this->honeypot->isSpam($data));
    }

    public function testValidSubmissionPasses(): void
    {
        $time = time() - 5;
        $data = [
            'test_honey' => '',
            '_test_time' => (string)$time,
            '_test_sig' => hash_hmac('sha256', (string)$time, 'test-secret-key'),
        ];

        $this->assertFalse($this->honeypot->isSpam($data));
    }
}
