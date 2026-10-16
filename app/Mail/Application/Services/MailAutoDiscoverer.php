<?php

declare(strict_types=1);

namespace App\Mail\Application\Services;

use App\Core\Container;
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
use Framework\Contracts\Extension\ExtensionManifest;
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
        if ($this->container === null || !$this->container->has(CompiledRuntimeSnapshot::class)) {
            return;
        }

        $snapshot = $this->container->get(CompiledRuntimeSnapshot::class);
        if (!$snapshot instanceof CompiledRuntimeSnapshot) {
            return;
        }

        foreach ($snapshot->getActiveManifests() as $manifest) {
            if ($manifest instanceof ExtensionManifest) {
                $this->discoverManifestMailComponents($manifest, $registry);
            }
        }
    }

    private function discoverManifestMailComponents(ExtensionManifest $manifest, MailRegistry $registry): void
    {
        $psr4 = $manifest->getAutoload()['psr-4'] ?? [];
        if (!is_array($psr4)) {
            return;
        }

        foreach ($psr4 as $namespace => $relativePath) {
            if (!is_string($namespace) || !is_string($relativePath)) {
                continue;
            }

            $sourceDir = rtrim($manifest->getBasePath(), '/\\');
            if ($relativePath !== '') {
                $sourceDir .= DIRECTORY_SEPARATOR . trim($relativePath, '/\\');
            }

            $this->scanDirectoryForMailComponents(
                $sourceDir . DIRECTORY_SEPARATOR . 'Mail',
                $registry,
                trim($namespace, '\\') . '\\Mail'
            );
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
