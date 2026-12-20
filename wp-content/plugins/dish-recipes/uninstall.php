<?php
/**
 * Dish Recipes uninstall policy.
 *
 * Recipe posts, post meta, terms, and taxonomy relationships are deliberately
 * preserved. Uninstall removes only plugin-owned options, lifecycle flags,
 * transients, and category image term metadata. Set a separate explicit purge
 * workflow if recipe content should ever be deleted during uninstall.
 *
 * @package Dish\Recipes
 */

declare( strict_types=1 );

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$option_keys = [
	'dish_recipes_settings',
	'dish_recipes_flush_rewrite_rules',
	'dish_recipes_rewrite_version',
	'dish_recipes_db_version',
];

foreach ( $option_keys as $option_key ) {
	delete_option( $option_key );
}

// There are no plugin-owned transients currently. Keep any future keys in this
// explicit list rather than deleting broad WordPress data by pattern.
$transient_keys = [];
foreach ( $transient_keys as $transient ) {
	delete_transient( $transient );
}

// Category image IDs are plugin settings stored on recipe category terms.
delete_metadata( 'term', 0, 'dish_recipe_category_image_id', '', true );
