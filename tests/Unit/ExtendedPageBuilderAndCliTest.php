<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Console\Commands\ExportLayoutCommand;
use App\Console\Commands\ImportLayoutCommand;
use App\Database\Connection;
use App\Database\MigrationRunner;
use App\GraphQL\GraphQLController;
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

        assert(!empty($catalog));
        assert($catalog[0]['name'] === 'hero-section');
        assert(isset($catalog[0]['layout']['sections']));
    }

    public function testCliExportAndImportCommands(): void
    {
        $layoutManager = new LayoutManager($this->connection);
        $layoutManager->saveLayout('Test Layout', 'test-layout', ['sections' => []]);

        $exportCmd = new ExportLayoutCommand($layoutManager);
        $tmpFile = sys_get_temp_dir() . '/test_layout_export.json';

        ob_start();
        $exitCode = $exportCmd->handle('test-layout', $tmpFile);
        ob_end_clean();

        assert($exitCode === 0);
        assert(file_exists($tmpFile));

        $importCmd = new ImportLayoutCommand($layoutManager);
        ob_start();
        $importExitCode = $importCmd->handle($tmpFile);
        ob_end_clean();

        assert($importExitCode === 0);
        if (file_exists($tmpFile)) {
            unlink($tmpFile);
        }
    }

    public function testGraphQLPageBuilderMutations(): void
    {
        $layoutManager = new LayoutManager($this->connection);
        $customizer = new ThemeCustomizer($this->connection);
        $controller = new GraphQLController(null, $layoutManager, $customizer);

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

        $req = new Psr7Request('POST', '/graphql', [], json_encode($payload));
        $resp = $controller->handle($req);

        assert($resp->getStatusCode() === 200);
        $json = json_decode((string)$resp->getBody(), true);
        assert(isset($json['data']['savePageLayout']));
        assert(isset($json['data']['updateThemeCustomization']));
        assert(isset($json['data']['pageLayouts']));
    }
}
