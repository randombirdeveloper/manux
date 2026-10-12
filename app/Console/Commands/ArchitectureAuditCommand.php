<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\I18n\Translator;

class ArchitectureAuditCommand implements CommandInterface
{
    public function __construct(
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'architecture:audit';
    }

    public function getDescription(): string
    {
        return $this->translate('cli.architecture_audit_desc');
    }

    public function execute(array $args): int
    {
        $violations = [];
        $appPath = \App\Core\Path::app();

        $this->checkFileSizeLimits($appPath, $violations);
        $this->checkOffsetPaginationUsage($appPath, $violations);

        if (empty($violations)) {
            echo $this->translate('cli.command_result', [
                'status' => $this->translate('cli.status_ok'),
                'message' => $this->translate('cli.architecture_audit_success'),
            ]) . PHP_EOL;
            return 0;
        }

        echo $this->translate('cli.command_result', [
            'status' => $this->translate('cli.status_error'),
            'message' => $this->translate('cli.architecture_audit_failed', ['count' => (string)count($violations)]),
        ]) . PHP_EOL;

        foreach ($violations as $violation) {
            echo " - {$violation}" . PHP_EOL;
        }

        return 1;
    }

    private const array ALLOWLIST = [
        'app/Http/Controllers/Web/Forum/ThreadDetailPresenter.php' => true,
        'app/View/Components/Forum/DiscussionToolbarRenderer.php' => true,
        'app/Services/DiscussionQueryService.php' => true,
    ];

    private function checkFileSizeLimits(string $path, array &$violations): void
    {
        $root = \App\Core\Path::base();
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
                continue;
            }

            $pathname = str_replace('\\', '/', $file->getPathname());
            if (
                str_contains($pathname, '/Resources/lang/')
                || str_contains($pathname, '/Resources/views/')
                || str_contains($pathname, '/Metadata/')
                || str_contains($pathname, '/Migrations/')
                || str_contains($pathname, '/Resources/assets/')
            ) {
                continue;
            }

            $relativePath = str_replace($root, '', $pathname);
            if (!is_string($relativePath)) {
                continue;
            }
            $relative = ltrim($relativePath, '/');
            if (isset(self::ALLOWLIST[$relative])) {
                continue;
            }

            $content = (string)file_get_contents($pathname);
            $lines = count(explode("\n", $content));
            if ($lines > 300) {
                $violations[] = "[Size Limit >300 lines] " . $file->getFilename() . " ({$lines} lines)";
            }
        }
    }

    private function checkOffsetPaginationUsage(string $path, array &$violations): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $filename = $file->getFilename();
                if (str_contains($filename, 'Migration') || str_contains($filename, 'Test')) {
                    continue;
                }
                $content = (string)file_get_contents($file->getPathname());
                if (preg_match('/\bOFFSET\s+\d+\b/i', $content) === 1) {
                    $violations[] = "[Prohibited SQL OFFSET] " . $file->getFilename();
                }
            }
        }
    }

    private function translate(string $key, array $replace = []): string
    {
        if ($this->translator !== null) {
            return $this->translator->trans($key, $replace);
        }
        return __($key, $replace);
    }
}
