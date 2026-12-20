# SCSS System

The project uses Dart Sass module syntax (`@use` and `@forward`). Live Sass Compiler generates the committed `.min.css` bundles under `assets/css/build/`.

There is no npm or standalone build process.

---

## Entry Files and Bundles

| SCSS entry | Generated CSS | Purpose |
|---|---|---|
| `critical-css.scss` | `critical-css.min.css` | Small critical styles inlined from PHP in the document head |
| `a-dish-base.scss` | `a-dish-base.min.css` | Global structure, typography, header, navigation, footer, core responsive rules |
| `a-dish-global.scss` | `a-dish-global.min.css` | Shared components and page-level presentation |
| `a-dish-shop.scss` | `a-dish-shop.min.css` | Classic WooCommerce shop, cart, checkout, order, and payment styles |
| `a-dish-shop-blocks.scss` | `a-dish-shop-blocks.min.css` | WooCommerce Blocks compatibility work |

Plugin-generated bundles also exist, including `a-dish-events.min.css`; those are loaded by the owning plugin rather than the theme bootstrap.

Third-party CSS, when retained, remains under `assets/css/resources/` or is loaded from its owning plugin.

---

## Source Structure

```text
assets/css/scss/
  critical-css.scss
  a-dish-base.scss
  a-dish-global.scss
  a-dish-shop.scss
  a-dish-shop-blocks.scss

  critical-css/
  a-dish-base/
  a-dish-global/
  a-dish-shop/
  a-dish-shop-blocks/
  toolbox/
```

The `a-dish-*` naming is project-specific. The theme's PHP `Basecamp\` namespace and `basecamp_*` convention are internal architecture names and do not need to be copied into CSS paths.

---

## Sass Modules

Use `@use`/`@forward`; do not introduce `@import`.

Barrel files may namespace forwarded members, but project component files should stay readable and avoid deeply nested selectors. Prefer BEM-style class names for stable component boundaries.

```scss
@use '../toolbox' as toolbox;

.card {
    &__title { }
    &--featured { }
}
```

---

## Responsive Rules

Breakpoint mixin calls are coordinated at bundle level.

Primary responsive coordinators:

- `a-dish-base/_responsive.scss`
- `a-dish-global/_responsive.scss`
- `a-dish-shop/_responsive.scss`
- `a-dish-shop-blocks/_responsive.scss`
- `critical-css/_responsive.scss`

Do not add responsive mixin calls inside unrelated component partials when the bundle already has a coordinator. Keep each bundle's breakpoint decisions together.

Common maximum-width breakpoints:

| Mixin | Width |
|---|---|
| `bp-480` | 480px |
| `bp-600` | 600px |
| `bp-768` | 768px |
| `bp-920` | 920px |
| `bp-1024` | 1024px |
| `bp-1280` | 1280px |
| `bp-1440` | 1440px |

Additional breakpoints may exist for project-specific shop or header behavior.

---

## Workflow

1. Edit a source `.scss` partial or entry file.
2. Save with Live Sass Compiler active.
3. Confirm the expected `.min.css` file changed under `assets/css/build/`.
4. Commit the source and generated CSS together.
5. Do not edit generated CSS manually and do not manually minify code.

---

## Adding a Component

1. Add a partial under the correct bundle directory.
2. Include it from the bundle entry/barrel file.
3. Add responsive behavior to the appropriate responsive coordinator.
4. Keep classes semantic and component-scoped.
5. Save and verify the generated bundle.

---

## WooCommerce Styling

Classic WooCommerce and Blocks are separate concerns. Do not move a rule between `a-dish-shop.scss` and `a-dish-shop-blocks.scss` without verifying the active checkout/cart implementation.

Current class checkout uses WooCommerce's classic checkout. Any Blocks rollout requires its own compatibility check because markup, hooks, and state handling differ.
