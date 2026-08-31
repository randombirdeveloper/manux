<?php

declare(strict_types=1);

namespace App\Validation\Rules;

use App\Application\Contracts\EntityStoreInterface;

class ExistsRule implements RuleInterface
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
        $column = $params[1] ?? 'id';

        $entityClass = 'App\\Domain\\Entities\\' . ucfirst(rtrim($table, 's'));
        if (!class_exists($entityClass)) {
            return true;
        }

        $existing = $this->em->findOneBy($entityClass, [$column => $value]);
        return $existing !== null;
    }

    public function message(string $field, array $params = []): string
    {
        return 'validation.exists';
    }
}

