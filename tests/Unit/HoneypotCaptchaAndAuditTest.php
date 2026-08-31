<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Security\AuditLogger;
use App\Security\CaptchaVerifier;
use App\Security\HoneypotProtection;
use App\Application\Data\HttpResponse;
use Tests\Fixtures\HttpClientFake;

class HoneypotCaptchaAndAuditTest extends TestCase
{
    public function testHoneypotProtection(): void
    {
        $hp = new HoneypotProtection('my_name_field', '_form_time', 2);
        $fieldsHtml = $hp->generateFormFields();

        $this->assertTrue(str_contains($fieldsHtml, 'name="my_name_field"'), 'Form fields should contain honeypot input name');

        
        $this->assertTrue($hp->isSpam(['my_name_field' => 'I am bot']) === true, 'Filled honeypot input should be flagged as spam');

        
        $this->assertTrue($hp->isSpam(['my_name_field' => '', '_form_time' => time()]) === true, 'Submission faster than minimum seconds should be flagged as spam');

        
        $this->assertTrue($hp->isSpam(['my_name_field' => '', '_form_time' => time() - 3]) === false, 'Valid submission should pass');
    }

    public function testCaptchaVerifier(): void
    {
        $validClient = new HttpClientFake(new HttpResponse(200, '{"success":true}'));
        $invalidClient = new HttpClientFake(new HttpResponse(200, '{"success":false}'));
        $verifier = new CaptchaVerifier('test-captcha-secret', 'https://captcha.example.test/siteverify', $validClient);
        $invalidVerifier = new CaptchaVerifier('test-captcha-secret', 'https://captcha.example.test/siteverify', $invalidClient);
        $this->assertTrue($verifier->verify('valid-captcha-token') === true, 'Valid token should pass verification');
        $this->assertTrue($invalidVerifier->verify('invalid-captcha-token') === false, 'Invalid token should fail verification');
        $this->assertTrue($verifier->verify(null) === false, 'Null token should fail verification');
        $this->assertStringContainsString('response=valid-captcha-token', $validClient->requests[0]['body']);
    }

    public function testAuditLogger(): void
    {
        $logger = new AuditLogger();
        $log = $logger->log('USER_ROLE_CHANGED', 1, ['target_user' => 10, 'new_role' => 'admin'], '192.168.1.100');

        $this->assertTrue($log->action === 'USER_ROLE_CHANGED', 'Audit log action should match');
        $this->assertTrue($log->user_id === 1, 'Audit log user_id should match');
        $this->assertTrue($log->ip_address === '192.168.1.100', 'Audit log IP should match');
    }
}
