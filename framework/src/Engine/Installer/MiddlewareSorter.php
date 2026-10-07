<?php

declare(strict_types=1);

namespace Framework\Engine\Installer;

use Framework\Contracts\Extension\MiddlewareContribution;
use Framework\Contracts\Extension\MiddlewareStage;
use InvalidArgumentException;
use RuntimeException;

final class MiddlewareSorter
{
    public function sort(array $contributions): array
    {
        $byAlias = [];
        $items = [];

        foreach ($contributions as $item) {
            if ($item instanceof MiddlewareContribution) {
                $alias = $item->getAlias();
                if (isset($byAlias[$alias])) {
                    throw new InvalidArgumentException("Duplicate middleware alias detected: {$alias}");
                }
                $byAlias[$alias] = $item;
                $items[] = $item;
            }
        }

        if (count($items) <= 1) {
            return $items;
        }

        foreach ($items as $item) {
            foreach ($item->getBefore() as $beforeAlias) {
                if (!isset($byAlias[$beforeAlias])) {
                    throw new InvalidArgumentException("Middleware alias not found for before reference: {$beforeAlias}");
                }
            }
            foreach ($item->getAfter() as $afterAlias) {
                if (!isset($byAlias[$afterAlias])) {
                    throw new InvalidArgumentException("Middleware alias not found for after reference: {$afterAlias}");
                }
            }
        }

        $graph = [];
        $inDegree = [];
        foreach ($items as $item) {
            $alias = $item->getAlias();
            $graph[$alias] = [];
            $inDegree[$alias] = 0;
        }

        foreach ($items as $item) {
            $alias = $item->getAlias();

            foreach ($item->getBefore() as $target) {
                $graph[$alias][] = $target;
                $inDegree[$target]++;
            }

            foreach ($item->getAfter() as $prereq) {
                $graph[$prereq][] = $alias;
                $inDegree[$alias]++;
            }
        }

        $queue = [];
        foreach ($inDegree as $alias => $deg) {
            if ($deg === 0) {
                $queue[] = $alias;
            }
        }

        usort($queue, fn (string $a, string $b): int => $this->compareMiddleware($byAlias[$a], $byAlias[$b]));

        $sorted = [];
        while (!empty($queue)) {
            $current = array_shift($queue);
            $sorted[] = $byAlias[$current];

            foreach ($graph[$current] as $neighbor) {
                $inDegree[$neighbor]--;
                if ($inDegree[$neighbor] === 0) {
                    $queue[] = $neighbor;
                    usort($queue, fn (string $a, string $b): int => $this->compareMiddleware($byAlias[$a], $byAlias[$b]));
                }
            }
        }

        if (count($sorted) !== count($items)) {
            throw new RuntimeException('Middleware dependency cycle detected in topological sort.');
        }

        return $sorted;
    }

    private function compareMiddleware(MiddlewareContribution $a, MiddlewareContribution $b): int
    {
        $rankA = MiddlewareStage::rank($a->getStage());
        $rankB = MiddlewareStage::rank($b->getStage());

        if ($rankA !== $rankB) {
            return $rankA <=> $rankB;
        }

        if ($a->getPriority() !== $b->getPriority()) {
            return $b->getPriority() <=> $a->getPriority();
        }

        return strcmp($a->getAlias(), $b->getAlias());
    }
}
