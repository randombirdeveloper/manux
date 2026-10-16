<?php

declare(strict_types=1);

namespace App\View;

use Stringable;

final readonly class SafeHtml implements Stringable
{
    public function __construct(private string $html)
    {
    }

    public static function fromTrusted(string $html): self
    {
        return new self($html);
    }

    public function toHtml(): string
    {
        return $this->html;
    }

    public function __toString(): string
    {
        return $this->html;
    }
}
