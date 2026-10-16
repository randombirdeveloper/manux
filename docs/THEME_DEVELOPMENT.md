# Theme API v5

Theme API v5 is the only supported contract for installable themes. Themes are Twig-only presentation packages. They cannot register PHP classes, service providers, routes, migrations, or executable server-side code.

## Quick start

Create and validate a theme:

```bash
php bin/console theme:make Aurora
php bin/console theme:contracts
php bin/console theme:validate aurora
php bin/console theme:dev aurora
php bin/console theme:package aurora
```

The generated theme is usable immediately because it inherits every required view from `theme_default`. A theme only contains the templates and design tokens it intentionally changes.

`theme:dev <slug>` validates the theme contract, compiles CSS variables from `tokens.json`, and outputs a signed preview URL (`/?theme_preview=<token>`) bound to the current session/user without altering the global active theme.

## Package layout

```text
themes/aurora/
├── extension.json
├── tokens.json
├── theme.settings.schema.json
├── templates/
│   ├── layouts/
│   ├── components/
│   ├── partials/
│   └── plugins/
└── assets/
    ├── css/
    ├── images/
    └── fonts/
```

Only declared, stable template contracts may be overridden. Core override paths match the relative template identifier. An extension override uses `templates/plugins/<extension-id>/<declared-template>.twig`.

Run `theme:contracts` to see every currently supported override identifier, or `theme:contracts --json` for editor and CI tooling. Create the same relative `.twig` path under your theme's `templates/` directory; everything else continues to come from the base theme.

Admin templates and plugin admin templates belong to the `system` rendering namespace and cannot be overridden by an installed theme.

## Manifest contract

The extension contract remains `4.0`; the theme-specific API is `5.0`.

```json
{
  "id": "theme_aurora",
  "type": "theme",
  "contractVersion": "4.0",
  "autoload": { "psr-4": {} },
  "capabilities": ["views", "assets"],
  "theme": {
    "apiVersion": "5.0",
    "slug": "aurora",
    "parent": "theme_default",
    "engine": "twig",
    "templates": "templates",
    "assets": "assets",
    "tokens": "tokens.json",
    "settingsSchema": "theme.settings.schema.json",
    "supports": ["responsive", "rtl", "custom-colors"],
    "regions": ["header", "before-content", "after-content", "footer"],
    "defaults": {}
  }
}
```

Every non-base theme must inherit directly from `theme_default`. Deeper inheritance chains and standalone partial themes are intentionally unsupported.

## Twig API

Twig uses automatic escaping, strict variables, and a hardened sandbox policy (`ThemeSecurityPolicy`) that allows reading public properties on view models, DTOs, and `stdClass` objects while blocking infrastructure services (`PDO`, `Connection`, `Container`) and `__*` properties.

### Template namespaces and inheritance

- `@theme`: Active theme's `templates/` directory
- `@parent`: Parent theme's `templates/` directory
- `@base` / `@theme_base`: Base (`default`) theme's `templates/` directory (for example `{% extends '@base/layouts/shell.twig' %}`)
- `@theme_<slug>`: Explicit namespace for a specific theme's `templates/` directory

### Functions and filters

- `trans(key, replacements)` / `__(key, replacements)` (also available as `|trans` filter)
- `localized(value, fallback)` (also available as `|localized` filter)
- `format_date(date, fallback)` (also available as `|format_date` filter)
- `route(name, parameters)` and `endpoint_url(key, parameters)`
- `asset(path)` and `theme_asset(path)`
- `csrf_token()` and `csrf_field()`
- `component(name, props, slots)` and `status_card(props, minimal)`
- `partial(name, data)`
- `slot(name, context)` and `hook(name, args)`
- `content(default)`, `has_content()`, `section(name, default)`, and `has_section(name)`
- `theme_token(path, default)` and `theme_setting(key, default)`
- `svg_icon(name, class, attributes)` and `fa_icon(icon, default)` (also available as `|fa_icon` filter)
- `plugin_active(pluginId)`
- `safe_html(value)` (renders `App\View\SafeHtml` instances without double-escaping while escaping raw strings)

Templates do not receive the service container and cannot invoke arbitrary methods on application objects. Controllers, components, and presenters provide arrays or dedicated view models matching the template contract.

Every template receives an immutable `_theme` array containing `slug`, `locale`, `rtl`, `preview`, merged `tokens`, flattened `cssVariables`, and `settings`.

## Tokens and settings

`tokens.json` contains semantic values. Child values are recursively merged over the base theme. Tenant, user, and preview values are then applied in that order.

```json
{
  "color": {
    "background": "#0f172a",
    "surface": "#111827",
    "primary": "#6366f1",
    "text": "#f8fafc"
  },
  "font": {
    "body": "system-ui",
    "heading": "system-ui",
    "scale": "1"
  }
}
```

The runtime exposes these values as `--theme-*` CSS variables. Custom administrator settings use the supported JSON Schema subset: `string`, `number`, `integer`, `boolean`, `array`, `object`, `enum`, `pattern`, `minimum`, `maximum`, and `default`.

Schema properties automatically appear in the system theme editor and are available to Twig as `_theme.settings.<property>`. For example, a boolean `animations` property can be read with `{% if _theme.settings.animations %}` without adding controller or PHP code.

## Assets and scripts

Assets are declared under `resources.assets` with a stable handle, path, type, scope, dependencies, loading policy, and optional HTML attributes. URLs always resolve inside the active theme's `assets/` directory and fall back to base assets.

Theme packages are signed according to the unified extension security policy. `EXTENSIONS_ALLOW_UNSIGNED=true` permits an unsigned theme only when it has no JavaScript. Any theme containing JavaScript must declare `theme.scripts` and have a valid package signature.

PHP, executable files, symbolic links, path traversal entries, undeclared template contracts, and invalid settings or token files cause installation to fail before the active theme is changed.

## Extension integration

Extensions own their default Twig views. An extension exposes only the template identifiers and slots it treats as stable. Resolution is:

1. Active theme's declared extension override
2. Base theme's declared extension override
3. Extension-owned Twig template

Extension business logic supplies view data. It must not return concatenated UI HTML. Disabling an extension removes its slot and template contributions before rendering.

## Release checklist

- Run `theme:validate`.
- Check every override against the current Theme API contract.
- Test guest, member, moderator, error, maintenance, mobile, desktop, and RTL states.
- Verify color contrast, keyboard navigation, visible focus, and reduced-motion behavior.
- Package with `theme:package` and sign the extension package when scripts are present.
- Install and preview the package before activating it globally.
