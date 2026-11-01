# 06. Internationalization (i18n) Parity & `BackedEnum` Engineering

Manux enforces 100% localization parity across **English (`en`)**, **Turkish (`tr`)**, and **German (`de`)**, alongside 100% type-safe domain constants via PHP 8.3+ `BackedEnum`s.

---

## Part A: Internationalization (i18n) Architecture & Rules

### 1. Where Translation Dictionaries Live
Consult [`docs/memory/12_i18n_dictionaries.md`](../memory/12_i18n_dictionaries.md) before adding or modifying translation keys. Manux organizes translations across three tiers merged by `TranslationSourceRegistry`:
1. **Root Dictionaries (`lang/{en,tr,de}/<domain>.php`)**:
   - Many root files (e.g., `lang/en/admin.php`, `lang/en/auth.php`, `lang/en/forum.php`, `lang/en/errors.php`, `lang/en/messages.php`, `lang/en/validation.php`) delegate to `TranslationSourceRegistry::getDefaultInstance()->getGroup($locale, $domain)`.
   - Other root files (e.g., `lang/{en,tr,de}/media.php`) return associative arrays directly.
2. **Shared Core Dictionaries (`app/Shared/Resources/lang/{en,tr,de}/<domain>.php`)**:
   - Shared cross-module translation groups loaded by `TranslationSourceRegistry`.
3. **Module & Plugin Dictionaries**:
   - `app/Modules/<Module>/Resources/lang/{en,tr,de}/<domain>.php`
   - `app/Plugins/<Plugin>/Resources/lang/{en,tr,de}/<domain>.php`

### 2. The 4 Iron Laws of i18n in Manux

#### Law 1: Zero Hardcoded User-Visible Text (`NoUserVisibleHardcodedTextTest`)
Every string visible to humans must come from a translation key:
- HTML text nodes, headings, paragraphs, empty-state messages, table headers, badges
- Form `<label>` text, `placeholder="..."`, `title="..."`, `aria-label="..."`, `alt="..."`, `data-swal-title`, `data-swal-text`, `data-swal-confirm-text`, `data-swal-cancel-text`
- Controller JSON responses, flash messages, validation error messages, exception messages
- CLI command output (`$output->writeln($this->translator->trans('cli....'))`) and human-readable log messages

#### Law 2: Strict 3-Locale Catalog Parity (`TranslationCatalogParityTest`)
Whenever you add or remove a translation key in one locale (e.g., `en`), you **must** add or remove the exact same key in `tr` and `de` in the same step:
- `testCoreLocaleCatalogsContainTheSameKeys`
- `testModuleLocaleCatalogsContainTheSameKeys`
- `testPluginLocaleCatalogsContainTheSameKeys`

#### Law 3: Strict Placeholder Parity (`TranslationPlaceholderParityTest`)
If a translation value in `en` contains placeholders (such as `:username`, `:count`, `:min`, `{name}`), the `tr` and `de` translations for that key **must** contain the exact same placeholder tokens (`testTranslationPlaceholdersMatchAcrossLocales`).

#### Law 4: Every Referenced Key Must Exist (`TranslationUsageExistsTest`)
Every literal translation key passed to `__('domain.key')`, `trans('domain.key')`, or `$translator->trans('domain.key')` in PHP or Twig must exist in all three locale catalogs (`testEveryLiteralTranslationKeyExistsInAllLocales`).

### 3. How to Resolve Translations in Code & Templates

- **In PHP Services / Handlers / Controllers (Preferred — Constructor Injection)**:
  ```php
  $message = $this->translator->trans('forum.threads.created_success', [
      'title' => $thread->title,
  ]);
  ```
- **In Global Helpers / View Components**:
  ```php
  $label = __('admin.categories.create_button');
  $countText = trans_choice('forum.threads.reply_count', $replyCount, ['count' => $replyCount]);
  ```
- **In Twig V5 Templates (`EscapedTranslationRenderingTest`)**:
  ```twig
  <h1>{{ trans('admin.categories.index_title') }}</h1>
  <input type="text" placeholder="{{ trans('admin.categories.name_placeholder') }}" aria-label="{{ trans('admin.categories.name_label') }}">
  ```
  *Note: Never apply `|raw` to `trans(...)` output in Twig (`EscapedTranslationRenderingTest::testTemplateTranslationOutputIsEscaped`).*

### 4. Auditing i18n Compliance via CLI
Run these checks before completing any task that touches text, templates, or strings:
```bash
php bin/audit-unlocalized-text.php --strict
php bin/audit-string-literals.php
php bin/localize-urls.php --app-only --web-only
```

---

## Part B: `BackedEnum` Engineering Standard

### 1. Why Magic Strings & Numbers Are Forbidden
Using string literals like `'pending'`, `'active'`, `'banned'`, `'approved'`, `'rejected'`, `'draft'`, `'published'`, `'POST'`, `'DELETE'`, or raw permission strings like `'system.admin_access'` causes silent bugs, typos, and untyped state transitions.

Before writing any state, status, role, capability, mode, or action check, consult [`docs/memory/04_backed_enums.md`](../memory/04_backed_enums.md).

### 2. Structural Contract for Every Domain `BackedEnum` (`EnumUsageArchitectureTest`)
Every enum in `app/Domain/Enums/` (and module `Domain/Enums/`) must:
1. Be a **PHP 8.3+ `BackedEnum`** (`enum MyStatus: string` or `enum MyStatus: int`).
2. Implement the canonical static resolution methods (`testAllDomainEnumsAreBacked`, `testAllDomainEnumsImplementFromValue`):
   - `public static function fromValue(int|string|self $value): self`
   - `public static function tryFromValue(int|string|self|null $value): ?self`
   - `public static function values(): array`

### 3. Canonical `BackedEnum` Template
When creating a new domain `BackedEnum`, follow this exact comment-free, strict-typed pattern:

```php
<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use ValueError;

enum PublicationReviewState: string
{
    case PENDING = 'pending';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';

    public static function fromValue(int|string|self $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        return self::from((string) $value);
    }

    public static function tryFromValue(int|string|self|null $value): ?self
    {
        if ($value instanceof self) {
            return $value;
        }

        if ($value === null || $value === '') {
            return null;
        }

        try {
            return self::from((string) $value);
        } catch (ValueError) {
            return null;
        }
    }

    public static function values(): array
    {
        return array_map(
            static fn (self $case): string => $case->value,
            self::cases()
        );
    }
}
```

### 4. Permission & Capability Enums (`PermissionEnumUsageArchitectureTest`)
- **Rule**: Never pass raw permission strings (e.g., `'thread.create'`, `'admin.access'`, `'member.ban'`) to authorization methods (`$rbac->hasPermission(...)`, `current_user_has_capability(...)`, `$gate->authorize(...)`, route permission definitions).
- **Mandatory Enums**: Always pass cases from `App\Domain\Enums\PermissionKey`, `App\Domain\Enums\SystemCapability`, or an implementation of `App\Contracts\Security\PermissionKeyInterface`.
- **Enforced by**: `tests/Architecture/PermissionEnumUsageArchitectureTest.php` (`testNoRawPermissionStringsInFirstPartyAuthorizationCalls`).
