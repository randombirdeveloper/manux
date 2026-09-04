<?php

declare(strict_types=1);

namespace App\Validation;

use App\Validation\Rules\RuleInterface;
use App\Validation\Rules\ConfirmedRule;
use App\Validation\Rules\NumericRule;
use App\Validation\Rules\InRule;
use App\Validation\Rules\UrlRule;
use App\Validation\Rules\RegexRule;
use App\Validation\Rules\BooleanRule;
use App\Validation\Rules\DateRule;
use App\Validation\Rules\UniqueRule;
use App\Validation\Rules\ExistsRule;
use App\Validation\Rules\MinRule;
use App\Validation\Rules\MaxRule;
use App\Validation\Rules\AlphaRule;
use App\Validation\Rules\AlphaNumericRule;
use App\Validation\Rules\ImageRule;
use App\Validation\Rules\FileRule;
use App\Validation\Rules\JsonRule;
use App\Application\Contracts\EntityStoreInterface;
use App\Infrastructure\Validation\OrmValidationPresenceVerifier;
use App\Validation\Rules\IpRule;

class Validator
{
    private ?ValidationPresenceVerifierInterface $verifier;
    private array $customRules = [];

    public function __construct(ValidationPresenceVerifierInterface|EntityStoreInterface|null $verifier = null)
    {
        if ($verifier instanceof ValidationPresenceVerifierInterface) {
            $this->verifier = $verifier;
        } elseif ($verifier instanceof EntityStoreInterface) {
            $this->verifier = new OrmValidationPresenceVerifier($verifier);
        } else {
            $this->verifier = (function_exists('app') && app()->has(ValidationPresenceVerifierInterface::class) ? app(ValidationPresenceVerifierInterface::class) : null);
        }
        $this->registerDefaultRules();
    }

    private function registerDefaultRules(): void
    {
        $this->customRules['confirmed'] = new ConfirmedRule();
        $this->customRules['numeric'] = new NumericRule();
        $this->customRules['in'] = new InRule();
        $this->customRules['url'] = new UrlRule();
        $this->customRules['regex'] = new RegexRule();
        $this->customRules['boolean'] = new BooleanRule();
        $this->customRules['date'] = new DateRule();
        $this->customRules['unique'] = new UniqueRule($this->verifier);
        $this->customRules['exists'] = new ExistsRule($this->verifier);
        $this->customRules['min'] = new MinRule();
        $this->customRules['max'] = new MaxRule();
        $this->customRules['alpha'] = new AlphaRule();
        $this->customRules['alpha_numeric'] = new AlphaNumericRule();
        $this->customRules['image'] = new ImageRule();
        $this->customRules['file'] = new FileRule();
        $this->customRules['json'] = new JsonRule();
        $this->customRules['ip'] = new IpRule();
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
                if (!empty($value) && count($params) >= 2 && $this->verifier !== null) {
                    $table = $params[0];
                    $dbCol = $params[1];
                    $exceptId = $params[2] ?? null;

                    if ($this->verifier->getCount($table, $dbCol, $value, $exceptId) > 0) {
                        return __('validation.unique', ['attribute' => $attrName, 'field' => $attrName]);
                    }
                }
                break;
        }

        return null;
    }
}
