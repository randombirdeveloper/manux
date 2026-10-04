<?php

declare(strict_types=1);

namespace App\Services\Extension;

use App\Security\Encryption;

final class ExtensionEncryptedConfigStore
{
    public function __construct(
        private readonly ExtensionPackageStager $stager
    ) {
    }

    public function saveEncryptedConfig(string $extensionId, array $config): bool
    {
        $dir = $this->stager->resolveConfigDir();
        $filePath = $dir . DIRECTORY_SEPARATOR . $extensionId . '.enc';
        $json = json_encode($config, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $encrypted = Encryption::encrypt($json);

        $tmpFile = $filePath . '.' . bin2hex(random_bytes(6)) . '.tmp';
        if (file_put_contents($tmpFile, $encrypted, LOCK_EX) !== false) {
            chmod($tmpFile, 0600);
            return rename($tmpFile, $filePath);
        }

        return false;
    }

    public function loadEncryptedConfig(string $extensionId): ?array
    {
        $dir = $this->stager->resolveConfigDir();
        $filePath = $dir . DIRECTORY_SEPARATOR . $extensionId . '.enc';
        if (!file_exists($filePath)) {
            return null;
        }

        $encrypted = (string)file_get_contents($filePath);
        if ($encrypted === '') {
            return null;
        }

        try {
            $decrypted = Encryption::decrypt($encrypted);
            $data = json_decode($decrypted, true);
            return is_array($data) ? $data : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
