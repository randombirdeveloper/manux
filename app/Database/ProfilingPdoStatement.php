<?php

declare(strict_types=1);

namespace App\Database;

use PDOStatement;

class ProfilingPdoStatement extends PDOStatement
{
    protected function __construct()
    {
    }

    public function execute(?array $params = null): bool
    {
        $profiler = QueryProfiler::getInstance();
        if (!$profiler->isEnabled()) {
            return parent::execute($params);
        }

        $startMem = memory_get_usage();
        $start = microtime(true);
        $result = parent::execute($params);
        $duration = (microtime(true) - $start) * 1000.0;
        $memDelta = memory_get_usage() - $startMem;

        $profiler->record($this->queryString ?? '', $duration, $params ?? [], $memDelta);

        return $result;
    }
}
