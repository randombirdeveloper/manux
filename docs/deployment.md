# Deployment & Production Setup Guide

## 1. Prerequisites
- PHP 8.2 or PHP 8.3 with `pdo_mysql`, `pdo_sqlite`, `curl`, `mbstring`, `openssl`, `pcntl` extensions
- MariaDB 10.6+ or MySQL 8.0+
- Composer 2.x
- Nginx or Apache with URL rewriting enabled

## 2. Initial Setup
1. Clone repository into production web root:
   ```bash
   git clone <repo-url> /var/www/forum
   cd /var/www/forum
   ```
2. Copy environment configuration and configure credentials:
   ```bash
   cp .env.example .env
   ```
3. Install production dependencies without dev packages:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
4. Run migrations and seed database:
   ```bash
   php database/seed.php
   ```

## 3. Directory Permissions
Ensure storage and log directories are writable by the web server user (`www-data`):
```bash
chown -R www-data:www-data storage storage/logs storage/backups
chmod -R 775 storage
```

## 4. Background Queue Worker Setup (Systemd)
Create `/etc/systemd/system/forum-worker.service`:
```ini
[Unit]
Description=Forum Queue Worker
After=network.target

[Service]
User=www-data
Group=www-data
Restart=always
ExecStart=/usr/bin/php /var/www/forum/bin/console queue:work --sleep=1
TimeoutStopSec=30

[Install]
WantedBy=multi-user.target
```
Enable and start the worker service:
```bash
sudo systemctl daemon-reload
sudo systemctl enable --now forum-worker.service
```

## 5. Nginx Server Block Configuration
```nginx
server {
    listen 80;
    server_name forum.example.com;
    root /var/www/forum/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

## 6. Rollback Runbook & Canary Deployment Checklist

### Canary Deployment Checklist
1. Health check `/health` and `/readiness` status must return HTTP 200.
2. Verify asset hash manifest in `public/assets/manifest.json`.
3. Check error rates and response times on synthetic traffic.
4. Route 10% traffic to new release container/instance.
5. Monitor logs for 5 minutes for fatal errors or database lock timeouts.
6. Ramp traffic to 100% upon zero anomaly detection.

### Rollback Runbook
In case of deployment failure or fatal regression:
1. Immediately switch load balancer traffic to the previous known good release.
2. Execute automated rollback script:
   ```bash
   bash bin/ROLLBACK.sh
   ```
3. Verify database rollback state or restore latest pre-deployment backup:
   ```bash
   php bin/restore.php storage/backups/pre_deploy_backup.json
   ```
4. Clear OPcache and application caches:
   ```bash
   php bin/console cache:clear
   ```
5. Confirm service readiness:
   ```bash
   curl -f http://127.0.0.1/readiness
   ```
