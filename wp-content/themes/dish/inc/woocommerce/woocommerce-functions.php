<?php

declare(strict_types=1);
/**
 * WooCommerce integration for Basecamp theme.
 *
 * This file is intentionally not loaded by default. Enable it by uncommenting
 * the require_once line in functions.php once WooCommerce is installed:
 *
 *   require_once __DIR__ . '/inc/woocommerce/woocommerce-functions.php';
 *
 * Everything in this file is guarded by a WooCommerce activation check, so it
 * is safe to load unconditionally — it simply no-ops if the plugin is absent.
 *
 * @package basecamp
 */

namespace Basecamp\Ecommerce;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce theme integration.
 */
final class WooCommerceIntegration {

	/**
	 * Register hooks. Bails silently if WooCommerce is not active.
	 */
	public static function init(): void {
		if ( ! self::is_active() ) {
			return;
		}
		add_action( 'after_setup_theme', [ __CLASS__, 'setup' ] );
		add_action( 'init',              [ __CLASS__, 'setup_layout' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_product_gallery_assets' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_product_button_classes' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'remove_unused_frontend_scripts' ], 20 );
		add_filter( 'basecamp_menu_is_selected', [ __CLASS__, 'menu_is_selected' ], 10, 4 );
		add_filter( 'do_shortcode_tag', [ __CLASS__, 'remove_shortcode_wrapper' ], 10, 4 );

		\Basecamp\SEO\TitleManager::register_extension( 'Basecamp\Ecommerce\WooCommerceTitle' );
		add_filter( 'basecamp_og_title', [ __CLASS__, 'social_title' ] );
		add_filter( 'basecamp_meta_description', [ __CLASS__, 'meta_description' ] );
		add_filter( 'woocommerce_form_field_args', [ __CLASS__, 'checkout_field_classes' ], 10, 3 );
		add_filter( 'woocommerce_form_field', [ __CLASS__, 'checkout_field_markup' ], 10, 4 );
		add_filter( 'woocommerce_checkout_fields', [ __CLASS__, 'add_pickup_datetime_field' ] );
		add_action( 'woocommerce_checkout_process', [ __CLASS__, 'validate_pickup_datetime' ] );
		add_action( 'woocommerce_checkout_create_order', [ __CLASS__, 'save_pickup_datetime' ], 10, 2 );
		add_filter( 'woocommerce_cart_shipping_method_full_label', [ __CLASS__, 'show_pickup_datetime' ], 10, 2 );
		add_filter( 'woocommerce_cart_shipping_packages', [ __CLASS__, 'normalize_shipping_package_totals' ], 5 );
		add_action( 'woocommerce_checkout_update_order_review', [ __CLASS__, 'remember_pickup_datetime' ] );
		add_action( 'woocommerce_admin_order_data_after_shipping_address', [ __CLASS__, 'show_pickup_datetime_admin' ] );
		add_action( 'woocommerce_email_order_meta', [ __CLASS__, 'show_pickup_datetime_email' ], 10, 3 );
		add_action( 'woocommerce_order_details_after_order_table', [ __CLASS__, 'show_pickup_datetime_customer' ] );
	}

	// =============================================================================
	// Helpers
	// =============================================================================

	/**
	 * Check whether WooCommerce is active.
	 *
	 * @return bool
	 */
	public static function is_active(): bool {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Mark the Shop menu item as selected on WooCommerce catalog pages.
	 *
	 * WooCommerce category archives may not preserve the Shop page in their URL,
	 * so WordPress cannot infer that the Shop menu item is the catalog parent.
	 * This integration supplies that relationship through Basecamp's menu filter.
	 *
	 * @param bool     $is_active Whether Basecamp already marked the item active.
	 * @param \WP_Post $item      Menu item post object.
	 * @param object   $args      Nav menu arguments.
	 * @param int      $depth     Menu depth.
	 * @return bool
	 */
	public static function menu_is_selected( bool $is_active, $item, $args, int $depth ): bool {
		if ( $is_active || ! function_exists( 'is_woocommerce' ) || ! is_woocommerce() ) {
			return $is_active;
		}

		$shop_url = function_exists( 'wc_get_page_permalink' )
			? wc_get_page_permalink( 'shop' )
			: '';
		$shop_id  = function_exists( 'wc_get_page_id' )
			? (int) wc_get_page_id( 'shop' )
			: 0;

		if ( $shop_id > 0 && 'page' === (string) $item->object && $shop_id === (int) $item->object_id ) {
			return true;
		}

		if ( empty( $shop_url ) || empty( $item->url ) ) {
			return false;
		}

		return self::normalize_menu_url( $shop_url ) === self::normalize_menu_url( (string) $item->url );
	}

	/**
	 * Normalize a menu URL for exact Shop-page matching.
	 *
	 * @param string $url URL to normalize.
	 * @return string
	 */
	private static function normalize_menu_url( string $url ): string {
		$url = (string) preg_replace( '/[?#].*$/', '', $url );
		return $url ? untrailingslashit( $url ) : '';
	}

	/**
	 * Remove unnecessary outer wrappers from selected WooCommerce shortcodes.
	 *
	 * @param string $output Shortcode output.
	 * @param string $tag    Shortcode tag.
	 * @param array  $attrs  Shortcode attributes.
	 * @param array  $m      Regular-expression matches from do_shortcode_tag.
	 * @return string
	 */
	public static function remove_shortcode_wrapper( string $output, string $tag, array $attrs, array $m ): string {
		if ( ! \in_array( $tag, [ 'featured_products', 'woocommerce_cart', 'woocommerce_checkout' ], true ) ) {
			return $output;
		}

		if ( ! preg_match( '/^\s*<div\b[^>]*>(.*)<\/div>\s*$/s', $output, $matches ) ) {
			return $output;
		}

		return trim( $matches[1] );
	}

	/**
	 * Replace the browser/social title for WooCommerce catalog contexts.
	 *
	 * @param string $title Current title.
	 * @return string
	 */
	public static function social_title( string $title ): string {
		$result = WooCommerceTitle::maybe_title( $title );
		return null !== $result ? $result : $title;
	}

	/**
	 * Supply accurate meta descriptions for WooCommerce pages.
	 *
	 * @param string $description Existing theme description.
	 * @return string
	 */
	public static function meta_description( string $description ): string {
		if ( ! function_exists( 'is_woocommerce' ) || ! is_woocommerce() ) {
			return $description;
		}

		if ( function_exists( 'is_product_category' ) && is_product_category() ) {
			$term = get_queried_object();
			if ( $term instanceof \WP_Term && '' !== trim( (string) $term->description ) ) {
				return wp_strip_all_tags( $term->description );
			}
		}

		if ( function_exists( 'is_product_tag' ) && is_product_tag() ) {
			$term = get_queried_object();
			if ( $term instanceof \WP_Term && '' !== trim( (string) $term->description ) ) {
				return wp_strip_all_tags( $term->description );
			}
		}

		if ( function_exists( 'is_product' ) && is_product() ) {
			global $post;
			if ( $post instanceof \WP_Post ) {
				if ( has_excerpt( $post->ID ) ) {
					return wp_strip_all_tags( get_the_excerpt( $post ) );
				}
				$excerpt = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
				if ( '' !== trim( $excerpt ) ) {
					return wp_trim_words( $excerpt, 30, '...' );
				}
			}
		}

		if ( function_exists( 'is_shop' ) && is_shop() ) {
			$shop_id = (int) wc_get_page_id( 'shop' );
			if ( $shop_id > 0 ) {
				if ( has_excerpt( $shop_id ) ) {
					return wp_strip_all_tags( get_the_excerpt( $shop_id ) );
				}
				$shop = get_post( $shop_id );
				if ( $shop instanceof \WP_Post ) {
					$excerpt = wp_strip_all_tags( strip_shortcodes( $shop->post_content ) );
					if ( '' !== trim( $excerpt ) ) {
						return wp_trim_words( $excerpt, 30, '...' );
					}
				}
			}
		}

		return $description;
	}

	// =============================================================================
	// Theme support
	// =============================================================================

	/**
	 * Declare WooCommerce theme support.
	 *
	 * Called on after_setup_theme so it runs before WooCommerce's own init hooks.
	 * Adjust the product_gallery keys to match your template's lightbox / zoom setup.
	 */
	public static function setup(): void {
		add_theme_support(
			'woocommerce',
			apply_filters(
				'basecamp_woocommerce_args',
				[
					'thumbnail_image_width' => 600,
					'single_image_width'    => 800,
					'product_grid'          => [
						'default_rows'    => 3,
						'min_rows'        => 1,
						'default_columns' => 3,
						'min_columns'     => 1,
						'max_columns'     => 6,
					],
				]
			)
		);

        
		
        
		// Product gallery features — comment out any you don't need.
		// add_theme_support( 'wc-product-gallery-zoom' );
		// add_theme_support( 'wc-product-gallery-lightbox' );
		// add_theme_support( 'wc-product-gallery-slider' );
	}

	// =============================================================================
	// Layout tweaks
	// =============================================================================

	/**
	 * Remove the default WooCommerce sidebar.
	 *
	 * Basecamp removes all sidebars globally. This hook ensures WooCommerce's own
	 * sidebar action is also removed so no empty wrapper markup is output.
	 */
	public static function setup_layout(): void {
		remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
	}

	/**
	 * Load Swiper before wp_head() on single-product pages.
	 */
	public static function enqueue_product_gallery_assets(): void {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		wp_enqueue_style( 'dish-swiper', site_url( '/assets/css/resources/swiper.min.css' ), [], '11.2.7' );
		wp_enqueue_script( 'dish-swiper', site_url( '/assets/js/resources/swiper.min.js' ), [], '11.2.7', true );
	}

	/**
	 * Ensure shipping methods always receive calculated line totals.
	 *
	 * @param array $packages Shipping packages.
	 * @return array
	 */
	public static function normalize_shipping_package_totals( array $packages ): array {
		foreach ( $packages as &$package ) {
			if ( empty( $package['contents'] ) || ! is_array( $package['contents'] ) ) {
				continue;
			}

			foreach ( $package['contents'] as &$item ) {
				if ( isset( $item['line_total'] ) ) {
					continue;
				}

				if ( isset( $item['line_subtotal'] ) ) {
					$item['line_total'] = $item['line_subtotal'];
					continue;
				}

				if ( isset( $item['data'] ) && $item['data'] instanceof \WC_Product ) {
					$item['line_total'] = wc_get_price_excluding_tax( $item['data'] ) * (int) ( $item['quantity'] ?? 1 );
				}
			}
			unset( $item );
		}
		unset( $package );

		return $packages;
	}

	/**
	 * Add the theme's secondary button class to WooCommerce's AJAX View cart link.
	 */
	public static function enqueue_product_button_classes(): void {
		if ( ! wp_script_is( 'wc-add-to-cart', 'enqueued' ) ) {
			return;
		}

		wp_add_inline_script(
			'wc-add-to-cart',
			"( function ( $ ) { 'use strict'; $( document.body ).on( 'wc_cart_button_updated', function ( event, button ) { button.nextAll( '.added_to_cart' ).first().addClass( 'button button--secondary' ); } ); } )( jQuery );",
			'after'
		);
	}

	/**
	 * Remove scripts that WooCommerce enables too broadly on classic pages.
	 */
	public static function remove_unused_frontend_scripts(): void {
		if ( function_exists( 'is_checkout' ) && is_checkout() && wp_script_is( 'wc-checkout', 'enqueued' ) ) {
			wp_add_inline_script(
				'wc-checkout',
				<<<'JS'
(function ($) {
	'use strict';

	function moveNotices() {
		var $form = $('form.woocommerce-checkout');
		var $main = $form.children('main.main--content').first();

		if ($main.length) {
			$form.children('.woocommerce-notices-wrapper').prependTo($main);
		}
	}

	$(moveNotices);
	$(document.body).on('updated_checkout checkout_error', moveNotices);
})(jQuery);
JS,
				'after'
			);
		}

		if ( ! function_exists( 'is_cart' ) || ! is_cart() ) {
			return;
		}

		wp_dequeue_script( 'wc-password-strength-meter' );
		wp_dequeue_script( 'password-strength-meter' );
		wp_dequeue_script( 'zxcvbn-async' );
		wp_dequeue_script( 'selectWoo' );
		wp_dequeue_style( 'select2' );
	}
    
	/**
	 * Build the next seven business days of pickup slots.
	 *
	 * @return array<string, string>
	 */
	public static function pickup_datetime_options(): array {
		$timezone = wp_timezone();
		$now      = new \DateTimeImmutable( 'now', $timezone );
		$date     = $now->setTime( 0, 0 );
		$options  = [];
		$days     = 0;

		while ( $days < 7 ) {
			$weekday = (int) $date->format( 'N' );
			if ( $weekday <= 5 ) {
				$slot_count = count( $options );
				for ( $hour = 11; $hour <= 18; $hour++ ) {
					for ( $minute = 0; $minute <= 30; $minute += 30 ) {
						if ( 18 === $hour && 30 === $minute ) {
							continue;
						}

						$slot = $date->setTime( $hour, $minute );
						if ( $slot <= $now ) {
							continue;
						}

						$value             = $slot->format( 'Y-m-d H:i' );
						$options[ $value ] = $slot->format( 'D, M j — g:i A' );
					}
				}
				if ( count( $options ) > $slot_count ) {
					++$days;
				}
			}

			$date = $date->modify( '+1 day' );
		}

		return $options;
	}

	/**
	 * Add a required pickup date/time field to shipping fields.
	 *
	 * @param array $fields Checkout fields.
	 * @return array
	 */
	public static function add_pickup_datetime_field( array $fields ): array {
		$fields['shipping']['shipping_pickup_datetime'] = [
			'type'        => 'select',
			'label'       => __( 'Pickup date and time', 'basecamp' ),
			'required'    => true,
			'priority'    => 5,
			'class'       => [ 'form-row-wide', 'update_totals_on_change' ],
			'input_class' => [ 'form--select' ],
			'options'     => [ '' => __( 'Select a pickup time', 'basecamp' ) ] + self::pickup_datetime_options(),
		];

		return $fields;
	}

	/**
	 * Remember pickup selection during order-review AJAX updates.
	 *
	 * @param string $post_data Serialized checkout data.
	 */
	public static function remember_pickup_datetime( string $post_data ): void {
		parse_str( $post_data, $data );
		$raw_value = $data['shipping_pickup_datetime'] ?? '';
		$value     = is_string( $raw_value ) ? sanitize_text_field( $raw_value ) : '';

		if ( \array_key_exists( $value, self::pickup_datetime_options() ) ) {
			WC()->session->set( 'dish_pickup_datetime', $value );
		} else {
			WC()->session->__unset( 'dish_pickup_datetime' );
		}
	}

	/**
	 * Validate the selected pickup slot server-side.
	 */
	public static function validate_pickup_datetime(): void {
		$raw_value = $_POST['shipping_pickup_datetime'] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$value     = is_string( $raw_value ) ? sanitize_text_field( (string) wp_unslash( $raw_value ) ) : '';

		if ( ! \array_key_exists( $value, self::pickup_datetime_options() ) ) {
			wc_add_notice( __( 'Please select an available pickup date and time.', 'basecamp' ), 'error' );
		}
	}

	/**
	 * Persist the pickup slot on the WooCommerce order.
	 *
	 * @param \WC_Order $order Order being created.
	 * @param array     $data  Checkout data.
	 */
	public static function save_pickup_datetime( \WC_Order $order, array $data ): void {
		$raw_value = $_POST['shipping_pickup_datetime'] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$value     = is_string( $raw_value ) ? sanitize_text_field( (string) wp_unslash( $raw_value ) ) : '';

		if ( \array_key_exists( $value, self::pickup_datetime_options() ) ) {
			$order->update_meta_data( '_dish_pickup_datetime', $value );
		}
	}

	/**
	 * Show the selected pickup slot in the checkout shipping row.
	 *
	 * @param string             $label  Shipping method label.
	 * @param \WC_Shipping_Rate $method Shipping method.
	 * @return string
	 */
	public static function show_pickup_datetime( string $label, $method ): string {
		if ( ! is_checkout() ) {
			return $label;
		}

		$options = self::pickup_datetime_options();
		$value   = (string) WC()->session->get( 'dish_pickup_datetime', '' );

		if ( ! isset( $options[ $value ] ) ) {
			return $label;
		}

		return $label . ' — ' . esc_html( $options[ $value ] );
	}

	/**
	 * Format a stored pickup slot for order output.
	 *
	 * @param \WC_Order $order WooCommerce order.
	 * @return string
	 */
	private static function pickup_datetime_label( \WC_Order $order ): string {
		$value = (string) $order->get_meta( '_dish_pickup_datetime' );
		$date  = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $value, wp_timezone() );

		return $date ? $date->format( 'D, M j — g:i A' ) : '';
	}

	/**
	 * Show pickup timing in the admin order screen.
	 *
	 * @param \WC_Order $order WooCommerce order.
	 */
	public static function show_pickup_datetime_admin( \WC_Order $order ): void {
		$label = self::pickup_datetime_label( $order );
		if ( $label ) {
			printf( '<p><strong>%s:</strong><br>%s</p>', esc_html__( 'Pickup date and time', 'basecamp' ), esc_html( $label ) );
		}
	}

	/**
	 * Include pickup timing in customer emails.
	 *
	 * @param \WC_Order $order         WooCommerce order.
	 * @param bool      $sent_to_admin Whether this email is for an administrator.
	 * @param bool      $plain_text    Whether this is a plain-text email.
	 */
	public static function show_pickup_datetime_email( \WC_Order $order, bool $sent_to_admin, bool $plain_text ): void {
		$label = self::pickup_datetime_label( $order );
		if ( ! $label ) {
			return;
		}

		if ( $plain_text ) {
			echo "\n" . esc_html__( 'Pickup date and time', 'basecamp' ) . ': ' . $label . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			return;
		}

		printf( '<p><strong>%s:</strong> %s</p>', esc_html__( 'Pickup date and time', 'basecamp' ), esc_html( $label ) );
	}

	/**
	 * Show pickup timing on the customer order details page.
	 *
	 * @param \WC_Order $order WooCommerce order.
	 */
	public static function show_pickup_datetime_customer( \WC_Order $order ): void {
		$label = self::pickup_datetime_label( $order );
		if ( $label ) {
			printf( '<p><strong>%s:</strong> %s</p>', esc_html__( 'Pickup date and time', 'basecamp' ), esc_html( $label ) );
		}
	}

	/**
	 * Normalize generated required/optional markers to the site's form classes.
	 *
	 * @param string $field Rendered field markup.
	 * @param string $key   Field key.
	 * @param array  $args  Field arguments.
	 * @param mixed  $value Current field value.
	 * @return string
	 */
	public static function checkout_field_markup( string $field, string $key, array $args, $value ): string {
		if ( ! is_checkout() ) {
			return $field;
		}

		return str_replace(
			[ 'class="required"', 'class="optional"' ],
			[ 'class="required form--required"', 'class="optional form--optional"' ],
			$field
		);
	}

	/**
	 * Add theme form classes to generated classic checkout fields.
	 *
	 * @param array  $args  Form field arguments.
	 * @param string $key   Field key.
	 * @param mixed  $value Current field value.
	 * @return array
	 */
	public static function checkout_field_classes( array $args, string $key, $value ): array {
		if ( ! is_checkout() ) {
			return $args;
		}

		$args['class'][]       = 'form--row';
		$args['label_class'][] = 'form--label';

		switch ( $args['type'] ) {
			case 'select':
			case 'country':
			case 'state':
				$args['input_class'][] = 'form--select';
				break;
			case 'textarea':
				$args['input_class'][] = 'form--textarea';
				break;
			case 'checkbox':
				$args['label_class'][] = 'form--label--checkbox';
				break;
			case 'hidden':
				break;
			default:
				$args['input_class'][] = 'form--input';
				break;
		}

		return $args;
	}

	// =============================================================================
	// Add further WooCommerce hooks below.
	// Common extension points:
	//
	//   - woocommerce_before_main_content  / woocommerce_after_main_content
	//   - woocommerce_shop_loop_item_title
	//   - woocommerce_single_product_summary
	//   - woocommerce_checkout_fields       (filter)
	//
	// Remove default WooCommerce styles:
	//   add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );
	// =============================================================================
}

/**
 * WooCommerce title extension for Basecamp's TitleManager.
 */
final class WooCommerceTitle {
	public static function maybe_title( $title ) {
		if ( ! function_exists( 'is_woocommerce' ) ) {
			return null;
		}

		if ( ! is_woocommerce() && ! ( function_exists( 'is_cart' ) && is_cart() ) && ! ( function_exists( 'is_checkout' ) && is_checkout() ) ) {
			return null;
		}

		$site = get_bloginfo( 'name' );

		if ( function_exists( 'is_product' ) && is_product() ) {
			return get_the_title() . ' - Shop - ' . $site;
		}

		if ( ( function_exists( 'is_product_category' ) && is_product_category() ) || ( function_exists( 'is_product_tag' ) && is_product_tag() ) ) {
			$term = get_queried_object();
			if ( $term instanceof \WP_Term ) {
				return $term->name . ' - Shop - ' . $site;
			}
		}

		if ( function_exists( 'is_shop' ) && is_shop() ) {
			$shop_id = (int) wc_get_page_id( 'shop' );
			$title_text = $shop_id > 0 ? get_the_title( $shop_id ) : __( 'Shop', 'woocommerce' );
			return $title_text . ' - ' . $site;
		}

		if ( function_exists( 'is_cart' ) && is_cart() ) {
			return __( 'Cart', 'woocommerce' ) . ' - ' . $site;
		}

		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			return __( 'Checkout', 'woocommerce' ) . ' - ' . $site;
		}

		return null;
	}
}

WooCommerceIntegration::init();
