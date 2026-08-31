<?php

declare(strict_types=1);

namespace App\Validation\Rules;

use App\Application\Contracts\EntityStoreInterface;

class UniqueRule implements RuleInterface
{
    public function __construct(
        private ?EntityStoreInterface $em = null
    ) {}

    public function validate(string $field, mixed $value, array $params = [], array $data = []): bool
    {
        if ($value === null || $value === '' || empty($params) || !$this->em) {
            return true;
        }

        $table = $params[0];
        $column = $params[1] ?? $field;
        $exceptId = $params[2] ?? null;

        $entityClass = 'App\\Domain\\Entities\\' . ucfirst(rtrim($table, 's'));
        if (!class_exists($entityClass)) {
            return true;
        }

        $existing = $this->em->findOneBy($entityClass, [$column => $value]);
        if (!$existing) {
            return true;
        }

        if ($exceptId !== null && isset($existing->id) && (string)$existing->id === (string)$exceptId) {
            return true;
        }

        return false;
    }

    public function message(string $field, array $params = []): string
    {
        return 'validation.unique';
    }
}

