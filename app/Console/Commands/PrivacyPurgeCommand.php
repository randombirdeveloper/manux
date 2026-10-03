<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\I18n\Translator;
use App\Privacy\RetentionPolicyRunner;

final class PrivacyPurgeCommand implements CommandInterface
{
    public function __construct(
        private readonly ?Translator $translator = null,
        private readonly ?RetentionPolicyRunner $retentionRunner = null
    ) {
    }

    public function getName(): string
    {
        return 'privacy:purge';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('privacy.cli.purge_desc') ?? __('privacy.cli.purge_desc');
    }

    public function execute(array $args): int
    {
        $auditDays = 365;
        $telemetryDays = 30;
        $sessionsDays = 30;
        $notificationsDays = 90;

        foreach ($args as $arg) {
            if (str_starts_with($arg, '--audit-days=')) {
                $auditDays = (int)substr($arg, 13);
            } elseif (str_starts_with($arg, '--telemetry-days=')) {
                $telemetryDays = (int)substr($arg, 17);
            } elseif (str_starts_with($arg, '--sessions-days=')) {
                $sessionsDays = (int)substr($arg, 16);
            } elseif (str_starts_with($arg, '--notifications-days=')) {
                $notificationsDays = (int)substr($arg, 21);
            }
        }

        $runner = $this->retentionRunner ?? new RetentionPolicyRunner();
        $results = $runner->runAll([
            'audit_logs' => $auditDays,
            'telemetry' => $telemetryDays,
            'sessions' => $sessionsDays,
            'notifications' => $notificationsDays,
        ]);

        $summary = $this->translator?->trans('privacy.cli.purge_summary', [
            'audit' => (string)$results['audit_logs_purged'],
            'telemetry' => (string)$results['telemetry_purged'],
            'sessions' => (string)$results['sessions_purged'],
            'notifications' => (string)$results['notifications_purged'],
        ]) ?? __('privacy.cli.purge_summary', [
            'audit' => (string)$results['audit_logs_purged'],
            'telemetry' => (string)$results['telemetry_purged'],
            'sessions' => (string)$results['sessions_purged'],
            'notifications' => (string)$results['notifications_purged'],
        ]);

        echo $summary . PHP_EOL;

        return 0;
    }
}
