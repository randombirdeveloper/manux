<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class AdminControllerBoundaryTest extends TestCase
{
    public function testAdminControllersDoNotAccessSuperglobalsDirectly(): void
    {
        $violations = [];
        $controllerFiles = glob(dirname(__DIR__, 2) . '/app/Http/Controllers/Admin/*.php') ?: [];

        foreach ($controllerFiles as $file) {
            $contents = (string)file_get_contents($file);
            if (preg_match('/\b\$_SESSION\b|\b\$_FILES\b/', $contents) === 1) {
                $violations[] = $file;
            }
        }

        self::assertSame([], $violations);
    }

    public function testCategoryControllerDelegatesEntityWritesToApplicationService(): void
    {
        $file = dirname(__DIR__, 2) . '/app/Http/Controllers/Admin/AdminCategoryController.php';
        $contents = (string)file_get_contents($file);

        self::assertStringNotContainsString('new Category()', $contents);
        self::assertStringNotContainsString('new CategoryRoleAccess()', $contents);
        self::assertStringNotContainsString('new \\App\\Plugins\\ThreadSeoPlugin\\Services\\CategorySeoService()', $contents);
        self::assertStringContainsString('$this->commands->create(', $contents);
        self::assertStringContainsString('$this->commands->update(', $contents);
    }

    public function testCategoryControllerUsesStrictConstructorInjection(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminCategoryController::class);
        $constructor = $controller->getConstructor();

        self::assertNotNull($constructor);
        foreach ($constructor->getParameters() as $parameter) {
            self::assertFalse($parameter->isOptional(), $parameter->getName());
            self::assertFalse($parameter->allowsNull(), $parameter->getName());
        }

        $contents = (string)file_get_contents($controller->getFileName());
        self::assertStringNotContainsString('Container::', $contents);
        self::assertStringNotContainsString('app(', $contents);
        self::assertStringNotContainsString('EntityStoreInterface', $contents);
        self::assertStringNotContainsString('new CategoryCommandService', $contents);
        self::assertStringNotContainsString('new CategoryQueryService', $contents);
    }

    public function testBadgeControllerDelegatesReadsAndMutations(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminBadgeController::class);
        self::assertTrue($controller->isSubclassOf(\App\Http\Controllers\Admin\AbstractAdminController::class));
        $constructor = $controller->getConstructor();

        self::assertNotNull($constructor);
        foreach ($constructor->getParameters() as $parameter) {
            self::assertFalse($parameter->isOptional(), $parameter->getName());
            self::assertFalse($parameter->allowsNull(), $parameter->getName());
        }

        $contents = (string)file_get_contents($controller->getFileName());
        self::assertStringNotContainsString('EntityStoreInterface', $contents);
        self::assertStringNotContainsString('new Badge()', $contents);
        self::assertStringNotContainsString('->persist(', $contents);
        self::assertStringNotContainsString('->flush(', $contents);
        self::assertStringContainsString('$this->commands->create(', $contents);
        self::assertStringContainsString('$this->commands->update(', $contents);
        self::assertStringContainsString('$this->commands->bulk(', $contents);
        self::assertStringContainsString('$this->queries->getBadgesByMinimumReputation(', $contents);
    }

    public function testSearchControllerUsesStrictConstructorInjection(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminSearchController::class);
        $constructor = $controller->getConstructor();

        self::assertNotNull($constructor);
        foreach ($constructor->getParameters() as $parameter) {
            self::assertFalse($parameter->isOptional(), $parameter->getName());
            self::assertFalse($parameter->allowsNull(), $parameter->getName());
        }

        $contents = (string)file_get_contents($controller->getFileName());
        self::assertStringNotContainsString('app(', $contents);
        self::assertStringContainsString('AdminResponder', $contents);
    }

    public function testTopicControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminTopicController::class);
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
        self::assertStringContainsString('TopicCommandService', $contents);
        self::assertStringContainsString('TopicQueryService', $contents);
    }

    public function testTagControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminTagController::class);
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
        self::assertStringContainsString('TagCommandService', $contents);
        self::assertStringContainsString('TagQueryService', $contents);
    }

    public function testPostRevisionControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminPostRevisionController::class);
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
        self::assertStringNotContainsString('new class implements DiffRendererInterface', $contents);
        self::assertStringContainsString('PostRevisionService', $contents);
        self::assertStringContainsString('DiffRendererInterface', $contents);
    }

    public function testPollControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminPollController::class);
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
        self::assertStringContainsString('PollCommandService', $contents);
        self::assertStringContainsString('PollQueryService', $contents);
    }

    public function testWebhookControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminWebhookController::class);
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
        self::assertStringNotContainsString('new WebhookDispatcher', $contents);
        self::assertStringContainsString('WebhookCommandService', $contents);
        self::assertStringContainsString('WebhookQueryService', $contents);
    }

    public function testModerationControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminModerationController::class);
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
        self::assertStringContainsString('ModerationCommandService', $contents);
        self::assertStringContainsString('ModerationQueryService', $contents);
    }

    public function testRoleControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminRoleController::class);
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
        self::assertStringContainsString('RoleCommandService', $contents);
        self::assertStringContainsString('RoleQueryService', $contents);
        self::assertStringContainsString('BadgeDesignParser', $contents);
        self::assertStringContainsString('PermissionCatalogService', $contents);
        self::assertStringContainsString('RoleTablePresenter', $contents);
    }

    public function testMemberControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminMemberController::class);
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
        self::assertStringContainsString('MemberCommandService', $contents);
        self::assertStringContainsString('MemberQueryService', $contents);
    }

    public function testSettingsControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminSettingsController::class);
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
        self::assertStringContainsString('SettingService', $contents);
    }

    public function testAuthControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminAuthController::class);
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
        self::assertStringContainsString('AdminAuthService', $contents);
    }

    public function testOutboxControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminOutboxController::class);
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
        self::assertStringContainsString('OutboxCommandService', $contents);
        self::assertStringContainsString('OutboxQueryService', $contents);
    }

    public function testHoneypotControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminHoneypotController::class);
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
        self::assertStringContainsString('HoneypotService', $contents);
    }

    public function testNotificationTemplateControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminNotificationTemplateController::class);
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
        self::assertStringContainsString('NotificationTemplateService', $contents);
    }

    public function testSearchControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminSearchController::class);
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
        self::assertStringContainsString('AdminSearchService', $contents);
    }

    public function testPrivateMessageControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminPrivateMessageController::class);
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
        self::assertStringContainsString('PrivateMessageQueryService', $contents);
    }

    public function testTokenControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminTokenController::class);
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
        self::assertStringContainsString('TokenService', $contents);
    }

    public function testDashboardControllerUsesStrictConstructorInjectionAndExtendsAbstractAdminController(): void
    {
        $controller = new \ReflectionClass(\App\Http\Controllers\Admin\AdminDashboardController::class);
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
        self::assertStringContainsString('DashboardQueryService', $contents);
    }
}
