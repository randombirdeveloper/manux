<?php

declare(strict_types=1);

namespace App\Database\LiveMigration;

use App\Database\Connection;
use RuntimeException;

final class DataSyncCoordinator
{
    private SnapshotReplicator $replicator;
    private DataIntegrityVerifier $verifier;

    public function __construct(
        ?SnapshotReplicator $replicator = null,
        ?DataIntegrityVerifier $verifier = null
    ) {
        $this->replicator = $replicator ?? new SnapshotReplicator();
        $this->verifier = $verifier ?? new DataIntegrityVerifier();
    }

    public function runFullMigration(
        ZeroDowntimeMigrationGateway $gateway,
        array $tableNames = [],
        bool $autoCutover = true
    ): array {
        $shadow = $gateway->getShadowConnection();
        if ($shadow === null) {
            throw new RuntimeException('Shadow connection is required for live migration.');
        }

        $sourcePdo = $gateway->getPrimaryConnection()->getPdo();
        $targetPdo = $shadow->getPdo();

        $gateway->setMode(MigrationMode::DUAL_WRITE);

        $gateway->setMode(MigrationMode::REPLICATION);
        $snapshotStats = $this->replicator->replicateTables($sourcePdo, $targetPdo, $tableNames);

        $replayedCdcCount = $gateway->replayPendingChanges();

        $gateway->setMode(MigrationMode::VERIFICATION);
        $integrityReport = $this->verifier->verifyParity($sourcePdo, $targetPdo, $tableNames);

        $cutoverExecuted = false;
        $rollbackExecuted = false;

        if ($integrityReport['is_consistent'] && $autoCutover) {
            $gateway->cutover();
            $cutoverExecuted = true;
        } elseif (!$integrityReport['is_consistent']) {
            $gateway->rollback();
            $rollbackExecuted = true;
        }

        return [
            'success' => $integrityReport['is_consistent'],
            'mode' => $gateway->getMode()->value,
            'cutover_executed' => $cutoverExecuted,
            'rollback_executed' => $rollbackExecuted,
            'snapshot_stats' => $snapshotStats,
            'replayed_cdc_count' => $replayedCdcCount,
            'integrity_report' => $integrityReport,
            'gateway_metrics' => $gateway->getMetrics(),
        ];
    }
}
