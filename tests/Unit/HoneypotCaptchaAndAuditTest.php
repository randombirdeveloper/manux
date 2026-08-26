<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Security\AuditLogger;
use App\Security\CaptchaVerifier;
use App\Security\HoneypotProtection;

class HoneypotCaptchaAndAuditTest extends TestCase
{
    public function testHoneypotProtection(): void
    {
        $hp = new HoneypotProtection('my_name_field', '_form_time', 2);
        $fieldsHtml = $hp->generateFormFields();

        assert(str_contains($fieldsHtml, 'name="my_name_field"'), 'Form fields should contain honeypot input name');

        // Bot filling hidden input
        assert($hp->isSpam(['my_name_field' => 'I am bot']) === true, 'Filled honeypot input should be flagged as spam');

        // Fast bot submitting within 0s
        assert($hp->isSpam(['my_name_field' => '', '_form_time' => time()]) === true, 'Submission faster than minimum seconds should be flagged as spam');

        // Normal human submit after 3s
        assert($hp->isSpam(['my_name_field' => '', '_form_time' => time() - 3]) === false, 'Valid submission should pass');
    }

    public function testCaptchaVerifier(): void
    {
        $verifier = new CaptchaVerifier();
        assert($verifier->verify('valid_captcha_token') === true, 'Valid token should pass verification');
        assert($verifier->verify('invalid_captcha_token') === false, 'Invalid token should fail verification');
        assert($verifier->verify(null) === false, 'Null token should fail verification');
    }

    public function testAuditLogger(): void
    {
        $logger = new AuditLogger();
        $log = $logger->log('USER_ROLE_CHANGED', 1, ['target_user' => 10, 'new_role' => 'admin'], '192.168.1.100');

        assert($log->action === 'USER_ROLE_CHANGED', 'Audit log action should match');
        assert($log->user_id === 1, 'Audit log user_id should match');
        assert($log->ip_address === '192.168.1.100', 'Audit log IP should match');
    }
}
