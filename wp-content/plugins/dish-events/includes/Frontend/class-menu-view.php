<?php
/**
 * Menu view renderer.
 *
 * Provides the [dish_upcoming_menus] shortcode handler.
 * Queries upcoming public class instances, resolves their template menu data,
 * and renders the list via templates/menus/upcoming.php.
 *
 * @package Dish\Events\Frontend
 */

declare( strict_types=1 );

namespace Dish\Events\Frontend;

use Dish\Events\Data\ClassRepository;

/**
 * Class MenuView
 */
final class MenuView {

	/**
	 * Shortcode: [dish_upcoming_menus limit="50"]
	 *
	 * @param array<string,string>|string $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public static function render_upcoming( $atts = [] ): string {
		$atts = shortcode_atts( [ 'limit' => 50 ], (array) $atts, 'dish_upcoming_menus' );

		// Query upcoming, public class instances ordered by start date ASC.
		$instances = \Dish\Events\Data\PostRepository::query( [
			'post_type'      => 'dish_class',
			'post_status'    => 'publish',
			'posts_per_page' => (int) $atts['limit'],
			'orderby'        => 'meta_value_num',
			'meta_key'       => 'dish_start_datetime',
			'order'          => 'ASC',
			'meta_query'     => [
				'relation' => 'AND',
				[
					'key'     => 'dish_start_datetime',
					'value'   => time(),
					'compare' => '>=',
					'type'    => 'NUMERIC',
				],
				[
					'relation' => 'OR',
					[ 'key' => 'dish_is_private', 'compare' => 'NOT EXISTS' ],
					[ 'key' => 'dish_is_private', 'value' => '1', 'compare' => '!=' ],
				],
			],
		] );

		if ( empty( $instances ) ) {
			return '<p class="dish-no-results">' . esc_html__( 'No upcoming classes at this time. Check back soon!', 'dish-events' ) . '</p>';
		}

		// Build structured entries — all DB reads happen here, template stays clean.
		$entries = [];
		foreach ( $instances as $instance ) {
			$template_id = (int) \Dish\Events\Data\MetaRepository::get( $instance->ID, 'dish_template_id', true );
			$template    = $template_id ? \Dish\Events\Data\PostRepository::get( $template_id ) : null;
			if ( ! $template || 'publish' !== $template->post_status ) {
				continue;
			}

			$format_id = (int) \Dish\Events\Data\MetaRepository::get( $template_id, 'dish_format_id', true );
			$format    = $format_id ? \Dish\Events\Data\PostRepository::get( $format_id ) : null;

			// Skip instances belonging to a private format — those are calendar-only.
			if ( $format && \Dish\Events\Data\MetaRepository::get( $format->ID, 'dish_format_is_private', true ) ) {
				continue;
			}

			// Chef names: guest chef name takes priority over linked dish_chef posts.
			$is_guest_chef   = (bool) \Dish\Events\Data\MetaRepository::get( $template_id, 'dish_is_guest_chef', true );
			$guest_chef_name = $is_guest_chef
				? (string) \Dish\Events\Data\MetaRepository::get( $template_id, 'dish_guest_chef_name', true )
				: '';

			$chefs = [];
			if ( $is_guest_chef && $guest_chef_name ) {
				// Guest chef — no profile page, name only.
				$chefs[] = [ 'name' => $guest_chef_name, 'url' => '' ];
			} else {
				foreach ( ClassRepository::get_chef_ids( $instance->ID ) as $cid ) {
					$chef_post = \Dish\Events\Data\PostRepository::get( $cid );
					if ( $chef_post ) {
						$chefs[] = [ 'name' => $chef_post->post_title, 'url' => (string) get_permalink( $chef_post->ID ) ];
					}
				}
			}

			$entries[] = [
				'instance'        => $instance,
				'template'        => $template,
				'format'          => $format,
				'chefs'           => $chefs,
				'start'           => (int) \Dish\Events\Data\MetaRepository::get( $instance->ID, 'dish_start_datetime', true ),
				'class_url'       => add_query_arg( 'class_id', $instance->ID, get_permalink( $template->ID ) ),
				'menu_items'      => (string) \Dish\Events\Data\MetaRepository::get( $template_id, 'dish_menu_items',           true ),
				'dietary_flags'   => (array)  json_decode( \Dish\Events\Data\MetaRepository::get( $template_id, 'dish_menu_dietary_flags', true ) ?: '[]', true ),
				'friendly_for'    => (array)  json_decode( \Dish\Events\Data\MetaRepository::get( $template_id, 'dish_menu_friendly_for',  true ) ?: '[]', true ),
				'custom_dietary'  => (array)  json_decode( \Dish\Events\Data\MetaRepository::get( $template_id, 'dish_menu_custom_dietary',  true ) ?: '[]', true ),
				'custom_friendly' => (array)  json_decode( \Dish\Events\Data\MetaRepository::get( $template_id, 'dish_menu_custom_friendly', true ) ?: '[]', true ),
			];
		}

		if ( empty( $entries ) ) {
			return '<p class="dish-no-results">' . esc_html__( 'No upcoming classes at this time. Check back soon!', 'dish-events' ) . '</p>';
		}

		// Deduplicate by template — keep only the next upcoming instance per class.
		// Instances are already sorted ASC by start date so the first hit per
		// template_id is always the nearest future occurrence.
		$seen    = [];
		$entries = array_values( array_filter( $entries, function ( $e ) use ( &$seen ) {
			$tid = $e['template']->ID;
			if ( isset( $seen[ $tid ] ) ) {
				return false;
			}
			$seen[ $tid ] = true;
			return true;
		} ) );

		ob_start();
		include Frontend::locate( 'menus/upcoming.php' );
		return (string) ob_get_clean();
	}

	/**
	 * Shortcode: [dish_menus limit="200" orderby="title" format="" private_only="0"]
	 *
	 * Renders a catalogue of all published class-template menus.
	 * No booking links — suitable for use alongside a third-party booking system.
	 *
	 * Attributes:
	 *   limit          (int)    Max templates to return. Default 200.
	 *   orderby        (string) WP orderby value. Default 'title'.
	 *   exclude_format (string) Comma-separated format slugs to exclude manually.
	 *   format         (string) Single format slug — show only templates from this format.
	 *                           When set, the private exclusion is bypassed for that format.
	 *   private_only   (bool)   When '1', show only templates from private formats.
	 *
	 * If a future dish_class instance exists for a template its start timestamp
	 * is surfaced as read-only "Next class" metadata so visitors know the class
	 * is actively scheduled without needing a bookable link.
	 *
	 * @param array<string,string>|string $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public static function render_all( $atts = [] ): string {
		$atts = shortcode_atts(
			[ 'limit' => 200, 'orderby' => 'title', 'exclude_format' => '', 'format' => '', 'private_only' => '0' ],
			(array) $atts,
			'dish_menus'
		);

		$filter_format_slug   = sanitize_title( (string) $atts['format'] );
		$private_only         = (bool) $atts['private_only'];
		// Optional manual slug exclusion list (comma-separated attribute).
		$exclude_format_slugs = array_filter( array_map( 'trim', explode( ',', (string) $atts['exclude_format'] ) ) );

		// All published templates, alphabetical by default.
		$templates = \Dish\Events\Data\PostRepository::query( [
			'post_type'              => 'dish_class_template',
			'post_status'            => 'publish',
			'posts_per_page'         => (int) $atts['limit'],
			'orderby'                => sanitize_key( $atts['orderby'] ),
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		] );

		if ( empty( $templates ) ) {
			return '<p class="dish-no-results">' . esc_html__( 'No menus available at this time. Check back soon!', 'dish-events' ) . '</p>';
		}

		// One query to find the next upcoming instance per template.
		// Ordered ASC so the first hit per template_id is always the nearest
		// future occurrence — meta cache is primed for all instances at once.
		$next_dates = [];
		$upcoming   = \Dish\Events\Data\PostRepository::query( [
			'post_type'              => 'dish_class',
			'post_status'            => 'publish',
			'posts_per_page'         => 500,
			'orderby'                => 'meta_value_num',
			'meta_key'               => 'dish_start_datetime',
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
			'meta_query'             => [
				[
					'key'     => 'dish_start_datetime',
					'value'   => time(),
					'compare' => '>=',
					'type'    => 'NUMERIC',
				],
			],
		] );

		foreach ( $upcoming as $inst ) {
			$tid   = (int) \Dish\Events\Data\MetaRepository::get( $inst->ID, 'dish_template_id', true );
			$start = (int) \Dish\Events\Data\MetaRepository::get( $inst->ID, 'dish_start_datetime', true );
			if ( $tid && $start && ! isset( $next_dates[ $tid ] ) ) {
				$next_dates[ $tid ] = $start;
			}
		}

		$entries = [];
		foreach ( $templates as $template ) {
			$format_id  = (int) \Dish\Events\Data\MetaRepository::get( $template->ID, 'dish_format_id', true );
			$format     = $format_id ? \Dish\Events\Data\PostRepository::get( $format_id ) : null;
			$is_private = $format && (bool) \Dish\Events\Data\MetaRepository::get( $format->ID, 'dish_format_is_private', true );

			// format="slug" — include only templates from this one format (bypasses private exclusion).
			if ( $filter_format_slug ) {
				if ( ! $format || $format->post_name !== $filter_format_slug ) {
					continue;
				}
			// private_only="1" — include only templates from private formats.
			} elseif ( $private_only ) {
				if ( ! $is_private ) {
					continue;
				}
			// Default: skip private formats entirely.
			} elseif ( $is_private ) {
				continue;
			}

			// Skip templates whose format slug is in the manual exclusion list.
			if ( $format && ! empty( $exclude_format_slugs ) && in_array( $format->post_name, $exclude_format_slugs, true ) ) {
				continue;
			}

			$entries[] = [
			'template'        => $template,
			'format'          => $format,
			'template_url'    => (string) get_permalink( $template->ID ),
			'next_date'       => $next_dates[ $template->ID ] ?? null,
			'menu_items'      => (string) \Dish\Events\Data\MetaRepository::get( $template->ID, 'dish_menu_items',           true ),
			'dietary_flags'   => (array)  json_decode( \Dish\Events\Data\MetaRepository::get( $template->ID, 'dish_menu_dietary_flags', true ) ?: '[]', true ),
			'friendly_for'    => (array)  json_decode( \Dish\Events\Data\MetaRepository::get( $template->ID, 'dish_menu_friendly_for',  true ) ?: '[]', true ),
			'custom_dietary'  => (array)  json_decode( \Dish\Events\Data\MetaRepository::get( $template->ID, 'dish_menu_custom_dietary',  true ) ?: '[]', true ),
			'custom_friendly' => (array)  json_decode( \Dish\Events\Data\MetaRepository::get( $template->ID, 'dish_menu_custom_friendly', true ) ?: '[]', true ),
			];
		}

		ob_start();
		include Frontend::locate( 'menus/all.php' );
		return (string) ob_get_clean();
	}
}
