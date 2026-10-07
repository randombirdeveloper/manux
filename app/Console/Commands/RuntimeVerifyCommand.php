<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\I18n\Translator;
use Framework\Contracts\Extension\CompiledRuntimeSnapshot;
use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\RuntimeSnapshotRepositoryInterface;
use Throwable;

final class RuntimeVerifyCommand implements CommandInterface
{
    private RuntimeSnapshotRepositoryInterface $repository;
    private Translator $translator;

    public function __construct(
        RuntimeSnapshotRepositoryInterface $repository,
        Translator $translator
    ) {
        $this->repository = $repository;
        $this->translator = $translator;
    }

    public function getName(): string
    {
        return 'runtime:verify';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.runtime_verify_desc');
    }

    public function execute(array $args): int
    {
        try {
            $snapshot = $this->repository->get(ExtensionScope::global());
            if ($snapshot === null) {
                $errorMsg = $this->translator->trans('cli.runtime_verify_not_found');
                echo $this->translator->trans('cli.command_failed', ['error' => $errorMsg]) . PHP_EOL;
                return 1;
            }

            if ($snapshot->getSchemaVersion() !== '3.0') {
                $errorMsg = $this->translator->trans('cli.runtime_verify_schema_mismatch', ['version' => $snapshot->getSchemaVersion()]);
                echo $this->translator->trans('cli.command_failed', ['error' => $errorMsg]) . PHP_EOL;
                return 1;
            }

            echo $this->translator->trans('cli.runtime_verify_success') . PHP_EOL;
            return 0;
        } catch (Throwable $e) {
            echo $this->translator->trans('cli.command_failed', ['error' => $e->getMessage()]) . PHP_EOL;
            return 1;
        }
    }
}
