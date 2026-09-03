# Disaster Recovery Runbook: Backup & Restore

## 1. Overview & Service Level Objectives

- **Target RPO (Recovery Point Objective)**: < 1 hour (via periodic snapshots + WAL logs).
- **Target RTO (Recovery Time Objective)**: < 15 minutes for core database restoration.
- **Supported Databases**: SQLite, MySQL, MariaDB.

---

## 2. Backup Execution

To generate a full snapshot of the forum data (categories, users, threads, posts, badges):

```bash
# Default backup to storage/backups/backup_YYYYMMDD_HHMMSS.json
php bin/backup.php

# Custom output destination
php bin/backup.php /path/to/custom_backup.json
```

Automated backup via Cron:
```cron
# Run backup hourly
0 * * * * cd /var/www/forumm && php bin/backup.php >> /var/log/forumm_backup.log 2>&1
```

---

## 3. Restore Procedure

In case of catastrophic failure, data corruption, or staging synchronization:

1. **Place application into maintenance mode** (optional but recommended for write safety):
   ```bash
   php bin/console cache:clear
   ```

2. **Run the restore command**:
   ```bash
   php bin/restore.php /path/to/backup_file.json
   ```

3. **Verify data consistency**:
   ```bash
   php tests/runner.php tests/Integration/Database/DisasterRecoveryBackupRestoreTest.php
   ```

4. **Warm caches & re-index search**:
   ```bash
   php bin/console search:reindex
   php bin/console cache:clear
   ```

---

## 4. Automated Recovery Verification

The disaster recovery cycle is covered by automated integration tests:
- `tests/Integration/Database/DisasterRecoveryBackupRestoreTest.php`
- Verifies: Schema export -> Drop/Purge -> Restore from backup -> Bit-for-bit assertion match.
