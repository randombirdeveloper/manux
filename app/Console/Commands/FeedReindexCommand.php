<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\I18n\Translator;
use App\Modules\Discovery\Application\Service\FeedTopicFeatureIndexer;

class FeedReindexCommand implements CommandInterface
{
    private EntityManager $em;
    private Translator $translator;
    private FeedTopicFeatureIndexer $indexer;

    public function __construct(?EntityManager $em = null, ?Translator $translator = null, ?FeedTopicFeatureIndexer $indexer = null)
    {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityManager::class)
            ? app(EntityManager::class)
            : new EntityManager(new Connection()));
        $this->translator = $translator ?? new Translator();
        $this->indexer = $indexer ?? new FeedTopicFeatureIndexer($this->em);
    }

    public function getName(): string
    {
        return 'feed:reindex';
    }

    public function getDescription(): string
    {
        return (string)(function_exists('__') ? __('cli.feed_reindex_desc', [], 'Keşif akışı konu ve içerik indeksini yeniden oluşturur.') : 'Keşif akışı konu ve içerik indeksini yeniden oluşturur.');
    }

    public function execute(array $args): int
    {
        $tenantId = 'default';
        $allTenants = false;

        foreach ($args as $arg) {
            if (str_starts_with($arg, '--tenant=')) {
                $tenantId = substr($arg, 9);
            } elseif ($arg === '--all') {
                $allTenants = true;
            }
        }

        $tenantsToProcess = [$tenantId];

        if ($allTenants) {
            $tenantsToProcess = $this->indexer->getAllTenantSlugs();
        }

        foreach ($tenantsToProcess as $tId) {
            $this->indexer->ensureTopicFeatures($tId);
            $msg = function_exists('__')
                ? (string)__('cli.feed_reindexed_success', ['tenant' => $tId], "Akış indeksi başarıyla güncellendi: {$tId}")
                : "Akış indeksi başarıyla güncellendi: {$tId}";
            echo $msg . PHP_EOL;
        }

        return 0;
    }
}
