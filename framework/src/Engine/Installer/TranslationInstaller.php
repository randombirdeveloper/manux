<?php

declare(strict_types=1);

namespace Framework\Engine\Installer;

use Framework\Contracts\Extension\ContributionInstallerInterface;
use Framework\Contracts\TranslatorInterface;

final class TranslationInstaller implements ContributionInstallerInterface
{
    private ?TranslatorInterface $translator;
    private array $installedTranslations = [];

    public function __construct(?TranslatorInterface $translator = null)
    {
        $this->translator = $translator;
    }

    public function install(string $extensionId, array $contributions): void
    {
        $this->installedTranslations[$extensionId] = $contributions;
    }

    public function uninstall(string $extensionId): void
    {
        unset($this->installedTranslations[$extensionId]);
    }

    public function getInstalledTranslations(): array
    {
        return $this->installedTranslations;
    }

    public function getTranslator(): ?TranslatorInterface
    {
        return $this->translator;
    }
}
