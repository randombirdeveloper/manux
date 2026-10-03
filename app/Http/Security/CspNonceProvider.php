<?php

declare(strict_types=1);

namespace App\Http\Security;

final class CspNonceProvider
{
    private string $nonce;
    private array $styleHashes = [];

    public function __construct(?string $nonce = null)
    {
        $this->nonce = $nonce ?? bin2hex(random_bytes(16));
    }

    public function getNonce(): string
    {
        return $this->nonce;
    }

    public function regenerate(): string
    {
        $this->nonce = bin2hex(random_bytes(16));
        return $this->nonce;
    }

    public function addStyleHash(string $hash): void
    {
        $cleanHash = trim($hash, "' ");
        if (!in_array($cleanHash, $this->styleHashes, true)) {
            $this->styleHashes[] = $cleanHash;
        }
    }

    public function getStyleHashes(): array
    {
        return $this->styleHashes;
    }
}
