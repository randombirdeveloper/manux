<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Contracts\EntityStoreInterface;
use App\Console\CommandInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\I18n\Translator;
use App\Modules\Operations\Application\Service\SystemRebuildAndHealthService;

final class ForumRebuildCommand implements CommandInterface
{
    public function __construct(
        private readonly ?SystemRebuildAndHealthService $rebuildService = null,
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'forum:rebuild';
    }

    public function getDescription(): string
    {
        $trans = $this->translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : null);
        return $trans !== null ? $trans->trans('cli.forum_rebuild_desc') : 'Rebuild forum counters in batches';
    }

    public function execute(array $args): int
    {
        $batchSize = 200;
        $tenantId = 'default';

        foreach ($args as $key => $val) {
            if ($key === 'batch' && is_numeric($val)) {
                $batchSize = max(1, (int)$val);
            } elseif ($key === 'tenant' && is_string($val) && $val !== '') {
                $tenantId = $val;
            } elseif (is_string($val) && str_starts_with($val, '--batch=')) {
                $batchSize = max(1, (int)substr($val, 8));
            } elseif (is_string($val) && str_starts_with($val, '--tenant=')) {
                $tenantId = substr($val, 9) ?: 'default';
            }
        }

        $service = $this->rebuildService;
        if ($service === null) {
            if (function_exists('app') && app()->has(SystemRebuildAndHealthService::class)) {
                $service = app(SystemRebuildAndHealthService::class);
            } else {
                $store = function_exists('app') && app()->has(EntityStoreInterface::class)
                    ? app(EntityStoreInterface::class)
                    : new EntityManager(new Connection());
                $service = new SystemRebuildAndHealthService(null, $store);
            }
        }

        $totalThreads = 0;
        $threadCursor = 0;
        do {
            $step = $service->rebuildForumCountersBatch($batchSize, $threadCursor, $tenantId);
            $totalThreads += (int)($step['processed_threads'] ?? 0);
            $threadCursor = (int)($step['next_cursor'] ?? $threadCursor);
        } while (!empty($step['has_more']));

        $totalUsers = 0;
        $userCursor = 0;
        do {
            $uStep = $service->rebuildUserPostCountsBatch($batchSize, $userCursor, $tenantId);
            $totalUsers += (int)($uStep['updated_users'] ?? 0);
            $userCursor = (int)($uStep['next_cursor'] ?? $userCursor);
        } while (!empty($uStep['has_more']));

        $trans = $this->translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : null);
        $message = $trans !== null
            ? $trans->trans('cli.forum_rebuild_success', ['threads' => (string)$totalThreads, 'users' => (string)$totalUsers])
            : "Rebuilt {$totalThreads} threads and {$totalUsers} user post counts in batches.";

        fwrite(STDOUT, $message . PHP_EOL);
        return 0;
    }
}
