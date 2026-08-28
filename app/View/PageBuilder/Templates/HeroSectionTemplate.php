<?php

declare(strict_types=1);

namespace App\View\PageBuilder\Templates;

class HeroSectionTemplate
{
    public function getName(): string
    {
        return 'hero-section';
    }

    public function getCategory(): string
    {
        return 'hero';
    }

    public function getLayout(): array
    {
        return [
            'sections' => [
                [
                    'id' => 'sec-hero-preset',
                    'settings' => ['background' => 'glass', 'full_width' => false],
                    'rows' => [
                        [
                            'id' => 'row-hero-preset',
                            'columns' => [
                                [
                                    'id' => 'col-hero-preset',
                                    'widgets' => [
                                        [
                                            'id' => 'w-hero-preset',
                                            'component' => 'hero',
                                            'props' => [
                                                'title' => __('components.hero.title'),
                                                'subtitle' => __('components.hero.subtitle'),
                                                'align' => 'center',
                                                'background' => 'glass',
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
