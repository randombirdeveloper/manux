# Shared Hosting & Server Troubleshooting

This guide addresses common questions and troubleshooting steps for shared hosting and server configurations.

---

## 1. Web Installer / 500 Internal Server Error

- **Cause**: PHP version is older than 8.3 or missing mandatory PHP extensions.
- **Solution**:
  - In cPanel, navigate to **Select PHP Version** and choose **PHP 8.3** or **8.4**.
  - Ensure extensions `pdo_mysql`, `intl`, `mbstring`, `openssl`, `json`, `fileinfo`, `zip`, `curl` are enabled.

---

## 2. 404 Not Found on Subpages (e.g. `/threads/...`, `/admin/...`)

- **Cause**: Apache `mod_rewrite` is disabled or `.htaccess` is ignored by server configuration (`AllowOverride None`).
- **Solution**:
  - Confirm `.htaccess` exists in both the root directory and `public/` directory.
  - In your Apache virtual host configuration (or hosting control panel), set `AllowOverride All`.

---

## 3. Directory Permission Warnings

- **Cause**: The web server user cannot write to `storage/` or `public/uploads/`.
- **Solution**:
  - Set permissions on `storage/` (and subdirectories) to `0755` or `0775`.
  - Set permissions on `public/uploads/` to `0755` or `0775`.
  - Verify file ownership matches the hosting PHP user (e.g. `chown -R www-data:www-data storage/ public/uploads/`).

---

## 4. Hosting Cron Job Not Executing

- **Cause**: Cron command path is incorrect or missing execution permission.
- **Solution**:
  - Check the output of `php bin/console hosting:cron` directly via SSH or terminal.
  - Verify the absolute PHP CLI binary path in your cron command (e.g., `/usr/local/bin/php` or `/usr/bin/php83`).
  - Example cron syntax:
    ```bash
    * * * * * /usr/local/bin/php /home/username/public_html/bin/console hosting:cron --max-jobs=50 --max-seconds=50 >> /dev/null 2>&1
    ```

---

## 5. File Queue Backlog

- **Cause**: Scheduled cron interval is too infrequent or execution timeout is too low.
- **Solution**:
  - Ensure cron is running every minute (`* * * * *`).
  - Increase `--max-jobs` or `--max-seconds` parameter if server execution limits permit (e.g., `--max-jobs=100 --max-seconds=50`).
