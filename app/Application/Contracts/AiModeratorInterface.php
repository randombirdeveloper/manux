<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface AiModeratorInterface
{
    public function evaluateContent(string $content): array;

    public function isSpam(string $content, float $threshold = 70.0): bool;

    public function isToxic(string $content, float $threshold = 60.0): bool;

    public function quarantineIfSuspicious(int $postId, string $content): bool;
}
