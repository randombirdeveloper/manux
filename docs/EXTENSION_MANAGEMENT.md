# Extension & Plugin Management Guide

Manux Forum features a decoupled extension architecture allowing advanced services (Redis, GraphQL, Meilisearch, Mercure, S3) and third-party addons to be installed, configured, updated, and removed cleanly.

---

## 1. Official Extension Packages

The following official standalone extensions are maintained:

1. **`redis_infrastructure`**: High-performance Redis L2 cache, atomic distributed locks (`Redlock`), telemetry store, and Redis queue driver.
2. **`graphql_api`**: Inbound `/graphql` API endpoint, depth and complexity query validation, query/mutation resolvers.
3. **`meilisearch_search`**: Fast typo-tolerant full-text search engine integration.
4. **`mercure_realtime`**: Server-Sent Events (SSE) realtime topic broadcasting and notifications.
5. **`s3_storage`**: AWS S3, MinIO, Cloudflare R2, and Ceph compatible object storage driver.

---

## 2. Installing Extensions

### Via Admin Panel (ZIP Upload):
1. Navigate to **Admin Panel > Plugins & Extensions > Install Extension**.
2. Upload the signed `.zip` package (e.g., `redis_infrastructure-1.0.0.zip`).
3. The system validates:
   - Archive integrity and size limits (max 25MB compressed, 100MB uncompressed, 2000 files).
   - Strict absence of executable binaries, shell scripts, or path traversal tokens.
   - `extension.json` Manifest v4 structure and package signature.
4. The extension is atomically staged, backed up (if updating), and moved into `extensions/installed/<id>`.
5. Autoload cache is cleared automatically.

### Via CLI:
```bash
# Enable an extension
php bin/console extension:enable redis_infrastructure

# Disable an extension
php bin/console extension:disable redis_infrastructure

# Run extension migrations
php bin/console extension:migrate
```

---

## 3. Configuration & Encryption

Extension configuration schemas are defined in `extension.json` and managed under `storage/framework/extensions/config/` with AES-256-GCM encryption for secret tokens and keys.

---

## 4. Uninstall & Purge

When uninstalling an extension from the Admin Panel or CLI:
- The extension files are removed.
- Optional `--purge` flag removes encrypted configuration and stored state.
- Autoload cache is invalidated atomically.
