# Dish Cooking Studio Theme

The custom WordPress theme for the Dish Cooking Studio website. The public site combines general pages, Dish Events, Dish Recipes, and WooCommerce while keeping shared theme behavior in one modular codebase.

The theme is intentionally built on top of the original Basecamp architecture. `Basecamp\` namespaces, `basecamp_*` hooks, and similarly named internal modules remain part of the developer implementation; they are not separate product or content-team documentation namespaces.

---

## Project Scope

The active project uses three in-scope asset and application areas:

- `/assets/` — site-wide CSS, JavaScript, fonts, and images
- `/wp-content/plugins/dish-events/` — classes, bookings, chefs, formats, ticketing, and checkout integration
- `/wp-content/plugins/dish-recipes/` — structured recipe content
- `/wp-content/themes/dish/` — presentation, shared theme modules, and WooCommerce templates

The backup folder `/wp-content/plugins/_dish-events/` is not active code and must not be modified.

---

## Requirements

- WordPress 6.4+
- PHP 8.x
- WooCommerce for shop and paid class checkout
- Dish Events plugin
- Dish Recipes plugin
- Live Sass Compiler for SCSS compilation
- Auto-Minify for generated JavaScript minification

---

## Documentation

Documentation is intentionally split by audience and feature ownership.

| Area | Location | Audience |
|---|---|---|
| General site documentation | `Docs/content-team/` | Editors, administrators, and content managers |
| Theme technical reference | `Docs/developer/` | Developers |
| Dish Events | `dish-events/docs/` | Events editors and developers |
| Dish Recipes | `dish-recipes/docs/` | Recipe editors and developers |
| Plugin planning | `dish-events/docs/planning/`, `dish-recipes/docs/planning/` | Feature planning owned by the relevant plugin |
| Historical Events build records | `wp-content/plugins/dish-events/docs/plugin-build/` | Historical implementation reference; not day-to-day guidance |

The **Content Team** section is the starting point for non-technical site work:

1. [Content Team Overview](Docs/content-team/01-overview.md)
2. [Managing Media & Folders](Docs/content-team/02-media.md)
3. [Site Areas & Responsibilities](Docs/content-team/03-site-areas.md)
4. [Editing & Publishing](Docs/content-team/04-editing-and-publishing.md)

Detailed class and recipe workflows belong in their respective plugin documentation rather than being duplicated in the general site guide.

---

## Theme Architecture

`functions.php` is the sole theme bootstrap. Modules are loaded in dependency order from `inc/`.

Main areas include:

- `inc/admin/` — admin UI, settings, and in-admin documentation
- `inc/frontend/` — frontend helpers, menu helpers, cookie consent, and bloat removal
- `inc/seo/` — titles, descriptions, social metadata, schema, and Dish Events extensions
- `inc/img-optimization/` — WebP conversion and URL handling
- `inc/woocommerce/` — shop, checkout, order confirmation, and pickup behavior
- `inc/theme-functions/` — shared project helpers
- `inc/core/` and `inc/rest/` — scheduled work and REST endpoints

Dish Events and Dish Recipes own their business logic. Theme files present that data and provide site-specific layouts.

---

## Asset System

Shared assets are stored at the repository root in `/assets/`, not inside the active theme.

- SCSS source: `assets/css/scss/`
- Compiled CSS: `assets/css/build/`
- JavaScript source and minified output: `assets/js/`
- Fonts and images: `assets/fonts/` and `assets/img/`

Frontend CSS is loaded intentionally per template for performance. Do not add a framework. JavaScript remains disabled for most frontend interactions except purpose-built modules and WooCommerce/Dish Events functionality already required by the site.

Commit both SCSS source and generated CSS. Do not hand-minify JavaScript or CSS.

---

## Developer Conventions

- Theme classes use `Basecamp\<Area>` namespaces and existing `basecamp_*` hooks/functions.
- Dish Events classes use `Dish\Events\<Area>` namespaces and `dish_*` hooks.
- Dish Recipes classes use `Dish\Recipes\<Area>` namespaces and `dish_recipe_*` hooks where defined.
- Escape output appropriately with `esc_html()`, `esc_url()`, `esc_attr()`, and `wp_kses_post()`.
- Use semantic, accessible, bloat-free HTML.
- Keep WooCommerce and plugin integration code separated by responsibility.
- Do not introduce frontend JavaScript unless the feature explicitly requires it.

See [Developer Architecture](Docs/developer/01-architecture.md) and [Code Style](Docs/developer/02-code-style.md) for the existing implementation conventions.

---

## Local Development

The normal local environment uses MAMP and `http://dishes.local`.

Set the environment to `local` in `wp-config.php` when using the theme's debug and development behavior. Keep staging and production environment values separate from local configuration.

No package-manager build pipeline is required. Save SCSS through Live Sass Compiler and allow Auto-Minify to generate `.min.js` output.

---

## Deployment Notes

Before deployment:

1. Confirm that theme and plugin changes are both included.
2. Confirm compiled CSS and generated JavaScript match the source files.
3. Run PHP lint checks on changed PHP files.
4. Avoid deploying local databases, secrets, uploads, or environment-specific configuration.
5. Clear WordPress object caches, page caches, and PHP opcode cache after deployment when templates or plugin classes change.

After deployment, verify the affected frontend and admin workflows rather than relying only on the home page.
