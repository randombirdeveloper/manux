<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Console\Commands\ExportLayoutCommand;
use App\Console\Commands\ImportLayoutCommand;
use App\Database\Connection;
use App\Database\MigrationRunner;
use Manux\Extension\GraphQLApi\GraphQLController;
use App\Application\Contracts\GraphQLExecutorInterface;
use Psr\Http\Message\ServerRequestInterface;
use App\Http\Psr7Request;
use App\View\PageBuilder\LayoutManager;
use App\View\PageBuilder\Templates\TemplateRegistry;
use App\View\ThemeCustomizer;

class ExtendedPageBuilderAndCliTest extends TestCase
{
    private Connection $connection;

    public function setUp(): void
    {
        $this->connection = new Connection();
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();
    }

    public function testTemplateRegistryPresets(): void
    {
        $registry = TemplateRegistry::getInstance();
        $catalog = $registry->getCatalog();

        $this->assertTrue(!empty($catalog));
        $this->assertTrue($catalog[0]['name'] === 'hero-section');
        $this->assertTrue(isset($catalog[0]['layout']['sections']));
    }

    public function testCliExportAndImportCommands(): void
    {
        $layoutManager = new LayoutManager(new \App\Modules\Experience\Infrastructure\Persistence\DatabasePageLayoutRepository($this->connection));
        $layoutManager->saveLayout('Test Layout', 'test-layout', ['sections' => []]);

        $exportCmd = new ExportLayoutCommand($layoutManager);
        $tmpFile = sys_get_temp_dir() . '/test_layout_export.json';

        ob_start();
        $exitCode = $exportCmd->handle('test-layout', $tmpFile);
        ob_end_clean();

        $this->assertTrue($exitCode === 0);
        $this->assertTrue(file_exists($tmpFile));

        $importCmd = new ImportLayoutCommand($layoutManager);
        ob_start();
        $importExitCode = $importCmd->handle($tmpFile);
        ob_end_clean();

        $this->assertTrue($importExitCode === 0);
        if (file_exists($tmpFile)) {
            unlink($tmpFile);
        }
    }

    public function testGraphQLPageBuilderMutations(): void
    {
        $layoutManager = new LayoutManager(new \App\Modules\Experience\Infrastructure\Persistence\DatabasePageLayoutRepository($this->connection));
        $customizer = new ThemeCustomizer(new \App\Modules\Experience\Infrastructure\Persistence\DatabaseThemeCustomizationRepository($this->connection));
        $executor = new class ($layoutManager, $customizer) implements GraphQLExecutorInterface {
            public function __construct(
                private readonly LayoutManager $layouts,
                private readonly ThemeCustomizer $customizer
            ) {
            }

            public function execute(string $query, array $variables, ServerRequestInterface $request): array
            {
                $id = $this->layouts->saveLayout(
                    (string)$variables['name'],
                    (string)$variables['slug'],
                    (array)$variables['layoutData']
                );
                $this->customizer->saveCustomization(
                    (string)$variables['theme'],
                    (string)$variables['section'],
                    (string)$variables['key'],
                    (string)$variables['value']
                );

                return [
                    'savePageLayout' => ['id' => $id],
                    'updateThemeCustomization' => ['status' => 'updated'],
                    'pageLayouts' => $this->layouts->getAllLayouts(),
                ];
            }
        };
        $controller = new GraphQLController($executor, true);

        $payload = [
            'query' => 'mutation { savePageLayout updateThemeCustomization pageLayouts }',
            'variables' => [
                'name' => 'GraphQL Test',
                'slug' => 'gql-test',
                'layoutData' => ['sections' => []],
                'theme' => 'default',
                'section' => 'colors',
                'key' => 'primary',
                'value' => '#112233',
            ],
        ];

        $req = new Psr7Request('POST', route_path('graphql'), [], json_encode($payload));
        $resp = $controller->handle($req);

        $this->assertTrue($resp->getStatusCode() === 200);
        $json = json_decode((string)$resp->getBody(), true);
        $this->assertTrue(isset($json['data']['savePageLayout']));
        $this->assertTrue(isset($json['data']['updateThemeCustomization']));
        $this->assertTrue(isset($json['data']['pageLayouts']));
    }
}
