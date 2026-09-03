<?php

declare(strict_types=1);

namespace App\Queue;

final class PhpJobSerializer implements JobSerializerInterface
{
    public function __construct(private array $allowedJobClasses = [])
    {
    }

    public function encode(Job $job): string
    {
        if (!in_array($job::class, $this->allowedJobClasses, true)) {
            throw new \UnexpectedValueException(__('queue.job_type_not_allowed'));
        }

        return serialize($job);
    }

    public function decode(string $payload): ?Job
    {
        $job = unserialize($payload, ['allowed_classes' => $this->allowedJobClasses]);

        return $job instanceof Job ? $job : null;
    }
}
