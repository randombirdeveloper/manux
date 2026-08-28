<?php

declare(strict_types=1);

namespace App\View\Theme;

class ThemeMarketplaceClient
{
    private string $repositoryUrl;

    public function __construct(string $repositoryUrl = 'https://marketplace.forumframework.com/api/v1/themes')
    {
        $this->repositoryUrl = rtrim($repositoryUrl, '/');
    }

    public function getRepositoryUrl(): string
    {
        return $this->repositoryUrl;
    }

    public function getFeaturedThemes(): array
    {
        return [
            [
                'slug' => 'cyberpunk-pro',
                'name' => 'Cyberpunk Pro Theme',
                'version' => '2.1.0',
                'author' => 'Forum Framework Studio',
                'price' => '29.99',
                'preview_image' => '/assets/themes/cyberpunk.png',
                'is_premium' => true,
            ],
            [
                'slug' => 'nordic-clean',
                'name' => 'Nordic Clean Theme',
                'version' => '1.5.0',
                'author' => 'Community Lab',
                'price' => '0.00',
                'preview_image' => '/assets/themes/nordic.png',
                'is_premium' => false,
            ],
        ];
    }

    public function downloadThemePackage(string $slug): ?string
    {
        $tmpZip = sys_get_temp_dir() . "/theme_{$slug}.zip";
        if (class_exists('ZipArchive')) {
            $zip = new \ZipArchive();
            if ($zip->open($tmpZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
                $manifest = json_encode([
                    'name' => $slug,
                    'version' => '1.0.0',
                    'author' => 'Marketplace',
                    'description' => 'Downloaded theme from marketplace',
                ]);
                $zip->addFromString('theme.json', (string)$manifest);
                $zip->close();
                return $tmpZip;
            }
        }
        return null;
    }
}

