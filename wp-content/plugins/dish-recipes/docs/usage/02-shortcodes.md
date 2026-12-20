# Shortcodes Reference

Shortcodes are optional embeds. The canonical recipe archive remains the `dish_recipe` CPT archive at `/recipes/`.

## `[dish_recipes]`

Renders a bounded, title-ordered recipe grid.

| Attribute | Default | Accepted behavior |
|---|---|---|
| `limit` | `12` | Clamped to 1–24 published recipes |
| `columns` | `3` | Clamped to 1–6 as a grid CSS-class hint |
| `category` | empty | A single `dish_recipe_category` slug; empty means all categories |

Ordering is always title ascending. The shortcode does not accept `orderby`, `order`, or pagination attributes.

```text
[dish_recipes]
[dish_recipes category="mains"]
[dish_recipes limit="6" columns="4"]
```

Because an embed has no archive heading, no pagination, and no category/tag browser of its own, put one only on a page that already has an appropriate semantic heading.

## `[dish_recipe id=""]`

Renders one published, publicly viewable recipe card. It returns no output for a missing, non-recipe, unpublished, or non-publicly-viewable ID.

| Attribute | Required | Description |
|---|---|---|
| `id` | Yes | Numeric `dish_recipe` post ID |

```text
[dish_recipe id="240"]
```

The recipe ID appears in its admin edit URL as `post=240`. The shortcode renders a card, not the full recipe layout; link to the canonical recipe URL for ingredients and method.
