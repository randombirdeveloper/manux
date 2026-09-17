# Disaster Recovery Runbook: Backup & Restore

## 1. Overview & Service Level Objectives

- **Target RPO (Recovery Point Objective)**: < 1 hour (via periodic snapshots + WAL logs).
- **Target RTO (Recovery Time Objective)**: < 15 minutes for core database restoration.
- **Supported Databases**: SQLite, MySQL, MariaDB.

---

## 2. Combined Backup Execution (Database + Uploaded Media)

To generate a full snapshot of the forum data and uploaded assets:

```bash
# 1. Database backup
php bin/backup.php storage/backups/backup_$(date +%Y%m%d_%H%M%S).json

# 2. Uploaded media assets backup (attachments, avatars, covers)
tar -czf storage/backups/uploads_$(date +%Y%m%d_%H%M%S).tar.gz \
    public/uploads \
    storage/framework/attachments

# 3. Automated unified backup script
tar -czf /var/backups/forum_full_$(date +%Y%m%d_%H%M%S).tar.gz \
    storage/backups \
    public/uploads
```

Automated backup via Cron:
```cron
# Run combined backup hourly
0 * * * * cd /var/www/forumm && php bin/backup.php && tar -czf storage/backups/uploads_$(date +\%Y\%m\%d_\%H\%M).tar.gz public/uploads >> /var/log/forumm_backup.log 2>&1
```

---

## 3. Clean Slate Restore Procedure

In case of catastrophic failure, data corruption, or staging synchronization on a fresh environment:

1. **Prepare empty target environment**:
   ```bash
   docker compose -f docker-compose.prod.yml down -v
   docker compose -f docker-compose.prod.yml up -d mariadb redis meilisearch
   ```

2. **Restore uploaded assets**:
   ```bash
   tar -xzf /var/backups/uploads_YYYYMMDD_HHMMSS.tar.gz -C /
   ```

3. **Restore database schema and entities**:
   ```bash
   php bin/restore.php /var/backups/backup_YYYYMMDD_HHMMSS.json
   ```

4. **Verify data consistency**:
   ```bash
   php tests/runner.php tests/Integration/Database/DisasterRecoveryBackupRestoreTest.php
   ```

5. **Warm caches & re-index search**:
   ```bash
   php bin/console search:reindex
   php bin/console cache:clear
   php bin/console config:cache
   php bin/console route:cache
   ```

---

## 4. Application Version Rollback Procedure

When rolling back to a previous production release:

1. **Gracefully stop queue workers** (allows current job to finish without drop):
   ```bash
   docker compose -f docker-compose.prod.yml stop queue_worker
   ```

2. **Rollback codebase / container image**:
   ```bash
   git checkout <PREVIOUS_RELEASE_TAG>
   docker compose -f docker-compose.prod.yml build --no-cache app queue_worker
   docker compose -f docker-compose.prod.yml up -d --no-deps app queue_worker web
   ```

3. **Clear stale compiled container and route cache**:
   ```bash
   docker compose -f docker-compose.prod.yml exec app php bin/console container:clear
   docker compose -f docker-compose.prod.yml exec app php bin/console route:clear
   docker compose -f docker-compose.prod.yml exec app php bin/console config:clear
   ```

4. **Health check verification**:
   ```bash
   curl -f http://localhost/healthz
   curl -f http://localhost/readyz
   ```

---

## 5. Automated Recovery Verification

The disaster recovery cycle is covered by automated integration tests:
- `tests/Integration/Database/DisasterRecoveryBackupRestoreTest.php`
- `tests/Integration/QueueWorkerGracefulShutdownTest.php`
- Verifies: Schema export -> Drop/Purge -> Restore from backup -> Bit-for-bit assertion match and worker SIGTERM graceful drain.
