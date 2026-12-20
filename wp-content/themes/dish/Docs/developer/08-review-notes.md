# Documentation Review Notes

This page records implementation details that do not fit cleanly in the architecture reference because they require a deliberate project decision. The current documentation assumes the Dish theme remains on the Basecamp internal architecture.

---

## Keep: Basecamp Internal Naming

The active WordPress theme is named **Dish**, but PHP namespaces, hooks, option keys, text domain, and compatibility aliases still use the Basecamp convention.

Decision: **keep this naming for now**. Renaming would be a migration across code, translations, stored options, templates, plugins, and third-party integrations, with little user-facing benefit.

---

## Resolved: Theme Version Lookup

`functions.php` previously requested the `basecamp` theme slug even though the active theme directory is `dish`. It now uses `wp_get_theme()` so version and cache behavior follow the active theme.

---

## Completed: Legacy Theme Cleanup

The unused link-list module, global helper, and dormant video carousel metabox were removed. The duplicate login-logo closures were removed, and login branding now lives in `Basecamp\Admin\Admin`, which remains loaded on the WordPress login screen.

---

## Review: Social Sharing Theme Mods

The SEO module reads `basecamp_default_share_image`, `basecamp_home_share_image`, and `basecamp_twitter_site`, but no visible Customizer or Theme Settings controls currently manage them.

Choose one:

1. Add a managed Theme Settings section for these values, or
2. Move them to Dish-specific configuration constants/filters and document that they are developer-managed.

Recommended: expose only the values content staff genuinely need; keep implementation-only defaults in code.

---

## Current: Historical and Planning Documentation

General docs no longer contain a Planning section. Events planning belongs under `dish-events/docs/planning/`, Recipes planning belongs under `dish-recipes/docs/planning/`, and historical Events implementation records belong under `dish-events/docs/plugin-build/`.

---

## Reviewed and Current

The following are intentional and should not be treated as migration leftovers:

- Basecamp namespaces, hooks, and option names retained for compatibility
- Root-level `/assets/` directory
- Dish-specific SCSS entry names under `assets/css/scss/`
- Classic WooCommerce checkout customizations
- Theme overrides under `woocommerce/`, `dish-events/`, and `dish-recipes/`
- Media Library Folders plus the existing WebP/image-size pipeline
