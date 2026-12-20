<?php
/**
 * Booking repository.
 *
 * Reads and writes dish_booking posts and their meta. All write operations
 * (create, update_status, add_note) are the canonical path for mutating
 * booking state — callers should never write booking meta directly.
 *
 * Meta keys managed:
 *   dish_class_id           int    — dish_class post ID
 *   dish_customer_name      str
 *   dish_customer_contact   str    — optional contact person for company booking
 *   dish_customer_email     str
 *   dish_customer_phone     str
 *   dish_customer_user_id   int    — WP user ID (0 = guest)
 *   dish_ticket_type_id     int    — dish_ticket_types.id
 *   dish_ticket_qty         int
 *   dish_ticket_total_cents int
 *   dish_transaction_id     str    — payment gateway reference
 *   dish_gateway            str    — 'paypal'|'manual'|…
 *   dish_booking_source     str    — 'checkout'|'private_event'|…
 *   dish_attendees          json   — array of attendee-specific data
 *   dish_checkout_fields    json   — submitted custom field label/value pairs
 *   dish_booking_notes      json   — array of {note,author,date}
 *
 * @package Dish\Events\Data
 */

declare( strict_types=1 );

namespace Dish\Events\Data;

use WP_Post;
use WP_Query;

/**
 * Class BookingRepository
 */
final class BookingRepository {

	// -------------------------------------------------------------------------
	// Single record
	// -------------------------------------------------------------------------

	/**
	 * Fetch a single dish_booking post by ID.
	 *
	 * @param int $post_id
	 * @return WP_Post|null
	 */
	public static function get( int $post_id ): ?WP_Post {
		$post = get_post( $post_id );

		if ( ! $post instanceof WP_Post || 'dish_booking' !== $post->post_type ) {
			return null;
		}

		return $post;
	}

	// -------------------------------------------------------------------------
	// Collections
	// -------------------------------------------------------------------------

	/**
	 * Return all bookings for a given class instance.
	 *
	 * @param int          $class_id dish_class post ID.
	 * @param string|array $status   Post status filter. Default: any active status.
	 * @return WP_Post[]
	 */
	public static function get_for_class( int $class_id, string|array $status = 'any' ): array {
		$q = new WP_Query( [
			'post_type'      => 'dish_booking',
			'post_status'    => $status,
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
			'meta_query'     => [
				[
					'key'     => 'dish_class_id',
					'value'   => $class_id,
					'compare' => '=',
					'type'    => 'NUMERIC',
				],
			],
		] );

		return $q->posts;
	}

	/**
	 * Return all bookings for a customer (by email address).
	 *
	 * @param string       $email  Customer email.
	 * @param string|array $status Post status filter. Default: any.
	 * @return WP_Post[]
	 */
	public static function get_for_customer( string $email, string|array $status = 'any', ?int $user_id = null ): array {
		// WP_Query's 'any' skips statuses with exclude_from_search => true, which
		// all our custom booking statuses use. Enumerate them explicitly instead.
		if ( 'any' === $status ) {
			$status = [ 'dish_pending', 'dish_completed', 'dish_failed', 'dish_refunded', 'dish_cancelled' ];
		}

		$base_args = [
			'post_type'      => 'dish_booking',
			'post_status'    => $status,
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
			'fields'         => 'all',
		];

		// Primary lookup: by customer email.
		$by_email = ( new WP_Query( array_merge( $base_args, [
			'meta_query' => [
				[
					'key'     => 'dish_customer_email',
					'value'   => sanitize_email( $email ),
					'compare' => '=',
				],
			],
		] ) ) )->posts;

		// Secondary lookup: by linked WP user ID (populated after account creation).
		$by_user = [];
		if ( $user_id && $user_id > 0 ) {
			$by_user = ( new WP_Query( array_merge( $base_args, [
				'meta_query' => [
					[
						'key'     => 'dish_customer_user_id',
						'value'   => $user_id,
						'compare' => '=',
						'type'    => 'NUMERIC',
					],
				],
			] ) ) )->posts;
		}

		// Merge and deduplicate by post ID, preserving date-DESC order.
		$seen  = [];
		$posts = [];
		foreach ( array_merge( $by_email, $by_user ) as $post ) {
			if ( ! isset( $seen[ $post->ID ] ) ) {
				$seen[ $post->ID ] = true;
				$posts[]           = $post;
			}
		}

		return $posts;
	}

	// -------------------------------------------------------------------------
	// Write operations
	// -------------------------------------------------------------------------

	/**
	 * Create a new booking post and persist all meta in a single atomic-ish call.
	 *
	 * @param array{
	 *   class_id:           int,
	 *   customer_name:      string,
	 *   customer_email:     string,
	 *   customer_contact?:  string,
	 *   customer_phone?:    string,
	 *   customer_user_id?:  int,
	 *   ticket_type_id:     int,
	 *   ticket_qty:         int,
	 *   total_cents:        int,
	 *   transaction_id?:    string,
	 *   gateway?:           string,
	 *   booking_source?:    string,
	 *   attendees?:         array,
	 *   checkout_fields?:   array,
	 *   status?:            string,
	 * } $data
	 * @return int|null  New post ID, or null on failure.
	 */
	public static function create( array $data ): ?int {
		$status    = $data['status'] ?? 'dish_pending';
		$cust_name = sanitize_text_field( $data['customer_name'] ?? '' );

		$post_id = wp_insert_post( [
			'post_type'   => 'dish_booking',
			'post_title'  => $cust_name ?: __( 'Booking', 'dish-events' ),
			'post_status' => 'dish_pending',
			'post_author' => 0,
		], true );

		if ( is_wp_error( $post_id ) ) {
			return null;
		}

		$meta = [
			'dish_class_id'           => absint( $data['class_id']          ?? 0 ),
			'dish_customer_name'      => $cust_name,
			'dish_customer_contact'   => sanitize_text_field( $data['customer_contact'] ?? '' ),
			'dish_customer_email'     => sanitize_email( $data['customer_email']    ?? '' ),
			'dish_customer_phone'     => sanitize_text_field( $data['customer_phone']    ?? '' ),
			'dish_customer_user_id'   => absint( $data['customer_user_id']  ?? 0 ),
			'dish_ticket_type_id'     => absint( $data['ticket_type_id']    ?? 0 ),
			'dish_ticket_qty'         => absint( $data['ticket_qty']        ?? 1 ),
			'dish_ticket_total_cents' => absint( $data['total_cents']       ?? 0 ),
			'dish_transaction_id'     => sanitize_text_field( $data['transaction_id']    ?? '' ),
			'dish_gateway'            => sanitize_key( $data['gateway']             ?? '' ),
			'dish_booking_source'     => sanitize_key( $data['booking_source']      ?? 'checkout' ),
			'dish_attendees'          => wp_json_encode( $data['attendees'] ?? [] ),
			'dish_checkout_fields'    => wp_json_encode( $data['checkout_fields'] ?? [] ),
			'dish_booking_notes'      => '[]',
		];

		foreach ( $meta as $key => $value ) {
			update_post_meta( $post_id, $key, $value );
		}

		if ( 'dish_pending' !== $status && ! self::update_status( $post_id, $status ) ) {
			wp_delete_post( $post_id, true );
			return null;
		}

		return $post_id;
	}

	/**
	 * Transition a booking to a new post status.
	 *
	 * This is the canonical way to change booking state. Callers should not
	 * call wp_update_post() directly for status changes.
	 *
	 * @param int    $post_id    dish_booking post ID.
	 * @param string $new_status Valid dish_booking post status slug.
	 * @return bool  True on success.
	 */
	public static function update_status( int $post_id, string $new_status ): bool {
		$result = wp_update_post( [
			'ID'          => $post_id,
			'post_status' => $new_status,
		] );

		if ( is_wp_error( $result ) || ! $result ) {
			return false;
		}

		if ( 'private_event' === (string) get_post_meta( $post_id, 'dish_booking_source', true ) ) {
			$class_id = (int) get_post_meta( $post_id, 'dish_class_id', true );
			$class    = $class_id ? get_post( $class_id ) : null;
			$link_id  = $class_id ? (int) get_post_meta( $class_id, 'dish_private_booking_id', true ) : 0;

			if ( $post_id === $link_id && $class instanceof WP_Post && 'dish_class' === $class->post_type ) {
				$class_status = in_array( $new_status, [ 'dish_cancelled', 'dish_refunded' ], true )
					? 'dish_cancelled'
					: 'publish';
				wp_update_post( [
					'ID'          => $class_id,
					'post_status' => $class_status,
				] );
			}
		}

		return true;
	}

	/**
	 * Append an admin note to a booking's note history.
	 *
	 * @param int    $post_id     dish_booking post ID.
	 * @param string $note        Plain-text note content.
	 * @param string $author      Display name of the note author.
	 * @return bool
	 */
	public static function add_note( int $post_id, string $note, string $author = '' ): bool {
		$raw   = get_post_meta( $post_id, 'dish_booking_notes', true ) ?: '[]';
		$notes = (array) json_decode( (string) $raw, true );

		if ( '' === $author ) {
			$user   = wp_get_current_user();
			$author = $user->exists() ? $user->display_name : __( 'System', 'dish-events' );
		}

		$notes[] = [
			'note'   => sanitize_textarea_field( $note ),
			'author' => sanitize_text_field( $author ),
			'date'   => wp_date( 'j M Y g:i a' ),
		];

		update_post_meta( $post_id, 'dish_booking_notes', wp_json_encode( $notes ) );

		return true;
	}

	// -------------------------------------------------------------------------
	// Export
	// -------------------------------------------------------------------------

	/**
	 * Return booking data for a class as a 2D array suitable for CSV export.
	 *
	 * Row 0 is the header row. Subsequent rows are individual bookings.
	 *
	 * @param int $class_id dish_class post ID.
	 * @return array<int, array<int, string>>
	 */
	public static function export_csv( int $class_id ): array {
		$bookings = self::get_for_class( $class_id );

		$rows = [
			[
				__( 'Booking ID',   'dish-events' ),
				__( 'Date',         'dish-events' ),
				__( 'Status',       'dish-events' ),
				__( 'Name',         'dish-events' ),
				__( 'Email',        'dish-events' ),
				__( 'Phone',        'dish-events' ),
				__( 'Tickets',      'dish-events' ),
				__( 'Total',        'dish-events' ),
				__( 'Transaction',  'dish-events' ),
				__( 'Gateway',      'dish-events' ),
			],
		];

		foreach ( $bookings as $booking ) {
			$rows[] = [
				(string) $booking->ID,
				get_the_date( 'Y-m-d H:i', $booking ),
				$booking->post_status,
				(string) get_post_meta( $booking->ID, 'dish_customer_name',      true ),
				(string) get_post_meta( $booking->ID, 'dish_customer_email',     true ),
				(string) get_post_meta( $booking->ID, 'dish_customer_phone',     true ),
				(string) get_post_meta( $booking->ID, 'dish_ticket_qty',         true ),
				(string) get_post_meta( $booking->ID, 'dish_ticket_total_cents', true ),
				(string) get_post_meta( $booking->ID, 'dish_transaction_id',     true ),
				(string) get_post_meta( $booking->ID, 'dish_gateway',            true ),
			];
		}

		return $rows;
	}

	// -------------------------------------------------------------------------
	// Customer helpers
	// -------------------------------------------------------------------------

	/**
	 * Total seats booked by a customer for a specific class instance.
	 *
	 * Looks up by email and, when provided, by linked WP user ID, then sums
	 * dish_ticket_qty across all non-cancelled/failed bookings.
	 *
	 * @param int      $class_id dish_class post ID.
	 * @param string   $email    Customer email.
	 * @param int|null $user_id  WP user ID (optional).
	 * @return int Total seats booked; 0 if none.
	 */
	public static function get_customer_seat_count( int $class_id, string $email, ?int $user_id = null ): int {
		global $wpdb;

		$active_statuses = [ 'dish_pending', 'dish_completed' ];
		$status_in       = implode( ',', array_fill( 0, count( $active_statuses ), '%s' ) );

		$uid_join        = '';
		$customer_clause = $wpdb->prepare( 'pmcust.meta_value = %s', sanitize_email( $email ) );

		if ( $user_id && $user_id > 0 ) {
			$uid_join        = "LEFT JOIN {$wpdb->postmeta} pmuid ON pmuid.post_id = p.ID AND pmuid.meta_key = 'dish_customer_user_id'";
			$customer_clause = $wpdb->prepare(
				'( pmcust.meta_value = %s OR pmuid.meta_value = %d )',
				sanitize_email( $email ),
				$user_id
			);
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sql = $wpdb->prepare(
			"SELECT COALESCE( SUM( qty.meta_value + 0 ), 0 )
			   FROM {$wpdb->posts} p
			   JOIN {$wpdb->postmeta} pmclass
			        ON pmclass.post_id = p.ID AND pmclass.meta_key = 'dish_class_id' AND pmclass.meta_value = %d
			   JOIN {$wpdb->postmeta} pmcust
			        ON pmcust.post_id = p.ID AND pmcust.meta_key = 'dish_customer_email'
			   JOIN {$wpdb->postmeta} qty
			        ON qty.post_id = p.ID AND qty.meta_key = 'dish_ticket_qty'
			   {$uid_join}
			  WHERE p.post_type   = 'dish_booking'
			    AND p.post_status IN ({$status_in})
			    AND {$customer_clause}",
			array_merge( [ $class_id ], $active_statuses )
		);

		return (int) $wpdb->get_var( $sql );
		// phpcs:enable
	}

	// -------------------------------------------------------------------------
	// Meta accessors
	// -------------------------------------------------------------------------

	/**
	 * Read a single meta value for a dish_booking post.
	 *
	 * Centralises all get_post_meta() calls so no other class reaches into
	 * wp_postmeta directly for booking records.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key.
	 * @param mixed  $default Returned when the meta key is absent or empty.
	 * @return mixed
	 */
	public static function get_meta( int $post_id, string $key, mixed $default = '' ): mixed {
		$value = get_post_meta( $post_id, $key, true );
		return ( $value !== '' && $value !== false ) ? $value : $default;
	}

	/**
	 * Write a single meta value for a dish_booking post.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key.
	 * @param mixed  $value   Value to store.
	 * @return bool
	 */
	public static function set_meta( int $post_id, string $key, mixed $value ): bool {
		return (bool) update_post_meta( $post_id, $key, $value );
	}

	// -------------------------------------------------------------------------
	// Account / user management
	// -------------------------------------------------------------------------

	/**
	 * Link a WP user account to a booking after checkout account creation.
	 *
	 * @param int $booking_id dish_booking post ID.
	 * @param int $user_id    WP user ID.
	 */
	public static function link_user( int $booking_id, int $user_id ): void {
		update_post_meta( $booking_id, 'dish_customer_user_id', $user_id );
	}

	/**
	 * Anonymise all bookings for a user who is deleting their account.
	 *
	 * Clears PII (name, phone, user link) from every booking linked to the
	 * account — by user ID or by email. The customer email is intentionally
	 * preserved on each booking post as a payment-reconciliation reference.
	 *
	 * @param int    $user_id    WP user ID.
	 * @param string $email      Registered email address of the account.
	 */
	public static function anonymise_for_user( int $user_id, string $email ): void {
		global $wpdb;

		// Collect booking IDs linked by user ID.
		$uid_booking_ids = $wpdb->get_col( $wpdb->prepare(
			"SELECT post_id FROM {$wpdb->postmeta}
			 WHERE meta_key = 'dish_customer_user_id'
			   AND meta_value = %d",
			$user_id
		) );

		// Collect booking IDs linked by email (captures pre-account guest bookings).
		$email_booking_ids = $wpdb->get_col( $wpdb->prepare(
			"SELECT post_id FROM {$wpdb->postmeta}
			 WHERE meta_key = 'dish_customer_email'
			   AND meta_value = %s",
			$email
		) );

		$all_ids = array_unique( array_merge(
			array_map( 'intval', (array) $uid_booking_ids ),
			array_map( 'intval', (array) $email_booking_ids )
		) );

		foreach ( $all_ids as $booking_id ) {
			update_post_meta( $booking_id, 'dish_customer_name',    '' );
			update_post_meta( $booking_id, 'dish_customer_contact', '' );
			update_post_meta( $booking_id, 'dish_customer_phone',   '' );
			update_post_meta( $booking_id, 'dish_customer_user_id', 0  );
		}
	}

	// -------------------------------------------------------------------------
	// Booking key helpers
	// -------------------------------------------------------------------------

	/**
	 * Return all notification-relevant meta for a booking in a single call.
	 *
	 * Used by NotificationService::build_tokens() to avoid repeated direct
	 * get_post_meta() calls outside the repository.
	 *
	 * @param int $booking_id dish_booking post ID.
	 * @return array{
	 *   class_id:       int,
	 *   ticket_type_id: int,
	 *   qty:            int,
	 *   total_cents:    int,
	 *   customer_name:  string,
	 *   customer_email: string,
	 *   customer_phone: string,
	 * }|null  Null when the booking post does not exist.
	 */
	public static function get_meta_for_tokens( int $booking_id ): ?array {
		$post = get_post( $booking_id );

		if ( ! $post instanceof WP_Post || 'dish_booking' !== $post->post_type ) {
			return null;
		}

		return [
			'class_id'       => (int)    get_post_meta( $booking_id, 'dish_class_id',           true ),
			'ticket_type_id' => (int)    get_post_meta( $booking_id, 'dish_ticket_type_id',     true ),
			'qty'            => (int)    get_post_meta( $booking_id, 'dish_ticket_qty',          true ),
			'total_cents'    => (int)    get_post_meta( $booking_id, 'dish_ticket_total_cents',  true ),
			'customer_name'  => (string) get_post_meta( $booking_id, 'dish_customer_name',       true ),
			'customer_email' => (string) get_post_meta( $booking_id, 'dish_customer_email',      true ),
			'customer_phone' => (string) get_post_meta( $booking_id, 'dish_customer_phone',      true ),
		];
	}

	// -------------------------------------------------------------------------
	// Booking key helpers
	// -------------------------------------------------------------------------

	/**
	 * Return (and lazily create) the URL-safe verification key for a booking.
	 *
	 * Stored as `dish_booking_key` post meta. Generated once on first call.
	 *
	 * @param int $booking_id dish_booking post ID.
	 * @return string 12-character hex key.
	 */
	public static function ensure_booking_key( int $booking_id ): string {
		$key = (string) get_post_meta( $booking_id, 'dish_booking_key', true );

		if ( '' === $key ) {
			$key = substr( bin2hex( random_bytes( 8 ) ), 0, 12 );
			update_post_meta( $booking_id, 'dish_booking_key', $key );
		}

		return $key;
	}

	/**
	 * Verify a booking key matches the one stored for the given booking.
	 *
	 * Uses hash_equals() to prevent timing attacks.
	 *
	 * @param int    $booking_id dish_booking post ID.
	 * @param string $key        Key to verify.
	 * @return bool
	 */
	public static function verify_booking_key( int $booking_id, string $key ): bool {
		if ( ! $booking_id || '' === $key ) {
			return false;
		}

		$stored = (string) get_post_meta( $booking_id, 'dish_booking_key', true );

		return '' !== $stored && hash_equals( $stored, $key );
	}
}
