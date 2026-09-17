<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\I18n\Translator;

final class PasswordPolicyService
{
    public function __construct(private readonly ?Translator $translator = null)
    {
    }

    public function validate(string $password, ?string $confirmation = null): array
    {
        $errors = [];

        if (mb_strlen($password, 'UTF-8') < 8) {
            $errors['password'] = $this->trans('auth.password_min_length');
        }

        if ($confirmation !== null && $password !== $confirmation) {
            $errors['password_confirmation'] = $this->trans('auth.password_confirmation_mismatch');
        }

        return $errors;
    }

    public function isValid(string $password, ?string $confirmation = null): bool
    {
        return empty($this->validate($password, $confirmation));
    }

    private function trans(string $key, array $replace = []): string
    {
        if ($this->translator !== null) {
            return $this->translator->trans($key, $replace);
        }

        if (function_exists('__')) {
            return (string)__($key, $replace);
        }

        return $key;
    }
}
