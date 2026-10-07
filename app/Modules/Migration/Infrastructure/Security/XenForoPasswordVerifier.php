<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Security;

use App\Modules\Migration\Domain\Contract\LegacyPasswordSchemeVerifierInterface;

final class XenForoPasswordVerifier implements LegacyPasswordSchemeVerifierInterface
{
    public function supports(string $scheme): bool
    {
        return in_array(strtolower($scheme), [
            'xenforo',
            'xenforo2',
            'xenforo1',
            'xenforo_v2',
            'xenforo_v1',
            'xf2',
            'xf1',
            'xf_core12',
            'xf_core',
        ], true);
    }

    public function verify(string $plainPassword, string $hash, ?string $salt = null, ?array $extra = null): bool
    {
        if (str_starts_with($hash, '$')) {
            if (password_verify($plainPassword, $hash)) {
                return true;
            }
        }

        $subScheme = (string)($extra['sub_scheme'] ?? $extra['auth_class'] ?? '');

        if ($salt !== null && $salt !== '') {
            $core12Hash = hash('sha256', hash('sha256', $plainPassword) . $salt);
            if (hash_equals(strtolower($hash), strtolower($core12Hash))) {
                return true;
            }

            $coreHash = sha1(sha1($plainPassword) . $salt);
            if (hash_equals(strtolower($hash), strtolower($coreHash))) {
                return true;
            }

            $vbHash = md5(md5($plainPassword) . $salt);
            if (hash_equals(strtolower($hash), strtolower($vbHash))) {
                return true;
            }
        }

        if (str_contains($subScheme, 'Core12') && $salt !== null) {
            return hash_equals(strtolower($hash), strtolower(hash('sha256', hash('sha256', $plainPassword) . $salt)));
        }

        return false;
    }
}
