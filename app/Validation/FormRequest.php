<?php

declare(strict_types=1);

namespace App\Validation;

use Psr\Http\Message\ServerRequestInterface;

abstract class FormRequest
{
    private Validator $validator;
    private array $validatedData = [];
    private array $errors = [];

    public function __construct(?Validator $validator = null)
    {
        $this->validator = $validator ?? new Validator();
    }

    abstract public function rules(): array;

    public function authorize(): bool
    {
        return true;
    }

    public function validateRequest(ServerRequestInterface $request): bool
    {
        if (!$this->authorize()) {
            $this->errors = ['_auth' => [__('messages.unauthorized')]];
            return false;
        }

        $data = (array)($request->getParsedBody() ?? []);
        if (empty($data)) {
            $data = $request->getQueryParams();
        }

        $this->errors = $this->validator->validate($data, $this->rules());
        if (empty($this->errors)) {
            $this->validatedData = array_intersect_key($data, $this->rules());
            return true;
        }

        return false;
    }

    public function getValidated(): array
    {
        return $this->validatedData;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}

