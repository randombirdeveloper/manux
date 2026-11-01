<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Validation\Rules\AlphaNumericRule;
use App\Validation\Rules\AlphaRule;
use App\Validation\Rules\BooleanRule;
use App\Validation\Rules\ConfirmedRule;
use App\Validation\Rules\DateRule;
use App\Validation\Rules\ExistsRule;
use App\Validation\Rules\FileRule;
use App\Validation\Rules\ImageRule;
use App\Validation\Rules\InRule;
use App\Validation\Rules\IpRule;
use App\Validation\Rules\JsonRule;
use App\Validation\Rules\MaxRule;
use App\Validation\Rules\MinRule;
use App\Validation\Rules\NumericRule;
use App\Validation\Rules\RegexRule;
use App\Validation\Rules\UniqueRule;
use App\Validation\Rules\UrlRule;

class ValidationRulesExhaustiveTest extends TestCase
{
    public function testAlphaNumericRule(): void
    {
        $rule = new AlphaNumericRule();
        $this->assertTrue($rule->validate('field', null));
        $this->assertTrue($rule->validate('field', ''));
        $this->assertTrue($rule->validate('field', 'ValidString123_'));
        $this->assertFalse($rule->validate('field', 'Invalid-String!@#'));
        $this->assertNotEmpty($rule->message('field'));
    }

    public function testAlphaRule(): void
    {
        $rule = new AlphaRule();
        $this->assertTrue($rule->validate('field', null));
        $this->assertTrue($rule->validate('field', 'OnlyLetters'));
        $this->assertFalse($rule->validate('field', 'LettersAnd123'));
        $this->assertNotEmpty($rule->message('field'));
    }

    public function testBooleanRule(): void
    {
        $rule = new BooleanRule();
        $this->assertTrue($rule->validate('field', null));
        $this->assertTrue($rule->validate('field', true));
        $this->assertTrue($rule->validate('field', false));
        $this->assertTrue($rule->validate('field', 1));
        $this->assertTrue($rule->validate('field', 0));
        $this->assertTrue($rule->validate('field', '1'));
        $this->assertTrue($rule->validate('field', '0'));
        $this->assertTrue($rule->validate('field', 'true'));
        $this->assertTrue($rule->validate('field', 'false'));
        $this->assertFalse($rule->validate('field', 'invalid_bool'));
        $this->assertNotEmpty($rule->message('field'));
    }

    public function testConfirmedRule(): void
    {
        $rule = new ConfirmedRule();
        $data = ['password' => 'secret123', 'password_confirmation' => 'secret123'];
        $this->assertTrue($rule->validate('password', 'secret123', [], $data));

        $invalidData = ['password' => 'secret123', 'password_confirmation' => 'mismatch'];
        $this->assertFalse($rule->validate('password', 'secret123', [], $invalidData));
        $this->assertNotEmpty($rule->message('password'));
    }

    public function testDateRule(): void
    {
        $rule = new DateRule();
        $this->assertTrue($rule->validate('field', null));
        $this->assertTrue($rule->validate('field', '2026-08-26'));
        $this->assertTrue($rule->validate('field', '2026-08-26 12:00:00'));
        $this->assertFalse($rule->validate('field', 'not-a-date'));
        $this->assertNotEmpty($rule->message('field'));
    }

    public function testExistsRule(): void
    {
        $rule = new ExistsRule();
        $this->assertTrue($rule->validate('field', null));
        $this->assertTrue($rule->validate('field', ''));
        $this->assertIsBool($rule->validate('user_id', 1, ['users', 'id']));
        $this->assertNotEmpty($rule->message('user_id'));
    }

    public function testFileRule(): void
    {
        $rule = new FileRule();
        $this->assertTrue($rule->validate('field', null));
        $this->assertTrue($rule->validate('avatar', 'filename.pdf'));
        $this->assertFalse($rule->validate('avatar', ['not' => 'string']));
        $this->assertNotEmpty($rule->message('avatar'));
    }

    public function testImageRule(): void
    {
        $rule = new ImageRule();
        $this->assertTrue($rule->validate('field', null));
        $this->assertTrue($rule->validate('avatar', 'photo.png'));
        $this->assertTrue($rule->validate('avatar', 'photo.jpg'));
        $this->assertFalse($rule->validate('avatar', 'doc.pdf'));
        $this->assertNotEmpty($rule->message('avatar'));
    }

    public function testInRule(): void
    {
        $rule = new InRule();
        $this->assertTrue($rule->validate('role', null));
        $this->assertTrue($rule->validate('role', 'admin', ['admin', 'user', 'guest']));
        $this->assertFalse($rule->validate('role', 'superman', ['admin', 'user', 'guest']));
        $this->assertNotEmpty($rule->message('role'));
    }

    public function testIpRule(): void
    {
        $rule = new IpRule();
        $this->assertTrue($rule->validate('ip', null));
        $this->assertTrue($rule->validate('ip', '127.0.0.1'));
        $this->assertTrue($rule->validate('ip', '::1'));
        $this->assertFalse($rule->validate('ip', '999.999.999.999'));
        $this->assertNotEmpty($rule->message('ip'));
    }

    public function testJsonRule(): void
    {
        $rule = new JsonRule();
        $this->assertTrue($rule->validate('payload', null));
        $this->assertTrue($rule->validate('payload', '{"key": "value"}'));
        $this->assertTrue($rule->validate('payload', '[1, 2, 3]'));
        $this->assertFalse($rule->validate('payload', '{invalid json}'));
        $this->assertNotEmpty($rule->message('payload'));
    }

    public function testMaxRule(): void
    {
        $rule = new MaxRule();
        $this->assertTrue($rule->validate('title', 'short', ['10']));
        $this->assertFalse($rule->validate('title', 'this string is too long', ['10']));
        $this->assertTrue($rule->validate('age', 18, ['100']));
        $this->assertFalse($rule->validate('age', 105, ['100']));
        $this->assertNotEmpty($rule->message('title'));
    }

    public function testMinRule(): void
    {
        $rule = new MinRule();
        $this->assertTrue($rule->validate('title', 'long enough string', ['5']));
        $this->assertFalse($rule->validate('title', 'tiny', ['5']));
        $this->assertTrue($rule->validate('age', 21, ['18']));
        $this->assertFalse($rule->validate('age', 15, ['18']));
        $this->assertNotEmpty($rule->message('title'));
    }

    public function testNumericRule(): void
    {
        $rule = new NumericRule();
        $this->assertTrue($rule->validate('count', null));
        $this->assertTrue($rule->validate('count', 123));
        $this->assertTrue($rule->validate('count', '123.45'));
        $this->assertFalse($rule->validate('count', 'abc'));
        $this->assertNotEmpty($rule->message('count'));
    }

    public function testRegexRule(): void
    {
        $rule = new RegexRule();
        $this->assertTrue($rule->validate('code', null));
        $this->assertTrue($rule->validate('code', 'ABC-123', ['/^[A-Z]{3}-\d{3}$/']));
        $this->assertFalse($rule->validate('code', '123-ABC', ['/^[A-Z]{3}-\d{3}$/']));
        $this->assertNotEmpty($rule->message('code'));
    }

    public function testUniqueRule(): void
    {
        $rule = new UniqueRule();
        $this->assertTrue($rule->validate('email', null));
        $this->assertTrue($rule->validate('email', ''));
        $this->assertIsBool($rule->validate('email', 'test@example.com', ['users', 'email']));
        $this->assertNotEmpty($rule->message('email'));
    }

    public function testUrlRule(): void
    {
        $rule = new UrlRule();
        $this->assertTrue($rule->validate('website', null));
        $this->assertTrue($rule->validate('website', 'https://example.com'));
        $this->assertTrue($rule->validate('website', 'http://forum.local/path?q=1'));
        $this->assertFalse($rule->validate('website', 'not-a-url'));
        $this->assertNotEmpty($rule->message('website'));
    }

    public function testValidatorAndFormRequestIntegration(): void
    {
        $validator = new \App\Validation\Validator();
        $errors = $validator->validate([
            'username' => 'john_doe',
            'email' => 'john@example.com',
            'age' => '25',
            'website' => 'https://john.dev',
        ], [
            'username' => 'required|min:3|max:20',
            'email' => 'required|email',
            'age' => 'numeric|min:18',
            'website' => 'url',
        ]);
        $this->assertEmpty($errors);

        $failErrors = $validator->validate([
            'username' => 'jo',
            'email' => 'invalid-email',
            'age' => '15',
        ], [
            'username' => 'required|min:3',
            'email' => 'required|email',
            'age' => 'numeric|min:18',
        ]);
        $this->assertCount(3, $failErrors);

        $formRequest = new class () extends \App\Validation\FormRequest {
            public function rules(): array
            {
                return [
                    'email' => 'required|email',
                    'password' => 'required|min:6|confirmed',
                    'age' => 'numeric',
                    'role' => 'in:admin,moderator,member',
                ];
            }
        };
        $payload = [
            'email' => 'test@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'age' => '25',
            'role' => 'member',
        ];
        $request = (new \App\Http\Psr7Request('POST', '/users', [], (string)json_encode($payload), '1.1', ['Content-Type' => 'application/json']))
            ->withParsedBody($payload);

        $this->assertTrue($formRequest->validateRequest($request));
        $this->assertCount(4, $formRequest->getValidated());
    }
}
