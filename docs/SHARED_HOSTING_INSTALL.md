# Shared Hosting Installation Guide (cPanel / DirectAdmin / Apache)

This guide walks you through deploying **Manux Forum** to a standard shared hosting environment running **PHP 8.3+**, **Apache**, and **MySQL 8.0+ / MariaDB 10.6+**.

---

## 1. System Requirements

- **PHP Version**: PHP 8.3.0 or newer.
- **Required Extensions**: `pdo`, `pdo_mysql`, `intl`, `mbstring`, `openssl`, `json`, `session`, `filter`, `fileinfo`, `curl`, `zip`.
- **Web Server**: Apache with `mod_rewrite` enabled.
- **Database**: MySQL 8.0+ or MariaDB 10.6+ with `utf8mb4` support.
- **Memory Limit**: At least 128MB (256MB recommended).
- **No daemons required**: No Redis, Meilisearch, Mercure, Docker, Node.js, or Composer on the server.

---

## 2. Upload & File Preparation

1. Download the release archive `manux-shared-hosting-2.2.0.zip`.
2. In your hosting control panel (e.g. cPanel File Manager or FTP), upload the ZIP file to your web root (`public_html` or domain document root).
3. Extract the contents directly into `public_html`.
4. Ensure directory permissions:
   - `storage/` (and all subfolders: `storage/framework/`, `storage/logs/`, `storage/backups/`) should be writable (`chmod 0755` or `0775`).
   - `public/uploads/` should be writable (`chmod 0755` or `0775`).
   - `plugins/` should be writable (`chmod 0755` or `0775`).

---

## 3. Database Creation

1. In your hosting control panel, open **MySQL Databases**.
2. Create a new database (e.g., `user_forumdb`).
3. Create a new database user and assign a strong password.
4. Add the user to the database with **ALL PRIVILEGES**.

---

## 4. Web Installer Wizard

1. Open your browser and navigate to your forum URL (e.g., `https://example.com/` or `https://example.com/install`).
2. The installation wizard will guide you through:
   - **Step 1 (Requirements)**: Verifies PHP version, required extensions, and writable folders.
   - **Step 2 (Database)**: Enter your database host, port (3306), database name, user, and password. Click "Test Connection" to verify.
   - **Step 3 (Site & Super Admin)**: Enter your Forum Name, Site URL, and create your initial Super Administrator credentials (min 12-char password).
   - **Step 4 (Installation)**: Automatically generates `.env` with secure keys (`APP_KEY`, `JWT_SECRET`), runs database migrations, and initializes system defaults.
   - **Step 5 (Complete)**: Displays the completed status and your hosting cron command.

---

## 5. Hosting Cron Configuration

To process scheduled tasks (email deliveries, sitemap generation, session cleanup, background jobs) without background worker processes, configure a cron job in cPanel:

1. Open **Cron Jobs** in cPanel.
2. Under "Common Settings", select **Once Per Minute** (`* * * * *`).
3. Enter the following command (replace `/home/username/public_html` with your exact server path):
   ```bash
   * * * * * cd /home/username/public_html && php bin/console hosting:cron --max-jobs=50 --max-seconds=50 >> /dev/null 2>&1
   ```
4. Click **Add New Cron Job**.
