<?php

declare(strict_types=1);

namespace App\Cqrs\Validation;

use App\Exceptions\ValidationException;
use App\I18n\Translator;
use App\Shared\Application\Bus\CommandInterface;

final class CommandValidator
{
    private Translator $translator;

    public function __construct(?Translator $translator = null)
    {
        $this->translator = $translator ?? new Translator();
    }

    public function validate(CommandInterface $command, array $rules): void
    {
        $errors = $this->check($command, $rules);

        if (!empty($errors)) {
            $msg = $this->translator->trans('errors.validation_failed');
            throw new ValidationException($errors, $msg);
        }
    }

    public function check(CommandInterface $command, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleList) {
            $value = $this->getFieldValue($command, $field);
            $fieldRules = is_array($ruleList) ? $ruleList : explode('|', (string)$ruleList);

            foreach ($fieldRules as $rule) {
                $rule = trim($rule);
                if ($rule === '') {
                    continue;
                }

                $error = $this->validateRule($field, $value, $rule);
                if ($error !== null) {
                    $errors[$field][] = $error;
                }
            }
        }

        return $errors;
    }

    private function getFieldValue(CommandInterface $command, string $field): mixed
    {
        $getter = 'get' . str_replace(' ', '', ucwords(str_replace(['_', '-'], ' ', $field)));
        if (method_exists($command, $getter)) {
            return $command->$getter();
        }

        if (property_exists($command, $field)) {
            return $command->$field;
        }

        return null;
    }

    private function validateRule(string $field, mixed $value, string $rule): ?string
    {
        if ($rule === 'required') {
            if ($value === null || $value === '' || (is_array($value) && empty($value))) {
                return $this->translator->trans('validation.required', ['field' => $field]);
            }
        }

        if (str_starts_with($rule, 'min:')) {
            $min = (int)substr($rule, 4);
            if (is_string($value) && mb_strlen($value) < $min) {
                return $this->translator->trans('validation.min', ['field' => $field, 'min' => (string)$min]);
            }
            if (is_numeric($value) && (float)$value < $min) {
                return $this->translator->trans('validation.min', ['field' => $field, 'min' => (string)$min]);
            }
        }

        if (str_starts_with($rule, 'max:')) {
            $max = (int)substr($rule, 4);
            if (is_string($value) && mb_strlen($value) > $max) {
                return $this->translator->trans('validation.max', ['field' => $field, 'max' => (string)$max]);
            }
            if (is_numeric($value) && (float)$value > $max) {
                return $this->translator->trans('validation.max', ['field' => $field, 'max' => (string)$max]);
            }
        }

        if ($rule === 'email' && $value !== null && $value !== '') {
            if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                return $this->translator->trans('validation.email', ['field' => $field]);
            }
        }

        if ($rule === 'integer' && $value !== null && $value !== '') {
            if (!filter_var($value, FILTER_VALIDATE_INT)) {
                return $this->translator->trans('validation.numeric', ['field' => $field]);
            }
        }

        return null;
    }
}
