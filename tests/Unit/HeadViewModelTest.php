<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\ViewModels\HeadViewModel;
use PHPUnit\Framework\TestCase;

final class HeadViewModelTest extends TestCase
{
    public function testHeadViewModelProvidesApiEndpointsInAppConfig(): void
    {
        $viewModel = new HeadViewModel(
            title: 'Test Page',
            currentRoute: 'home',
            locale: 'en',
            userId: 1,
            tenantId: 1
        );

        $htmlEscapedJson = $viewModel->getAppConfigJson();
        $rawJson = htmlspecialchars_decode($htmlEscapedJson, ENT_QUOTES);
        self::assertJson($rawJson);

        $decoded = json_decode($rawJson, true);
        self::assertIsArray($decoded);
        self::assertArrayHasKey('api', $decoded);
        self::assertArrayHasKey('feedDiscover', $decoded['api']);
        self::assertSame('/api/v1/feed/discover', $decoded['api']['feedDiscover']);
    }
}
