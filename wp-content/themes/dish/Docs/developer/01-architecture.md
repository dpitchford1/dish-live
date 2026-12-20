# Theme Architecture

The Dish theme is purpose-built on the Basecamp starter architecture. “Basecamp” remains the internal PHP namespace and compatibility convention, while the WordPress theme slug and public project identity are `dish`.

Basecamp is the project's opinionated theme foundation, not a public page builder or general-purpose framework. It supplies a modular load order, focused helpers, native SEO, image optimisation, and template conventions. Dish-specific product behavior belongs in the Dish plugins or the WooCommerce integration modules rather than in the core foundation.

---

## Key Principles

### Performance

- Load only the assets required by the current page or feature.
- Keep frontend JavaScript minimal. Most frontend behavior is server-rendered, with targeted JS for checkout, navigation, and plugin features.
- Load root-level CSS deliberately rather than applying a global component framework.
- Generate and serve WebP variants when available.
- Remove unnecessary WordPress frontend output through the bloat-removal module.

### Extensibility and Ownership

- Add behavior through hooks and focused module classes.
- Keep `functions.php` as the dependency-order bootstrap rather than a catch-all implementation file.
- Keep business logic in Dish Events or Dish Recipes; the theme presents plugin data.
- Keep checkout and order logic separate from product presentation in `inc/woocommerce/`.
- Prefer focused plugin/theme bridge code over duplicating plugin behavior in templates.

### Presentation

- Use semantic, accessible HTML and custom CSS rather than a CSS framework.
- Use WooCommerce extension points while keeping the checkout presentation controlled by the theme.
- Keep template overrides under `woocommerce/`, `dish-events/`, and `dish-recipes/`.
- Retain the classic editor approach used by the current project; do not assume Gutenberg blocks in theme templates.

### Security

- Escape all output according to context.
- Verify nonces and capabilities on admin saves and custom AJAX requests.
- Read uploaded/documentation files through controlled paths; do not accept arbitrary filesystem paths.
- Keep credentials, environment values, databases, and uploaded media outside source control.

---

## Directory Structure

```text
wp-content/themes/dish/
  functions.php             Sole bootstrap
  style.css                 Theme metadata and required WP classes only
  header.php / footer.php   Global page wrappers
  page-*.php                Page-specific layouts
  woocommerce/              WooCommerce template overrides
  dish-events/              Theme overrides for Dish Events templates
  dish-recipes/             Theme overrides for Dish Recipes templates
  inc/
    class-basecamp.php      Core setup, menus, thumbnail support, image sizes
    admin/                  Admin UX, Theme Settings, docs, media integration
    core/                   Scheduled events
    development/            Local-only diagnostics
    frontend/               Frontend helpers, cookie consent, announcements
    img-optimization/       WebP conversion and regeneration
    rest/                   REST endpoints
    seo/                    Titles, metadata, social tags, and schema
    theme-functions/        Shared project helpers and page-specific meta boxes
    woocommerce/            Shop, checkout, pickup, and commerce SEO
  Docs/
    content-team/
    developer/
```

---

## Key Files

| File | Responsibility |
|---|---|
| `functions.php` | Loads the theme modules in dependency order and defines template-facing compatibility helpers |
| `inc/class-basecamp.php` | Theme setup, menus, thumbnail support, and registered image sizes |
| `inc/frontend/class-basecamp-frontend.php` | Frontend helpers including responsive image output |
| `inc/frontend/remove-bloat.php` | Removes unused/default WordPress frontend output |
| `inc/admin/class-basecamp-settings.php` | Site-wide theme settings and environment override support |
| `inc/admin/class-basecamp-docs.php` | In-admin Markdown documentation viewer |
| `inc/seo/` | Titles, descriptions, social metadata, structured data, and Dish extensions |
| `inc/img-optimization/` | WebP generation, serving, and image regeneration tools |
| `inc/theme-functions/` | Shared project helpers and theme-owned page fields |
| `inc/woocommerce/` | Shop presentation, checkout pickup data, and WooCommerce SEO |
| `Docs/` | Current general-site Content Team and Developer documentation |

---

## Asset Structure

Assets are stored at the repository root, not inside the active theme:

```text
assets/
  css/
    scss/
      critical-css.scss
      a-dish-base.scss
      a-dish-global.scss
      a-dish-shop.scss
      a-dish-shop-blocks.scss
    build/
      critical-css.min.css
      a-dish-base.min.css
      a-dish-global.min.css
      a-dish-shop.min.css
      a-dish-shop-blocks.min.css
  js/
    core/
    resources/
    woocommerce/
  fonts/
  img/
```

The base/global CSS files are referenced from `header.php`. WooCommerce, Events, and feature-specific CSS is loaded only where required.

---

## Bootstrap Order

`functions.php` is the only theme bootstrap. It loads modules in this order:

1. Core theme class
2. Theme Settings
3. Frontend helpers and bloat removal
4. Admin modules, when in wp-admin
5. SEO
6. Theme functions and analytics
7. WebP/image modules
8. REST endpoints
9. Scheduled events
10. Local development tools
11. WooCommerce integration

The WooCommerce module is active in this project. Its bootstrap returns early only when WooCommerce itself is inactive.

---

## Plugin Boundaries

| Responsibility | Owner |
|---|---|
| Class data, booking flow, ticketing, custom checkout fields | Dish Events plugin |
| Recipe data and recipe URLs | Dish Recipes plugin |
| Products, orders, payments, taxes, shipping | WooCommerce |
| Page layout, shared UI, checkout presentation, SEO presentation | Dish theme |
| Venue schema integration | Dish Events supplies venue data through theme filters |

All plugin/theme bridge code should remain in the plugin where practical. Theme template overrides should consume prepared plugin data rather than recreate plugin business logic.

---

## Hooks and Aliases

The project deliberately retains the Basecamp naming convention:

- PHP namespaces: `Basecamp\<Area>`
- Global functions and hooks: `basecamp_*`
- Option key: `basecamp_theme_settings`
- Backward-compatible class aliases: `Basecamp_Frontend`, `Basecamp_Settings`
- Text domain: `basecamp`

This is not stale project naming by itself. Rename it only as a deliberate migration across code, translations, stored options, templates, and third-party integrations.

---

## Environment Behavior

- `BASECAMP_ENV` controls analytics and environment-sensitive behavior.
- Local diagnostics load only for loopback addresses.
- GA4 is configured through **Appearance → Theme Settings**, unless overridden by `BASECAMP_GA_MEASUREMENT_ID`.
- WooCommerce integration checks for the plugin before registering its feature hooks.
- Theme feature flags are stored in `basecamp_theme_settings`.

---

## REST

The original health endpoint remains available at:

```text
GET /wp-json/basecamp/v1/ping
```

It returns a basic status response and is not part of the Dish Events or Dish Recipes REST APIs.
