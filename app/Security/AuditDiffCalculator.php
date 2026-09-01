<?php

declare(strict_types=1);

namespace App\Security;

class AuditDiffCalculator
{
    public static function compute(array $oldState, array $newState): array
    {
        $diff = [
            'before' => [],
            'after' => [],
        ];

        foreach ($newState as $key => $newValue) {
            $oldValue = $oldState[$key] ?? null;
            if ($oldValue !== $newValue) {
                $diff['before'][$key] = $oldValue;
                $diff['after'][$key] = $newValue;
            }
        }

        foreach ($oldState as $key => $oldValue) {
            if (!array_key_exists($key, $newState)) {
                $diff['before'][$key] = $oldValue;
                $diff['after'][$key] = null;
            }
        }

        return $diff;
    }
}
