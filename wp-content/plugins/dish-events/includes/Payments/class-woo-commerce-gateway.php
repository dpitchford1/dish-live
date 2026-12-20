<?php
/**
 * WooCommerce payment bridge for Dish Events bookings.
 *
 * WooCommerce owns payment collection and its installed gateways. Dish Events
 * creates a pending booking, adds a hidden system product to the Woo cart,
 * then keeps the booking status in sync with the resulting order.
 *
 * @package Dish\Events\Payments
 */

declare( strict_types=1 );

namespace Dish\Events\Payments;

use Dish\Events\Admin\Settings;
use Dish\Events\Core\Loader;
use Dish\Events\Data\BookingRepository;
use Dish\Events\Helpers\MoneyHelper;
use WC_Order;
use WP_Error;

/**
 * WooCommerce gateway integration.
 */
final class WooCommerceGateway {

	private const PRODUCT_OPTION = 'dish_wc_booking_product_id';
	private const CART_BOOKING_ID = 'dish_booking_id';
	private const CART_TOTAL_CENTS = 'dish_booking_total_cents';
	private const CART_TITLE = 'dish_booking_title';

	/**
	 * Register WooCommerce hooks when WooCommerce is active.
	 */
	public function register_hooks( Loader $loader ): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		$loader->add_action( 'woocommerce_before_calculate_totals', $this, 'set_cart_price', 20 );
		$loader->add_action( 'dish_cleanup_expired_bookings', $this, 'cleanup_expired_bookings' );
		$loader->add_filter( 'woocommerce_cart_item_name', $this, 'filter_cart_item_name', 10, 3 );
		$loader->add_action( 'woocommerce_cart_item_removed', $this, 'handle_cart_item_removed', 10, 2 );
		$loader->add_action( 'woocommerce_checkout_process', $this, 'validate_checkout_booking' );
		$loader->add_action( 'woocommerce_checkout_create_order_line_item', $this, 'save_order_item_booking', 10, 4 );
		$loader->add_action( 'woocommerce_checkout_order_processed', $this, 'link_order_to_booking', 10, 3 );
		$loader->add_action( 'woocommerce_order_status_changed', $this, 'sync_booking_status', 10, 4 );
		$loader->add_action( 'woocommerce_payment_complete', $this, 'mark_booking_paid', 10, 1 );
		$loader->add_filter( 'woocommerce_get_checkout_order_received_url', $this, 'filter_order_received_url', 10, 2 );
		$loader->add_filter( 'woocommerce_checkout_get_value', $this, 'prefill_checkout_value', 10, 2 );
		$loader->add_filter( 'basecamp_pickup_datetime_options', $this, 'add_class_pickup_options' );
	}

	/**
	 * Whether the Dish Events setting enables WooCommerce and it is active.
	 */
	public static function should_use_checkout(): bool {
		return (bool) Settings::get( 'use_woocommerce_checkout', true ) && class_exists( 'WooCommerce' );
	}

	/**
	 * Whether WooCommerce currently offers at least one payment gateway.
	 */
	public static function is_available(): bool {
		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
			return false;
		}

		return [] !== WC()->payment_gateways()->get_available_payment_gateways();
	}

	/**
	 * Add a booking to the WooCommerce cart and return the checkout URL.
	 *
	 * @return string|WP_Error
	 */
	public static function checkout_url_for_booking( int $booking_id ): string|WP_Error {
		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return new WP_Error(
				'woocommerce_unavailable',
				__( 'Online payments are currently unavailable. Please contact the studio.', 'dish-events' )
			);
		}

		$booking = BookingRepository::get( $booking_id );
		if ( ! $booking ) {
			return new WP_Error( 'invalid_booking', __( 'The booking could not be found.', 'dish-events' ) );
		}

		$product_id = self::ensure_product();
		if ( is_wp_error( $product_id ) ) {
			return $product_id;
		}

		$class_id    = (int) \Dish\Events\Data\MetaRepository::get( $booking_id, 'dish_class_id', true );
		$template_id = (int) \Dish\Events\Data\MetaRepository::get( $class_id, 'dish_template_id', true );
		$class_title = $template_id ? get_the_title( $template_id ) : get_the_title( $class_id );
		$start_epoch = (int) \Dish\Events\Data\MetaRepository::get( $class_id, 'dish_start_datetime', true );
		$date        = $start_epoch ? wp_date( 'M j, Y', $start_epoch ) : '';
		$total_cents = (int) \Dish\Events\Data\MetaRepository::get( $booking_id, 'dish_ticket_total_cents', true );
		$title       = trim( $class_title . ( $date ? ' — ' . $date : '' ) );

		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$previous_booking_id = (int) ( $cart_item[ self::CART_BOOKING_ID ] ?? 0 );
			if ( $previous_booking_id ) {
				WC()->cart->remove_cart_item( $cart_item_key );
				BookingRepository::update_status( $previous_booking_id, 'dish_failed' );
			}
		}

		$cart_key = WC()->cart->add_to_cart( $product_id, 1, 0, [], [
			self::CART_BOOKING_ID   => $booking_id,
			self::CART_TOTAL_CENTS => $total_cents,
			self::CART_TITLE       => $title ?: __( 'Cooking class booking', 'dish-events' ),
		] );

		if ( ! $cart_key ) {
			return new WP_Error(
				'cart_failed',
				__( 'Your booking was saved, but secure checkout could not be opened. Please contact the studio.', 'dish-events' )
			);
		}

		\Dish\Events\Data\MetaRepository::set( $booking_id, 'dish_payment_expires_at', time() + HOUR_IN_SECONDS );
		return wc_get_checkout_url();
	}

	/**
	 * Add an explicit pickup option for a pending class booking in the cart.
	 *
	 * @param array<string,string> $options
	 * @return array<string,string>
	 */
	public function add_class_pickup_options( array $options ): array {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return $options;
		}

		$class_options = [];
		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$booking_id = (int) ( $cart_item[ self::CART_BOOKING_ID ] ?? 0 );
			if ( ! $booking_id ) {
				continue;
			}

			$booking = BookingRepository::get( $booking_id );
			if ( ! $booking || 'dish_pending' !== $booking->post_status ) {
				continue;
			}

			$class_id = (int) \Dish\Events\Data\MetaRepository::get( $booking_id, 'dish_class_id', true );
			$class    = \Dish\Events\Data\PostRepository::get( $class_id );
			$start    = (int) \Dish\Events\Data\MetaRepository::get( $class_id, 'dish_start_datetime', true );
			if (
				! $class
				|| 'dish_class' !== $class->post_type
				|| 'publish' !== $class->post_status
				|| $start <= time()
			) {
				continue;
			}

			$template_id = (int) \Dish\Events\Data\MetaRepository::get( $class_id, 'dish_template_id', true );
			$title       = $template_id ? get_the_title( $template_id ) : get_the_title( $class_id );
			$date        = wp_date( 'D, M j — g:i A', $start );
			$class_options[ 'class:' . $booking_id ] = \sprintf(
				/* translators: 1: class title, 2: class date and time */
				__( 'Pick up during %1$s — %2$s', 'dish-events' ),
				$title,
				$date
			);
		}

		return $class_options + $options;
	}

	/**
	 * Release capacity from online bookings that never reached WooCommerce payment.
	 */
	public function cleanup_expired_bookings(): void {
		$booking_ids = \Dish\Events\Data\PostRepository::query( [
			'post_type'      => 'dish_booking',
			'post_status'    => 'dish_pending',
			'posts_per_page' => 100,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => [
				[
					'key'     => 'dish_payment_expires_at',
					'value'   => time(),
					'compare' => '<=',
					'type'    => 'NUMERIC',
				],
			],
		] );

		foreach ( $booking_ids as $booking_id ) {
			BookingRepository::update_status( (int) $booking_id, 'dish_failed' );
			\Dish\Events\Data\MetaRepository::delete( (int) $booking_id, 'dish_payment_expires_at' );
		}
	}

	/**
	 * Apply the calculated booking amount to the hidden system product.
	 */
	public function set_cart_price( $cart ): void {
		if ( ! $cart || ! method_exists( $cart, 'get_cart' ) ) {
			return;
		}

		foreach ( $cart->get_cart() as $cart_item ) {
			$booking_id  = (int) ( $cart_item[ self::CART_BOOKING_ID ] ?? 0 );
			$total_cents = (int) ( $cart_item[ self::CART_TOTAL_CENTS ] ?? 0 );
			if ( ! $booking_id || $total_cents <= 0 || ! isset( $cart_item['data'] ) ) {
				continue;
			}

			$cart_item['data']->set_price( MoneyHelper::cents_to_decimal( $total_cents ) );
		}
	}

	/**
	 * Show the booked class instead of the hidden system product name.
	 */
	public function filter_cart_item_name( string $name, array $cart_item, string $cart_item_key ): string {
		unset( $cart_item_key );
		$title = (string) ( $cart_item[ self::CART_TITLE ] ?? '' );
		return $title ? esc_html( $title ) : $name;
	}

	/**
	 * Release capacity when a pending booking is removed before order creation.
	 */
	public function handle_cart_item_removed( string $cart_item_key, $cart ): void {
		unset( $cart_item_key );

		if ( ! is_object( $cart ) || ! method_exists( $cart, 'get_removed_cart_contents' ) ) {
			return;
		}

		foreach ( $cart->get_removed_cart_contents() as $cart_item ) {
			$booking_id = (int) ( $cart_item[ self::CART_BOOKING_ID ] ?? 0 );
			if ( ! $booking_id || \Dish\Events\Data\MetaRepository::get( $booking_id, 'dish_wc_order_id', true ) ) {
				continue;
			}

			$booking = BookingRepository::get( $booking_id );
			if ( $booking && 'dish_pending' === $booking->post_status ) {
				BookingRepository::update_status( $booking_id, 'dish_failed' );
				\Dish\Events\Data\MetaRepository::delete( $booking_id, 'dish_payment_expires_at' );
			}
		}
	}

	/**
	 * Reject checkout when an event booking has expired or been removed.
	 */
	public function validate_checkout_booking(): void {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}

		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$booking_id = (int) ( $cart_item[ self::CART_BOOKING_ID ] ?? 0 );
			if ( ! $booking_id ) {
				continue;
			}

			$booking = BookingRepository::get( $booking_id );
			if ( ! $booking || 'dish_pending' !== $booking->post_status ) {
				wc_add_notice( __( 'Your class reservation is no longer active. Please start the booking again.', 'dish-events' ), 'error' );
				return;
			}
		}
	}

	/**
	 * Persist the booking reference on the WooCommerce order item.
	 */
	public function save_order_item_booking( $item, string $cart_item_key, array $values, $order ): void {
		unset( $cart_item_key, $order );
		$booking_id = (int) ( $values[ self::CART_BOOKING_ID ] ?? 0 );
		if ( $booking_id ) {
			$item->add_meta_data( '_dish_booking_id', $booking_id, true );
		}
	}

	/**
	 * Link the order to each Dish booking represented in its items.
	 */
	public function link_order_to_booking( int $order_id, array $posted_data, $order ): void {
		unset( $posted_data );
		foreach ( self::booking_ids_from_order( $order ) as $booking_id ) {
			if ( BookingRepository::get( $booking_id ) ) {
				\Dish\Events\Data\MetaRepository::set( $booking_id, 'dish_wc_order_id', $order_id );
				\Dish\Events\Data\MetaRepository::delete( $booking_id, 'dish_payment_expires_at' );
			}
		}
	}

	/**
	 * Keep Dish's booking lifecycle aligned with WooCommerce order status.
	 */
	public function sync_booking_status( int $order_id, string $old_status, string $new_status, WC_Order $order ): void {
		unset( $old_status );
		$mapping = [
			'processing' => 'dish_completed',
			'completed'  => 'dish_completed',
			'failed'     => 'dish_failed',
			'cancelled'  => 'dish_cancelled',
			'refunded'   => 'dish_refunded',
		];

		if ( ! isset( $mapping[ $new_status ] ) ) {
			return;
		}

		foreach ( self::booking_ids_from_order( $order ) as $booking_id ) {
			\Dish\Events\Data\MetaRepository::set( $booking_id, 'dish_wc_order_id', $order_id );
			\Dish\Events\Data\MetaRepository::set( $booking_id, 'dish_gateway', sanitize_key( $order->get_payment_method() ?: 'woocommerce' ) );
			\Dish\Events\Data\MetaRepository::set( $booking_id, 'dish_transaction_id', sanitize_text_field( $order->get_transaction_id() ) );
			\Dish\Events\Data\MetaRepository::delete( $booking_id, 'dish_payment_expires_at' );
			$booking = BookingRepository::get( $booking_id );
			if ( ! $booking ) {
				continue;
			}
			if ( 'dish_completed' === $mapping[ $new_status ] && 'dish_pending' !== $booking->post_status ) {
				continue;
			}
			BookingRepository::update_status( $booking_id, $mapping[ $new_status ] );
		}
	}

	/**
	 * Record successful payment even if the order status hook has not fired yet.
	 */
	public function mark_booking_paid( int $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		foreach ( self::booking_ids_from_order( $order ) as $booking_id ) {
			$booking = BookingRepository::get( $booking_id );
			if ( ! $booking || 'dish_pending' !== $booking->post_status ) {
				continue;
			}

			\Dish\Events\Data\MetaRepository::set( $booking_id, 'dish_wc_order_id', $order_id );
			\Dish\Events\Data\MetaRepository::set( $booking_id, 'dish_gateway', sanitize_key( $order->get_payment_method() ?: 'woocommerce' ) );
			\Dish\Events\Data\MetaRepository::set( $booking_id, 'dish_transaction_id', sanitize_text_field( $order->get_transaction_id() ) );
			\Dish\Events\Data\MetaRepository::delete( $booking_id, 'dish_payment_expires_at' );
			BookingRepository::update_status( $booking_id, 'dish_completed' );
		}
	}

	/**
	 * Return paid event customers to the Dish booking confirmation page.
	 */
	public function filter_order_received_url( string $url, WC_Order $order ): string {
		if ( ! $order->is_paid() ) {
			return $url;
		}

		$booking_ids = self::booking_ids_from_order( $order );
		if ( 1 !== \count( $booking_ids ) ) {
			return $url;
		}

		$booking_id = $booking_ids[0];
		$page_id    = (int) Settings::get( 'booking_details_page', 0 );
		if ( ! $page_id || ! BookingRepository::get( $booking_id ) ) {
			return $url;
		}

		return add_query_arg(
			[
				'booking_id' => $booking_id,
				'key'        => BookingRepository::ensure_booking_key( $booking_id ),
			],
			get_permalink( $page_id )
		);
	}

	/**
	 * Prefill WooCommerce billing values from the completed Dish form.
	 */
	public function prefill_checkout_value( $value, string $input ) {
		if ( ! \in_array( $input, [ 'billing_first_name', 'billing_last_name', 'billing_email', 'billing_phone' ], true ) || '' !== (string) $value ) {
			return $value;
		}

		$booking = self::current_cart_booking();
		if ( ! $booking ) {
			return $value;
		}

		switch ( $input ) {
			case 'billing_first_name':
				$name = trim( (string) \Dish\Events\Data\MetaRepository::get( $booking, 'dish_customer_name', true ) );
				return explode( ' ', $name, 2 )[0] ?? '';
			case 'billing_last_name':
				$name  = trim( (string) \Dish\Events\Data\MetaRepository::get( $booking, 'dish_customer_name', true ) );
				$parts = explode( ' ', $name, 2 );
				return $parts[1] ?? '';
			case 'billing_email':
				return (string) \Dish\Events\Data\MetaRepository::get( $booking, 'dish_customer_email', true );
			case 'billing_phone':
				return (string) \Dish\Events\Data\MetaRepository::get( $booking, 'dish_customer_phone', true );
		}

		return $value;
	}

	/**
	 * Create or reuse the hidden product used for dynamic booking line items.
	 *
	 * @return int|WP_Error
	 */
	private static function ensure_product(): int|WP_Error {
		$product_id = (int) get_option( self::PRODUCT_OPTION, 0 );
		if ( $product_id && 'product' === get_post_type( $product_id ) && 'publish' === get_post_status( $product_id ) ) {
			$product = wc_get_product( $product_id );
			if ( ! $product instanceof \WC_Product ) {
				return new WP_Error( 'product_load_failed', __( 'Could not prepare secure checkout. Please try again.', 'dish-events' ) );
			}

			try {
				if ( 'taxable' !== $product->get_tax_status() ) {
					$product->set_tax_status( 'taxable' );
					$product->save();
				}
			} catch ( \Throwable $e ) {
				return new WP_Error( 'product_update_failed', __( 'Could not prepare secure checkout. Please try again.', 'dish-events' ) );
			}

			return $product_id;
		}

		try {
			$product = new \WC_Product_Simple();
			$product->set_name( __( 'Dish Events booking', 'dish-events' ) );
			$product->set_status( 'publish' );
			$product->set_catalog_visibility( 'hidden' );
			$product->set_virtual( true );
			$product->set_sold_individually( true );
			$product->set_manage_stock( false );
			$product->set_tax_status( 'taxable' );
			$product->set_tax_class( '' );
			$product->set_regular_price( '0' );
			$product->update_meta_data( '_dish_events_system_product', '1' );
			$product_id = $product->save();
		} catch ( \Throwable $e ) {
			return new WP_Error( 'product_create_failed', __( 'Could not prepare secure checkout. Please try again.', 'dish-events' ) );
		}

		if ( ! $product_id ) {
			return new WP_Error( 'product_create_failed', __( 'Could not prepare secure checkout. Please try again.', 'dish-events' ) );
		}

		update_option( self::PRODUCT_OPTION, $product_id, false );
		return (int) $product_id;
	}

	/**
	 * @return int[]
	 */
	private static function booking_ids_from_order( $order ): array {
		if ( ! $order instanceof WC_Order ) {
			return [];
		}

		$booking_ids = [];
		foreach ( $order->get_items() as $item ) {
			$booking_id = (int) $item->get_meta( '_dish_booking_id', true );
			if ( $booking_id ) {
				$booking_ids[] = $booking_id;
			}
		}

		return array_values( array_unique( $booking_ids ) );
	}

	/**
	 * Return the booking represented by the first Dish cart item.
	 */
	private static function current_cart_booking(): int {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return 0;
		}

		foreach ( WC()->cart->get_cart() as $item ) {
			$booking_id = (int) ( $item[ self::CART_BOOKING_ID ] ?? 0 );
			if ( $booking_id ) {
				return $booking_id;
			}
		}

		return 0;
	}
}
