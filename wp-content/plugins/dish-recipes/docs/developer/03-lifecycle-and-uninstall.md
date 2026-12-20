# Lifecycle and Uninstall

Dish Recipes uses `Core\Plugin` and `Core\Loader` as the single hook registration path. The plugin entry point and `Plugin::run()` remain compatible with standard WordPress activation; `Loader::run()` is intentionally run-once.

## Updates

`Core\Updater` owns ordered, versioned stored-data migrations. Migration progress is stored in `dish_recipes_db_version`. The current migration version is `1.1.0`; the 1.1.0 migration validates the existing archive-image attachment ID and never touches recipe posts. Each migration must be safe to repeat because an interrupted request may rerun it. The updater must never delete recipe content as part of a normal upgrade.

## Activation and Deactivation

Activation sets a pending rewrite-flush flag. On a later `admin_init`, after the CPT and taxonomies are registered, the plugin flushes rewrites and records the code rewrite version. It also flushes when the installed plugin version changes. Deactivation only clears the pending flush flag and does not remove content, options, or terms.

## Uninstall Policy

Default uninstall is non-destructive to editorial content. It preserves:

- `dish_recipe` posts and all recipe post meta
- recipe category and tag terms
- post-to-term relationships

It removes only data owned by plugin configuration and lifecycle:

- `dish_recipes_settings`
- rewrite and database migration version/flag options
- explicitly listed plugin transients
- `dish_recipe_category_image_id` term metadata

A future content purge must be a separate, explicit operation. It must not be folded into default uninstall, to prevent accidental loss of recipe content during routine plugin removal or reinstall.
