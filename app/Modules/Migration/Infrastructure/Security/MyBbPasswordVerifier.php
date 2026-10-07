<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Security;

use App\Modules\Migration\Domain\Contract\LegacyPasswordSchemeVerifierInterface;

final class MyBbPasswordVerifier implements LegacyPasswordSchemeVerifierInterface
{
    public function supports(string $scheme): bool
    {
        return in_array(strtolower($scheme), ['mybb', 'mybb_18', 'mybb18'], true);
    }

    public function verify(string $plainPassword, string $hash, ?string $salt = null, ?array $extra = null): bool
    {
        if ($salt !== null && $salt !== '') {
            $expected = md5(md5($salt) . md5($plainPassword));
            if (hash_equals(strtolower($hash), strtolower($expected))) {
                return true;
            }
        }

        $fallback = md5($plainPassword);
        return hash_equals(strtolower($hash), strtolower($fallback));
    }
}
