<?php
/**
 * Registers the dish_class_format taxonomy.
 *
 * This taxonomy is the structural link between class instances and their
 * format category. It is registered on both dish_class and dish_class_template:
 *
 *   dish_class          — enables format filtering in the admin list table
 *                         and term copying during recurrence duplication.
 *   dish_class_template — enables the %dish_class_format% URL token used
 *                         in the /classes/{format-slug}/{template-slug}/ rewrite.
 *
 * Terms are kept in sync with dish_format CPT posts automatically:
 *   - When a dish_class_template is saved with a dish_format_id, the
 *     corresponding taxonomy term is auto-assigned via sync_term_on_save().
 *
 * @package Dish\Events\Taxonomy
 */

declare( strict_types=1 );

namespace Dish\Events\Taxonomy;

use Dish\Events\Core\Loader;

/**
 * Class FormatTaxonomy
 */
final class FormatTaxonomy {

	/**
	 * Register taxonomy hooks via the Loader.
	 *
	 * @param Loader $loader
	 */
	public function register_hooks( Loader $loader ): void {
		$loader->add_action( 'init', $this, 'register' );

		// Sync the taxonomy term whenever a template's format is saved.
		// Runs unconditionally (frontend + admin) so programmatic saves
		// (e.g. importer scripts) also trigger the sync.
		$loader->add_action( 'save_post_dish_class_template', $this, 'sync_term_on_save', 20, 1 );
	}

	// -------------------------------------------------------------------------
	// Registration
	// -------------------------------------------------------------------------

	/**
	 * Register the dish_class_format taxonomy.
	 * Hooked to 'init'.
	 */
	public function register(): void {
		$labels = [
			'name'                       => __( 'Class Formats',                       'dish-events' ),
			'singular_name'              => __( 'Class Format',                        'dish-events' ),
			'search_items'               => __( 'Search Formats',                      'dish-events' ),
			'all_items'                  => __( 'All Formats',                         'dish-events' ),
			'edit_item'                  => __( 'Edit Format',                         'dish-events' ),
			'update_item'                => __( 'Update Format',                       'dish-events' ),
			'add_new_item'               => __( 'Add New Format',                      'dish-events' ),
			'new_item_name'              => __( 'New Format Name',                     'dish-events' ),
			'not_found'                  => __( 'No formats found.',                   'dish-events' ),
			'no_terms'                   => __( 'No formats',                          'dish-events' ),
			'items_list_navigation'      => __( 'Formats list navigation',             'dish-events' ),
			'items_list'                 => __( 'Formats list',                        'dish-events' ),
		];

		register_taxonomy(
			'dish_class_format',
			[ 'dish_class', 'dish_class_template' ],
			[
				'labels'            => $labels,
				'hierarchical'      => false,
				'public'            => true,
				'show_ui'           => false,  // Managed programmatically — no UI needed.
				'show_in_menu'      => false,
				'show_in_nav_menus' => false,
				'show_in_rest'      => false,
				'show_tagcloud'     => false,
				'show_admin_column' => false,
				'rewrite'           => false,  // URL handled by ClassTemplateAdmin rewrite rules.
				'query_var'         => true,
			]
		);
	}

	// -------------------------------------------------------------------------
	// Term sync
	// -------------------------------------------------------------------------

	/**
	 * Assign the matching dish_class_format taxonomy term to a template
	 * whenever it is saved with a dish_format_id.
	 *
	 * Creates the term on the fly if it doesn't exist yet, using the
	 * dish_format post's title as the term name and its slug as the term slug.
	 * If the template has no format, any existing term assignment is removed.
	 *
	 * @param int $post_id dish_class_template post ID.
	 */
	public function sync_term_on_save( int $post_id ): void {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		$format_id = (int) \Dish\Events\Data\MetaRepository::get( $post_id, 'dish_format_id', true );

		if ( ! $format_id ) {
			// No format set — clear any existing term assignment.
			wp_set_object_terms( $post_id, [], 'dish_class_format' );
			return;
		}

		$format = \Dish\Events\Data\PostRepository::get( $format_id );

		if ( ! $format || 'dish_format' !== $format->post_type ) {
			return;
		}

		// Ensure the term exists (insert returns existing ID if already present).
		$term = term_exists( $format->post_name, 'dish_class_format' );

		if ( ! $term ) {
			$term = wp_insert_term(
				$format->post_title,
				'dish_class_format',
				[ 'slug' => $format->post_name ]
			);
		}

		if ( is_wp_error( $term ) ) {
			return;
		}

		$term_id = (int) ( is_array( $term ) ? $term['term_id'] : $term );

		// Assign to the template.
		wp_set_object_terms( $post_id, $term_id, 'dish_class_format' );
	}
}
