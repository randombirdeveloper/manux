<?php

declare(strict_types=1);

namespace App\Validation;

use App\Database\EntityManager;

use App\Validation\Rules\RuleInterface;
use App\Validation\Rules\ConfirmedRule;
use App\Validation\Rules\NumericRule;
use App\Validation\Rules\InRule;

class Validator
{
    private EntityManager $em;
    private array $customRules = [];

    public function __construct(?EntityManager $em = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->registerDefaultRules();
    }

    private function registerDefaultRules(): void
    {
        $this->customRules['confirmed'] = new ConfirmedRule();
        $this->customRules['numeric'] = new NumericRule();
        $this->customRules['in'] = new InRule();
    }

    public function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $value = $data[$field] ?? null;
            $ruleArray = is_array($ruleString) ? $ruleString : explode('|', $ruleString);

            foreach ($ruleArray as $rule) {
                $params = [];
                $ruleName = $rule;

                if (str_contains($rule, ':')) {
                    [$ruleName, $paramStr] = explode(':', $rule, 2);
                    $params = explode(',', $paramStr);
                }

                $error = $this->validateRule($field, $value, $ruleName, $params, $data);
                if ($error !== null) {
                    $errors[$field][] = $error;
                    break;
                }
            }
        }

        return $errors;
    }

    private function validateRule(string $field, mixed $value, string $ruleName, array $params, array $data): ?string
    {
        $attrName = ucfirst(str_replace('_', ' ', $field));

        if (isset($this->customRules[$ruleName])) {
            /** @var RuleInterface $ruleObj */
            $ruleObj = $this->customRules[$ruleName];
            if (!$ruleObj->validate($field, $value, $params, $data)) {
                return $ruleObj->message($attrName, $params);
            }
            return null;
        }

        switch ($ruleName) {
            case 'required':
                if ($value === null || $value === '' || (is_array($value) && empty($value))) {
                    return __('validation.required', ['attribute' => $attrName, 'field' => $attrName]);
                }
                break;

            case 'email':
                if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    return __('validation.email', ['attribute' => $attrName, 'field' => $attrName]);
                }
                break;

            case 'min':
                $min = (int)($params[0] ?? 0);
                if (!empty($value) && strlen((string)$value) < $min) {
                    return __('validation.min', ['attribute' => $attrName, 'field' => $attrName, 'min' => $min]);
                }
                break;

            case 'max':
                $max = (int)($params[0] ?? 255);
                if (!empty($value) && strlen((string)$value) > $max) {
                    return __('validation.max', ['attribute' => $attrName, 'field' => $attrName, 'max' => $max]);
                }
                break;

            case 'unique':
                if (!empty($value) && count($params) >= 2) {
                    $entityClass = $params[0];
                    $dbCol = $params[1];

                    if (!str_contains($entityClass, '\\')) {
                        $entityClass = 'App\\Domain\\Entities\\' . ucfirst($entityClass);
                    }

                    $existing = $this->em->findOneBy($entityClass, [$dbCol => $value]);
                    if ($existing !== null) {
                        return __('validation.unique', ['attribute' => $attrName, 'field' => $attrName]);
                    }
                }
                break;
        }

        return null;
    }
}

