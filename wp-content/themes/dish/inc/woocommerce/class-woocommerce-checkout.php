<?php
/**
 * WooCommerce classic-checkout behavior.
 *
 * @package basecamp
 */

declare( strict_types=1 );

namespace Basecamp\Ecommerce;

if ( ! \defined( 'ABSPATH' ) ) {
	exit;
}

final class WooCommerceCheckout {

	private const REMOVE_NONCE = 'basecamp_remove_checkout_item';
	private const PICKUP_FIELD = 'shipping_pickup_datetime';
	private const PICKUP_META  = '_dish_pickup_datetime';
	private const PICKUP_SESSION = 'dish_pickup_datetime';

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_assets' ], 20 );
		add_filter( 'woocommerce_checkout_fields', [ __CLASS__, 'add_pickup_datetime_field' ] );
		add_action( 'woocommerce_checkout_process', [ __CLASS__, 'validate_pickup_datetime' ] );
		add_action( 'woocommerce_checkout_create_order', [ __CLASS__, 'save_pickup_datetime' ], 10, 2 );
		add_filter( 'woocommerce_cart_shipping_method_full_label', [ __CLASS__, 'show_pickup_datetime' ], 10, 2 );
		add_action( 'wp_ajax_basecamp_remove_checkout_item', [ __CLASS__, 'remove_checkout_item' ] );
		add_action( 'wp_ajax_nopriv_basecamp_remove_checkout_item', [ __CLASS__, 'remove_checkout_item' ] );
		add_action( 'woocommerce_checkout_update_order_review', [ __CLASS__, 'remember_pickup_datetime' ] );
		add_action( 'woocommerce_admin_order_data_after_shipping_address', [ __CLASS__, 'show_pickup_datetime_admin' ] );
		add_action( 'woocommerce_email_order_meta', [ __CLASS__, 'show_pickup_datetime_email' ], 10, 3 );
		add_action( 'woocommerce_order_details_after_order_table', [ __CLASS__, 'show_pickup_datetime_customer' ] );
	}

	public static function enqueue_assets(): void {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || ! wp_script_is( 'wc-checkout', 'enqueued' ) ) {
			return;
		}

		$path = ABSPATH . 'assets/js/woocommerce/checkout.js';
		wp_enqueue_script(
			'basecamp-woocommerce-checkout',
			site_url( '/assets/js/woocommerce/checkout.js' ),
			[ 'wc-checkout' ],
			file_exists( $path ) ? (string) filemtime( $path ) : '',
			true
		);
		wp_localize_script( 'basecamp-woocommerce-checkout', 'basecampCheckoutCart', [
			'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
			'nonce'         => wp_create_nonce( self::REMOVE_NONCE ),
			'error'         => __( 'The item could not be removed. Please reload the page and try again.', 'basecamp' ),
			'pickupMethods' => self::local_pickup_method_ids(),
		] );
	}

	/**
	 * Build the next seven business days of pickup slots.
	 *
	 * @return array<string, string>
	 */
	public static function pickup_datetime_options(): array {
		static $options = null;

		if ( null !== $options ) {
			return $options;
		}

		$timezone = wp_timezone();
		$now      = new \DateTimeImmutable( 'now', $timezone );
		$date     = $now->setTime( 0, 0 );
		$options  = [];
		$days     = 0;

		while ( $days < 7 ) {
			if ( (int) $date->format( 'N' ) <= 5 ) {
				$slot_count = \count( $options );
				for ( $hour = 11; $hour <= 18; $hour++ ) {
					for ( $minute = 0; $minute <= 30; $minute += 30 ) {
						if ( 18 === $hour && 30 === $minute ) {
							continue;
						}

						$slot = $date->setTime( $hour, $minute );
						if ( $slot <= $now ) {
							continue;
						}

						$options[ $slot->format( 'Y-m-d H:i' ) ] = $slot->format( 'D, M j — g:i A' );
					}
				}
				if ( \count( $options ) > $slot_count ) {
					++$days;
				}
			}

			$date = $date->modify( '+1 day' );
		}

		return $options;
	}

	public static function add_pickup_datetime_field( array $fields ): array {
		if ( ! function_exists( 'WC' ) || ! WC()->cart || ! WC()->cart->needs_shipping() ) {
			unset( $fields['billing'][ self::PICKUP_FIELD ] );
			return $fields;
		}

		$fields['billing'][ self::PICKUP_FIELD ] = [
			'type'        => 'select',
			'label'       => __( 'Pickup date and time', 'basecamp' ),
			'required'    => self::cart_requires_pickup_time(),
			'priority'    => 5,
			'class'       => [ 'form-row-wide', 'update_totals_on_change' ],
			'input_class' => [ 'form--select' ],
			'options'     => [ '' => __( 'Select a pickup time', 'basecamp' ) ] + self::pickup_datetime_options(),
		];

		return $fields;
	}

	private static function local_pickup_method_ids(): array {
		return array_values( array_unique( array_map(
			'sanitize_key',
			(array) apply_filters(
				'woocommerce_local_pickup_methods',
				[ 'legacy_local_pickup', 'local_pickup', 'pickup_location' ]
			)
		) ) );
	}

	private static function cart_requires_pickup_time(): bool {
		if ( ! function_exists( 'WC' ) || ! WC()->cart || ! WC()->cart->needs_shipping() || ! WC()->session ) {
			return false;
		}

		$pickup_method_ids = self::local_pickup_method_ids();
		$chosen_methods = (array) WC()->session->get( 'chosen_shipping_methods', [] );

		foreach ( $chosen_methods as $chosen_method ) {
			$method_id = explode( ':', (string) $chosen_method, 2 )[0];
			if ( \in_array( $method_id, $pickup_method_ids, true ) ) {
				return true;
			}
		}

		return false;
	}

	public static function remove_checkout_item(): void {
		if ( ! check_ajax_referer( self::REMOVE_NONCE, 'nonce', false ) ) {
			wp_send_json_error( [ 'message' => __( 'Invalid request.', 'basecamp' ) ], 403 );
		}

		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			wp_send_json_error( [ 'message' => __( 'The cart is unavailable.', 'basecamp' ) ], 409 );
		}

		$raw_key = $_POST['cart_item_key'] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! \is_string( $raw_key ) ) {
			wp_send_json_error( [ 'message' => __( 'Invalid cart item.', 'basecamp' ) ], 400 );
		}
		$cart_key = sanitize_text_field( (string) wp_unslash( $raw_key ) );
		if ( '' === $cart_key || ! \array_key_exists( $cart_key, WC()->cart->get_cart() ) ) {
			wp_send_json_error( [ 'message' => __( 'The requested cart item does not exist.', 'basecamp' ) ], 400 );
		}

		if ( ! WC()->cart->remove_cart_item( $cart_key ) ) {
			wp_send_json_error( [ 'message' => __( 'The item could not be removed.', 'basecamp' ) ], 500 );
		}

		WC()->cart->calculate_totals();
		wp_send_json_success( [
			'cartEmpty' => WC()->cart->is_empty(),
			'cartUrl'   => wc_get_cart_url(),
			'reload'    => true,
		] );
	}

	public static function remember_pickup_datetime( string $post_data ): void {
		if ( ! self::cart_requires_pickup_time() || ! function_exists( 'WC' ) || ! WC()->session ) {
			return;
		}

		parse_str( $post_data, $data );
		$raw_value = $data[ self::PICKUP_FIELD ] ?? '';
		$value     = \is_string( $raw_value ) ? sanitize_text_field( $raw_value ) : '';

		if ( \array_key_exists( $value, self::pickup_datetime_options() ) ) {
			WC()->session->set( self::PICKUP_SESSION, $value );
		} else {
			WC()->session->set( self::PICKUP_SESSION, '' );
		}
	}

	public static function validate_pickup_datetime(): void {
		if ( ! self::cart_requires_pickup_time() ) {
			return;
		}

		$value = WC()->checkout() ? (string) WC()->checkout()->get_value( self::PICKUP_FIELD ) : '';
		if ( ! \array_key_exists( $value, self::pickup_datetime_options() ) ) {
			wc_add_notice( __( 'Please select an available pickup date and time.', 'basecamp' ), 'error' );
		}
	}

	public static function save_pickup_datetime( \WC_Order $order, array $data ): void {
		if ( ! self::cart_requires_pickup_time() ) {
			return;
		}

		$raw_value = $data[ self::PICKUP_FIELD ] ?? '';
		$value     = \is_string( $raw_value ) ? sanitize_text_field( $raw_value ) : '';

		if ( \array_key_exists( $value, self::pickup_datetime_options() ) ) {
			$order->update_meta_data( self::PICKUP_META, $value );
		}
	}

	public static function show_pickup_datetime( string $label, $method ): string {
		unset( $method );

		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || ! WC()->session ) {
			return $label;
		}

		$value   = (string) WC()->session->get( self::PICKUP_SESSION, '' );
		$options = self::pickup_datetime_options();
		return isset( $options[ $value ] ) ? $label . ' — ' . esc_html( $options[ $value ] ) : $label;
	}

	private static function pickup_datetime_label( \WC_Order $order ): string {
		$value = (string) $order->get_meta( self::PICKUP_META );
		$date  = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $value, wp_timezone() );
		return $date ? $date->format( 'D, M j — g:i A' ) : '';
	}

	public static function show_pickup_datetime_admin( \WC_Order $order ): void {
		$label = self::pickup_datetime_label( $order );
		if ( $label ) {
			\printf( '<p><strong>%s:</strong><br>%s</p>', esc_html__( 'Pickup date and time', 'basecamp' ), esc_html( $label ) );
		}
	}

	public static function show_pickup_datetime_email( \WC_Order $order, bool $sent_to_admin, bool $plain_text ): void {
		unset( $sent_to_admin );
		$label = self::pickup_datetime_label( $order );
		if ( ! $label ) {
			return;
		}

		if ( $plain_text ) {
			echo "\n" . esc_html__( 'Pickup date and time', 'basecamp' ) . ': ' . $label . "\n";
			return;
		}

		\printf( '<p><strong>%s:</strong> %s</p>', esc_html__( 'Pickup date and time', 'basecamp' ), esc_html( $label ) );
	}

	public static function show_pickup_datetime_customer( \WC_Order $order ): void {
		$label = self::pickup_datetime_label( $order );
		if ( $label ) {
			\printf( '<p><strong>%s:</strong> %s</p>', esc_html__( 'Pickup date and time', 'basecamp' ), esc_html( $label ) );
		}
	}
}
