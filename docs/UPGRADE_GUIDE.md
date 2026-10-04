# Upgrade Guide: Migrating to Modular Extension Architecture

This guide outlines upgrading existing deployments of Manux Forum to version 2.2.0+ with the decoupled official extensions model.

---

## 1. Key Architectural Changes

1. **Shared Hosting Defaults in Core**:
   - Cache default: `file`
   - Queue default: `file`
   - Search default: `sql`
   - Realtime broadcast default: `disabled`
   - Storage default: `local`
2. **Decoupled Advanced Drivers**:
   - Direct Redis, GraphQL server, Meilisearch, Mercure, and S3 classes have been migrated into standalone extension packages under `extensions/official/`.
   - Core codebase now has zero hard dependencies on external daemon services.

---

## 2. Upgrade Steps for Existing VPS / Docker Deployments

1. Pull latest application code.
2. Update your `.env` file to enable official extensions if using Redis/Meilisearch/Mercure/S3:
   ```env
   EXTENSIONS_ENABLED=redis_infrastructure,meilisearch_search,mercure_realtime,s3_storage,graphql_api
   ```
3. Run database migrations:
   ```bash
   php bin/console db:migrate
   ```
4. Clear configuration and autoload caches:
   ```bash
   php bin/console cache:clear
   php bin/console config:clear
   ```
5. Restart your services or container workers:
   ```bash
   docker compose restart
   ```

---

## 3. Verifying System Health

Run the diagnostic tool to ensure all dependencies and active extensions are functioning properly:

```bash
php bin/console doctor
```
