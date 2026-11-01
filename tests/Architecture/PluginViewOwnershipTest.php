<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class PluginViewOwnershipTest extends TestCase
{
    public function testNoCanonicalPluginViewsInThemesDefaultAdmin(): void
    {
        $forbiddenFiles = [
            'themes/default/admin/login/honeypot.twig',
            'themes/default/admin/polls/index.twig',
            'themes/default/admin/polls/add.twig',
            'themes/default/admin/polls/edit.twig',
            'themes/default/admin/social/index.twig',
            'themes/default/admin/badges/index.twig',
            'themes/default/admin/announcements/index.twig',
            'themes/default/admin/custom_pages/index.twig',
            'themes/default/admin/webhooks/index.twig',
        ];

        $root = dirname(__DIR__, 2);
        foreach ($forbiddenFiles as $relPath) {
            self::assertFileDoesNotExist(
                $root . '/' . $relPath,
                "Canonical plugin view {$relPath} must not exist in themes/default/admin"
            );
        }
    }

    public function testNoLargeInlineHtmlBlocksInPluginClasses(): void
    {
        $root = dirname(__DIR__, 2);
        $pluginFiles = glob($root . '/app/Plugins/*/*.php') ?: [];

        foreach ($pluginFiles as $file) {
            $base = basename($file);
            if (str_ends_with($base, 'ServiceProvider.php') || $base === 'manifest.php') {
                continue;
            }

            $content = (string)file_get_contents($file);
            preg_match_all('/<div\b[^>]*>.*?<\/div>/is', $content, $matches);
            foreach ($matches[0] as $html) {
                self::assertLessThanOrEqual(
                    500,
                    strlen($html),
                    "Plugin class {$base} contains large inline HTML block (" . strlen($html) . " chars). Move to component partial."
                );
            }
        }
    }

    public function testUIPluginsHaveViewsInResourcesViews(): void
    {
        $root = dirname(__DIR__, 2);
        $expectedUiPlugins = [
            'AiAssistantPlugin',
            'AnalyticsDashboardPlugin',
            'AnnouncementPlugin',
            'AntiSpamPlugin',
            'AttachmentPlugin',
            'BadgePlugin',
            'DiscordTelegramNotifierPlugin',
            'HoneypotAuthPlugin',
            'MailTesterPlugin',
            'MyAnimeListPlugin',
            'NewsletterPlugin',
            'OAuthPlugins',
            'PageBuilderPlugin',
            'PollPlugin',
            'ProfileDecorationPlugin',
            'PwaPlugin',
            'ReputationContentConcealPlugin',
            'ReputationStorePlugin',
            'SiteSeoPlugin',
            'SocialMediaPlugin',
            'SpaNavigationPlugin',
            'TopicDraftPlugin',
            'TwoFactorAuthPlugin',
            'UserBlockPlugin',
            'WarningSystemPlugin',
            'WebhookPlugin',
        ];

        foreach ($expectedUiPlugins as $plugin) {
            $viewsDir = $root . "/app/Plugins/{$plugin}/Resources/views";
            self::assertDirectoryExists(
                $viewsDir,
                "UI Plugin {$plugin} must have Resources/views directory"
            );

            $files = [];
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($viewsDir, \FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    self::assertNotSame('php', strtolower($file->getExtension()), $file->getPathname());
                    if ($file->getExtension() === 'twig') {
                        $files[] = $file->getPathname();
                    }
                }
            }

            self::assertNotEmpty(
                $files,
                "UI Plugin {$plugin} must contain at least one Twig view in Resources/views"
            );
        }
    }
}
