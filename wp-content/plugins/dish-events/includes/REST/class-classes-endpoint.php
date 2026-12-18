<?php
/**
 * REST endpoint: GET /wp-json/dish/v1/classes
 *
 * Returns an array of FullCalendar-compatible event objects for all published
 * dish_class instances within the requested date range.
 *
 * Query parameters:
 *   start       ISO 8601 date/datetime string. Inclusive lower bound on dish_start_datetime.
 *   end         ISO 8601 date/datetime string. Exclusive upper bound on dish_start_datetime.
 *   format_id   integer. When supplied, returns only instances belonging to this dish_format.
 *
 * Response shape per event:
 * {
 *   "id":              int,
 *   "title":           string,           // "Private Event" when dish_is_private
 *   "start":           string|null,      // ISO 8601 UTC  e.g. "2026-04-18T14:00:00Z"
 *   "end":             string|null,
 *   "url":             string|null,      // null for private events
 *   "backgroundColor": string,           // format colour hex
 *   "borderColor":     string,
 *   "extendedProps": {
 *     "is_private":      bool,
 *     "format":          { id, title, color } | null,
 *     "spots_remaining": int | null       // null when no capacity set
 *   }
 * }
 *
 * Caching: responses are cached in the WP object cache for 5 minutes per
 * unique start/end/format_id combination. The cache group is 'dish_events'.
 *
 * @package Dish\Events\REST
 */

declare( strict_types=1 );

namespace Dish\Events\REST;

use Dish\Events\Core\Loader;
use Dish\Events\Data\ClassRepository;
use Dish\Events\Data\ClassTemplateRepository;
use Dish\Events\Data\FormatRepository;
use Dish\Events\Data\TicketTypeRepository;
use Dish\Events\Admin\Settings;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Class ClassesEndpoint
 */
final class ClassesEndpoint {

	/** Default format colour when none is set. */
	private const DEFAULT_COLOR = '#c0392b';

	public function register_hooks( Loader $loader ): void {
		$loader->add_action( 'rest_api_init', $this, 'register_routes' );
		$loader->add_action( 'save_post_dish_class', $this, 'bump_cache_version' );
	}

	/**
	 * Invalidate calendar feed responses when a class changes.
	 */
	public function bump_cache_version(): void {
		$version = (int) wp_cache_get( 'dish_classes_feed_version', 'dish_events' );
		wp_cache_set( 'dish_classes_feed_version', max( 1, $version + 1 ), 'dish_events' );
	}

	// -------------------------------------------------------------------------
	// Route registration
	// -------------------------------------------------------------------------

	/**
	 * Register the REST route under dish/v1.
	 */
	public function register_routes(): void {
		register_rest_route(
			'dish/v1',
			'/classes',
			[
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => [ $this, 'get_items' ],
				'permission_callback' => '__return_true',
				'args'                => [
					'start'     => [
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					],
					'end'       => [
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					],
					'format_id' => [
						'type'    => 'integer',
						'default' => 0,
					],
				],
			]
		);

		register_rest_route(
			'dish/v1',
			'/ping',
			[
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => [ $this, 'ping' ],
				'permission_callback' => '__return_true',
			]
		);
	}

	// -------------------------------------------------------------------------
	// Endpoint handlers
	// -------------------------------------------------------------------------

	/**
	 * Health-check endpoint. Returns {"status":"ok"}.
	 *
	 * GET /wp-json/dish/v1/ping
	 *
	 * @return WP_REST_Response
	 */
	public function ping(): WP_REST_Response {
		return new WP_REST_Response( [ 'status' => 'ok' ], 200 );
	}

	/**
	 * Return FullCalendar event objects for the requested date range.
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response
	 */
	public function get_items( WP_REST_Request $request ): WP_REST_Response {
		$start_str        = (string) $request->get_param( 'start' );
		$end_str          = (string) $request->get_param( 'end' );
		$format_id        = (int) $request->get_param( 'format_id' );
		$hide_past_classes = (bool) Settings::get( 'hide_past_classes', false );

		// ── Cache ─────────────────────────────────────────────────────────────
		$cache_version = (int) wp_cache_get( 'dish_classes_feed_version', 'dish_events' );
		$cache_key     = 'dish_classes_feed_' . max( 1, $cache_version ) . '_' . md5( $start_str . '_' . $end_str . '_' . $format_id . '_' . (int) $hide_past_classes );
		$cached        = wp_cache_get( $cache_key, 'dish_events' );

		if ( false !== $cached ) {
			return new WP_REST_Response( $cached, 200 );
		}

		// ── Resolve timestamps ────────────────────────────────────────────────
		$start_ts = ( $start_str !== '' ) ? (int) strtotime( $start_str ) : 0;
		$end_ts   = ( $end_str !== '' )   ? (int) strtotime( $end_str )   : 0;

		if ( $hide_past_classes ) {
			$start_ts = max( $start_ts, time() );
		}

		// ── Format filter — resolve template IDs ──────────────────────────────
		$filter_template_ids = [];
		if ( $format_id > 0 ) {
			$filter_template_ids = ClassTemplateRepository::get_ids_for_format( $format_id );

			if ( empty( $filter_template_ids ) ) {
				wp_cache_set( $cache_key, [], 'dish_events', 5 * MINUTE_IN_SECONDS );
				return new WP_REST_Response( [], 200 );
			}
		}

		// ── Fetch class instances via repository ──────────────────────────────
		$posts = ClassRepository::get_in_range( $start_ts, $end_ts, $filter_template_ids );

		if ( empty( $posts ) ) {
			wp_cache_set( $cache_key, [], 'dish_events', 5 * MINUTE_IN_SECONDS );
			return new WP_REST_Response( [], 200 );
		}

		// ── Batch-load related data ───────────────────────────────────────────

		// 1. Template IDs from each class instance.
		$tpl_ids = array_values( array_unique( array_filter( array_map(
			static fn( $p ) => (int) ClassRepository::get_meta( $p->ID, 'dish_template_id', 0 ),
			$posts
		) ) ) );

		// 2. Load template posts + their format/ticket meta via repository.
		$templates = ClassTemplateRepository::get_batch( $tpl_ids );

		// 3. Load format colours and private flag via repository.
		$fmt_ids = array_values( array_unique( array_filter( array_column( $templates, 'format_id' ) ) ) );
		$formats = FormatRepository::get_batch( $fmt_ids );

		// 4. Load ticket capacities in a single DB query via repository.
		$tkt_ids = array_values( array_unique( array_filter( array_column( $templates, 'ticket_id' ) ) ) );
		$tickets = TicketTypeRepository::get_batch( $tkt_ids );

		// 5. Batch-load booked counts — one query for all class IDs.
		$class_ids     = array_map( static fn( $p ) => $p->ID, $posts );
		$booked_counts = ClassRepository::get_booked_counts_batch( $class_ids );

		// 6. Booking page base URL (used for direct-to-checkout links).
		$booking_page_id  = (int) Settings::get( 'booking_page', 0 );
		$booking_page_url = $booking_page_id ? (string) get_permalink( $booking_page_id ) : '';

		// 7. Enquiry page URL (used for by-request classes).
		$enquiry_page_id  = (int) Settings::get( 'enquiry_page', 0 );
		$enquiry_page_url = $enquiry_page_id
			? (string) get_permalink( $enquiry_page_id )
			: 'mailto:' . Settings::get( 'studio_email', (string) get_bloginfo( 'admin_email' ) );

		$site_tz = wp_timezone();
		$events  = [];

		foreach ( $posts as $post ) {
			$start_ts_post = (int) ClassRepository::get_meta( $post->ID, 'dish_start_datetime', 0 );
			$end_ts_post   = (int) ClassRepository::get_meta( $post->ID, 'dish_end_datetime',   0 );

			$tpl_id  = (int) ClassRepository::get_meta( $post->ID, 'dish_template_id', 0 );
			$tpl     = $templates[ $tpl_id ] ?? null;
			$fmt_id  = $tpl ? $tpl['format_id'] : 0;
			$format  = $formats[ $fmt_id ] ?? null;
			$tkt_id  = $tpl ? $tpl['ticket_id'] : 0;
			$ticket  = $tickets[ $tkt_id ] ?? null;

			$is_private = (bool) ClassRepository::get_meta( $post->ID, 'dish_is_private', false )
						|| ClassRepository::get_meta( $post->ID, 'dish_class_type', '' ) === 'private'
						|| ( $format && ! empty( $format['is_private'] ) );

			$tpl_post = $tpl ? $tpl['post'] : null;
			$title    = $tpl_post ? $tpl_post->post_title : $post->post_title;

			$capacity  = $ticket ? (int) $ticket->capacity : 0;
			$booked    = $booked_counts[ $post->ID ] ?? 0;
			$remaining = $capacity > 0 ? max( 0, $capacity - $booked ) : null;

			$color = $format ? $format['color'] : self::DEFAULT_COLOR;

			// FullCalendar needs wall-clock values for a local-business calendar.
			// Supplying an ISO offset causes named calendar timezones without a
			// timezone plugin to coerce the value and shift the displayed time.
			$fmt_ts = static function ( int $ts ) use ( $site_tz ): ?string {
				if ( $ts <= 0 ) {
					return null;
				}
				return ( new \DateTimeImmutable( '@' . $ts ) )
					->setTimezone( $site_tz )
					->format( 'Y-m-d\TH:i:s' );
			};

			// Use the template's public permalink + class_id so the template page
			// can surface specific date/spots and a direct Book Now button.
			$event_url = ( ! $is_private && $tpl_post )
				? add_query_arg( 'class_id', $post->ID, get_permalink( $tpl_post->ID ) )
				: '';

			$events[] = [
				'id'              => $post->ID,
				'title'           => $is_private ? __( 'Private Event', 'dish-events' ) : $title,
				'start'           => $fmt_ts( $start_ts_post ),
				'end'             => $fmt_ts( $end_ts_post ),
				'url'             => ( ! $is_private && $event_url ) ? $event_url : null,
				'backgroundColor' => $color,
				'borderColor'     => $color,
				'extendedProps'   => [
					'is_private'      => $is_private,
					'is_past'         => $start_ts_post > 0 && $start_ts_post < time(),
					'format'          => $format,
					'spots_remaining' => $remaining,
					'price_cents'     => $ticket ? (int) $ticket->price_cents : 0,
					'booking_url'     => ( ! $is_private && $booking_page_url && ( $tpl['booking_type'] ?? 'online' ) !== 'enquiry' )
						? add_query_arg( 'class_id', $post->ID, $booking_page_url )
						: '',
					'booking_type'    => $tpl['booking_type'] ?? 'online',
					'enquiry_url'     => $enquiry_page_url,
					'thumbnail_url'   => $tpl_post ? ( get_the_post_thumbnail_url( $tpl_post->ID, 'medium' ) ?: '' ) : '',
					'detail_url'      => $event_url,
				],
			];
		}

		wp_cache_set( $cache_key, $events, 'dish_events', 5 * MINUTE_IN_SECONDS );

		return new WP_REST_Response( $events, 200 );
	}

}
