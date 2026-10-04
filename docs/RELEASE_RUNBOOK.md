# Release Packaging & Distribution Runbook

This runbook describes how to build, verify, and publish release artifacts for Manux Forum.

---

## 1. Release Artifacts Generated

1. **`dist/manux-shared-hosting-<version>.zip`**:
   - Complete standalone production build for shared hosting.
   - Contains core runtime, database migrations, compiled assets, web installer, local drivers.
   - Excludes tests, development node_modules, and official extension packages.
2. **`dist/extensions/<extension-id>-<version>.zip`**:
   - Standalone signed packages for:
     - `redis_infrastructure`
     - `graphql_api`
     - `meilisearch_search`
     - `mercure_realtime`
     - `s3_storage`
3. **`dist/checksums.sha256`**:
   - SHA-256 digest map for all release archives.

---

## 2. Release Build Execution

```bash
php scripts/build-release.php
# or via CLI
php bin/console release:build
```

---

## 3. Checksum & Integrity Verification

To verify downloaded artifacts against `checksums.sha256`:

```bash
cd dist && sha256sum -c checksums.sha256
```
