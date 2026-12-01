# Senior CMS Developer Task (WordPress): Ropstam Solutions

**Dynamic Custom Product Add-on Block.** A lightweight WordPress plugin that registers a `Services` post type with `base_price` and `delivery_time_days` meta, and a dynamic block (plus shortcode) that lists the 3 most recently updated services with a live, vanilla JS add-on price calculator.

[![CI](https://github.com/arshadshah440/ropstam-senior-cms-task-wordpress/actions/workflows/ci.yml/badge.svg)](https://github.com/arshadshah440/ropstam-senior-cms-task-wordpress/actions/workflows/ci.yml)

## Demo links

| | Link |
| --- | --- |
| Live demo (Hostinger) | **https://ropstamtask.arshadwebstudio.com/** |
| One-click sandbox (no hosting needed) | **[Open in WordPress Playground](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/arshadshah440/ropstam-senior-cms-task-wordpress/main/playground/blueprint.json)** |

The Playground link boots a fresh WordPress in the browser, installs the plugin straight from this repository, seeds five services and lands on a page showing both the block and the shortcode.

![Front end](docs/screenshots/wordpress-frontend.png)

## How the live demo is deployed

The live site is a standard WordPress install on Hostinger. The plugin is deployed from Git, not uploaded by hand:

| Branch | Contents | Deployed to |
| --- | --- | --- |
| `main` | Source, docs, CI | Not deployed |
| `deploy` | `rsa-service-addons/` only, without dev tooling (release branch) | `wp-content/plugins/rsa-service-addons` |
| `deploy-demo` | `demo/rsa-demo-content/` only | `wp-content/plugins/rsa-demo-content` |

`demo/rsa-demo-content` is a small demo-only plugin, not part of the deliverable. On activation it creates five sample services and a "Services Demo" page containing the block and the shortcode, and sets that page as the homepage. Running it more than once does not create duplicates.

To ship a new release, rebuild the release branch from `main` and pull it on the server:

```bash
git subtree split --prefix=rsa-service-addons -b deploy-next
git checkout deploy-next && git rm -q composer.json phpcs.xml.dist && git commit -m "release: strip development tooling"
git push --force origin deploy-next:deploy
```

## Repository layout

```
.
├── .github/workflows/ci.yml          # PHP 7.4 + 8.3 lint, WPCS, JS syntax
├── demo/rsa-demo-content/           # Demo-only seeder plugin (live site)
├── playground/blueprint.json         # Zero-setup demo (WordPress Playground)
├── docs/screenshots/
└── rsa-service-addons/               # The plugin (copy this folder to wp-content/plugins)
    ├── rsa-service-addons.php        # Header, constants, bootstrap
    ├── includes/
    │   ├── class-plugin.php          # Hook map: every add_action/add_filter in one place
    │   ├── class-post-type.php       # CPT, register_post_meta, meta box, admin columns
    │   ├── class-services-query.php  # WP_Query data access (no raw SQL)
    │   ├── class-renderer.php        # Shared renderer + add-on sanitising + price formatting
    │   ├── class-assets.php          # wp_register_script/style with explicit deps
    │   ├── class-block.php           # register_block_type( block.json ) + render callback
    │   ├── class-shortcode.php       # [rsa_services]
    │   └── class-cli.php             # wp rsa-services seed
    ├── blocks/services-calculator/block.json
    ├── templates/services-calculator.php   # Theme-overridable template
    ├── assets/js/calculator.js       # Front-end calculator (vanilla JS)
    ├── assets/js/editor.js           # Block editor UI (no build step)
    ├── assets/css/services.css
    └── phpcs.xml.dist / composer.json
```

## The plugin

### Requirements

- WordPress 6.3+ (tested on 6.8), PHP 7.4+ (tested on 8.3)
- Any block or classic theme. No build step, no Composer runtime dependencies.

### Setup

1. Copy `rsa-service-addons` to `wp-content/plugins/` (or zip the folder and upload it in **Plugins > Add New**).
2. Activate **Service Add-ons Calculator**. Permalinks are flushed on activation.
3. Add services under **Services > Add New**. Fill in **Base price** and **Delivery time (days)** in the "Service details" box.
   Or seed demo data: `wp rsa-services seed --count=5`
4. Insert the **Services Add-on Calculator** block, or use the shortcode:

```
[rsa_services heading="Our Latest Services" count="3" show_delivery="yes" align="wide"]
```

| Attribute | Default | Notes |
| --- | --- | --- |
| `heading` | Our Latest Services | Empty string hides the heading |
| `count` | 3 | 1 to 12 |
| `show_delivery` | yes | `yes` / `no` |
| `align` | (none) | `wide` or `full`: in block themes, lets the grid use the full row (3 cards across) instead of the narrow content column |
| `class` | (none) | Extra CSS classes |

### How each requirement is met

| Requirement | Implementation |
| --- | --- |
| a. CPT `Services` with `base_price` and `delivery_time_days` | `rsa_service` post type (prefixed to avoid collisions, `/services/` permalinks). Both fields use `register_post_meta()` with a type (`number` / `integer`), `sanitize_callback`, `auth_callback` and `show_in_rest`, so they work in REST/headless too. They are flagged protected so they can only be edited through the typed meta box (nonce, capability, autosave and revision checks). |
| b. 3 most recently updated services | `WP_Query` with `orderby => modified DESC, ID DESC` (deterministic tie-break), `no_found_rows`, `ignore_sticky_posts`, and term cache disabled because terms are never rendered. Results are mapped to plain view-model arrays so the template never touches raw meta. |
| c. Live calculator (vanilla JS) | Each card has native checkboxes with `role="switch"` inside a `<fieldset>`/`<legend>`. One delegated `change` listener per card recalculates in **integer cents** (no float drift) and writes just two text nodes. Add-ons can also change delivery time (for example Priority Turnaround is +$50 and 2 days faster, never below 1 day). |
| d. Security and assets | Data via `WP_Query` and meta APIs only (no SQL). Every output is escaped late (`esc_html`, `esc_attr`, `esc_url`); input is sanitised early. Scripts and styles are registered once with `wp_register_script()` (explicit dependency arrays, `defer` strategy, footer) and enqueued with `wp_enqueue_script()` only when the block or shortcode actually renders. |

### Design decisions

- **Dynamic (server-rendered) block.** Prices change in the CMS; a static `save()` would freeze stale markup in post content. `block.json` (API v3) is the single source of metadata, and the PHP render callback is shared with the shortcode through one `Renderer` class.
- **No build step.** `editor.js` uses the global `wp.*` packages declared as dependencies (`wp-blocks`, `wp-element`, `wp-block-editor`, `wp-components`, `wp-i18n`, `wp-server-side-render`). Reviewers can read and run the source as-is.
- **`wp-i18n` is the only front-end dependency.** It is needed for correct translated plurals ("1 day" / "3 days"). There is no jQuery.
- **Progressive enhancement.** The server renders the base price as the estimated total, so the component is meaningful without JavaScript.
- **Editable add-ons.** Defaults come from PHP (`rsa_sa_default_addons` filter) and can be overridden per block in the inspector (add, edit, remove, reset).
- **Theme overridable.** Copy `templates/services-calculator.php` to `{theme}/rsa-service-addons/services-calculator.php`.
- **Data is kept on uninstall.** Deleting a plugin should not silently destroy editorial content.

### Hooks for developers

| Hook | Type | Purpose |
| --- | --- | --- |
| `rsa_sa_services_query_args` | filter | Adjust the `WP_Query` args |
| `rsa_sa_default_addons` | filter | Change the default add-ons |
| `rsa_sa_currency` | filter | ISO 4217 code (default `USD`) |
| `rsa_sa_currency_symbol` | filter | Fallback symbol when `intl` is unavailable |
| `rsa_sa_template` | filter | Swap the template path |

### Accessibility

Semantic `section > ul > li > article` structure with `h2`/`h3` headings, `<dl>` for price and delivery facts, a `<fieldset>`/`<legend>` for add-ons, and native checkboxes (`role="switch"`) that work with Tab and Space. The estimate is an `aria-live="polite"` `aria-atomic` region. Focus is visible (`:focus-visible`), and the CSS supports Windows High Contrast (`forced-colors`), `prefers-reduced-motion` and RTL.

### Coding standards

```bash
cd rsa-service-addons
composer install
composer lint        # PHPCS with the WordPress ruleset (phpcs.xml.dist)
```

## Testing performed

| Check | Result |
| --- | --- |
| PHP syntax (`php -l`, PHP 8.3) on every plugin file | Pass |
| Plugin activated on a real WordPress 6.8 install | No notices or warnings with `WP_DEBUG` on |
| Front end (Chrome via Playwright) | Correct order by last modified date. Add-on toggles update total and ETA (mouse and keyboard). XSS payload in an excerpt is escaped. Assets load only on the page using the block. |
| Block editor | Block registers, server-side preview renders, inspector controls work, no console errors or deprecation warnings |
| Playground blueprint seeding code | Runs cleanly against the local install |

## Assumptions and limitations

- **Add-ons are shared across services.** The task describes optional add-ons generally, so one list (editable per block, or globally with the `rsa_sa_default_addons` filter) applies to every card. Per-service add-ons would be a repeatable meta field.
- **Services without a base price** show "Price on request" and no calculator, rather than a misleading $0 total.
- **Currency** defaults to USD and is changed with the `rsa_sa_currency` filter. A settings page was left out to keep the plugin lightweight.
- **Price input in the inspector** is a plain number field; WordPress' `NumberControl` is still marked experimental, so it was not used.
