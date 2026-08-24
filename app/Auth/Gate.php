<?php

declare(strict_types=1);

namespace App\Auth;

use App\Domain\Entities\User;
use App\Exceptions\ForbiddenException;

class Gate
{
    private static array $policies = [];

    public static function definePolicy(string $targetClass, object|string $policy): void
    {
        self::$policies[$targetClass] = $policy;
    }

    public static function allows(User $user, string $ability, object $target): bool
    {
        $targetClass = get_class($target);

        if (!isset(self::$policies[$targetClass])) {
            $policyClass = 'App\\Auth\\Policies\\' . basename(str_replace('\\', '/', $targetClass)) . 'Policy';
            if (class_exists($policyClass)) {
                self::$policies[$targetClass] = $policyClass;
            } else {
                return false;
            }
        }

        $policy = self::$policies[$targetClass];
        if (is_string($policy)) {
            $policy = new $policy();
        }

        if (method_exists($policy, $ability)) {
            return (bool)call_user_func([$policy, $ability], $user, $target);
        }

        return false;
    }

    public static function authorize(User $user, string $ability, object $target): void
    {
        if (!self::allows($user, $ability, $target)) {
            throw new ForbiddenException(__('error.forbidden'));
        }
    }
}

