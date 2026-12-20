<?php
/**
 * Generic WordPress post query data access.
 *
 * @package Dish\Events\Data
 */

declare( strict_types=1 );

namespace Dish\Events\Data;

/**
 * Stateless post query repository.
 */
final class PostRepository {

	/**
	 * Query posts with WordPress query arguments.
	 *
	 * @param array $args WP_Query-compatible arguments.
	 * @return array
	 */
	public static function query( array $args = [] ): array {
		return get_posts( $args );
	}

	/**
	 * Read one WordPress post.
	 */
	public static function get( int $post_id ): ?\WP_Post {
		$post = get_post( $post_id );
		return $post instanceof \WP_Post ? $post : null;
	}

	/**
	 * Insert a post.
	 *
	 * @param array<string,mixed> $data Post data.
	 * @param bool                 $wp_error Whether to return a WP_Error.
	 * @return int|\WP_Error
	 */
	public static function insert( array $data, bool $wp_error = false ): int|\WP_Error {
		return wp_insert_post( $data, $wp_error );
	}

	/**
	 * Update a post.
	 *
	 * @param array<string,mixed> $data Post data.
	 * @param bool                 $wp_error Whether to return a WP_Error.
	 * @return int|\WP_Error
	 */
	public static function update( array $data, bool $wp_error = false ): int|\WP_Error {
		return wp_update_post( $data, $wp_error );
	}

	/**
	 * Permanently delete a post or move it to trash.
	 *
	 * @return \WP_Post|false|null
	 */
	public static function delete( int $post_id, bool $force_delete = false ): \WP_Post|false|null {
		return wp_delete_post( $post_id, $force_delete );
	}

	/**
	 * Move a post to the trash.
	 *
	 * @return \WP_Post|false|null
	 */
	public static function trash( int $post_id ): \WP_Post|false|null {
		return wp_trash_post( $post_id );
	}
}
