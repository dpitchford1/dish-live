<?php
/**
 * Checkout field repository.
 *
 * All reads and writes against the `{prefix}dish_checkout_fields` custom DB table.
 * Uses $wpdb->prepare() exclusively — no WP_Query, no raw interpolation.
 *
 * Table columns:
 *   id, field_type, label, options, is_required, apply_per_attendee,
 *   is_active, created_at, updated_at
 *
 * @package Dish\Events\Data
 */

declare( strict_types=1 );

namespace Dish\Events\Data;

/**
 * Class CheckoutFieldRepository
 */
final class CheckoutFieldRepository {

	// -------------------------------------------------------------------------
	// Collections
	// -------------------------------------------------------------------------

	/**
	 * Return all active checkout fields, ordered by id (insertion order).
	 *
	 * @return object[]  Array of stdClass rows.
	 */
	public static function get_active(): array {
		global $wpdb;

		return (array) $wpdb->get_results(
			"SELECT * FROM {$wpdb->prefix}dish_checkout_fields
			  WHERE is_active = 1
			  ORDER BY id ASC"
		);
	}

	/**
	 * Resolve the checkout fields configured for a class instance.
	 *
	 * Per-class custom fields are appended to the global checkout fields.
	 * This preserves the baseline booking fields for every class.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_for_class( int $class_id ): array {
		$fields = self::normalize_fields( self::get_active() );
		if ( ! (bool) get_post_meta( $class_id, 'dish_checkout_override', true ) ) {
			return $fields;
		}

		$raw     = (string) get_post_meta( $class_id, 'dish_checkout_fields_json', true );
		$decoded = $raw ? json_decode( $raw, true ) : [];
		if ( ! \is_array( $decoded ) ) {
			return $fields;
		}

		return array_merge( $fields, self::normalize_fields( $decoded, true ) );
	}

	/**
	 * Normalize global database rows or per-class JSON into one frontend shape.
	 *
	 * @param array<int,mixed> $fields
	 * @return array<int,array<string,mixed>>
	 */
	private static function normalize_fields( array $fields, bool $is_override = false ): array {
		$normalized = [];

		foreach ( $fields as $field ) {
			if ( \is_object( $field ) ) {
				$field = (array) $field;
			}
			if ( ! \is_array( $field ) ) {
				continue;
			}

			$label = sanitize_text_field( (string) ( $field['label'] ?? '' ) );
			if ( '' === $label ) {
				continue;
			}

			$field_type = sanitize_key( (string) ( $field[ $is_override ? 'type' : 'field_type' ] ?? 'text' ) );
			if ( ! \in_array( $field_type, [ 'text', 'textarea', 'select', 'checkbox', 'radio' ], true ) ) {
				$field_type = 'text';
			}

			$raw_options = $field['options'] ?? '';
			$options     = [];
			if ( \is_array( $raw_options ) ) {
				$options = $raw_options;
			} elseif ( \is_string( $raw_options ) && '' !== $raw_options ) {
				$decoded = json_decode( $raw_options, true );
				$options = \is_array( $decoded ) ? $decoded : ( preg_split( '/\s*,\s*/', $raw_options ) ?: [] );
			}

			$options = array_values( array_filter( array_map( 'sanitize_text_field', array_map( 'strval', $options ) ), 'strlen' ) );
			$normalized[] = [
				'label'              => $label,
				'field_type'         => $field_type,
				'options'            => $options,
				'is_required'        => (bool) ( $field[ $is_override ? 'required' : 'is_required' ] ?? false ),
				'apply_per_attendee' => (bool) ( $field[ $is_override ? 'per_attendee' : 'apply_per_attendee' ] ?? false ),
			];
		}

		return $normalized;
	}

	/**
	 * Return a single checkout field row by ID.
	 *
	 * @param int $id dish_checkout_fields.id
	 * @return object|null
	 */
	public static function get( int $id ): ?object {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}dish_checkout_fields WHERE id = %d LIMIT 1",
				$id
			)
		);

		return $row ?: null;
	}

	// -------------------------------------------------------------------------
	// Write operations
	// -------------------------------------------------------------------------

	/**
	 * Insert or update a checkout field row.
	 *
	 * Pass `id` in $data to update; omit it to insert.
	 *
	 * @param array{
	 *   id?:                int,
	 *   field_type:         string,
	 *   label:              string,
	 *   options?:           string,
	 *   is_required?:       bool,
	 *   apply_per_attendee?: bool,
	 *   is_active?:         bool,
	 * } $data
	 * @return int|null  Row ID on success, null on failure.
	 */
	public static function save( array $data ): ?int {
		global $wpdb;

		$now = current_time( 'mysql', true );

		$row = [
			'field_type'        => sanitize_key( $data['field_type']           ?? 'text' ),
			'label'             => sanitize_text_field( $data['label']                    ?? '' ),
			'options'           => isset( $data['options'] ) ? sanitize_textarea_field( $data['options'] ) : null,
			'is_required'       => (int) ( $data['is_required']        ?? false ),
			'apply_per_attendee' => (int) ( $data['apply_per_attendee'] ?? false ),
			'is_active'         => (int) ( $data['is_active']           ?? true ),
			'updated_at'        => $now,
		];

		$formats = [ '%s', '%s', '%s', '%d', '%d', '%d', '%s' ];

		if ( ! empty( $data['id'] ) ) {
			$result = $wpdb->update(
				$wpdb->prefix . 'dish_checkout_fields',
				$row,
				[ 'id' => absint( $data['id'] ) ],
				$formats,
				[ '%d' ]
			);

			return ( false !== $result ) ? absint( $data['id'] ) : null;
		}

		$row['created_at'] = $now;
		$formats[]         = '%s';

		$result = $wpdb->insert( $wpdb->prefix . 'dish_checkout_fields', $row, $formats );

		return ( false !== $result ) ? (int) $wpdb->insert_id : null;
	}

	/**
	 * Soft-delete a checkout field by setting is_active = 0.
	 *
	 * @param int $id dish_checkout_fields.id
	 * @return bool
	 */
	public static function delete( int $id ): bool {
		global $wpdb;

		$result = $wpdb->update(
			$wpdb->prefix . 'dish_checkout_fields',
			[ 'is_active' => 0, 'updated_at' => current_time( 'mysql', true ) ],
			[ 'id'        => $id ],
			[ '%d', '%s' ],
			[ '%d' ]
		);

		return false !== $result;
	}
}
