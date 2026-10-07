<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Security;

use App\Modules\Migration\Domain\Contract\LegacyPasswordSchemeVerifierInterface;

final class VBulletin34PasswordVerifier implements LegacyPasswordSchemeVerifierInterface
{
    public function supports(string $scheme): bool
    {
        return in_array(strtolower($scheme), [
            'vbulletin',
            'vbulletin34',
            'vbulletin3',
            'vbulletin4',
            'vb3',
            'vb4',
        ], true);
    }

    public function verify(string $plainPassword, string $hash, ?string $salt = null, ?array $extra = null): bool
    {
        $salt = (string)($salt ?? '');
        $expected = md5(md5($plainPassword) . $salt);
        return hash_equals(strtolower($hash), strtolower($expected));
    }
}
