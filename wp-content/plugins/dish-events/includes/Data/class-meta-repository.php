<?php
/**
 * Generic post meta data access.
 *
 * @package Dish\Events\Data
 */

declare( strict_types=1 );

namespace Dish\Events\Data;

/**
 * Stateless post meta repository.
 */
final class MetaRepository {

	/**
	 * Read post meta using WordPress metadata semantics.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     Optional meta key. Empty returns all meta.
	 * @param bool   $single  Return a single value.
	 * @return mixed
	 */
	public static function get( int $post_id, string $key = '', bool $single = false ): mixed {
		return get_post_meta( $post_id, $key, $single );
	}

	/**
	 * Add a post meta value.
	 *
	 * @return int|bool
	 */
	public static function add( int $post_id, string $key, mixed $value, bool $unique = false ): int|bool {
		return add_post_meta( $post_id, $key, $value, $unique );
	}

	/**
	 * Update or create a post meta value.
	 *
	 * @return int|bool
	 */
	public static function set( int $post_id, string $key, mixed $value, mixed $previous_value = '' ): int|bool {
		return update_post_meta( $post_id, $key, $value, $previous_value );
	}

	/**
	 * Delete post meta.
	 *
	 * @return bool
	 */
	public static function delete( int $post_id, string $key, mixed $value = '' ): bool {
		return delete_post_meta( $post_id, $key, $value );
	}

	/**
	 * Remove a meta key/value from every post except one.
	 *
	 * @param int    $post_id Excluded post ID.
	 * @param string $key     Meta key.
	 * @param mixed  $value   Stored value to remove.
	 * @return bool
	 */
	public static function delete_value_except( int $post_id, string $key, mixed $value ): bool {
		global $wpdb;

		$result = $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s AND post_id != %d",
				$key,
				(string) $value,
				$post_id
			)
		);

		return false !== $result;
	}
}
