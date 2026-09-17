<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Core\Container;
use App\I18n\Translator;

final class DebugContainerCommand implements CommandInterface
{
    public function __construct(
        private readonly ?Container $container = null,
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'debug:container';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('debug.cli.container_desc') ?? __('debug.cli.container_desc');
    }

    public function execute(array $args): int
    {
        $targetContainer = $this->container ?? Container::getInstance();

        $title = $this->translator?->trans('debug.cli.container_title') ?? __('debug.cli.container_title');
        echo $title . PHP_EOL;

        $colAbstract = $this->translator?->trans('debug.cli.abstract') ?? __('debug.cli.abstract');
        $colSingleton = $this->translator?->trans('debug.cli.is_singleton') ?? __('debug.cli.is_singleton');
        $colResolved = $this->translator?->trans('debug.cli.is_resolved') ?? __('debug.cli.is_resolved');

        $header = sprintf('%-50s | %-12s | %-12s', $colAbstract, $colSingleton, $colResolved);
        $separator = str_repeat('-', max(10, strlen($header)));
        echo $header . PHP_EOL;
        echo $separator . PHP_EOL;

        $bindings = $targetContainer->getBindings();
        $instances = $targetContainer->getInstances();
        $singletons = $targetContainer->getSingletons();

        $allKeys = array_unique(array_merge(array_keys($bindings), array_keys($instances)));
        sort($allKeys);

        foreach ($allKeys as $key) {
            $isSingleton = isset($singletons[$key]) ? '+' : '-';
            $isResolved = isset($instances[$key]) ? '+' : '-';

            $row = sprintf('%-50s | %-12s | %-12s', (string)$key, $isSingleton, $isResolved);
            echo $row . PHP_EOL;
        }

        return 0;
    }
}
