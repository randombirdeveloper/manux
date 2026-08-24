<?php

declare(strict_types=1);

namespace App\Core;

trait SingletonTrait
{
    private static mixed $instance = null;

    public static function getInstance(): static
    {
        if (self::$instance === null) {
            self::$instance = new static();
        }
        return self::$instance;
    }

    public static function setInstance(?object $instance): void
    {
        self::$instance = $instance;
    }

    public static function clearInstance(): void
    {
        self::$instance = null;
    }
}

