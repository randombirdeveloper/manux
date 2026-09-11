<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Path;
use PHPUnit\Framework\TestCase;

final class PathTest extends TestCase
{
    public function testBasePathsResolveCorrectly(): void
    {
        $base = Path::base();
        self::assertNotEmpty($base);
        self::assertFileExists($base . '/composer.json');

        self::assertSame($base . '/config', Path::config());
        self::assertSame($base . '/config/database.php', Path::databaseConfig());
        self::assertSame($base . '/config/filesystems.php', Path::filesystemsConfig());
        self::assertSame($base . '/config/security.php', Path::securityConfig());
        self::assertSame($base . '/config/modules.php', Path::modulesConfig());
        self::assertSame($base . '/config/providers.php', Path::providersConfig());
        self::assertSame($base . '/config/api.php', Path::apiConfig());
        self::assertSame($base . '/config/localization.php', Path::localizationConfig());

        self::assertSame($base . '/routes', Path::routes());
        self::assertSame($base . '/routes/route_registry.php', Path::routeRegistry());
        self::assertSame($base . '/routes/web.php', Path::webRoutes());
        self::assertSame($base . '/routes/api.php', Path::apiRoutes());

        self::assertSame($base . '/storage', Path::storage());
        self::assertSame($base . '/public', Path::public());
        self::assertSame($base . '/themes', Path::themes());
        self::assertSame($base . '/themes/default/partials/breadcrumbs.php', Path::themePartial('default', 'breadcrumbs.php'));
        self::assertSame($base . '/lang', Path::lang());
        self::assertSame($base . '/database', Path::database());
        self::assertSame($base . '/app', Path::app());
        self::assertSame($base . '/app/Infrastructure/Persistence/Metadata/entity_metadata.php', Path::entityMetadata());
        self::assertSame($base . '/public/assets/manifest.json', Path::assetManifest());
    }
}
