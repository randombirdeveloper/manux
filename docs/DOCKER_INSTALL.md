# Docker & VPS Deployment Guide

This guide details how to run **Manux Forum** in Docker / VPS environments across **Docker Core** and **Docker HA (High Availability)** topologies.

---

## 1. Topologies Overview

1. **Docker Core**:
   - Includes PHP-FPM (`app`), Web Gateway (`web`), and Database (`mariadb`).
   - Pure PHP core without mandatory external service daemons.
   - Ideal for single-node VPS setups.

2. **Docker HA (High Availability)**:
   - Dual application nodes (`app-a`, `app-b`) behind an edge load balancer gateway.
   - Selectable Gateway profile: `gateway-nginx` (Nginx with `least_conn`) or `gateway-apache` (Apache with `mod_proxy_balancer`).
   - Shared MariaDB, Redis, and centralized/replicated storage volumes.

---

## 2. Quick Start (Docker Core)

1. Copy `.env.example` to `.env`:
   ```bash
   cp .env.example .env
   ```
2. Configure your secret keys:
   - `APP_KEY`
   - `JWT_SECRET`
   - `DB_PASSWORD`
   - `DB_ROOT_PASSWORD`
3. Start core services:
   ```bash
   docker compose up -d
   ```
   Core services include `app` (PHP-FPM), `web` (Nginx), and `mariadb`.

---

## 3. Independent Compose Overlays

In addition to Compose profiles, independent overlays are located in `docker/compose/` for modular infrastructure management:

- `docker/compose/docker-compose.redis.yml`: Dedicated Redis cache & queue service.
- `docker/compose/docker-compose.meilisearch.yml`: Meilisearch engine overlay.
- `docker/compose/docker-compose.mercure.yml`: Mercure SSE hub overlay.
- `docker/compose/docker-compose.minio.yml`: S3-compatible MinIO object storage.
- `docker/compose/docker-compose.worker.yml`: Dedicated background queue worker.
- `docker/compose/docker-compose.ha.yml`: Dual-backend HA topology with selectable gateway profiles.

### Running with Overlays:
```bash
# Core + Redis + Worker
docker compose -f docker-compose.yml -f docker/compose/docker-compose.redis.yml -f docker/compose/docker-compose.worker.yml up -d

# Full Modular Stack
docker compose -f docker-compose.yml \
  -f docker/compose/docker-compose.redis.yml \
  -f docker/compose/docker-compose.meilisearch.yml \
  -f docker/compose/docker-compose.mercure.yml \
  -f docker/compose/docker-compose.minio.yml \
  -f docker/compose/docker-compose.worker.yml up -d
```

---

## 4. Docker HA Deployment

The HA overlay orchestrates two stateless application nodes (`app-a`, `app-b`) sharing database and storage volumes.

### Option A: Nginx HA Gateway
```bash
docker compose -f docker-compose.yml -f docker/compose/docker-compose.ha.yml --profile gateway-nginx up -d
```

### Option B: Apache HA Gateway
```bash
docker compose -f docker-compose.yml -f docker/compose/docker-compose.ha.yml --profile gateway-apache up -d
```

> **Note**: `gateway-nginx` and `gateway-apache` cannot be active at the same time as they share the same HTTP/HTTPS ports (80/443).

---

## 5. Health & Readiness Monitoring

Manux exposes standard health endpoints for container orchestrators (Kubernetes, Docker Swarm, Nomad):

- `/liveness`: Verifies PHP process and framework bootstrap status (HTTP 200).
- `/readiness`: Verifies database connectivity, active cache/session driver, active queue driver, and storage writability without leaking internal secrets or credentials (HTTP 200 / 503).
- `/health`: Comprehensive system health diagnostics with safe error codes.
