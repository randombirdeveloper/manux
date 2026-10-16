<?php

declare(strict_types=1);

namespace App\Console\Commands\Theme;

use App\Console\CommandInterface;
use App\Core\Path;
use App\I18n\Translator;
use App\View\Theme\ThemeContractRegistry;
use App\View\Theme\ThemeManifest;

final class ThemeContractsCommand implements CommandInterface
{
    public function __construct(private readonly Translator $translator)
    {
    }

    public function getName(): string
    {
        return 'theme:contracts';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.theme_contracts_desc');
    }

    public function execute(array $args): int
    {
        $registry = new ThemeContractRegistry(Path::themes(ThemeManifest::BASE_SLUG));
        $contracts = $registry->templateIds();
        if (in_array('--json', $args, true)) {
            $detailed = array_map(
                static fn (\App\View\Theme\TemplateContract $contract): array => $contract->toArray(),
                array_values($registry->contracts())
            );
            echo json_encode([
                'apiVersion' => ThemeManifest::API_VERSION,
                'templates' => $contracts,
                'contracts' => $detailed,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
            return 0;
        }

        echo $this->translator->trans('cli.theme_contracts_header', ['version' => ThemeManifest::API_VERSION]) . PHP_EOL;
        foreach ($contracts as $contract) {
            echo $contract . PHP_EOL;
        }
        echo $this->translator->trans('cli.theme_contracts_total', ['count' => count($contracts)]) . PHP_EOL;
        return 0;
    }
}
