<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Database\QueryProfiler;
use App\I18n\Translator;

final class DbQueryLogCommand implements CommandInterface
{
    public function __construct(
        private readonly ?QueryProfiler $profiler = null,
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'db:query-log';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('debug.cli.query_log_desc') ?? __('debug.cli.query_log_desc');
    }

    public function execute(array $args): int
    {
        $targetProfiler = $this->profiler ?? QueryProfiler::getInstance();

        $title = $this->translator?->trans('debug.cli.query_log_title') ?? __('debug.cli.query_log_title');
        echo $title . PHP_EOL;

        $queries = $targetProfiler->getQueries();
        if (empty($queries)) {
            $emptyMsg = $this->translator?->trans('debug.toolbar.no_queries') ?? __('debug.toolbar.no_queries');
            echo $emptyMsg . PHP_EOL;
            return 0;
        }

        foreach ($queries as $q) {
            $flag = $q['is_slow'] ? '[!]' : '[+]';
            $dur = (string)$q['duration_ms'];
            $sql = (string)$q['sql'];
            $line = sprintf('%s %6s ms : %s', $flag, $dur, $sql);
            echo $line . PHP_EOL;
        }

        $nPlusOne = $targetProfiler->detectNPlusOne();
        foreach ($nPlusOne as $item) {
            $alert = $this->translator?->trans('debug.profiler.n_plus_one_detected', [
                'pattern' => (string)$item['pattern'],
                'count' => (string)$item['count'],
            ]) ?? __('debug.profiler.n_plus_one_detected', [
                'pattern' => (string)$item['pattern'],
                'count' => (string)$item['count'],
            ]);
            echo $alert . PHP_EOL;
        }

        return 0;
    }
}
