<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Validation\Rules\AlphaNumericRule;
use App\Validation\Rules\AlphaRule;
use App\Validation\Rules\BooleanRule;
use App\Validation\Rules\ConfirmedRule;
use App\Validation\Rules\DateRule;
use App\Validation\Rules\FileRule;
use App\Validation\Rules\ImageRule;
use App\Validation\Rules\InRule;
use App\Validation\Rules\IpRule;
use App\Validation\Rules\JsonRule;
use App\Validation\Rules\MaxRule;
use App\Validation\Rules\MinRule;
use App\Validation\Rules\NumericRule;
use App\Validation\Rules\RegexRule;
use App\Validation\Rules\UrlRule;
use App\Validation\Validator;
use PHPUnit\Framework\TestCase;

class ValidationRulesDeepExhaustiveTest extends TestCase
{
    private Validator $validator;

    protected function setUp(): void
    {
        $this->validator = new Validator();
    }

    public function testAlphaNumericRuleEdgeCases(): void
    {
        $rule = new AlphaNumericRule();
        $this->assertTrue($rule->validate('username', 'User123', [], []));
        $this->assertTrue($rule->validate('username', null, [], []));
        $this->assertFalse($rule->validate('username', 'User_123!', [], []));
        $this->assertFalse($rule->validate('username', 'User 123', [], []));
    }

    public function testAlphaRuleEdgeCases(): void
    {
        $rule = new AlphaRule();
        $this->assertTrue($rule->validate('name', 'John', [], []));
        $this->assertTrue($rule->validate('name', null, [], []));
        $this->assertFalse($rule->validate('name', 'John123', [], []));
        $this->assertFalse($rule->validate('name', 'John Doe', [], []));
    }

    public function testBooleanRuleEdgeCases(): void
    {
        $rule = new BooleanRule();
        $this->assertTrue($rule->validate('is_active', true, [], []));
        $this->assertTrue($rule->validate('is_active', false, [], []));
        $this->assertTrue($rule->validate('is_active', 1, [], []));
        $this->assertTrue($rule->validate('is_active', 0, [], []));
        $this->assertTrue($rule->validate('is_active', '1', [], []));
        $this->assertTrue($rule->validate('is_active', '0', [], []));
        $this->assertTrue($rule->validate('is_active', 'true', [], []));
        $this->assertTrue($rule->validate('is_active', 'false', [], []));
        $this->assertTrue($rule->validate('is_active', null, [], []));

        $this->assertFalse($rule->validate('is_active', 'yes', [], []));
        $this->assertFalse($rule->validate('is_active', 123, [], []));
    }

    public function testConfirmedRuleEdgeCases(): void
    {
        $rule = new ConfirmedRule();
        $dataValid = ['password' => 'secret123', 'password_confirmation' => 'secret123'];
        $dataInvalid = ['password' => 'secret123', 'password_confirmation' => 'wrongpass'];

        $this->assertTrue($rule->validate('password', 'secret123', [], $dataValid));
        $this->assertFalse($rule->validate('password', 'secret123', [], $dataInvalid));
    }

    public function testDateRuleEdgeCases(): void
    {
        $rule = new DateRule();
        $this->assertTrue($rule->validate('dob', '2026-08-26', [], []));
        $this->assertTrue($rule->validate('dob', '2026-12-31 23:59:59', [], []));
        $this->assertTrue($rule->validate('dob', null, [], []));

        $this->assertFalse($rule->validate('dob', 'not-a-valid-date-string', [], []));
    }

    public function testInRuleEdgeCases(): void
    {
        $rule = new InRule();
        $params = ['admin', 'moderator', 'user'];

        $this->assertTrue($rule->validate('role', 'admin', $params, []));
        $this->assertTrue($rule->validate('role', 'user', $params, []));
        $this->assertTrue($rule->validate('role', null, $params, []));

        $this->assertFalse($rule->validate('role', 'guest', $params, []));
        $this->assertFalse($rule->validate('role', 'ADMIN', $params, []));
    }

    public function testIpRuleEdgeCases(): void
    {
        $rule = new IpRule();
        $this->assertTrue($rule->validate('ip', '127.0.0.1', [], []));
        $this->assertTrue($rule->validate('ip', '192.168.1.1', [], []));
        $this->assertTrue($rule->validate('ip', '::1', [], []));
        $this->assertTrue($rule->validate('ip', null, [], []));

        $this->assertFalse($rule->validate('ip', '256.256.256.256', [], []));
        $this->assertFalse($rule->validate('ip', 'invalid_ip', [], []));
    }

    public function testJsonRuleEdgeCases(): void
    {
        $rule = new JsonRule();
        $this->assertTrue($rule->validate('data', '{"key":"value"}', [], []));
        $this->assertTrue($rule->validate('data', '[1, 2, 3]', [], []));
        $this->assertTrue($rule->validate('data', null, [], []));

        $this->assertFalse($rule->validate('data', '{malformed_json', [], []));
        $this->assertFalse($rule->validate('data', 'plain string', [], []));
    }

    public function testMaxRuleEdgeCases(): void
    {
        $rule = new MaxRule();
        $this->assertTrue($rule->validate('age', 18, ['20'], []));
        $this->assertTrue($rule->validate('title', 'short', ['10'], []));
        $this->assertTrue($rule->validate('title', null, ['10'], []));

        $this->assertFalse($rule->validate('age', 25, ['20'], []));
        $this->assertFalse($rule->validate('title', 'this string is too long', ['10'], []));
    }

    public function testMinRuleEdgeCases(): void
    {
        $rule = new MinRule();
        $this->assertTrue($rule->validate('age', 21, ['18'], []));
        $this->assertTrue($rule->validate('title', 'sufficiently long', ['5'], []));
        $this->assertTrue($rule->validate('title', null, ['5'], []));

        $this->assertFalse($rule->validate('age', 15, ['18'], []));
        $this->assertFalse($rule->validate('title', 'tin', ['5'], []));
    }

    public function testNumericRuleEdgeCases(): void
    {
        $rule = new NumericRule();
        $this->assertTrue($rule->validate('amount', 100, [], []));
        $this->assertTrue($rule->validate('amount', 99.95, [], []));
        $this->assertTrue($rule->validate('amount', '123.45', [], []));
        $this->assertTrue($rule->validate('amount', '-50', [], []));
        $this->assertTrue($rule->validate('amount', null, [], []));

        $this->assertFalse($rule->validate('amount', 'abc123', [], []));
    }

    public function testRegexRuleEdgeCases(): void
    {
        $rule = new RegexRule();
        $pattern = ['/^[A-Z]{3}-\d{3}$/'];

        $this->assertTrue($rule->validate('code', 'ABC-123', $pattern, []));
        $this->assertTrue($rule->validate('code', null, $pattern, []));

        $this->assertFalse($rule->validate('code', 'abc-123', $pattern, []));
        $this->assertFalse($rule->validate('code', 'ABCD-123', $pattern, []));
    }

    public function testUrlRuleEdgeCases(): void
    {
        $rule = new UrlRule();
        $this->assertTrue($rule->validate('website', 'https://example.com', [], []));
        $this->assertTrue($rule->validate('website', 'http://localhost:8080/path', [], []));
        $this->assertTrue($rule->validate('website', null, [], []));

        $this->assertFalse($rule->validate('website', 'not_a_valid_url', [], []));
    }

    public function testValidatorMultipleRulesValidation(): void
    {
        $data = [
            'username' => 'john_doe',
            'email' => 'john@example.com',
            'age' => '25',
            'website' => 'https://john.dev',
        ];

        $rules = [
            'username' => 'required|min:3|max:20',
            'email' => 'required|email',
            'age' => 'numeric|min:18',
            'website' => 'url',
        ];

        $errors = $this->validator->validate($data, $rules);
        $this->assertEmpty($errors);
    }

    public function testValidatorFailureAccumulation(): void
    {
        $data = [
            'username' => 'jo',
            'email' => 'invalid-email',
            'age' => '15',
        ];

        $rules = [
            'username' => 'required|min:3',
            'email' => 'required|email',
            'age' => 'numeric|min:18',
        ];

        $errors = $this->validator->validate($data, $rules);
        $this->assertCount(3, $errors);
        $this->assertArrayHasKey('username', $errors);
        $this->assertArrayHasKey('email', $errors);
        $this->assertArrayHasKey('age', $errors);
    }
}
