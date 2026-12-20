# Pages Setup

Dish Recipes uses its `dish_recipe` custom-post-type archive. It does **not** require a WordPress Page or `[dish_recipes]` on activation.

## Canonical URLs

| URL | Content |
|---|---|
| `/recipes/` | Canonical CPT archive, all published recipes |
| `/recipes/mains/` | Category archive |
| `/recipes/tags/quick/` | Tag archive |
| `/recipes/mains/chicken-marsala/` | Single recipe |

Category and tag URLs are generated from registered taxonomies. Do not create a Page with the `recipes` slug: it would duplicate or conflict with the canonical CPT archive.

## Setup

1. Ensure **Settings → Permalinks** has been saved after activation or a rewrite-changing update.
2. Add the generated `/recipes/` URL to a navigation menu (or use the theme's menu integration).
3. Assign recipes to at least one category for stable, descriptive single-recipe URLs. A recipe without a category uses `uncategorised`.

The archive template is theme-overridable at `{theme}/dish-recipes/archive.php`. The canonical archive supports WordPress pagination; its page links use the same `/recipes/` base. Category and tag pages reuse that archive template and always expose the active term as the page's single `<h1>`.

## Optional Embeds

Use `[dish_recipes]` on a different page only when a bounded embedded collection is desired. It is not the canonical archive and does not replace `/recipes/`.
