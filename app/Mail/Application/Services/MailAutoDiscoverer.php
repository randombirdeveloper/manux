<?php

declare(strict_types=1);

namespace App\Mail\Application\Services;

use App\Core\Container;
use App\Core\Path;
use App\Mail\Domain\Contracts\MailBlockInterface;
use App\Mail\Domain\Contracts\MailLayoutInterface;
use App\Mail\Domain\Contracts\MailPurposeInterface;
use App\Mail\Domain\Layouts\AnnouncementLayout;
use App\Mail\Domain\Layouts\CardLayout;
use App\Mail\Domain\Layouts\CorporateLayout;
use App\Mail\Domain\Layouts\MinimalLayout;
use App\Mail\Domain\Layouts\NewsletterLayout;
use App\Mail\Domain\Blocks\ButtonBlock;
use App\Mail\Domain\Blocks\ContentListBlock;
use App\Mail\Domain\Blocks\DividerBlock;
use App\Mail\Domain\Blocks\HeadingBlock;
use App\Mail\Domain\Blocks\ImageBlock;
use App\Mail\Domain\Blocks\RichTextBlock;
use App\Mail\Domain\Blocks\SpacerBlock;
use App\Mail\Domain\Purposes\DigestPurpose;
use App\Mail\Domain\Purposes\EmailChangePurpose;
use App\Mail\Domain\Purposes\EmailVerificationPurpose;
use App\Mail\Domain\Purposes\MailTestPurpose;
use App\Mail\Domain\Purposes\NewsletterPurpose;
use App\Mail\Domain\Purposes\NotificationPurpose;
use App\Mail\Domain\Purposes\PasswordResetPurpose;
use Framework\Contracts\Extension\CompiledRuntimeSnapshot;
use ReflectionClass;

class MailAutoDiscoverer
{
    private static ?self $instance = null;
    private ?MailRegistry $cachedRegistry = null;

    public function __construct(
        private readonly ?Container $container = null
    ) {
    }

    public static function getInstance(?Container $container = null): self
    {
        if (self::$instance === null) {
            self::$instance = new self($container);
        }

        return self::$instance;
    }

    public function discover(?MailRegistry $targetRegistry = null): MailRegistry
    {
        if ($this->cachedRegistry !== null && $targetRegistry === null) {
            return $this->cachedRegistry;
        }

        $registry = $targetRegistry ?? new MailRegistry();

        $this->registerCoreComponents($registry);
        $this->discoverPluginComponents($registry);

        if ($targetRegistry === null) {
            $this->cachedRegistry = $registry;
        }

        return $registry;
    }

    public function clearCache(): void
    {
        $this->cachedRegistry = null;
    }

    private function registerCoreComponents(MailRegistry $registry): void
    {
        $registry->registerLayout(new MinimalLayout());
        $registry->registerLayout(new CorporateLayout());
        $registry->registerLayout(new CardLayout());
        $registry->registerLayout(new AnnouncementLayout());
        $registry->registerLayout(new NewsletterLayout());

        $registry->registerBlock(new HeadingBlock());
        $registry->registerBlock(new RichTextBlock());
        $registry->registerBlock(new ImageBlock());
        $registry->registerBlock(new ButtonBlock());
        $registry->registerBlock(new DividerBlock());
        $registry->registerBlock(new SpacerBlock());
        $registry->registerBlock(new ContentListBlock());

        $registry->registerPurpose(new PasswordResetPurpose());
        $registry->registerPurpose(new EmailVerificationPurpose());
        $registry->registerPurpose(new EmailChangePurpose());
        $registry->registerPurpose(new NewsletterPurpose());
        $registry->registerPurpose(new NotificationPurpose());
        $registry->registerPurpose(new DigestPurpose());
        $registry->registerPurpose(new MailTestPurpose());
    }

    private function discoverPluginComponents(MailRegistry $registry): void
    {
        $pluginsDirs = [
            Path::app('Plugins'),
            Path::base('plugins'),
        ];

        $activeIds = [];
        if ($this->container !== null && $this->container->has(CompiledRuntimeSnapshot::class)) {
            $snapshot = $this->container->get(CompiledRuntimeSnapshot::class);
            if ($snapshot instanceof CompiledRuntimeSnapshot) {
                $activeIds = $snapshot->getActiveExtensionIds();
            }
        }

        foreach ($pluginsDirs as $baseDir) {
            if (!is_dir($baseDir)) {
                continue;
            }

            $entries = scandir($baseDir) ?: [];
            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..' || !is_dir($baseDir . '/' . $entry)) {
                    continue;
                }

                $pluginSlug = strtolower(preg_replace('/Plugin$/', '', $entry) ?? $entry);
                $isActive = function_exists('plugin_active')
                    ? plugin_active($pluginSlug) || plugin_active($entry)
                    : (empty($activeIds) || in_array($pluginSlug, $activeIds, true) || in_array($entry, $activeIds, true));

                if (!$isActive) {
                    continue;
                }

                $pluginDir = $baseDir . '/' . $entry;
                $this->scanDirectoryForMailComponents($pluginDir . '/Mail', $registry, "App\\Plugins\\{$entry}\\Mail");
                $this->scanDirectoryForMailComponents($pluginDir . '/src/Mail', $registry, "Plugins\\{$entry}\\Mail");
            }
        }
    }

    private function scanDirectoryForMailComponents(string $dir, MailRegistry $registry, string $namespacePrefix): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $categories = [
            'Layouts' => MailLayoutInterface::class,
            'Blocks' => MailBlockInterface::class,
            'Purposes' => MailPurposeInterface::class,
        ];

        foreach ($categories as $subDir => $interfaceClass) {
            $targetDir = $dir . '/' . $subDir;
            if (!is_dir($targetDir)) {
                continue;
            }

            $files = scandir($targetDir) ?: [];
            foreach ($files as $file) {
                if (!str_ends_with($file, '.php')) {
                    continue;
                }

                $className = substr($file, 0, -4);
                $fullClass = $namespacePrefix . '\\' . $subDir . '\\' . $className;

                if (!class_exists($fullClass)) {
                    $filePath = $targetDir . '/' . $file;
                    if (file_exists($filePath)) {
                        \App\Core\FileLoader::requireOnce($filePath);
                    }
                }

                if (!class_exists($fullClass)) {
                    continue;
                }

                $ref = new ReflectionClass($fullClass);
                if ($ref->isAbstract() || !$ref->isInstantiable() || !$ref->implementsInterface($interfaceClass)) {
                    continue;
                }

                $instance = $this->instantiateClass($fullClass);
                if ($instance instanceof MailLayoutInterface) {
                    $registry->registerLayout($instance);
                } elseif ($instance instanceof MailBlockInterface) {
                    $registry->registerBlock($instance);
                } elseif ($instance instanceof MailPurposeInterface) {
                    $registry->registerPurpose($instance);
                }
            }
        }
    }

    private function instantiateClass(string $className): object
    {
        if ($this->container !== null && $this->container->has($className)) {
            return $this->container->get($className);
        }

        return new $className();
    }
}
