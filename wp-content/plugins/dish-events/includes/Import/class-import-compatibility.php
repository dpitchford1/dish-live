<?php
/**
 * Keeps Dish Events post relationships intact during WordPress WXR imports.
 *
 * @package Dish\Events\Import
 */

declare( strict_types=1 );

namespace Dish\Events\Import;

use Dish\Events\Core\Loader;

/**
 * WordPress importer compatibility layer.
 */
final class ImportCompatibility {

	/** @var array<int,int> */
	private array $post_id_map = [];

	/**
	 * Register WordPress Importer hooks.
	 */
	public function register_hooks( Loader $loader ): void {
		$loader->add_filter( 'wp_import_existing_post', $this, 'record_existing_post', 10, 2 );
		$loader->add_action( 'wp_import_insert_post', $this, 'record_post_id', 10, 4 );
		$loader->add_action( 'import_end', $this, 'remap_relationships' );
	}

	/**
	 * Record posts that the WXR importer skips because they already exist.
	 *
	 * @param int   $post_id Existing destination post ID, or zero when new.
	 * @param array $post    Original WXR post data.
	 * @return int
	 */
	public function record_existing_post( int $post_id, array $post ): int {
		$original_post_id = absint( $post['post_id'] ?? 0 );

		// Recurring class posts intentionally share their title, content, and
		// publication date. WP Importer's fallback post_exists() check can treat
		// the parent and children as one post. Their source GUIDs remain unique,
		// so only accept the existing-post match when the GUIDs are identical.
		if ( $post_id > 0 && 'dish_class' === ( $post['post_type'] ?? '' ) ) {
			$existing_guid = (string) get_post_field( 'guid', $post_id );
			$source_guid   = (string) ( $post['guid'] ?? '' );
			if ( $source_guid && $existing_guid && ! hash_equals( $source_guid, $existing_guid ) ) {
				return 0;
			}
		}

		if ( $post_id > 0 && $original_post_id > 0 ) {
			$this->post_id_map[ $original_post_id ] = $post_id;
		}

		return $post_id;
	}

	/**
	 * Record the source and imported post IDs supplied by the WXR importer.
	 */
	public function record_post_id( int $post_id, int $original_post_id, array $post_data = [], array $post = [] ): void {
		if ( $post_id > 0 && $original_post_id > 0 ) {
			$this->post_id_map[ $original_post_id ] = $post_id;
		}
	}

	/**
	 * Remap post IDs stored in Dish Events relationship meta.
	 */
	public function remap_relationships(): void {
		if ( empty( $this->post_id_map ) ) {
			return;
		}

		$scalar_keys = [
			'dish_template_id',
			'dish_format_id',
			'dish_recurrence_parent_id',
			'dish_class_id',
			'_thumbnail_id',
		];
		$array_keys = [
			'dish_chef_ids',
			'dish_gallery_ids',
			'dish_chef_gallery_ids',
		];

		foreach ( $this->post_id_map as $new_post_id ) {
			foreach ( $scalar_keys as $key ) {
				$old_id = (int) \Dish\Events\Data\MetaRepository::get( $new_post_id, $key, true );
				if ( isset( $this->post_id_map[ $old_id ] ) ) {
					\Dish\Events\Data\MetaRepository::set( $new_post_id, $key, $this->post_id_map[ $old_id ] );
				}
			}

			// Older exports stored recurrence only in post meta. Mirror the
			// relationship into WordPress's native parent field during import.
			$parent_id = (int) \Dish\Events\Data\MetaRepository::get( $new_post_id, 'dish_recurrence_parent_id', true );
			if ( $parent_id > 0 && get_post_field( 'post_parent', $new_post_id ) !== $parent_id ) {
				\Dish\Events\Data\PostRepository::update( [
					'ID'          => $new_post_id,
					'post_parent' => $parent_id,
				] );
			}

			foreach ( $array_keys as $key ) {
				$raw = \Dish\Events\Data\MetaRepository::get( $new_post_id, $key, true );
				$ids = json_decode( (string) $raw, true );
				if ( ! is_array( $ids ) ) {
					continue;
				}

				$ids = array_values( array_map(
					fn( $id ): int => $this->post_id_map[ (int) $id ] ?? (int) $id,
					$ids
				) );
				\Dish\Events\Data\MetaRepository::set( $new_post_id, $key, wp_json_encode( $ids ) );
			}

			$raw_rule = \Dish\Events\Data\MetaRepository::get( $new_post_id, 'dish_recurrence', true );
			$rule     = json_decode( (string) $raw_rule, true );
			if ( is_array( $rule ) && isset( $rule['child_ids'] ) && is_array( $rule['child_ids'] ) ) {
				$rule['child_ids'] = array_values( array_map(
					fn( $id ): int => $this->post_id_map[ (int) $id ] ?? (int) $id,
					$rule['child_ids']
				) );
				\Dish\Events\Data\MetaRepository::set( $new_post_id, 'dish_recurrence', wp_json_encode( $rule ) );
			}
		}
	}
}
