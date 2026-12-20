# Code Review Prompt — dish-live

A comprehensive, project-wide prompt for periodic code reviews of the dish-live repository. Built from the project's `copilot-instructions.md`, theme developer documentation, plugin documentation, and current architecture. Scope is intentionally maintained here so additional plugins or project directories can be added or removed without making the audit belong to one component.

---

## How to Use This

| Approach | Instructions |
|---|---|
| **Full review in one pass** | Copy everything between the **Start of Prompt** and **End of Prompt** anchors and paste into Copilot Chat scoped to the repo. |
| **Iterative by part** | Run Part A (plugin) first, then Part B (theme), then Part C (JavaScript), then Part D (hygiene). Keeps responses focused and avoids truncation. |
| **Iterative by section** | Run individual sections (e.g. "Review A4 — Security across the entire plugin") for targeted deep dives. |
| **PR review checklist** | Use the section headers as a manual checklist when reviewing any pull request. |
| **Per-file review** | Prefix with "Review `{file path}` against the following standards:" and paste the relevant sections only. |

---

## Severity Legend

| Icon | Meaning |
|---|---|
| 🔴 | **Must fix** — violates a documented standard, introduces a bug, or is a security risk |
| 🟡 | **Should fix** — deviates from convention, may cause confusion or maintenance burden |
| 🟢 | **Suggestion** — improvement opportunity, not a violation |

---

<!-- ============================================================ -->
<!-- =================== START OF PROMPT ======================== -->
<!-- ============================================================ -->

**Perform a thorough code review of the `dpitchford1/dish-live` repository. Audit only the directories listed below. This list is the authoritative project scope and may be expanded with additional plugins or components as the architecture evolves. Ignore everything else, especially `wp-content/plugins/_dish-events/`, which is a backup folder:**

```
/assets/js/                       ← Shared JavaScript only (repo root)
/wp-content/plugins/dish-events/  ← Dish Events plugin (all files)
/wp-content/plugins/dish-recipes/ ← Dish Recipes plugin (all files)
/wp-content/themes/dish/          ← Dish theme (all files)
```

**Evaluate every file against the project standards documented below. Prioritize findings by impact: security/data exposure, booking/payment correctness, concurrency/race conditions, production-scale queries and cache correctness, then lifecycle/reliability, accessibility, and maintainability. Report findings grouped by category. For each finding include:**

- **Severity:** 🔴 Must fix · 🟡 Should fix · 🟢 Suggestion
- **File path and line number(s)**
- **What the issue is**
- **What the standard requires**
- **Suggested fix (with code snippet where applicable)**

---

## PART A — PLUGINS (`wp-content/plugins/dish-events/`, `wp-content/plugins/dish-recipes/`)

Apply the component-specific checks below to Dish Events and adapt them to each plugin's documented architecture, CPTs, services, data model, and integrations. Where a standard names a Dish Events class, verify the equivalent structure in other scoped plugins rather than skipping it.

### A1. PHP Strict Typing & Class Structure

- Every `.php` file must have `declare(strict_types=1);` at the top.
- All classes must be `final` unless inheritance is explicitly required.
- All classes must be namespaced under `Dish\Events\*` following the namespace map:
  - `Core` → Plugin, Loader, Activator, Deactivator, Updater, ThemeIntegration, DishSchema, TitleDishEvents, GoogleReviews
  - `CPT` → ClassPost, ClassTemplatePost, ChefPost, BookingPost, FormatPost
  - `Admin` → Meta boxes, list tables, settings, reports, docs (+ `Admin\Panels` for tab panel renderers)
  - `Data` → Stateless repository classes (all DB queries)
  - `Frontend` → Shortcodes, template loader, public assets, public AJAX
  - `Booking` → BookingManager, CapacityManager, CheckoutTimer
  - `Recurrence` → RecurrenceManager
  - `Notifications` → NotificationService, EmailTemplate
  - `REST` → ClassesEndpoint
  - `Helpers` → DateHelper, MoneyHelper
- Verify the custom PSR-4 autoloader mapping: class names are CamelCase → `class-kebab-case.php`; interfaces use `interface-` prefix. Adding a new class at the correct path should autoload with no registration step.

---

### A2. Loader Pattern & Bootstrap Order

- All hook registrations in stateful classes **must** go through the `Loader` class — never call `add_action()`/`add_filter()` directly. Direct calls are acceptable **only** in static, self-contained modules with no state.
- `Loader::run()` must fire once at the end of `Plugin::run()`.
- New hooks must be added inside `Plugin::wire_hooks()`.
- Verify the bootstrap flow matches the documented phase order:
  1. Constants → Autoloader → activation/deactivation hooks
  2. `plugins_loaded` → `Plugin::run()` → `Updater::run()` (synchronous DB migrations)
  3. CPT registrations (Phase 2) → Frontend (Phase 2.5) → Admin (Phase 3, `is_admin()` gated) → Assets (Phase 7) → Shortcodes (Phase 7) → REST (Phase 8) → PublicAjax (Phase 9) → NotificationService (Phase 11)
  4. `Loader::run()` → `do_action('dish_events_loaded')`

---

### A3. Data Integrity — Money & Timestamps

- **All monetary values must be integer cents** — never floats. Flag any `floatval()`, `(float)`, or arithmetic that produces float intermediaries on money. `MoneyHelper::format()` must be used for all display formatting.
- **All timestamps must be UTC Unix integers.** `DateHelper::format_date()`, `format_time()`, `format_datetime()` must be used in all templates and admin views — never raw `date()`, `gmdate()`, or direct formatting.
- No hardcoded currency symbols, date formats, or timezone offsets — all must come from Settings or Helpers.

---

### A4. Security — Input, Output, Nonces, Capabilities

- **Output escaping:** Every `echo`, `printf`, and template variable must use `esc_html()`, `esc_attr()`, `esc_url()`, or `wp_kses_post()`. Check all HTML attributes and dynamic output.
- **Input sanitisation:** Every `$_GET`, `$_POST`, `$_REQUEST`, `$_COOKIE` access must be sanitised before use with `sanitize_text_field()`, `absint()`, `wp_unslash()`, etc.
- **AJAX endpoints:** All `wp_ajax_` and `wp_ajax_nopriv_` handlers must be nonce-verified (`wp_verify_nonce()` or `check_ajax_referer()`).
- **REST endpoints:** Every endpoint must have a proper `permission_callback`. Public endpoints use `__return_true` explicitly; admin endpoints must check capabilities.
- **Account deletion:** Must perform timing-safe `hash_equals()` email comparison and reject requests from users with `edit_posts` capability (both client-side and server-side guard).
- **Authorization:** Every state-changing action must verify a nonce and a capability appropriate to the target object. Do not rely on admin-screen visibility or a generic logged-in check.
- **Booking and object access:** Verify guest-booking keys, booking links, REST responses, AJAX payloads, and post-ID parameters cannot be enumerated to expose or mutate another customer's records.
- **Injection and dangerous flows:** Review SQL preparation, URL handling, redirects, uploads, SSRF candidates, unsafe deserialization/object injection, dynamic callbacks, and user-controlled `wp_kses`/shortcode content.
- **Sensitive data:** Ensure REST/AJAX responses, localized JavaScript, HTML, emails, exceptions, and debug output do not expose credentials, private booking data, internal paths, or gateway details.
- **Destructive and replayable actions:** Confirm deletion, refunds, status changes, imports, exports, and recurrence operations are capability-gated, idempotent where appropriate, and protected against replay or cross-request misuse.

---

### A5. Repository Pattern & Database Access

- **All post/metadata/database access must go through stateless repository classes** in `Dish\Events\Data\`. Flag direct `$wpdb`, `WP_Query`, `get_posts()`, `get_post()`, post-meta reads/writes, or direct post inserts/updates outside repositories. Lifecycle schema operations in `Activator`, `Updater`, and `uninstall.php` are the explicit exceptions.
- Repository classes must be stateless — only `static` methods, no constructor, no instance state.
- Raw joins must use `$wpdb->prepare()`.
- **Highest priority:** Detect N+1 queries and repeated metadata/post lookups in loops, templates, admin columns, dashboards, reports, notifications, and REST responses. Prefer batched repository methods, prepared view models, and primed caches.
- **Highest priority:** Audit unbounded queries and `posts_per_page => -1`; production queries must have justified limits, pagination, or bounded processing.
- **Highest priority:** Review large metadata loads, broad `IN` clauses, expensive joins, missing indexes, and aggregate/report queries for production-scale behavior.
- Verify the repositories cover their documented scope:
  - `ClassRepository` → `dish_class` posts and meta
  - `ClassTemplateRepository` → `dish_class_template` posts and meta
  - `ChefRepository` → `dish_chef` posts and meta (with `exclude_team` / `team_only` support)
  - `BookingRepository` → `dish_booking` posts and meta
  - `FormatRepository` → `dish_format` posts and meta
  - `ProductRepository` → related WooCommerce product IDs
  - `TicketTypeRepository` → `dish_ticket_types` custom table
  - `CheckoutFieldRepository` → `dish_checkout_fields` custom table
  - `ReportsRepository` → aggregate queries for the Reports admin page
  - `PostRepository` → generic WordPress post reads/writes
  - `MetaRepository` → generic post-meta reads/writes

---

### A6. Custom Post Types, Taxonomy & Statuses

- Verify all 5 CPTs are registered with correct arguments:
  - `dish_class` — not public, no archive, show in UI
  - `dish_class_template` — public, no archive, supports title/editor/excerpt/thumbnail, rewrite slug `classes/%dish_class_format%`
  - `dish_chef` — public, no archive, supports title/editor/thumbnail, configurable URL slug
  - `dish_booking` — not public, show in admin, capability type `dish_booking`
  - `dish_format` — public, no WP archive (handled via rewrite rules), supports title/editor/thumbnail
- `dish_class` instances are never directly browsable; `dish_class_template` has the public URL.
- Verify `dish_class_format` taxonomy: registered on `dish_class_template`, hierarchical=false, public=true, rewrite slug configurable.
- Verify the auto-derive rule: saving a template reads `dish_ticket_type_id → format_id` → resolves matching `dish_format` → assigns taxonomy term.
- Verify all 6 custom post statuses: `dish_expired`, `dish_cancelled`, `dish_pending`, `dish_completed`, `dish_failed`, `dish_refunded`.

---

### A7. Template System

- `Frontend::locate()` must check `{theme}/dish-events/{path}` before falling back to `dish-events/templates/{path}`.
- Every template file must have a docblock documenting available variables.
- Templates must not contain direct DB, post, or meta access — all data must be prepared before the template is loaded.
- Every behavior/data-access change to a plugin template must also be applied to the matching active override under `{theme}/dish-events/{path}`, preserving intentional theme-specific markup.
- Verify all expected template directories and files exist:
  - `account/` → login.php, register.php, profile.php
  - `booking/` → checkout.php, confirmation.php
  - `chefs/` → archive.php, single.php, card.php
  - `class-templates/` → single.php
  - `classes/` → archive.php, card.php
  - `formats/` → archive.php, card.php
  - `menus/` → upcoming.php

---

### A8. Booking & Checkout Flow

- Verify lifecycle: booking form → capacity hold + timer start → `dish_booking` post created as `dish_pending` → WooCommerce checkout → paid/refunded/cancelled order callback → matching booking status.
- `CheckoutTimer::cleanup_expired()` must fire via `dish_cleanup_expired_bookings` cron (every 15 min).
- `dish_release_hold` AJAX handler must properly release capacity holds.
- `dish_booking_created` action must fire with 4 params: `$booking_id`, `$class_id`, `$qty`, `$total_cents`.
- `NotificationService` must hook `transition_post_status` for email dispatch on booking state changes.
- Payments use WooCommerce through `WooCommerceGateway`; Dish Events must not store gateway credentials or bypass WooCommerce callback/status handling.
- Verify every paid booking is linked to a WooCommerce order, the booking amount is set on the hidden system product, and status changes release or reserve capacity correctly.
- Verify unpaid online bookings expire and that free/manual bookings do not enter WooCommerce checkout.
- Verify all 19 documented booking meta keys match the schema.
- **Highest priority:** Review concurrency and race conditions around availability checks, capacity holds, checkout submission, expiration cleanup, payment callbacks, refunds, and cancellations. Capacity changes must be atomic or otherwise safe from overbooking.
- **Highest priority:** Verify partial-failure recovery for booking creation, account creation, WooCommerce cart/order setup, status synchronization, and notification dispatch. Failed steps must not leave ambiguous or unrecoverable state.
- Confirm duplicate submissions, repeated callbacks, stale browser sessions, retries, and double-clicks cannot create duplicate bookings, charges, reservations, or emails.

---

### A9. Recurrence System

- Verify `RecurrenceManager` generates child instances from parent's `dish_recurrence` JSON.
- `dish_recurrence_parent_id` must be set on all children.
- `RecurrenceManager::delete_series()` must cascade to all `child_ids` on parent trash/delete.
- Verify JSON schema: `type`, `interval`, `days`, `ends`, `end_date`, `end_after`, `child_ids`.
- **Highest priority:** Confirm recurrence generation and deletion are bounded, idempotent, and safe to rerun; repeated saves, imports, cron runs, or partial failures must not create duplicate children or orphan `child_ids`.
- Verify child/meta synchronization cannot overwrite newer instance-specific changes or trigger recursive save hooks.

---

### A10. REST API & Caching

- `GET /wp-json/dish/v1/classes` — must accept `start`, `end` (ISO 8601, required), `format_id` (optional). Response must be FullCalendar-compatible with `id`, `title`, `start`, `end`, `url`, `backgroundColor`, `borderColor`, `extendedProps`.
- Private classes must return `"title": "Private Event"` and `"url": null`.
- Responses must be cached in WP object cache for 5 min per unique `start/end/format_id` key, cache group `dish_events`.
- `GET /wp-json/dish/v1/ping` must return `{"status": "ok"}`.
- **Highest priority:** Verify cache keys include every response-varying parameter and authenticated/private context; validate expiration, invalidation, cache busting, and collision behavior when classes, bookings, formats, or settings change.
- Ensure REST responses do not expose private customer, booking, payment, or unpublished administrative data and remain bounded under large result sets.

---

### A11. Settings System

- `Settings::get()` must check saved options → `Activator::default_settings()` → caller's fallback.
- All 10 settings tabs must render and save independently: General, Venue, Studio, Pages, Calendar, Checkout, Payments, Emails, URLs, Features.
- Email templates must support all documented tokens (`{{booking_id}}`, `{{customer_name}}`, `{{customer_email}}`, `{{customer_phone}}`, `{{class_title}}`, `{{class_date}}`, `{{class_time}}`, `{{class_location}}`, `{{ticket_type}}`, `{{quantity}}`, `{{amount}}`, `{{booking_details_url}}`, `{{studio_name}}`, `{{studio_email}}`, `{{studio_phone}}`).

---

### A12. Activation, Deactivation & Uninstall

- **Activator::activate()** → `dbDelta()` for custom tables, seed default options, schedule `dish_cleanup_expired_bookings` cron, set flush-rewrite and redirect flags.
- **Deactivator::deactivate()** → clear cron jobs only.
- **uninstall.php** → drop custom tables, delete all `dish_*` wp_options, remove all plugin CPT posts.
- `Updater::run()` must fire on every load, compare `dish_db_version`, run migrations sequentially. Schema changes go in migrations — **never** modify `Activator::create_tables()` for existing installs.
- **Highest priority:** Review migrations as sequential, idempotent, resumable, and safe for existing production data. Confirm failures do not claim a version, partially corrupt data, or block activation.
- Verify activation, deactivation, upgrade, uninstall, and rollback behavior, including rewrite rules, cron schedules, custom tables, options, products, CPT records, and multisite/network assumptions where applicable.
- Review plugin compatibility against its documented minimum PHP, WordPress, and WooCommerce versions; flag unsupported syntax or APIs.

---

### A13. Registration & Account Management

- `[dish_login]` → login form for guests, "you are logged in" notice for authenticated users.
- `[dish_register]` → must check `get_option('users_can_register')`; show notice when disabled.
- `[dish_profile]` → must query bookings by **email first, then user ID** so guest bookings surface after account creation.
- Account deletion must: clear `dish_customer_name` and `dish_customer_phone`, reset `dish_customer_user_id` to 0, **retain** `dish_customer_email`, retain booking posts/statuses/revenue. Must enforce `edit_posts` capability guard both client-side and server-side.
- Checkout account creation: booking created first (non-fatal), `wp_create_user()`, link user ID to booking, set auth cookie.

---

## PART B — DISH THEME (`wp-content/themes/dish/`)

### B1. Module System & Bootstrap

- `functions.php` is the sole bootstrap. Every feature is a `require_once` in dependency order: Core → Settings → Frontend → Admin → SEO → Theme Functions → WebP → REST → Cron → Dev → WooCommerce.
- Toggling a feature = commenting out its `require_once` line; nothing else should need to change.
- WooCommerce integration is enabled; its file still guards itself when WooCommerce is inactive. Dish Events payments depend on active WooCommerce gateways rather than direct PayPal/Stripe code.
- Development tools (`class-basecamp-development.php`) must only load for `127.0.0.1` / `::1`.

---

### B2. Namespaces & Aliases

- All theme classes must use `Basecamp\<Area>` namespaces with PascalCase.
- Back-compat aliases must be declared in `functions.php` for templates using static method calls (e.g. `class_alias('Basecamp\Admin\Settings', 'Basecamp_Settings')`).
- WP core classes inside a namespace must be prefixed with `\` (e.g. `\WP_Query`, `\WP_Post`).

---

### B3. Theme Settings

- `Basecamp_Settings::get('key')` must be the single read path. Stored as serialized option `basecamp_theme_settings`.
- Verify documented keys: `ga_id`, `cookie_compliance`, `gsc_verification`, `schema_output`, `webp_optimization`.
- GA ID override via `BASECAMP_GA_MEASUREMENT_ID` constant must work.
- Venue/contact data must come from `dish_settings` option, piped into Schema.org filters.

---

### B4. SEO & Cross-Component Integration

- Schema graphs must be added via `add_filter('basecamp_schema_graphs', ...)`.
- `Dish\Events\Core\DishSchema::init()` must be called from `Dish\Events\Core\ThemeIntegration` only when the Basecamp schema class exists.
- SEO titles for dish CPTs must be handled by `Dish\Events\Core\TitleDishEvents`, registered from `ThemeIntegration` through `Basecamp\SEO\TitleManager::register_extension()`.
- Venue data flow: `dish_settings` → `ThemeIntegration::register_schema_filters()` → `basecamp_schema_*` filters → `Basecamp\SEO\Schema`.
- **All theme/plugin bridge code must live in the plugin** (`includes/Core/class-theme-integration.php` and other plugin integration classes), not in the theme's `functions.php`, generic SEO loader, or base templates. The theme may consume generic filters supplied by the plugin.
- Audit canonical URLs, noindex handling, duplicate title/schema hooks, structured-data validity, Open Graph/Twitter metadata, stale CPT metadata, and conflicting output from SEO plugins.
- Verify schema and social metadata use only public, published data and do not expose private events, unpublished bookings, internal URLs, or customer information.

---

### B5. Template HTML Quality

- HTML must be semantic, accessible, and bloat-free. Verify proper use of landmarks, headings hierarchy, alt attributes, ARIA attributes where needed.
- Audit keyboard navigation, focus order/visibility, focus restoration, dialog behavior, form labels/errors, status announcements, dynamic content updates, color/contrast assumptions, and alternative controls for pointer-only interactions.
- Review plugin calendars, carousels, galleries, checkout/account flows, admin screens, and interactive templates as complete keyboard and screen-reader workflows, not isolated markup.
- Verify nearly all default WP frontend output is disabled via `inc/frontend/remove-bloat.php`.

---

## PART C — JAVASCRIPT (`/assets/js/` plus JavaScript contained in the plugin and theme scopes)

### C2. JavaScript

- Audit all active JavaScript across the three in-scope areas, including shared assets, plugin assets, theme assets, admin scripts, frontend scripts, inline scripts, and WooCommerce integrations. Nothing should be excluded because a feature is considered mature, optional, or already working.
- Verify every enqueued script is necessary for its execution context, has accurate dependencies, and is loaded only where required.
- Audit frontend and admin asset payload, duplicate/minified loading, blocking behavior, script ordering, inline JavaScript, and unnecessary global configuration.
- Verify browser compatibility, feature detection, progressive enhancement, and safe fallback behavior when an expected element, API, or third-party library is unavailable.
- Check repeated initialization, duplicate event listeners, memory leaks, mutation-observer scope, stale selectors, and failure to tear down event/UI state.
- Confirm client-side state cannot bypass server-side authorization, validation, capacity, or payment checks; protect state-changing UI against duplicate submissions.
- Verify source and `.min.js` output remain behaviorally equivalent and that generated/localized configuration contains no secrets or sensitive private data.
- FullCalendar.js lives in the **plugin** (`dish-events/assets/`) and is enqueued via `wp_enqueue_script` — verify it's not duplicated or moved to the theme.
- jQuery is acceptable in **WP Admin only**, except for narrow WooCommerce frontend interoperability where core WooCommerce exposes a jQuery-only event bridge. Keep such usage isolated, dependency-guarded, and event-driven; do not use jQuery for general frontend DOM work or replace WooCommerce lifecycle events with broad mutation observers.
- JavaScript must follow the documented conventions in `base.js`:
  - IIFE module pattern: `var dish = dish || {}; window.dish = (function(window, document){ ... })(window, document);`
  - `"use strict"` at the top of every IIFE
  - DOM caching with `const` at module top — no re-querying in loops or handlers
  - `elementExists(el)` guard before every DOM interaction
  - `addEventListenerWithOptions` wrapper for event listeners
  - `document.readyState` check before `init()`, fallback to `DOMContentLoaded`
  - Progressive enhancement with feature detection and fallbacks
  - Accessibility: `aria-expanded`, `aria-hidden`, focus trapping, keyboard navigation
  - `throttle()` for scroll/resize handlers, `debounce()` for input/search handlers
  - `document.createDocumentFragment()` for batched DOM creation
  - JSDoc blocks on every function
  - Source `.js` alongside `.min.js` — Auto-Minify generates the minified file on save

---

## PART D — CODE HYGIENE (applies to all in-scope directories)

### D1. Forbidden Patterns

- No `error_log()` calls in committed code
- No `var_dump()`, `print_r()`, or `dd()` debug output
- No manually minified files (minification is handled by VS Code extensions)
- No ACF — field data is stored as standard post meta via custom admin UI
- No block editor / Gutenberg registration (`register_block_type`, `@wordpress/blocks`)
- No CSS frameworks
- No ES modules, bundlers, or transpilation
- No touches to `wp-content/plugins/_dish-events/` (backup folder)

---

### D2. Naming Conventions

| Thing | Convention | Example |
|---|---|---|
| Theme PHP classes | `Basecamp\<Area>` namespace, PascalCase | `Basecamp\SEO\Schema` |
| Plugin PHP classes | `Dish\Events\<Area>` namespace, PascalCase | `Dish\Events\Data\ClassRepository` |
| Global functions | `basecamp_*` | `basecamp_get_link_list()` |
| Hooks | `basecamp_*` (theme), `dish_*` (plugin) | `basecamp_schema_graphs`, `dish_events_loaded` |
| Text domains | `basecamp` (theme), `dish-events` (plugin) | |
| WP core classes inside a namespace | Prefix with `\` | `\WP_Query`, `\WP_Post` |

---

### D3. Build Status Awareness

- This is a **mature, production-oriented build**. Audit every documented feature and in-scope subsystem fully; do not limit findings based on development stage or implementation maturity.
- Payments use **WooCommerce**. Preserve the gateway-neutral bridge and do not add direct gateway credential handling to Dish Events.
- Frontend, admin, plugin, theme, and integration JavaScript are active and must all be reviewed fully.
- The goal remains **simple, secure, efficient, maintainable code** — flag over-engineering, duplicated behavior, stale implementation patterns, and unnecessary complexity.

### D4. Reliability, Operations & Validation

- Audit error handling for WordPress, repository, `$wpdb`, WooCommerce, REST, AJAX, cron, email, and external-service failures. Do not silently suppress failures that leave inconsistent or ambiguous state.
- **Highest priority:** Cron jobs and callbacks must be bounded, idempotent, retry-safe, and free of duplicate side effects; check overlap, stale records, partial runs, and lock/race behavior.
- Confirm emails, notifications, recurrence generation, cleanup, and migration tasks do not run duplicate side effects after retries, repeated hooks, or overlapping requests.
- Review plugin/template override compatibility and behavioral parity after shared changes.
- Report validation performed: PHP/JavaScript syntax checks, targeted tests, static searches, runtime/integration testing, manual flows, and any unverified production behavior.
- Distinguish confirmed findings from static-review limitations. Runtime-only concerns must be explicitly listed rather than treated as passed or silently omitted.

### D5. New Component Readiness & Cross-Plugin Scope

Apply these standards to every plugin or other component proposed for permanent project audit scope before its directory is added to the scope list.

- **Public visibility:** Every repository/template/shortcode/archive endpoint must reject non-public, unpublished, private, draft, or trashed records unless the authenticated requester has explicit authorization.
- **Attachment authorization:** Validate attachment post type, object ownership/access, MIME type, URL context, and intended visibility before storing or exposing attachment IDs. Private resources require an authorized download handler rather than a raw upload URL.
- **Relationship integrity:** Validate related post IDs, post types, statuses, duplicates, cardinality limits, and stale references. Relationship storage must be queryable and scalable for planned filtering and expansion; avoid JSON `LIKE` joins for production relationships.
- **Query scalability:** Related-content, reverse-lookup, admin picker, reporting, and template queries must be bounded and cacheable. Flag N+1 lookups, `posts_per_page => -1`, and unindexed reverse metadata relationships.
- **Lifecycle contract:** Every component must document and implement activation, upgrade/migrations, deactivation, uninstall, rewrite/cron cleanup, and whether authored content survives uninstall. Versioned schema changes must be idempotent.
- **Template ownership:** Plugin defaults and every active theme override must remain behaviorally aligned for data access, escaping, accessibility, and feature changes. Introduce prepared view models rather than allowing overrides to query posts/meta directly.
- **Integration boundary:** Cross-component features must use explicit filters, actions, service APIs, or repositories. Components must not depend directly on another component's private implementation, options, templates, or backup directories.
- **Asset parity:** Enqueued source/minified assets, inline scripts, admin behavior, and third-party libraries must follow one documented loading/versioning strategy and be behaviorally equivalent.
- **Documentation baseline:** Architecture, data model, shortcode/API contracts, pages/URLs, settings, permissions, media rules, relationship cardinality, and uninstall behavior must match the implementation before the component enters permanent scope.
- **Expansion readiness:** Review new component work for likely filter collections, taxonomy growth, relationship volume, schema evolution, admin control scale, cache invalidation, and backward compatibility before feature development begins.

<!-- ============================================================ -->
<!-- ==================== END OF PROMPT ========================= -->
<!-- ============================================================ -->