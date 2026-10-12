<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Core\Routing\RouteCatalog;
use PHPUnit\Framework\TestCase;

final class RouteReferenceIntegrityTest extends TestCase
{
    public function testCriticalUiAndPluginRoutesExistInCatalog(): void
    {
        $catalog = RouteCatalog::getDefaultInstance();
        $names = [
            'forum_overview.fragment',
            'user.email_change.confirm.post',
            'user.profile',
            'user.settings.index',
            'admin.plugins.check_updates',
            'admin.plugins.test_connection',
            'admin.plugins.marketplace_install',
            'admin.plugins.marketplace_update',
            'admin.oauth.settings',
            'admin.oauth.settings.update',
            'admin.anime_emotes.index',
            'admin.antispam',
            'admin.attachments.settings',
            'admin.content_shield.index',
            'admin.drafts.settings',
            'admin.plugins.multi_lang.settings',
            'admin.spa',
            'admin.warnings',
        ];

        foreach ($names as $name) {
            self::assertTrue($catalog->has($name), $name);
        }
    }

    public function testCriticalApiEndpointAliasesResolveToRegisteredPaths(): void
    {
        $catalog = RouteCatalog::getDefaultInstance();
        $pairs = [
            'api.v1.maintenance.status' => 'api.v1.get.maintenance.status',
            'api.v1.post.maintenance.bypass' => 'api.v1.post.maintenance.bypass',
            'api.v1.telemetry.web_vitals' => 'api.v1.post.telemetry.web_vitals',
            'api.v1.webhooks.inbound_reply' => 'api.v1.post.webhooks.inbound_reply',
            'api.v1.auth.passkey.login.options' => 'api.v1.post.auth.passkey.login.options',
            'api.v1.auth.passkey.login.verify' => 'api.v1.post.auth.passkey.login.verify',
            'api.v1.put.user.preferences.feed_tab' => 'api.v1.put.user.feed-preferences',
        ];

        foreach ($pairs as $endpointKey => $routeName) {
            $route = $catalog->get($routeName);
            self::assertNotNull($route, $routeName);
            self::assertSame($route->getPath(), endpoint_resolve($endpointKey), $endpointKey);
        }
    }
}
