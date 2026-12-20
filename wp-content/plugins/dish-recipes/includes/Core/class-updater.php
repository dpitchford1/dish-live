<?php
/**
 * Versioned, idempotent plugin migrations.
 *
 * @package Dish\Recipes\Core
 */

declare( strict_types=1 );

namespace Dish\Recipes\Core;

/**
 * Runs each stored-data migration at most once.
 */
final class Updater {

	private const VERSION_OPTION = 'dish_recipes_db_version';
	private const CURRENT_VERSION = '1.1.0';

	/**
	 * Ordered data migrations.
	 *
	 * @var array<string, string>
	 */
	private const MIGRATIONS = [
		'1.1.0' => 'migrate_to_1_1_0',
	];

	/**
	 * Register update checks through the plugin Loader.
	 */
	public function register_hooks( Loader $loader ): void {
		$loader->add_action( 'admin_init', $this, 'maybe_update' );
	}

	/**
	 * Run pending migrations and persist progress after each migration.
	 */
	public function maybe_update(): void {
		$stored_version = (string) get_option( self::VERSION_OPTION, '0.0.0' );

		foreach ( self::MIGRATIONS as $version => $method ) {
			if ( version_compare( $stored_version, $version, '>=' ) ) {
				continue;
			}

			$this->{$method}();
			update_option( self::VERSION_OPTION, $version );
			$stored_version = $version;
		}

		if ( version_compare( $stored_version, self::CURRENT_VERSION, '<' ) ) {
			update_option( self::VERSION_OPTION, self::CURRENT_VERSION );
		}
	}

	/**
	 * Normalize the archive image option introduced with the first schema version.
	 *
	 * The operation is safe to repeat and never touches recipe posts or meta.
	 */
	private function migrate_to_1_1_0(): void {
		$settings = get_option( 'dish_recipes_settings' );

		if ( ! is_array( $settings ) || ! array_key_exists( 'archive_image_id', $settings ) ) {
			return;
		}

		$image_id = absint( $settings['archive_image_id'] );
		if ( $image_id && ! self::is_image_attachment( $image_id ) ) {
			$image_id = 0;
		}

		$settings['archive_image_id'] = $image_id;
		update_option( 'dish_recipes_settings', $settings );
	}

	/**
	 * Check whether an ID still identifies an image attachment.
	 */
	private static function is_image_attachment( int $attachment_id ): bool {
		$attachment = get_post( $attachment_id );
		return $attachment instanceof \WP_Post
			&& 'attachment' === $attachment->post_type
			&& wp_attachment_is_image( $attachment );
	}
}
