# Metaboxes and Admin Fields

This document covers custom fields owned by the active **theme**. Dish Events and Dish Recipes have their own admin panels and should be documented in their plugin documentation rather than duplicated here.

---

## Theme Metaboxes

### Gallery Page

**Owner:** `Basecamp\ThemeFunctions\GalleryPage`  
**Source:** `inc/theme-functions/class-basecamp-gallery-page.php`

Pages using `page-gallery.php` receive:

- **Gallery** — ordered attachment IDs stored in `_basecamp_gallery_ids`
- **Secondary Content** — rich text stored in `_basecamp_content_2`

The gallery UI uses the WordPress media modal and jQuery UI Sortable. Frontend assets are only enqueued when the selected page template has a gallery with images.

Access helpers:

```php
$gallery_ids = \Basecamp\ThemeFunctions\GalleryPage::get_gallery_ids( $post_id );
$content     = \Basecamp\ThemeFunctions\GalleryPage::get_secondary_content( $post_id );
```

The Gallery metabox is also shown for the page with the `studio-rental` slug. That page receives the Gallery metabox but not the Secondary Content metabox.

---

## Plugin-Owned Page Fields

These fields are displayed in theme templates but are not owned by the theme's metabox class:

| Field | Storage | Owner | Used by |
|---|---|---|---|
| Home content block titles/text | `dish_home_block_{n}_title`, `dish_home_block_{n}_text` | Dish Events homepage meta box | `page-dish-home.php` |
| Contact Form 7 shortcode | `dish_cf7_shortcode` | Dish Events contact meta box | `page-contact.php` |

Document changes to those controls in the Dish Events plugin docs.

---

## Dish Events Admin Panels

Dish Events owns the class, template, chef, booking, ticketing, checkout-field, and product panels. Important examples include:

- Class date/time, template, details, checkout fields, products, and settings
- Booking details, status actions, and internal notes
- Homepage content blocks
- Contact page form shortcode

See `wp-content/plugins/dish-events/docs/` for those workflows and data definitions.

---

## Dish Recipes Admin Panels

Dish Recipes owns recipe details, ingredients, methods, categories, tags, related class data, and recipe settings. See `wp-content/plugins/dish-recipes/docs/`.

---

## Save Rules

All new admin field save handlers should:

1. Bail on autosave and revisions.
2. Verify a nonce.
3. Check the capability for the edited post or screen.
4. Confirm the submitted value type before sanitizing.
5. Sanitize at save time.
6. Escape at render time.
7. Keep storage keys and ownership explicit.

Do not assume every metabox should live in the theme. Put fields in the plugin that owns the underlying data.

---

## Adding a New Theme Metabox

Use a dedicated class under `inc/theme-functions/` or `inc/admin/`, load it from `functions.php`, and register its own hooks.

```php
final class ExamplePageMetaBox {
    public static function init(): void {
        add_action( 'add_meta_boxes_page', [ __CLASS__, 'register' ], 10, 1 );
        add_action( 'save_post_page', [ __CLASS__, 'save' ], 10, 2 );
    }

    public static function register( \WP_Post $post ): void {
        // Confirm the intended post/template before adding the box.
        add_meta_box( 'dish_example', 'Example', [ __CLASS__, 'render' ], 'page' );
    }
}
```

For a plugin-owned feature, implement the metabox in that plugin instead of extending the theme.
