<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Infrastructure\Services\DefaultMaintenanceManager;
use App\Plugins\DataSaverPlugin\Application\Services\DataSaverMediaFilter;
use App\Plugins\DataSaverPlugin\DataSaverPlugin;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;

final class MaintenancePosterWallTest extends TestCase
{
    private SettingsSchemaManager $settings;
    private DefaultMaintenanceManager $manager;
    private TemplateEngine $templateEngine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->settings = new SettingsSchemaManager();
        $this->manager = new DefaultMaintenanceManager(null, $this->settings);
        $this->templateEngine = new TemplateEngine();
    }

    public function testPostersAreExemptFromDataSaverPlugin(): void
    {
        DataSaverPlugin::bootPlugin();

        $config = $this->manager->getMaintenanceConfig();
        $html = $this->templateEngine->render('maintenance/index', [
            'config' => $config,
            'theme' => 'default',
            'mode' => 'dark',
            'accent' => 'crimson',
            'preview' => false,
        ]);

        $filteredHtml = DataSaverMediaFilter::filterHtml($html);

        self::assertStringContainsString('data-no-data-saver="true"', $filteredHtml);
        self::assertStringContainsString('loading="eager"', $filteredHtml);
        self::assertStringContainsString('decoding="async"', $filteredHtml);

        preg_match_all('/<img\b([^>]*class=[\'"][^\'"]*anime-poster-img[^\'"]*[\'"][^>]*)>/i', $filteredHtml, $matches);
        self::assertNotEmpty($matches[0]);

        foreach ($matches[0] as $imgTag) {
            self::assertStringContainsString('src="/assets/maintenance/posters/', $imgTag);
            self::assertStringNotContainsString('data-src=', $imgTag);
            self::assertStringNotContainsString('data-saver-media', $imgTag);
        }

        (new DataSaverPlugin())->detach();
    }

    public function testDefaultPostersOnlyIncludeExistingFiles(): void
    {
        $config = $this->manager->getMaintenanceConfig();
        $posters = $config['posters'];

        self::assertNotEmpty($posters);
        self::assertCount(24, $posters);

        foreach ($posters as $posterPath) {
            $fullPath = \App\Core\Path::public(ltrim($posterPath, '/'));
            self::assertFileExists($fullPath, "Poster file should exist: {$posterPath}");
            self::assertStringNotContainsString('/p_4.webp', $posterPath);
            self::assertStringNotContainsString('/p_6.webp', $posterPath);
            self::assertStringNotContainsString('/p_8.webp', $posterPath);
        }
    }

    public function testSinglePosterFillsAllFourTracksWithoutJump(): void
    {
        $singlePoster = '/assets/maintenance/posters/p_1.webp';
        $config = $this->manager->getMaintenanceConfig();
        $config['posters'] = [$singlePoster];

        $html = $this->templateEngine->render('maintenance/index', [
            'config' => $config,
            'theme' => 'default',
            'mode' => 'dark',
            'accent' => 'crimson',
            'preview' => false,
        ]);

        preg_match_all('/<div class="anime-row-track[^"]*">(.*?)<\/div>/s', $html, $trackMatches);
        self::assertCount(4, $trackMatches[1]);

        foreach ($trackMatches[1] as $trackHtml) {
            preg_match_all('/<img\b[^>]*src=[\'"]([^\'"]+)[\'"][^>]*>/i', $trackHtml, $trackImgs);
            self::assertGreaterThanOrEqual(24, count($trackImgs[1]));
            foreach ($trackImgs[1] as $src) {
                self::assertSame($singlePoster, $src);
            }
        }
    }

    public function testAnimationOffOmitsScrollClasses(): void
    {
        $config = $this->manager->getMaintenanceConfig();
        $config['animation_speed'] = 'off';

        $html = $this->templateEngine->render('maintenance/index', [
            'config' => $config,
            'theme' => 'default',
            'mode' => 'dark',
            'accent' => 'crimson',
            'preview' => false,
        ]);

        self::assertStringNotContainsString('scroll-left-1', $html);
        self::assertStringNotContainsString('scroll-right-1', $html);
        self::assertStringNotContainsString('scroll-left-2', $html);
        self::assertStringNotContainsString('scroll-right-2', $html);
    }

    public function testPreviewAndLiveRenderConsistency(): void
    {
        $config = $this->manager->getMaintenanceConfig();

        $liveHtml = $this->templateEngine->render('maintenance/index', [
            'config' => $config,
            'theme' => 'default',
            'mode' => 'midnight',
            'accent' => 'emerald',
            'preview' => false,
        ]);

        $previewHtml = $this->templateEngine->render('maintenance/index', [
            'config' => $config,
            'theme' => 'default',
            'mode' => 'midnight',
            'accent' => 'emerald',
            'preview' => true,
        ]);

        self::assertStringContainsString('data-preview="false"', $liveHtml);
        self::assertStringNotContainsString('preview-pill-banner', $liveHtml);

        self::assertStringContainsString('data-preview="true"', $previewHtml);
        self::assertStringContainsString('preview-pill-banner', $previewHtml);

        self::assertStringContainsString('class="anime-bg-wall"', $liveHtml);
        self::assertStringContainsString('class="anime-bg-wall"', $previewHtml);
        self::assertStringContainsString('class="border-beam"', $liveHtml);
        self::assertStringContainsString('class="border-beam-glow"', $liveHtml);
        self::assertStringContainsString('class="ambient-glow"', $liveHtml);
    }
}
