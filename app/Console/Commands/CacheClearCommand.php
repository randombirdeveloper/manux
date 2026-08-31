<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\I18n\Translator;
use Psr\SimpleCache\CacheInterface;

final class CacheClearCommand implements CommandInterface
{
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly Translator $translator
    ) {
    }

    public function getName(): string
    {
        return 'cache:clear';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.cache_clear_desc');
    }

    public function execute(array $args): int
    {
        $this->cache->clear();
        fwrite(STDOUT, $this->translator->trans('cli.cache_cleared') . PHP_EOL);
        return 0;
    }
}
