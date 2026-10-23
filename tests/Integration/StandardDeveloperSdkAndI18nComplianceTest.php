<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Adapters\Extension\AppTranslationInstaller;
use App\Core\Container;
use App\Core\Extension\PluginScaffolder;
use App\Core\I18n\TranslationSourceRegistry;
use App\Core\I18n\UniversalCatalog;
use App\Core\Path;
use App\Core\Routing\EndpointResolver;
use App\Enums\ExternalListPlatform;
use App\I18n\Translator;
use App\Infrastructure\Services\ServiceEndpointResolver;
use App\View\Theme\ThemeContractRegistry;
use App\View\Theme\ThemePackageValidator;
use App\View\Theme\ThemeScaffolder;
use Framework\Contracts\Extension\TranslationContribution;
use Framework\Engine\ExtensionAutoloader;
use Framework\Engine\ManifestHydrator;
use Framework\Engine\ManifestValidator;
use PHPUnit\Framework\TestCase;

final class StandardDeveloperSdkAndI18nComplianceTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/manux_sdk_test_' . bin2hex(random_bytes(6));
        mkdir($this->tempDir, 0755, true);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
    }

    public function testPluginScaffolderCreatesCompliantV4PluginWithTwigAndUniversalEndpoints(): void
    {
        $scaffolder = new PluginScaffolder($this->tempDir);
        $pluginDir = $scaffolder->scaffold('anime_showcase', 'AnimeShowcase', 'Anime Showcase', 'web');

        self::assertDirectoryExists($pluginDir);
        self::assertFileExists($pluginDir . '/extension.json');
        self::assertFileExists($pluginDir . '/resources/views/index.twig');
        self::assertFileDoesNotExist($pluginDir . '/resources/views/index.php');
        self::assertFileExists($pluginDir . '/resources/lang/en/anime_showcase.php');
        self::assertFileExists($pluginDir . '/resources/lang/tr/anime_showcase.php');
        self::assertFileExists($pluginDir . '/resources/lang/de/anime_showcase.php');
        self::assertFileExists($pluginDir . '/resources/lang/en/routes.php');
        self::assertFileExists($pluginDir . '/resources/lang/tr/routes.php');
        self::assertFileExists($pluginDir . '/resources/lang/de/routes.php');
        self::assertFileExists($pluginDir . '/resources/lang/universal/endpoints.php');

        $webRoutesContent = (string)file_get_contents($pluginDir . '/routes/web.php');
        $apiRoutesContent = (string)file_get_contents($pluginDir . '/routes/api.php');
        self::assertStringContainsString("__('routes.anime_showcase_index')", $webRoutesContent);
        self::assertStringNotContainsString("'/extensions/", $webRoutesContent);
        self::assertStringContainsString("endpoint_resolve('api.v1.anime_showcase.status')", $apiRoutesContent);
        self::assertStringNotContainsString("'/api/v1/", $apiRoutesContent);

        $raw = json_decode((string)file_get_contents($pluginDir . '/extension.json'), true);
        self::assertIsArray($raw);
        ManifestValidator::validateRawManifest($raw);

        ExtensionAutoloader::getInstance()->addPsr4('Extensions\\Local\\AnimeShowcase\\', 'src/', $pluginDir);
        $manifest = (new ManifestHydrator())->hydrate($raw, $pluginDir);
        (new ManifestValidator(null, true, true))->validate($manifest);

        $registry = TranslationSourceRegistry::getDefaultInstance();
        $catalog = UniversalCatalog::getDefaultInstance();
        $installer = new AppTranslationInstaller($registry, $catalog);
        $installer->install('anime_showcase', [
            new TranslationContribution('anime_showcase', '*', 'anime_showcase', $pluginDir . '/resources/lang'),
        ]);

        $translator = new Translator();

        self::assertSame(
            '/api/v1/extensions/anime-showcase/status',
            EndpointResolver::getDefaultInstance()->resolve('api.v1.anime_showcase.status')
        );
        self::assertSame('Anime Showcase', $translator->trans('anime_showcase.title', [], 'en'));
        self::assertSame('Anime Showcase eklentisi', $translator->trans('anime_showcase.description', [], 'tr'));
        self::assertSame('Anime Showcase Erweiterung', $translator->trans('anime_showcase.description', [], 'de'));

        $installer->uninstall('anime_showcase');
        self::assertFalse($catalog->has('endpoints.api.v1.anime_showcase.status'));
    }

    public function testThemeScaffolderCreatesCompliantV5ThemeWithJsonTranslationsAndZeroPhpFiles(): void
    {
        $scaffolder = new ThemeScaffolder($this->tempDir);
        $themeDir = $scaffolder->scaffold('sakura', 'Sakura');

        self::assertDirectoryExists($themeDir);
        self::assertFileExists($themeDir . '/extension.json');
        self::assertFileExists($themeDir . '/resources/lang/en/theme_sakura.json');
        self::assertFileExists($themeDir . '/resources/lang/tr/theme_sakura.json');
        self::assertFileExists($themeDir . '/resources/lang/de/theme_sakura.json');

        $validator = new ThemePackageValidator(new ThemeContractRegistry(Path::themes('default')));
        $themeManifest = $validator->validateDirectory($themeDir);
        self::assertSame('theme_sakura', $themeManifest->id);
        self::assertTrue($themeManifest->hasCapability('translations'));

        $raw = json_decode((string)file_get_contents($themeDir . '/extension.json'), true);
        self::assertIsArray($raw);
        ManifestValidator::validateRawManifest($raw);
        $manifest = (new ManifestHydrator())->hydrate($raw, $themeDir);
        (new ManifestValidator(null, false, true))->validate($manifest);

        $registry = TranslationSourceRegistry::getDefaultInstance();
        $installer = new AppTranslationInstaller($registry);
        $installer->install('theme_sakura', [
            new TranslationContribution('theme_sakura', '*', 'theme.sakura', $themeDir . '/resources/lang'),
        ]);

        $translator = new Translator();

        self::assertSame('Sakura Theme', $translator->trans('theme_sakura.description', [], 'en'));
        self::assertSame('Sakura Teması', $translator->trans('theme_sakura.description', [], 'tr'));
        self::assertSame('Sakura Thema', $translator->trans('theme_sakura.description', [], 'de'));

        $installer->uninstall('theme_sakura');
    }

    public function testExternalMediaListsAndServicesHaveZeroHardcodedUrlsAndFullI18nParity(): void
    {
        $serviceResolver = ServiceEndpointResolver::getDefaultInstance();
        self::assertSame('https://graphql.anilist.co', $serviceResolver->resolve('anilist.graphql'));
        self::assertSame('https://kitsu.io/api/edge', $serviceResolver->resolve('kitsu.api_v1'));
        self::assertSame('https://api.myanimelist.net/v2', $serviceResolver->resolve('myanimelist.api_v2'));
        self::assertSame('https://api.jikan.moe/v4', $serviceResolver->resolve('myanimelist.jikan_v4'));

        self::assertSame('https://anilist.co/user/syrox', ExternalListPlatform::AniList->profileUrl('syrox'));
        self::assertSame('https://kitsu.io/users/syrox', ExternalListPlatform::Kitsu->profileUrl('syrox'));
        self::assertSame('https://myanimelist.net/profile/syrox', ExternalListPlatform::MyAnimeList->profileUrl('syrox'));

        $endpointResolver = EndpointResolver::getDefaultInstance();
        self::assertSame('/api/v1/user/42/external-lists', $endpointResolver->resolve('api.v1.user.external_lists', ['id' => 42]));
        self::assertSame('/api/v1/user/external-lists/link', $endpointResolver->resolve('api.v1.user.external_lists.link'));
        self::assertSame('/api/v1/user/external-lists/sync', $endpointResolver->resolve('api.v1.user.external_lists.sync'));
        self::assertSame('/api/v1/user/external-lists/unlink', $endpointResolver->resolve('api.v1.user.external_lists.unlink'));

        $filesWithZeroHardcodedUrls = [
            Path::base('app/Enums/ExternalListPlatform.php'),
            Path::base('app/Plugins/AniListPlugin/Services/AniListApiClient.php'),
            Path::base('app/Plugins/KitsuPlugin/Services/KitsuApiClient.php'),
            Path::base('app/Plugins/MyAnimeListPlugin/Services/MalApiClient.php'),
        ];
        foreach ($filesWithZeroHardcodedUrls as $filePath) {
            $content = (string)file_get_contents($filePath);
            self::assertStringNotContainsString('https://', $content, 'Hardcoded URL found in ' . $filePath);
            self::assertStringNotContainsString('http://', $content, 'Hardcoded URL found in ' . $filePath);
        }

        $tabListsContent = (string)file_get_contents(Path::base('themes/default/user/partials/tabs/tab-lists.twig'));
        self::assertStringNotContainsString('/api/v1/user/external-lists', $tabListsContent);
        self::assertStringContainsString("endpoint_url('api.v1.post.user.external_lists.link')", $tabListsContent);
        self::assertStringContainsString("endpoint_url('api.v1.post.user.external_lists.sync')", $tabListsContent);
        self::assertStringContainsString("endpoint_url('api.v1.post.user.external_lists.unlink')", $tabListsContent);

        $enTheme = \App\Core\FileLoader::requireOnce(Path::base('app/Modules/Experience/Resources/lang/en/theme.php'));
        $trTheme = \App\Core\FileLoader::requireOnce(Path::base('app/Modules/Experience/Resources/lang/tr/theme.php'));
        $deTheme = \App\Core\FileLoader::requireOnce(Path::base('app/Modules/Experience/Resources/lang/de/theme.php'));
        self::assertSame(array_keys($enTheme['profile']), array_keys($trTheme['profile']));
        self::assertSame(array_keys($enTheme['profile']), array_keys($deTheme['profile']));
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }
        $items = scandir($directory) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $directory . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path) && !is_link($path)) {
                $this->removeDirectory($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($directory);
    }
}
