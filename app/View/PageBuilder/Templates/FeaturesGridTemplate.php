<?php

declare(strict_types=1);

namespace App\View\PageBuilder\Templates;

class FeaturesGridTemplate
{
    public function getName(): string
    {
        return 'features-grid';
    }

    public function getCategory(): string
    {
        return 'features';
    }

    public function getLayout(): array
    {
        return [
            'sections' => [
                [
                    'id' => 'sec-features-preset',
                    'settings' => ['background' => 'transparent', 'full_width' => false],
                    'rows' => [
                        [
                            'id' => 'row-features-preset',
                            'columns' => [
                                [
                                    'id' => 'col-feat-1',
                                    'widgets' => [
                                        [
                                            'id' => 'w-card-1',
                                            'component' => 'card',
                                            'props' => [
                                                'title' => __('components.card.title'),
                                                'content' => __('components.card.content'),
                                                'variant' => 'glass',
                                            ],
                                        ],
                                    ],
                                ],
                                [
                                    'id' => 'col-feat-2',
                                    'widgets' => [
                                        [
                                            'id' => 'w-card-2',
                                            'component' => 'card',
                                            'props' => [
                                                'title' => __('components.card.title'),
                                                'content' => __('components.card.content'),
                                                'variant' => 'glass',
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
