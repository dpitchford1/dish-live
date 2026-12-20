<?php
/**
 * Ticket type repository.
 *
 * All reads and writes against the `{prefix}dish_ticket_types` custom DB table.
 * Uses $wpdb->prepare() exclusively — no WP_Query, no raw interpolation.
 *
 * Table columns:
 *   id, format_id, name, description, price_cents, sale_price_cents,
 *   capacity, show_remaining, min_per_booking, per_ticket_fees,
 *   per_booking_fees, booking_starts, show_booking_dates, is_active,
 *   created_at, updated_at
 *
 * @package Dish\Events\Data
 */

declare( strict_types=1 );

namespace Dish\Events\Data;

/**
 * Class TicketTypeRepository
 */
final class TicketTypeRepository {

	// -------------------------------------------------------------------------
	// Single record
	// -------------------------------------------------------------------------

	/**
	 * Fetch a single ticket type row by its primary key.
	 *
	 * @param int $id dish_ticket_types.id
	 * @return object|null  stdClass row or null if not found.
	 */
	public static function get( int $id ): ?object {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}dish_ticket_types WHERE id = %d LIMIT 1",
				$id
			)
		);

		return $row ?: null;
	}

	// -------------------------------------------------------------------------
	// Collections
	// -------------------------------------------------------------------------

	/**
	 * Return all active ticket types, ordered by format then name.
	 *
	 * @return object[]  Array of stdClass rows.
	 */
	public static function get_active(): array {
		global $wpdb;

		return (array) $wpdb->get_results(
			"SELECT * FROM {$wpdb->prefix}dish_ticket_types
			  WHERE is_active = 1
			  ORDER BY format_id ASC, name ASC"
		);
	}

	/**
	 * Return every ticket type, including inactive rows.
	 *
	 * @param string $order_column Safe repository-controlled order column.
	 * @return object[]
	 */
	public static function get_all( string $order_column = 'name' ): array {
		global $wpdb;

		$order = 'format_id' === $order_column ? 'format_id ASC, name ASC' : 'name ASC';

		return (array) $wpdb->get_results(
			"SELECT * FROM {$wpdb->prefix}dish_ticket_types ORDER BY {$order}"
		);
	}

	/**
	 * Return active ticket types with their published format title.
	 *
	 * @return object[]
	 */
	public static function get_active_with_format(): array {
		global $wpdb;

		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT tt.*, COALESCE(p.post_title, '—') AS format_name
				 FROM {$wpdb->prefix}dish_ticket_types tt
				 LEFT JOIN {$wpdb->posts} p ON p.ID = tt.format_id AND p.post_status = %s
				 WHERE tt.is_active = 1
				 ORDER BY format_name ASC, tt.name ASC",
				'publish'
			)
		);
	}

	/**
	 * Return export rows as associative arrays.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_export_rows(): array {
		global $wpdb;

		return (array) $wpdb->get_results(
			"SELECT * FROM {$wpdb->prefix}dish_ticket_types ORDER BY format_id ASC, name ASC",
			ARRAY_A
		);
	}

	/**
	 * Check whether a ticket type already exists for a format and name.
	 *
	 * @param string $name      Ticket type name.
	 * @param int    $format_id Format post ID.
	 * @return bool
	 */
	public static function exists( string $name, int $format_id ): bool {
		global $wpdb;

		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$wpdb->prefix}dish_ticket_types WHERE name = %s AND format_id = %d LIMIT 1",
				$name,
				$format_id
			)
		);
	}

	/**
	 * Count ticket types assigned to a format.
	 *
	 * @param int $format_id Format post ID.
	 * @return int
	 */
	public static function count_for_format( int $format_id ): int {
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}dish_ticket_types WHERE format_id = %d",
				$format_id
			)
		);
	}

	/**
	 * Return active ticket types for a specific format.
	 *
	 * @param int $format_id dish_format post ID.
	 * @return object[]
	 */
	public static function get_by_format( int $format_id ): array {
		global $wpdb;

		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}dish_ticket_types
				  WHERE format_id = %d AND is_active = 1
				  ORDER BY name ASC",
				$format_id
			)
		);
	}

	// -------------------------------------------------------------------------
	// Write operations
	// -------------------------------------------------------------------------

	/**
	 * Insert or update a ticket type row.
	 *
	 * Pass `id` in $data to update; omit it to insert.
	 *
	 * @param array{
	 *   id?:                 int,
	 *   format_id:           int,
	 *   name:                string,
	 *   description?:        string,
	 *   price_cents:         int,
	 *   sale_price_cents?:   int|null,
	 *   capacity?:           int|null,
	 *   show_remaining?:     bool,
	 *   min_per_booking?:    int,
	 *   per_ticket_fees?:    string,
	 *   per_booking_fees?:   string,
	 *   booking_starts?:     string,
	 *   show_booking_dates?: bool,
	 *   is_active?:          bool,
	 * } $data
	 * @return int|null  Row ID on success, null on failure.
	 */
	public static function save( array $data ): ?int {
		global $wpdb;

		$now = current_time( 'mysql', true );

		$row = [
			'format_id'          => absint( $data['format_id']       ?? 0 ),
			'name'               => sanitize_text_field( $data['name']             ?? '' ),
			'description'        => sanitize_textarea_field( $data['description']       ?? '' ),
			'price_cents'        => absint( $data['price_cents']      ?? 0 ),
			'sale_price_cents'   => isset( $data['sale_price_cents'] ) ? absint( $data['sale_price_cents'] ) : null,
			'capacity'           => isset( $data['capacity'] )         ? absint( $data['capacity'] )          : null,
			'show_remaining'     => (int) ( $data['show_remaining']   ?? false ),
			'min_per_booking'    => max( 1, absint( $data['min_per_booking'] ?? 1 ) ),
			'per_ticket_fees'    => $data['per_ticket_fees']   ?? null,
			'per_booking_fees'   => $data['per_booking_fees']  ?? null,
			'booking_starts'     => $data['booking_starts']    ?? null,
			'show_booking_dates' => (int) ( $data['show_booking_dates'] ?? false ),
			'is_active'          => (int) ( $data['is_active'] ?? true ),
			'updated_at'         => $now,
		];

		$formats = [ '%d', '%s', '%s', '%d', '%d', '%d', '%d', '%d', '%s', '%s', '%s', '%d', '%d', '%s' ];

		if ( ! empty( $data['id'] ) ) {
			// Update.
			$result = $wpdb->update(
				$wpdb->prefix . 'dish_ticket_types',
				$row,
				[ 'id' => absint( $data['id'] ) ],
				$formats,
				[ '%d' ]
			);

			return ( false !== $result ) ? absint( $data['id'] ) : null;
		}

		// Insert.
		$row['created_at'] = $now;
		$formats[]         = '%s';

		$result = $wpdb->insert( $wpdb->prefix . 'dish_ticket_types', $row, $formats );

		return ( false !== $result ) ? (int) $wpdb->insert_id : null;
	}

	/**
	 * Update prepared fields on a ticket type.
	 *
	 * @param int                  $id   Ticket type ID.
	 * @param array<string, mixed> $data Prepared database fields.
	 * @return bool
	 */
	public static function update( int $id, array $data ): bool {
		global $wpdb;

		return false !== $wpdb->update( $wpdb->prefix . 'dish_ticket_types', $data, [ 'id' => $id ] );
	}

	/**
	 * Insert prepared ticket type fields.
	 *
	 * @param array<string, mixed> $data Prepared database fields.
	 * @return int|null
	 */
	public static function insert( array $data ): ?int {
		global $wpdb;

		$result = $wpdb->insert( $wpdb->prefix . 'dish_ticket_types', $data );

		return false !== $result ? (int) $wpdb->insert_id : null;
	}

	/**
	 * Set ticket type activation state.
	 *
	 * @param int  $id        Ticket type ID.
	 * @param bool $is_active New state.
	 * @return bool
	 */
	public static function set_active( int $id, bool $is_active ): bool {
		return self::update( $id, [
			'is_active'  => (int) $is_active,
			'updated_at' => current_time( 'mysql', true ),
		] );
	}

	/**
	 * Permanently delete an unused ticket type.
	 *
	 * @param int $id Ticket type ID.
	 * @return bool
	 */
	public static function hard_delete( int $id ): bool {
		global $wpdb;

		return false !== $wpdb->delete( $wpdb->prefix . 'dish_ticket_types', [ 'id' => $id ], [ '%d' ] );
	}

	/**
	 * Soft-delete a ticket type by setting is_active = 0.
	 *
	 * Hard deletes are avoided because ticket types may be referenced by
	 * existing bookings.
	 *
	 * @param int $id dish_ticket_types.id
	 * @return bool
	 */
	public static function delete( int $id ): bool {
		global $wpdb;

		$result = $wpdb->update(
			$wpdb->prefix . 'dish_ticket_types',
			[ 'is_active' => 0, 'updated_at' => current_time( 'mysql', true ) ],
			[ 'id'        => $id ],
			[ '%d', '%s' ],
			[ '%d' ]
		);

		return false !== $result;
	}

	/**
	 * Fetch multiple ticket type rows by ID in a single DB query.
	 *
	 * Returns a map of id => stdClass row. IDs not found are absent.
	 *
	 * @param  int[] $ids dish_ticket_types.id values.
	 * @return array<int, object>
	 */
	public static function get_batch( array $ids ): array {
		if ( empty( $ids ) ) {
			return [];
		}

		global $wpdb;

		$ids          = array_values( array_unique( array_map( 'absint', $ids ) ) );
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, capacity, price_cents, name FROM {$wpdb->prefix}dish_ticket_types WHERE id IN ($placeholders)",
				...$ids
			)
		);

		$result = [];
		foreach ( $rows as $row ) {
			$result[ (int) $row->id ] = $row;
		}

		return $result;
	}
}
