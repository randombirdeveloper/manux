# Layout Migration Baseline Inventory

Date: 2026-09-13
Snapshot: 846 uncommitted modified/untracked files in working tree.
PHP Version: PHP 8.5.10
PHPUnit Version: 10.5.64

## Theme Capabilities and Regions
Theme: `Default Theme` (2.0.0)
Existing Supported Features:
- `page-builder`
- `dark-mode`
- `rtl`
- `custom-colors`
- `postbit-orientation`
- `header-schemas`

Declared Layout Regions:
- `header`
- `sidebar-left`
- `sidebar-right`
- `footer`
- `before-content`
- `after-content`

## Baseline Status
Existing unit and integration test suite runnable via `php vendor/bin/phpunit` and `tests/runner.php`.
Clean architecture, strict types (`declare(strict_types=1);`), zero comments, zero hardcoded text rules enforced.
