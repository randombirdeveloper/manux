# 08. Twig V5 Templates, Frontend Assets, CSP, SweetAlert2, & Plugin Ecosystem

Manux uses **Twig 3.14+ (`ThemeV5` contract)**, **Vite 8**, **HTMX 4.0.0** (View Transitions, native morphing, preload, hx-head), **TipTap 3.31**, and **SweetAlert2** under a strict **Content Security Policy (CSP)** and capability-enforced **Manifest V4 Plugin Ecosystem**.

---

## 1. Theme V5 & Twig Template Rules (`ThemeV5BoundaryTest` & `ViewLayerIsolationTest`)

1. **Pure `.twig` Templates Only (`ThemeV5BoundaryTest`)**:
   - All views in `themes/default/`, `app/Modules/*/Resources/views/`, and `app/Plugins/*/Resources/views/` must be `.twig` templates adhering to the V5 theme contract.
2. **Zero Database or Repository Queries in Templates (`ViewLayerIsolationTest`)**:
   - Templates must **never** invoke repositories, `EntityManager`, `QueryBuilder`, or database services. All data must be prepared in the Controller / QueryHandler / View Presenter and passed as template context variables.
3. **Escaped Translation & Output Rendering (`EscapedTranslationRenderingTest`)**:
   - Never apply `|raw` to `trans(...)` or untrusted user variables in Twig templates.
   - For sanitized rich HTML content (e.g., rendered post body), use the dedicated safe rendering helper (`render_safe_html(...)` / `sanitize(...)`).
4. **Mandatory `alt` Attributes on Images (`ImageDimensionContractTest`)**:
   - Every `<img ...>` tag in theme templates must have a localized `alt="{{ trans('...') }}"` attribute (`testThemeImgTagsHaveAltAttributes`).

---

## 2. Strict CSP & Zero Inline Assets Policy (`NoDynamicStyleTest` & `FrontendBehaviorPolicyTest`)

Manux enforces a strict Content Security Policy that blocks inline styles, inline scripts, and unsafe DOM sinks.

### 2.1 Strictly Forbidden in `.twig`, `.php`, and `.js` Files
- **No inline `style="..."` attributes** on any HTML element in Twig templates or PHP renderers (`FrontendBehaviorPolicyTest::testTemplatesAndAdminRenderersContainNoInlineStylesOrEventHandlers`).
- **No `<style>...</style>` tags** in Twig templates (`bin/audit-inline-assets.php --check`).
- **No raw `<script>...</script>` tags** without safe CSP nonce/manifest context (`NoDynamicStyleTest::testViewTemplatesDoNotContainRawInlineScriptTagsWithoutSafeContext`).
- **No inline DOM event attributes** (`onclick="..."`, `onchange="..."`, `onsubmit="..."`, `onload="..."`, `onerror="..."`, etc.).
- **No `element.style.* = ...` inline style assignments** in admin runtime JS (`AdminDomXssProtectionTest::testAdminRuntimeStylesAvoidInlineDomStyleAssignments`). Use CSS classes (`element.classList.add(...)`) or CSS custom properties defined in token stylesheets.
- **No `eval()`, `new Function()`, or `document.write()`** in JavaScript (`AdminDomXssProtectionTest::testJavaScriptFilesContainNoEvalOrDocumentWrite`).
- **No unsanitized `innerHTML` assignments** (`AdminDomXssProtectionTest::testJavaScriptCategoryPreviewDoesNotAssignUnsanitizedInnerHtml`). Use `textContent`, `createElement`, or the platform HTML sanitizer.
- **No hardcoded hex colors (`#fff`, `#1a2b3c`) or raw black/white `rgba()`** in RichEditor CSS (`RichEditorThemeIntegrityTest`). Always use theme design token CSS variables (`var(--color-*)`, `scripts/build-tokens.js`).

### 2.2 Passing Payload Data from Twig to JavaScript
Because inline `<script>` blocks are forbidden, pass server-side configuration, localized labels, and endpoints to external JavaScript modules via **HTML5 `data-*` attributes** (`dataset`):
```twig
<div class="js-category-tree"
     data-reorder-url="{{ route('admin.categories.reorder') }}"
     data-csrf-token="{{ csrf_token() }}"
     data-empty-label="{{ trans('admin.categories.empty_state') }}">
</div>
```

### 2.3 Asset Enqueueing & Bundle Budgets (`AssetManifestAndCspTest` & `AssetScopeContractTest`)
- All static assets must be resolved through the Vite manifest using `asset('...')` / `theme_asset('...')` with Subresource Integrity (`asset_integrity('...')`).
- All enqueued JS handles must declare `defer` or `module` loading (`AssetScopeContractTest::testAllJsHandlesHaveDeferOrModule`), and admin-only scripts must never be enqueued in the public forum scope (`testAdminOnlyScriptsAreNotEnqueuedInForumScope`).
- Keep JS/CSS files within the modularity and transfer budgets defined in `config/performance_budgets.php` (`FrontendBundleSizeContractTest`).
- Verify inline asset compliance anytime with:
  ```bash
  php bin/audit-inline-assets.php --check
  ```

---

## 3. SweetAlert2 & HTML5 Dataset Confirmation Contract (`SweetAlertDatasetContractTest`)

- **Zero Native Browser Dialogs**:
  - Calling `alert()`, `confirm()`, or `prompt()` in any JavaScript file is forbidden (`FrontendBehaviorPolicyTest::testJavaScriptContainsNoNativeDialogs`).
- **Using `confirmation_dataset()` & `data-swal-*` Attributes**:
  - Destructive or confirmation-required forms and buttons must use `confirmation_dataset($endpoint, $method)` and `data-swal-*` / `data-confirm` attributes with localized text keys:
    ```twig
    <form method="POST"
          action="{{ route('admin.badges.delete', {id: badge.id}) }}"
          {{ confirmation_dataset(route('admin.badges.delete', {id: badge.id}), 'DELETE')|raw }}
          data-confirm="{{ trans('admin.badges.confirm_delete') }}"
          data-swal-title="{{ trans('admin.common.confirm_title') }}"
          data-swal-text="{{ trans('admin.badges.confirm_delete') }}"
          data-swal-confirm-text="{{ trans('admin.common.yes_delete') }}"
          data-swal-cancel-text="{{ trans('admin.common.cancel') }}">
        {{ csrf_field()|raw }}
        <button type="submit" class="btn btn-danger">
            {{ trans('admin.common.delete') }}
        </button>
    </form>
    ```
- **Enforced by**: `tests/Architecture/SweetAlertDatasetContractTest.php`.

---

## 4. Plugin & Extension V4 Ecosystem Rules

Consult [`docs/memory/08_plugins_ecosystem.md`](../memory/08_plugins_ecosystem.md) when working on any plugin in `app/Plugins/*` or `extensions/*`.

1. **Zero Hardcoded Concrete Plugin Checks (`NoHardcodedPluginConditionTest`)**:
   - Themes, Controllers, Application Services, and Infrastructure Services must **never** call `SomePlugin::isAttached()` or check `class_exists(SomePlugin::class)`.
   - Use `plugin_active('plugin_slug')`, `extension_active('extension_id')`, `ExtensionFeatureAvailabilityInterface`, or render decoupled UI via `render_slot('slot.name', $context)` and `render_plugin_hook('hook.name', ...$args)`.
2. **Manifest V4 & `PluginCapability` Enforcement (`PluginCapabilityModelTest`)**:
   - Every plugin must have a valid `extension.json` declaring its `id`, `version`, `capabilities` (from `App\Plugins\PluginCapability`: `database`, `routes`, `admin_routes`, `views`, `translations`, `assets`, `queue`, `filesystem`, `network`, `ai`, `search`), `dependencies`, and `providers`.
   - `CapabilityEnforcer` verifies that a plugin only accesses resources (DB, admin routes, queue, filesystem, network) declared in its `extension.json` capabilities.
3. **Plugin View Ownership (`PluginViewOwnershipTest`)**:
   - Plugins must store their Twig templates inside their own `app/Plugins/<PluginName>/Resources/views/` directory (`testUIPluginsHaveViewsInResourcesViews`).
   - Do **not** place canonical plugin views inside `themes/default/admin/` (`testNoCanonicalPluginViewsInThemesDefaultAdmin`), and do **not** embed large inline HTML strings inside PHP plugin classes (`testNoLargeInlineHtmlBlocksInPluginClasses`).
