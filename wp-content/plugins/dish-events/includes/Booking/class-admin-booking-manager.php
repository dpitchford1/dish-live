<?php
/**
 * Creates private events and linked bookings from WordPress admin.
 *
 * @package Dish\Events\Booking
 */

declare( strict_types=1 );

namespace Dish\Events\Booking;

use Dish\Events\Data\BookingRepository;
use Dish\Events\Data\ClassTemplateRepository;
use Dish\Events\Helpers\MoneyHelper;
use WP_Error;

/**
 * Class AdminBookingManager
 */
final class AdminBookingManager {

	private const ALLOWED_STATUSES = [ 'dish_pending', 'dish_completed' ];

	/**
	 * Create a private class instance and its linked booking.
	 *
	 * @param array<string,mixed> $data Submitted booking data.
	 * @return int|WP_Error Booking post ID or an error.
	 */
	public static function create( array $data ): int|WP_Error {
		$template_id = absint( $data['template_id'] ?? 0 );
		$template    = $template_id ? ClassTemplateRepository::get( $template_id ) : null;

		if ( ! $template || 'publish' !== $template->post_status ) {
			return new WP_Error( 'invalid_template', __( 'Please choose a published class template.', 'dish-events' ) );
		}

		$event_title = sanitize_text_field( (string) ( $data['event_title'] ?? '' ) );
		if ( '' === $event_title ) {
			return new WP_Error( 'invalid_event_title', __( 'Please enter an event name.', 'dish-events' ) );
		}

		$start_epoch = self::local_datetime_to_epoch( (string) ( $data['event_start'] ?? '' ) );
		$end_epoch   = self::local_datetime_to_epoch( (string) ( $data['event_end'] ?? '' ) );
		if ( ! $start_epoch || ! $end_epoch ) {
			return new WP_Error( 'invalid_event_dates', __( 'Please enter valid start and end dates.', 'dish-events' ) );
		}
		if ( $end_epoch <= $start_epoch ) {
			return new WP_Error( 'invalid_event_range', __( 'The event end must be after its start.', 'dish-events' ) );
		}

		$customer_name = sanitize_text_field( (string) ( $data['customer_name'] ?? '' ) );
		if ( '' === $customer_name ) {
			return new WP_Error( 'invalid_customer_name', __( 'Please enter the customer or company name.', 'dish-events' ) );
		}

		$customer_email = sanitize_email( (string) ( $data['customer_email'] ?? '' ) );
		if ( ! empty( $data['customer_email'] ) && ! $customer_email ) {
			return new WP_Error( 'invalid_customer_email', __( 'Please enter a valid email address.', 'dish-events' ) );
		}

		$ticket_type = ClassTemplateRepository::get_ticket_type( $template_id );
		$quantity    = absint( $data['ticket_qty'] ?? 0 );
		$capacity    = $ticket_type ? (int) $ticket_type->capacity : 0;
		if ( $quantity < 1 || $quantity > 1000 ) {
			return new WP_Error( 'invalid_quantity', __( 'Attendee quantity must be between 1 and 1,000.', 'dish-events' ) );
		}
		if ( $capacity > 0 && $quantity > $capacity ) {
			return new WP_Error(
				'exceeds_capacity',
				sprintf(
					/* translators: %d: maximum attendee capacity */
					__( 'The selected template allows a maximum of %d attendees.', 'dish-events' ),
					$capacity
				)
			);
		}

		$total_input = sanitize_text_field( $data['total'] ?? '' );
		if ( '' === $total_input || ! preg_match( '/^\d+(?:[.,]\d{1,2})?$/', $total_input ) ) {
			return new WP_Error( 'invalid_total', __( 'Please enter a valid non-negative booking total.', 'dish-events' ) );
		}
		$total_cents = MoneyHelper::display_to_cents( $total_input );

		$status = sanitize_key( (string) ( $data['status'] ?? 'dish_pending' ) );
		if ( ! in_array( $status, self::ALLOWED_STATUSES, true ) ) {
			return new WP_Error( 'invalid_status', __( 'Please choose a valid initial booking status.', 'dish-events' ) );
		}

		$attendees = self::parse_attendees( (string) ( $data['attendees'] ?? '' ) );
		if ( count( $attendees ) > $quantity ) {
			return new WP_Error( 'too_many_attendees', __( 'The attendee list cannot contain more entries than the booked quantity.', 'dish-events' ) );
		}

		$class_id = \Dish\Events\Data\PostRepository::insert( [
			'post_type'   => 'dish_class',
			'post_status' => 'publish',
			'post_title'  => $event_title,
			'post_author' => get_current_user_id(),
		], true );

		if ( is_wp_error( $class_id ) ) {
			return new WP_Error( 'class_failed', __( 'Could not create the private calendar event.', 'dish-events' ) );
		}

		\Dish\Events\Data\MetaRepository::set( $class_id, 'dish_template_id', $template_id );
		\Dish\Events\Data\MetaRepository::set( $class_id, 'dish_start_datetime', $start_epoch );
		\Dish\Events\Data\MetaRepository::set( $class_id, 'dish_end_datetime', $end_epoch );
		\Dish\Events\Data\MetaRepository::set( $class_id, 'dish_is_private', 1 );
		\Dish\Events\Data\MetaRepository::set( $class_id, 'dish_class_type', 'private' );
		\Dish\Events\Data\MetaRepository::set( $class_id, 'dish_recurrence', wp_json_encode( [ 'type' => 'none' ] ) );

		$booking_id = BookingRepository::create( [
			'class_id'         => $class_id,
			'customer_name'    => $customer_name,
			'customer_contact' => sanitize_text_field( (string) ( $data['contact_name'] ?? '' ) ),
			'customer_email'   => $customer_email,
			'customer_phone'   => sanitize_text_field( (string) ( $data['customer_phone'] ?? '' ) ),
			'customer_user_id' => 0,
			'ticket_type_id'   => (int) \Dish\Events\Data\MetaRepository::get( $template_id, 'dish_ticket_type_id', true ),
			'ticket_qty'       => $quantity,
			'total_cents'      => $total_cents,
			'transaction_id'   => sanitize_text_field( (string) ( $data['transaction_id'] ?? '' ) ),
			'gateway'          => sanitize_key( (string) ( $data['gateway'] ?? 'manual' ) ),
			'booking_source'   => 'private_event',
			'attendees'        => $attendees,
			'status'           => $status,
		] );

		if ( ! $booking_id ) {
			\Dish\Events\Data\PostRepository::delete( $class_id, true );
			return new WP_Error( 'booking_failed', __( 'Could not save the booking. The calendar event was not created.', 'dish-events' ) );
		}

		\Dish\Events\Data\MetaRepository::set( $class_id, 'dish_private_booking_id', $booking_id );

		$note = sanitize_textarea_field( (string) ( $data['notes'] ?? '' ) );
		if ( '' !== $note ) {
			BookingRepository::add_note( $booking_id, $note );
		}

		/**
		 * Fires after an admin-created private event booking is saved.
		 *
		 * @param int $booking_id  Booking post ID.
		 * @param int $class_id    Class instance ID.
		 * @param int $quantity    Booked attendee quantity.
		 * @param int $total_cents Total booking amount in cents.
		 */
		do_action( 'dish_admin_booking_created', $booking_id, $class_id, $quantity, $total_cents );

		return $booking_id;
	}

	/**
	 * Convert a datetime-local value from the site timezone to a UTC epoch.
	 */
	private static function local_datetime_to_epoch( string $value ): int {
		$value = trim( $value );
		$date  = \DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $value, wp_timezone() );

		if ( ! $date || $date->format( 'Y-m-d\TH:i' ) !== $value ) {
			return 0;
		}

		return $date->getTimestamp();
	}

	/**
	 * Parse optional attendee lines in "Name | email | phone" format.
	 *
	 * @return array<int,array{name:string,email:string,phone:string}>
	 */
	private static function parse_attendees( string $value ): array {
		$attendees = [];
		$lines     = preg_split( '/\r\n|\r|\n/', trim( $value ) ) ?: [];

		foreach ( $lines as $line ) {
			if ( '' === trim( $line ) ) {
				continue;
			}

			$parts = array_map( 'trim', explode( '|', $line, 3 ) );
			$name  = sanitize_text_field( $parts[0] ?? '' );
			if ( '' === $name ) {
				continue;
			}

			$attendees[] = [
				'name'  => $name,
				'email' => sanitize_email( $parts[1] ?? '' ),
				'phone' => sanitize_text_field( $parts[2] ?? '' ),
			];
		}

		return $attendees;
	}
}
