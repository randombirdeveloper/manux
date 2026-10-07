<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Security;

use App\Modules\Migration\Domain\Contract\LegacyPasswordSchemeVerifierInterface;

final class VBulletin56PasswordVerifier implements LegacyPasswordSchemeVerifierInterface
{
    public function supports(string $scheme): bool
    {
        return in_array(strtolower($scheme), [
            'vbulletin56',
            'vbulletin5',
            'vbulletin6',
            'vb5',
            'vb6',
        ], true);
    }

    public function verify(string $plainPassword, string $hash, ?string $salt = null, ?array $extra = null): bool
    {
        if (str_starts_with($hash, '$2y$') || str_starts_with($hash, '$2a$') || str_starts_with($hash, '$argon2')) {
            if (password_verify($plainPassword, $hash)) {
                return true;
            }
        }

        $salt = (string)($salt ?? '');
        $expected = md5(md5($plainPassword) . $salt);
        return hash_equals(strtolower($hash), strtolower($expected));
    }
}
