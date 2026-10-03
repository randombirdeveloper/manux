<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Database\Backup\BackupVerificationService;
use App\I18n\Translator;

final class BackupVerifyCommand implements CommandInterface
{
    public function __construct(
        private readonly ?Translator $translator = null,
        private readonly ?BackupVerificationService $verificationService = null
    ) {
    }

    public function getName(): string
    {
        return 'backup:verify';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('cli.backup_verify_desc') ?? __('cli.backup_verify_desc');
    }

    public function execute(array $args): int
    {
        $dumpPath = sys_get_temp_dir() . '/forum_backup_verify_' . bin2hex(random_bytes(8)) . '.sql';

        foreach ($args as $arg) {
            if (str_starts_with($arg, '--path=')) {
                $dumpPath = substr($arg, 7);
            }
        }

        $service = $this->verificationService ?? new BackupVerificationService();
        $result = $service->verify($dumpPath);

        if ($result['status'] !== 'verified' || !($result['parity'] ?? false)) {
            $failMsg = $this->translator?->trans('cli.backup_verify_failed') ?? __('cli.backup_verify_failed');
            echo $failMsg . PHP_EOL;
            return 1;
        }

        $report = $this->translator?->trans('cli.backup_verify_report', [
            'tables' => (string)$result['tables_verified'],
            'rows' => (string)$result['total_rows_restored'],
            'duration' => (string)$result['duration_ms'],
        ]) ?? __('cli.backup_verify_report', [
            'tables' => (string)$result['tables_verified'],
            'rows' => (string)$result['total_rows_restored'],
            'duration' => (string)$result['duration_ms'],
        ]);

        echo $report . PHP_EOL;

        $successMsg = $this->translator?->trans('cli.backup_verify_success') ?? __('cli.backup_verify_success');
        echo $successMsg . PHP_EOL;

        return 0;
    }
}
