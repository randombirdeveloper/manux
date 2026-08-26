<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\User;
use App\Validation\Validator;

class ValidationRulesExpandedTest extends TestCase
{
    private Validator $validator;
    private EntityManager $em;

    public function setUp(): void
    {
        $conn = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $this->em = new EntityManager($conn);
        $runner = new MigrationRunner($conn);
        $runner->runUp();

        $user = new User();
        $user->username = 'existinguser';
        $user->email = 'existing@local.com';
        $user->password_hash = '123';
        $this->em->save($user);

        $this->validator = new Validator($this->em);
    }

    public function testExpandedValidationRules(): void
    {
        $this->setUp();

        $data = [
            'website' => 'https://example.com',
            'code' => 'ABC_123',
            'is_admin' => 'true',
            'birthdate' => '1995-05-15',
            'email' => 'new@local.com',
            'existing_user' => 1,
            'age' => 25,
            'bio' => 'Short bio',
            'name' => 'John',
            'username' => 'john_doe',
            'avatar' => 'photo.jpg',
            'document' => 'file.pdf',
            'settings' => '{"theme":"dark"}',
            'ip' => '192.168.1.1',
        ];

        $rules = [
            'website' => 'url',
            'code' => 'regex:/^[A-Z_0-9]+$/',
            'is_admin' => 'boolean',
            'birthdate' => 'date',
            'email' => 'unique:users,email',
            'existing_user' => 'exists:users,id',
            'age' => 'numeric|min:18|max:100',
            'bio' => 'min:3|max:500',
            'name' => 'alpha',
            'username' => 'alpha_numeric',
            'avatar' => 'image',
            'document' => 'file',
            'settings' => 'json',
            'ip' => 'ip',
        ];

        $errors = $this->validator->validate($data, $rules);
        assert(empty($errors), 'Validation should pass for valid inputs, got: ' . json_encode($errors));

        // Invalid inputs
        $invalidData = [
            'website' => 'not-a-url',
            'is_admin' => 'invalid-bool',
            'email' => 'existing@local.com', // Duplicate email
            'age' => 15, // Below min 18
            'ip' => '999.999.999.999',
        ];

        $invalidErrors = $this->validator->validate($invalidData, $rules);
        assert(isset($invalidErrors['website']), 'Invalid URL should trigger error');
        assert(isset($invalidErrors['is_admin']), 'Invalid boolean should trigger error');
        assert(isset($invalidErrors['email']), 'Duplicate email should trigger unique error');
        assert(isset($invalidErrors['age']), 'Age 15 should trigger min error');
        assert(isset($invalidErrors['ip']), 'Invalid IP should trigger ip error');
    }
}
