<?php

declare(strict_types=1);

namespace App\Plugins\SpaNavigationPlugin\Services;

use App\Domain\Enums\SpeculationAction;
use App\Domain\Enums\SpeculationEagerness;

final class SpeculationRulesBuilder
{
    public function build(
        SpeculationAction $action = SpeculationAction::Prerender,
        SpeculationEagerness $eagerness = SpeculationEagerness::Moderate
    ): array {
        return [
            $action->value => [
                [
                    'source' => 'document',
                    'where' => [
                        'and' => [
                            ['href_matches' => '/*'],
                            ['not' => ['href_matches' => '/api/*']],
                            ['not' => ['href_matches' => '*/admin/*']],
                            ['not' => ['selector_matches' => '[rel~="nofollow"]']],
                            ['selector_matches' => 'a[hx-boost="false"], a[data-full-navigation="true"]'],
                        ],
                    ],
                    'eagerness' => $eagerness->value,
                ],
            ],
        ];
    }

    public function toJson(
        SpeculationAction $action = SpeculationAction::Prerender,
        SpeculationEagerness $eagerness = SpeculationEagerness::Moderate
    ): string {
        return json_encode($this->build($action, $eagerness), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}

