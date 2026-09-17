<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class AdminSystemControllerBoundaryTest extends TestCase
{
    public function testAuditControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminAuditController::class);
        self::assertTrue($controller->isSubclassOf(\App\Http\Controllers\Admin\AbstractAdminController::class));

        $constructor = $controller->getConstructor();
        self::assertNotNull($constructor);
        foreach ($constructor->getParameters() as $parameter) {
            self::assertFalse($parameter->isOptional(), $parameter->getName());
            self::assertFalse($parameter->allowsNull(), $parameter->getName());
        }

        $contents = (string)file_get_contents($controller->getFileName());
        self::assertStringNotContainsString('app(', $contents);
        self::assertStringNotContainsString('Container::', $contents);
        self::assertStringNotContainsString('EntityStoreInterface', $contents);
        self::assertStringContainsString('AuditQueryService', $contents);
    }

    public function testWebhookDeliveryControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminWebhookDeliveryController::class);
        self::assertTrue($controller->isSubclassOf(\App\Http\Controllers\Admin\AbstractAdminController::class));

        $constructor = $controller->getConstructor();
        self::assertNotNull($constructor);
        foreach ($constructor->getParameters() as $parameter) {
            self::assertFalse($parameter->isOptional(), $parameter->getName());
            self::assertFalse($parameter->allowsNull(), $parameter->getName());
        }

        $contents = (string)file_get_contents($controller->getFileName());
        self::assertStringNotContainsString('app(', $contents);
        self::assertStringNotContainsString('Container::', $contents);
        self::assertStringNotContainsString('EntityStoreInterface', $contents);
        self::assertStringContainsString('WebhookDeliveryQueryService', $contents);
    }

    public function testSocialControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminSocialController::class);
        self::assertTrue($controller->isSubclassOf(\App\Http\Controllers\Admin\AbstractAdminController::class));

        $constructor = $controller->getConstructor();
        self::assertNotNull($constructor);
        foreach ($constructor->getParameters() as $parameter) {
            self::assertFalse($parameter->isOptional(), $parameter->getName());
            self::assertFalse($parameter->allowsNull(), $parameter->getName());
        }

        $contents = (string)file_get_contents($controller->getFileName());
        self::assertStringNotContainsString('app(', $contents);
        self::assertStringNotContainsString('Container::', $contents);
        self::assertStringNotContainsString('EntityStoreInterface', $contents);
        self::assertStringNotContainsString('$_SESSION', $contents);
        self::assertStringContainsString('SocialLinkService', $contents);
    }

    public function testContactControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminContactController::class);
        self::assertTrue($controller->isSubclassOf(\App\Http\Controllers\Admin\AbstractAdminController::class));

        $constructor = $controller->getConstructor();
        self::assertNotNull($constructor);
        foreach ($constructor->getParameters() as $parameter) {
            self::assertFalse($parameter->isOptional(), $parameter->getName());
            self::assertFalse($parameter->allowsNull(), $parameter->getName());
        }

        $contents = (string)file_get_contents($controller->getFileName());
        self::assertStringNotContainsString('app(', $contents);
        self::assertStringNotContainsString('Container::', $contents);
        self::assertStringNotContainsString('EntityStoreInterface', $contents);
        self::assertStringContainsString('ContactService', $contents);
    }

    public function testLogControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminLogController::class);
        self::assertTrue($controller->isSubclassOf(\App\Http\Controllers\Admin\AbstractAdminController::class));

        $constructor = $controller->getConstructor();
        self::assertNotNull($constructor);
        foreach ($constructor->getParameters() as $parameter) {
            self::assertFalse($parameter->isOptional(), $parameter->getName());
            self::assertFalse($parameter->allowsNull(), $parameter->getName());
        }

        $contents = (string)file_get_contents($controller->getFileName());
        self::assertStringNotContainsString('app(', $contents);
        self::assertStringNotContainsString('Container::', $contents);
        self::assertStringNotContainsString('EntityStoreInterface', $contents);
        self::assertStringContainsString('LogReaderService', $contents);
    }

    public function testSystemControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminSystemController::class);
        self::assertTrue($controller->isSubclassOf(\App\Http\Controllers\Admin\AbstractAdminController::class));

        $constructor = $controller->getConstructor();
        self::assertNotNull($constructor);
        foreach ($constructor->getParameters() as $parameter) {
            self::assertFalse($parameter->isOptional(), $parameter->getName());
            self::assertFalse($parameter->allowsNull(), $parameter->getName());
        }

        $contents = (string)file_get_contents($controller->getFileName());
        self::assertStringNotContainsString('app(', $contents);
        self::assertStringNotContainsString('Container::', $contents);
        self::assertStringNotContainsString('EntityStoreInterface', $contents);
        self::assertStringContainsString('SystemMetricsProviderInterface', $contents);
    }

    public function testMailTestControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminMailTestController::class);
        self::assertTrue($controller->isSubclassOf(\App\Http\Controllers\Admin\AbstractAdminController::class));

        $constructor = $controller->getConstructor();
        self::assertNotNull($constructor);
        foreach ($constructor->getParameters() as $parameter) {
            self::assertFalse($parameter->isOptional(), $parameter->getName());
            self::assertFalse($parameter->allowsNull(), $parameter->getName());
        }

        $contents = (string)file_get_contents($controller->getFileName());
        self::assertStringNotContainsString('app(', $contents);
        self::assertStringNotContainsString('Container::', $contents);
        self::assertStringNotContainsString('EntityStoreInterface', $contents);
        self::assertStringNotContainsString('$_SESSION', $contents);
        self::assertStringContainsString('MailTestService', $contents);
    }

    public function testMaintenanceControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminMaintenanceController::class);
        self::assertTrue($controller->isSubclassOf(\App\Http\Controllers\Admin\AbstractAdminController::class));

        $constructor = $controller->getConstructor();
        self::assertNotNull($constructor);
        foreach ($constructor->getParameters() as $parameter) {
            self::assertFalse($parameter->isOptional(), $parameter->getName());
            self::assertFalse($parameter->allowsNull(), $parameter->getName());
        }

        $contents = (string)file_get_contents($controller->getFileName());
        self::assertStringNotContainsString('app(', $contents);
        self::assertStringNotContainsString('Container::', $contents);
        self::assertStringNotContainsString('EntityStoreInterface', $contents);
        self::assertStringNotContainsString('$_SESSION', $contents);
        self::assertStringContainsString('MaintenanceManagerInterface', $contents);
    }

    public function testBotNotificationControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminBotNotificationController::class);
        self::assertTrue($controller->isSubclassOf(\App\Http\Controllers\Admin\AbstractAdminController::class));

        $constructor = $controller->getConstructor();
        self::assertNotNull($constructor);
        foreach ($constructor->getParameters() as $parameter) {
            self::assertFalse($parameter->isOptional(), $parameter->getName());
            self::assertFalse($parameter->allowsNull(), $parameter->getName());
        }

        $contents = (string)file_get_contents($controller->getFileName());
        self::assertStringNotContainsString('app(', $contents);
        self::assertStringNotContainsString('Container::', $contents);
        self::assertStringNotContainsString('EntityStoreInterface', $contents);
        self::assertStringNotContainsString('$_SESSION', $contents);
        self::assertStringContainsString('ChatbotNotifierInterface', $contents);
    }

    public function testQueueControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminQueueController::class);
        self::assertTrue($controller->isSubclassOf(\App\Http\Controllers\Admin\AbstractAdminController::class));

        $constructor = $controller->getConstructor();
        self::assertNotNull($constructor);
        foreach ($constructor->getParameters() as $parameter) {
            self::assertFalse($parameter->isOptional(), $parameter->getName());
            self::assertFalse($parameter->allowsNull(), $parameter->getName());
        }

        $contents = (string)file_get_contents($controller->getFileName());
        self::assertStringNotContainsString('app(', $contents);
        self::assertStringNotContainsString('Container::', $contents);
        self::assertStringNotContainsString('EntityStoreInterface', $contents);
        self::assertStringNotContainsString('$_SESSION', $contents);
        self::assertStringContainsString('QueueAdminService', $contents);
    }

    public function testAnnouncementControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminAnnouncementController::class);
        self::assertTrue($controller->isSubclassOf(\App\Http\Controllers\Admin\AbstractAdminController::class));

        $constructor = $controller->getConstructor();
        self::assertNotNull($constructor);
        foreach ($constructor->getParameters() as $parameter) {
            self::assertFalse($parameter->isOptional(), $parameter->getName());
            self::assertFalse($parameter->allowsNull(), $parameter->getName());
        }

        $contents = (string)file_get_contents($controller->getFileName());
        self::assertStringNotContainsString('app(', $contents);
        self::assertStringNotContainsString('Container::', $contents);
        self::assertStringNotContainsString('EntityStoreInterface', $contents);
        self::assertStringNotContainsString('$_SESSION', $contents);
        self::assertStringContainsString('AnnouncementService', $contents);
    }

    public function testUiShowcaseControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminUiShowcaseController::class);
        self::assertTrue($controller->isSubclassOf(\App\Http\Controllers\Admin\AbstractAdminController::class));

        $constructor = $controller->getConstructor();
        self::assertNotNull($constructor);
        foreach ($constructor->getParameters() as $parameter) {
            self::assertFalse($parameter->isOptional(), $parameter->getName());
            self::assertFalse($parameter->allowsNull(), $parameter->getName());
        }

        $contents = (string)file_get_contents($controller->getFileName());
        self::assertStringNotContainsString('app(', $contents);
        self::assertStringNotContainsString('Container::', $contents);
        self::assertStringNotContainsString('EntityStoreInterface', $contents);
        self::assertStringNotContainsString('$_SESSION', $contents);
        self::assertStringContainsString('UiShowcaseService', $contents);
    }

    public function testSecurityCenterControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminSecurityCenterController::class);
        self::assertTrue($controller->isSubclassOf(\App\Http\Controllers\Admin\AbstractAdminController::class));

        $constructor = $controller->getConstructor();
        self::assertNotNull($constructor);
        foreach ($constructor->getParameters() as $parameter) {
            self::assertFalse($parameter->isOptional(), $parameter->getName());
            self::assertFalse($parameter->allowsNull(), $parameter->getName());
        }

        $contents = (string)file_get_contents($controller->getFileName());
        self::assertStringNotContainsString('app(', $contents);
        self::assertStringNotContainsString('Container::', $contents);
        self::assertStringNotContainsString('EntityStoreInterface', $contents);
        self::assertStringNotContainsString('$_SESSION', $contents);
        self::assertStringContainsString('SecurityService', $contents);
    }

    public function testPrefixControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminPrefixController::class);
        self::assertTrue($controller->isSubclassOf(\App\Http\Controllers\Admin\AbstractAdminController::class));

        $constructor = $controller->getConstructor();
        self::assertNotNull($constructor);
        foreach ($constructor->getParameters() as $parameter) {
            self::assertFalse($parameter->isOptional(), $parameter->getName());
            self::assertFalse($parameter->allowsNull(), $parameter->getName());
        }

        $contents = (string)file_get_contents($controller->getFileName());
        self::assertStringNotContainsString('app(', $contents);
        self::assertStringNotContainsString('Container::', $contents);
        self::assertStringNotContainsString('EntityStoreInterface', $contents);
        self::assertStringNotContainsString('$_SESSION', $contents);
        self::assertStringContainsString('PrefixAdminService', $contents);
    }

    public function testBackupControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminBackupController::class);
        self::assertTrue($controller->isSubclassOf(\App\Http\Controllers\Admin\AbstractAdminController::class));

        $constructor = $controller->getConstructor();
        self::assertNotNull($constructor);
        foreach ($constructor->getParameters() as $parameter) {
            self::assertFalse($parameter->isOptional(), $parameter->getName());
            self::assertFalse($parameter->allowsNull(), $parameter->getName());
        }

        $contents = (string)file_get_contents($controller->getFileName());
        self::assertStringNotContainsString('app(', $contents);
        self::assertStringNotContainsString('Container::', $contents);
        self::assertStringNotContainsString('EntityStoreInterface', $contents);
        self::assertStringNotContainsString('$_SESSION', $contents);
        self::assertStringContainsString('BackupAdminService', $contents);
    }

    public function testLanguageControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminLanguageController::class);
        self::assertTrue($controller->isSubclassOf(\App\Http\Controllers\Admin\AbstractAdminController::class));

        $constructor = $controller->getConstructor();
        self::assertNotNull($constructor);
        foreach ($constructor->getParameters() as $parameter) {
            self::assertFalse($parameter->isOptional(), $parameter->getName());
            self::assertFalse($parameter->allowsNull(), $parameter->getName());
        }

        $contents = (string)file_get_contents($controller->getFileName());
        self::assertStringNotContainsString('app(', $contents);
        self::assertStringNotContainsString('Container::', $contents);
        self::assertStringNotContainsString('EntityStoreInterface', $contents);
        self::assertStringNotContainsString('$_SESSION', $contents);
        self::assertStringContainsString('LanguageAdminService', $contents);
    }

    public function testMediaControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminMediaController::class);
        self::assertTrue($controller->isSubclassOf(\App\Http\Controllers\Admin\AbstractAdminController::class));

        $constructor = $controller->getConstructor();
        self::assertNotNull($constructor);
        foreach ($constructor->getParameters() as $parameter) {
            self::assertFalse($parameter->isOptional(), $parameter->getName());
            self::assertFalse($parameter->allowsNull(), $parameter->getName());
        }

        $contents = (string)file_get_contents($controller->getFileName());
        self::assertStringNotContainsString('app(', $contents);
        self::assertStringNotContainsString('Container::', $contents);
        self::assertStringNotContainsString('EntityStoreInterface', $contents);
        self::assertStringNotContainsString('$_SESSION', $contents);
        self::assertStringContainsString('MediaAdminService', $contents);
    }

    public function testPluginControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminPluginController::class);
        self::assertTrue($controller->isSubclassOf(\App\Http\Controllers\Admin\AbstractAdminController::class));

        $constructor = $controller->getConstructor();
        self::assertNotNull($constructor);
        foreach ($constructor->getParameters() as $parameter) {
            self::assertFalse($parameter->isOptional(), $parameter->getName());
            self::assertFalse($parameter->allowsNull(), $parameter->getName());
        }

        $contents = (string)file_get_contents($controller->getFileName());
        self::assertStringNotContainsString('app(', $contents);
        self::assertStringNotContainsString('Container::', $contents);
        self::assertStringNotContainsString('EntityStoreInterface', $contents);
        self::assertStringNotContainsString('$_SESSION', $contents);
        self::assertStringContainsString('PluginAdminService', $contents);
    }

    public function testThemeControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminThemeController::class);
        self::assertTrue($controller->isSubclassOf(\App\Http\Controllers\Admin\AbstractAdminController::class));

        $constructor = $controller->getConstructor();
        self::assertNotNull($constructor);
        foreach ($constructor->getParameters() as $parameter) {
            self::assertFalse($parameter->isOptional(), $parameter->getName());
            self::assertFalse($parameter->allowsNull(), $parameter->getName());
        }

        $contents = (string)file_get_contents($controller->getFileName());
        self::assertStringNotContainsString('app(', $contents);
        self::assertStringNotContainsString('Container::', $contents);
        self::assertStringNotContainsString('EntityStoreInterface', $contents);
        self::assertStringNotContainsString('$_SESSION', $contents);
        self::assertStringContainsString('ThemeAdminService', $contents);
    }
}
