<?php
/**
 * Admin workflow for creating a private event and its linked booking.
 *
 * @package Dish\Events\Admin
 */

declare( strict_types=1 );

namespace Dish\Events\Admin;

use Dish\Events\Booking\AdminBookingManager;
use Dish\Events\Core\Loader;
use Dish\Events\Data\ClassTemplateRepository;

/**
 * Class BookingCreate
 */
final class BookingCreate {

	public const PAGE_SLUG = 'dish-events-add-booking';

	/**
	 * Register admin hooks.
	 */
	public function register_hooks( Loader $loader ): void {
		$loader->add_action( 'admin_menu', $this, 'add_page' );
		$loader->add_action( 'manage_posts_extra_tablenav', $this, 'render_list_button' );
		$loader->add_action( 'admin_post_dish_events_create_private_booking', $this, 'handle_request' );
		$loader->add_action( 'admin_notices', $this, 'render_success_notice' );
	}

	/**
	 * Register the creation screen under the Bookings area.
	 */
	public function add_page(): void {
		$parent = 'edit.php?post_type=dish_class';

		add_submenu_page(
			$parent,
			__( 'Add Private Event Booking', 'dish-events' ),
			__( 'Add Booking', 'dish-events' ),
			'manage_options',
			self::PAGE_SLUG,
			[ $this, 'render_page' ]
		);
	}

	/**
	 * Add an action button to the native Bookings list table.
	 *
	 * @param string $which Top or bottom tablenav.
	 */
	public function render_list_button( string $which ): void {
		$screen = get_current_screen();
		if ( 'top' !== $which || ! $screen || 'edit-dish_booking' !== $screen->id || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		printf(
			' <a href="%s" class="button button-primary">%s</a>',
			esc_url( admin_url( 'edit.php?post_type=dish_class&page=' . self::PAGE_SLUG ) ),
			esc_html__( 'Add booking', 'dish-events' )
		);
	}

	/**
	 * Show confirmation after redirecting to the new booking.
	 */
	public function render_success_notice(): void {
		$screen = get_current_screen();
		if ( ! $screen || 'post' !== $screen->base || 'dish_booking' !== $screen->post_type || empty( $_GET['dish_private_booking_added'] ) ) {
			return;
		}
		?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Private event and booking created. The event is now reserved on the calendar.', 'dish-events' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Render the private event booking form.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to add bookings.', 'dish-events' ) );
		}

		$state   = $this->consume_form_state();
		$values  = $state['values'];
		$message = $state['message'];
		$templates = ClassTemplateRepository::get_active();

		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Add Private Event Booking', 'dish-events' ); ?></h1>
			<p><?php esc_html_e( 'Create the private calendar event and its linked booking in one step.', 'dish-events' ); ?></p>

			<?php if ( '' !== $message ) : ?>
				<div class="notice notice-error"><p><?php echo esc_html( $message ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:920px">
				<?php wp_nonce_field( 'dish_events_create_private_booking' ); ?>
				<input type="hidden" name="action" value="dish_events_create_private_booking">

				<h2><?php esc_html_e( 'Calendar Event', 'dish-events' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="dish-event-template"><?php esc_html_e( 'Class template', 'dish-events' ); ?> <span class="description">*</span></label></th>
						<td>
							<select id="dish-event-template" name="template_id" required>
								<option value=""><?php esc_html_e( 'Select a template', 'dish-events' ); ?></option>
								<?php foreach ( $templates as $template ) : ?>
									<option value="<?php echo esc_attr( (string) $template->ID ); ?>" <?php selected( (int) ( $values['template_id'] ?? 0 ), $template->ID ); ?>>
										<?php echo esc_html( $template->post_title ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'The template supplies the event format, ticket type, and reporting category.', 'dish-events' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="dish-event-title"><?php esc_html_e( 'Event name', 'dish-events' ); ?> <span class="description">*</span></label></th>
						<td><input type="text" id="dish-event-title" name="event_title" value="<?php echo esc_attr( (string) ( $values['event_title'] ?? '' ) ); ?>" class="regular-text" required></td>
					</tr>
					<tr>
						<th scope="row"><label for="dish-event-start"><?php esc_html_e( 'Start date and time', 'dish-events' ); ?> <span class="description">*</span></label></th>
						<td><input type="datetime-local" id="dish-event-start" name="event_start" value="<?php echo esc_attr( (string) ( $values['event_start'] ?? '' ) ); ?>" required></td>
					</tr>
					<tr>
						<th scope="row"><label for="dish-event-end"><?php esc_html_e( 'End date and time', 'dish-events' ); ?> <span class="description">*</span></label></th>
						<td><input type="datetime-local" id="dish-event-end" name="event_end" value="<?php echo esc_attr( (string) ( $values['event_end'] ?? '' ) ); ?>" required></td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Customer and Booking', 'dish-events' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="dish-customer-name"><?php esc_html_e( 'Customer or company', 'dish-events' ); ?> <span class="description">*</span></label></th>
						<td><input type="text" id="dish-customer-name" name="customer_name" value="<?php echo esc_attr( (string) ( $values['customer_name'] ?? '' ) ); ?>" class="regular-text" required></td>
					</tr>
					<tr>
						<th scope="row"><label for="dish-contact-name"><?php esc_html_e( 'Contact name', 'dish-events' ); ?></label></th>
						<td><input type="text" id="dish-contact-name" name="contact_name" value="<?php echo esc_attr( (string) ( $values['contact_name'] ?? '' ) ); ?>" class="regular-text"></td>
					</tr>
					<tr>
						<th scope="row"><label for="dish-customer-email"><?php esc_html_e( 'Email', 'dish-events' ); ?></label></th>
						<td><input type="email" id="dish-customer-email" name="customer_email" value="<?php echo esc_attr( (string) ( $values['customer_email'] ?? '' ) ); ?>" class="regular-text"></td>
					</tr>
					<tr>
						<th scope="row"><label for="dish-customer-phone"><?php esc_html_e( 'Phone', 'dish-events' ); ?></label></th>
						<td><input type="tel" id="dish-customer-phone" name="customer_phone" value="<?php echo esc_attr( (string) ( $values['customer_phone'] ?? '' ) ); ?>" class="regular-text"></td>
					</tr>
					<tr>
						<th scope="row"><label for="dish-ticket-qty"><?php esc_html_e( 'Attendee quantity', 'dish-events' ); ?> <span class="description">*</span></label></th>
						<td><input type="number" id="dish-ticket-qty" name="ticket_qty" value="<?php echo esc_attr( (string) ( $values['ticket_qty'] ?? 1 ) ); ?>" min="1" max="1000" step="1" class="small-text" required></td>
					</tr>
					<tr>
						<th scope="row"><label for="dish-booking-total"><?php esc_html_e( 'Fixed booking total', 'dish-events' ); ?> <span class="description">*</span></label></th>
						<td>
							<input type="number" id="dish-booking-total" name="total" value="<?php echo esc_attr( (string) ( $values['total'] ?? '' ) ); ?>" min="0" step="0.01" class="regular-text" required>
							<p class="description"><?php esc_html_e( 'This is the total for the event, not a per-attendee price.', 'dish-events' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="dish-booking-status"><?php esc_html_e( 'Initial status', 'dish-events' ); ?></label></th>
						<td>
							<select id="dish-booking-status" name="status">
								<option value="dish_pending" <?php selected( (string) ( $values['status'] ?? 'dish_pending' ), 'dish_pending' ); ?>><?php esc_html_e( 'Pending', 'dish-events' ); ?></option>
								<option value="dish_completed" <?php selected( (string) ( $values['status'] ?? '' ), 'dish_completed' ); ?>><?php esc_html_e( 'Completed', 'dish-events' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="dish-booking-gateway"><?php esc_html_e( 'Payment method', 'dish-events' ); ?></label></th>
						<td>
							<select id="dish-booking-gateway" name="gateway">
								<?php $gateway = (string) ( $values['gateway'] ?? 'manual' ); ?>
								<option value="manual" <?php selected( $gateway, 'manual' ); ?>><?php esc_html_e( 'Other / manual', 'dish-events' ); ?></option>
								<option value="invoice" <?php selected( $gateway, 'invoice' ); ?>><?php esc_html_e( 'Invoice', 'dish-events' ); ?></option>
								<option value="bank_transfer" <?php selected( $gateway, 'bank_transfer' ); ?>><?php esc_html_e( 'Bank transfer', 'dish-events' ); ?></option>
								<option value="card" <?php selected( $gateway, 'card' ); ?>><?php esc_html_e( 'Card', 'dish-events' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="dish-transaction-id"><?php esc_html_e( 'Payment or invoice reference', 'dish-events' ); ?></label></th>
						<td><input type="text" id="dish-transaction-id" name="transaction_id" value="<?php echo esc_attr( (string) ( $values['transaction_id'] ?? '' ) ); ?>" class="regular-text"></td>
					</tr>
					<tr>
						<th scope="row"><label for="dish-attendees"><?php esc_html_e( 'Attendee details', 'dish-events' ); ?></label></th>
						<td>
							<textarea id="dish-attendees" name="attendees" rows="5" class="large-text"><?php echo esc_textarea( (string) ( $values['attendees'] ?? '' ) ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Optional. One attendee per line, using: Name | email | phone', 'dish-events' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="dish-booking-notes"><?php esc_html_e( 'Internal notes', 'dish-events' ); ?></label></th>
						<td><textarea id="dish-booking-notes" name="notes" rows="5" class="large-text"><?php echo esc_textarea( (string) ( $values['notes'] ?? '' ) ); ?></textarea></td>
					</tr>
				</table>

				<?php submit_button( __( 'Create private event booking', 'dish-events' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Validate and process the admin form submission.
	 */
	public function handle_request(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to add bookings.', 'dish-events' ) );
		}

		check_admin_referer( 'dish_events_create_private_booking' );

		$values = [
			'template_id'    => absint( $this->post_string( 'template_id' ) ),
			'event_title'    => sanitize_text_field( $this->post_string( 'event_title' ) ),
			'event_start'    => sanitize_text_field( $this->post_string( 'event_start' ) ),
			'event_end'      => sanitize_text_field( $this->post_string( 'event_end' ) ),
			'customer_name'  => sanitize_text_field( $this->post_string( 'customer_name' ) ),
			'contact_name'   => sanitize_text_field( $this->post_string( 'contact_name' ) ),
			'customer_email' => sanitize_text_field( $this->post_string( 'customer_email' ) ),
			'customer_phone' => sanitize_text_field( $this->post_string( 'customer_phone' ) ),
			'ticket_qty'     => absint( $this->post_string( 'ticket_qty' ) ),
			'total'          => sanitize_text_field( $this->post_string( 'total' ) ),
			'status'         => sanitize_key( $this->post_string( 'status' ) ?: 'dish_pending' ),
			'gateway'        => sanitize_key( $this->post_string( 'gateway' ) ?: 'manual' ),
			'transaction_id' => sanitize_text_field( $this->post_string( 'transaction_id' ) ),
			'attendees'      => sanitize_textarea_field( $this->post_string( 'attendees' ) ),
			'notes'          => sanitize_textarea_field( $this->post_string( 'notes' ) ),
		];

		$result = AdminBookingManager::create( $values );
		if ( is_wp_error( $result ) ) {
			set_transient( $this->state_key(), [
				'message' => $result->get_error_message(),
				'values'  => $values,
			], 5 * MINUTE_IN_SECONDS );

			wp_safe_redirect( add_query_arg( [
				'post_type'            => 'dish_class',
				'page'                 => self::PAGE_SLUG,
				'dish_booking_error'    => '1',
			], admin_url( 'edit.php' ) ) );
			exit;
		}

		delete_transient( $this->state_key() );
		wp_safe_redirect( add_query_arg( [
			'post'                      => $result,
			'action'                    => 'edit',
			'dish_private_booking_added' => '1',
		], admin_url( 'post.php' ) ) );
		exit;
	}

	/**
	 * Read and remove persisted values after a failed submission.
	 *
	 * @return array{message:string,values:array<string,mixed>}
	 */
	private function consume_form_state(): array {
		if ( empty( $_GET['dish_booking_error'] ) ) {
			return [ 'message' => '', 'values' => [] ];
		}

		$state = get_transient( $this->state_key() );
		delete_transient( $this->state_key() );

		if ( ! is_array( $state ) ) {
			return [ 'message' => '', 'values' => [] ];
		}

		return [
			'message' => (string) ( $state['message'] ?? '' ),
			'values'  => is_array( $state['values'] ?? null ) ? $state['values'] : [],
		];
	}

	private function state_key(): string {
		return 'dish_admin_booking_form_' . get_current_user_id();
	}

	/**
	 * Return a scalar POST value without accepting array-shaped input.
	 */
	private function post_string( string $key ): string {
		$value = $_POST[ $key ] ?? '';
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		return (string) wp_unslash( (string) $value );
	}
}
