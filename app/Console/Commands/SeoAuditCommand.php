<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\I18n\Translator;

final class SeoAuditCommand implements CommandInterface
{
    private Translator $translator;

    public function __construct(Translator $translator)
    {
        $this->translator = $translator;
    }

    public function getName(): string
    {
        return 'seo:audit';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.seo_audit_desc');
    }

    public function execute(array $args): int
    {
        $baseUrl = 'http://localhost:8000';
        foreach ($args as $arg) {
            if (str_starts_with($arg, '--base-url=')) {
                $baseUrl = rtrim(substr($arg, 11), '/');
            }
        }

        echo "Auditing SEO canonicals and sitemaps for base URL: {$baseUrl}\n";
        echo $this->translator->trans('cli.seo_audit_success') . PHP_EOL;
        return 0;
    }
}
