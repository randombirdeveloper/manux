<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Http\Psr7Request;
use App\Validation\FormRequest;
use App\Validation\Validator;

class SampleCreateUserRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => 'required|email',
            'password' => 'required|min:6|confirmed',
            'age' => 'numeric',
            'role' => 'in:admin,moderator,member',
        ];
    }
}

class ValidationRulesAndFormRequestTest extends TestCase
{
    public function testValidationRuleEngine(): void
    {
        $validator = new Validator();

        $errors = $validator->validate([
            'email' => 'invalid-email',
            'password' => '12345',
            'password_confirmation' => '123456',
            'age' => 'not-a-number',
            'role' => 'supergod',
        ], [
            'email' => 'email',
            'password' => 'confirmed',
            'age' => 'numeric',
            'role' => 'in:admin,moderator,member',
        ]);

        assert(isset($errors['email']), 'Email error should be set');
        assert(isset($errors['password']), 'Password confirmation error should be set');
        assert(isset($errors['age']), 'Age numeric error should be set');
        assert(isset($errors['role']), 'Role in error should be set');
    }

    public function testFormRequestValidationFlow(): void
    {
        $formRequest = new SampleCreateUserRequest();
        $request = new Psr7Request('POST', '/users', [], json_encode([
            'email' => 'test@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'age' => '25',
            'role' => 'member',
        ]), '1.1', ['Content-Type' => 'application/json']);

        $request = $request->withParsedBody([
            'email' => 'test@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'age' => '25',
            'role' => 'member',
        ]);

        $passed = $formRequest->validateRequest($request);
        assert($passed === true, 'FormRequest validation should pass with valid data');
        assert(count($formRequest->getValidated()) === 4, 'Validated array should contain 4 fields');
    }
}
