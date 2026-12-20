<?php
/**
 * Theme integration — Basecamp schema filters.
 *
 * Pipes venue data from the dish_settings option into the Basecamp theme's
 * basecamp_schema_* filters, populating the Organisation/LocalBusiness node
 * with studio contact details, address, opening hours, and social links.
 *
 * Also boots the DishSchema extension (Events, Person, ItemList graphs)
 * once the theme's SEO class is confirmed to exist.
 *
 * Kept in the plugin because all data originates from plugin-owned options
 * (dish_settings) and the integration point is plugin-specific. The theme
 * itself has no knowledge of dish_settings.
 *
 * @package Dish\Events\Core
 */

declare( strict_types=1 );

namespace Dish\Events\Core;

final class ThemeIntegration {

	/**
	 * Register theme integration after the active theme's classes are loaded.
	 * Called once from Plugin::wire_hooks().
	 */
	public static function init(): void {
		add_action( 'after_setup_theme', [ __CLASS__, 'register_schema_filters' ], 20 );
	}

	/**
	 * Read dish_settings and register basecamp_schema_* filters.
	 * Fires after the theme bootstrap so extension classes are registered.
	 */
	public static function register_schema_filters(): void {
		$s = (array) get_option( 'dish_settings', [] );

		// Populate the Organisation node with venue contact data.
		if ( ! empty( $s['studio_phone'] ) ) {
			add_filter( 'basecamp_schema_telephone', fn() => $s['studio_phone'] );
		}
		if ( ! empty( $s['studio_email'] ) ) {
			add_filter( 'basecamp_schema_email', fn() => $s['studio_email'] );
		}

		// Opening hours for LocalBusiness schema (one entry per line in textarea).
		$hours = trim( $s['venue_hours'] ?? '' );
		if ( $hours ) {
			$hours_array = array_values( array_filter( array_map( 'trim', explode( "\n", $hours ) ) ) );
			add_filter( 'basecamp_schema_hours', fn() => count( $hours_array ) === 1 ? $hours_array[0] : $hours_array );
		}

		// PostalAddress for the Organisation node.
		$street = trim( $s['venue_address']     ?? '' );
		$city   = trim( $s['venue_city']        ?? '' );
		$region = trim( $s['venue_province']    ?? '' );
		$postal = trim( $s['venue_postal_code'] ?? '' );
		if ( $street || $city ) {
			add_filter( 'basecamp_schema_address', fn() => array_filter( [
				'@type'           => 'PostalAddress',
				'streetAddress'   => $street,
				'addressLocality' => $city,
				'addressRegion'   => $region,
				'postalCode'      => $postal,
				'addressCountry'  => 'CA',
			] ) );
		}

		// sameAs social links.
		$same_as = array_values( array_filter( [
			$s['studio_website']   ?? '',
			$s['studio_instagram'] ?? '',
			$s['studio_facebook']  ?? '',
		] ) );
		if ( ! empty( $same_as ) ) {
			add_filter( 'basecamp_schema_same_as', fn() => $same_as );
		}

		add_filter( 'basecamp_account_urls', [ __CLASS__, 'filter_account_urls' ] );
		add_filter( 'basecamp_post_type_archive_description', [ __CLASS__, 'filter_post_type_archive_description' ], 10, 2 );

		if ( class_exists( 'Basecamp\\SEO\\TitleManager' ) ) {
			\Basecamp\SEO\TitleManager::register_extension( TitleDishEvents::class );
			add_filter( 'basecamp_og_title', [ TitleDishEvents::class, 'filter_og_title' ] );
		}

		// Boot the Dish Events schema extension (Events, Person, ItemList graphs).
		if ( class_exists( 'Basecamp\\SEO\\Schema' ) ) {
			DishSchema::init();
		}
	}

	/**
	 * Supply plugin-owned account URLs through a generic theme filter.
	 *
	 * @param array<string,string> $urls Default account URLs.
	 * @return array<string,string>
	 */
	public static function filter_account_urls( array $urls ): array {
		$login_page_id   = (int) \Dish\Events\Admin\Settings::get( 'login_page', 0 );
		$profile_page_id = (int) \Dish\Events\Admin\Settings::get( 'profile_page', 0 );

		return array_merge( $urls, [
			'login'   => $login_page_id ? get_permalink( $login_page_id ) : wp_login_url(),
			'account' => $profile_page_id ? get_permalink( $profile_page_id ) : admin_url(),
		] );
	}

	/**
	 * Use the configured formats-page excerpt for the formats archive.
	 *
	 * @param string $description Default archive description.
	 * @param string $post_type   Current post type.
	 * @return string
	 */
	public static function filter_post_type_archive_description( string $description, string $post_type ): string {
		if ( 'dish_format' !== $post_type ) {
			return $description;
		}

		$page_id = (int) \Dish\Events\Admin\Settings::get( 'formats_page', 0 );
		return $page_id && has_excerpt( $page_id )
			? strip_tags( get_the_excerpt( $page_id ) )
			: $description;
	}
}
