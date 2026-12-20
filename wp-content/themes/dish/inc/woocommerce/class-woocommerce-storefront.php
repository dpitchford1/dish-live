<?php
/**
 * WooCommerce storefront and asset integration.
 *
 * @package basecamp
 */

declare( strict_types=1 );

namespace Basecamp\Ecommerce;

if ( ! \defined( 'ABSPATH' ) ) {
	exit;
}

final class WooCommerceStorefront {

	public static function init(): void {
		add_action( 'after_setup_theme', [ __CLASS__, 'setup' ] );
		add_action( 'init', [ __CLASS__, 'setup_layout' ] );
		add_filter( 'wp_nav_menu_items', [ __CLASS__, 'append_cart_link' ], 10, 2 );
		add_filter( 'woocommerce_add_to_cart_fragments', [ __CLASS__, 'cart_link_fragment' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_cart_fragments' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_product_gallery_assets' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_product_button_classes' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'remove_unused_frontend_scripts' ], 20 );
		add_filter( 'woocommerce_loop_add_to_cart_link', [ __CLASS__, 'enqueue_product_button_classes_from_loop' ], 10, 3 );
		add_filter( 'basecamp_menu_is_selected', [ __CLASS__, 'menu_is_selected' ], 10, 4 );
		add_filter( 'do_shortcode_tag', [ __CLASS__, 'remove_shortcode_wrapper' ], 10, 4 );
		add_filter( 'woocommerce_form_field_args', [ __CLASS__, 'checkout_field_classes' ], 10, 3 );
		add_filter( 'woocommerce_form_field', [ __CLASS__, 'checkout_field_markup' ], 10, 4 );
	}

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
	}

	public static function setup_layout(): void {
		remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
	}

	public static function append_cart_link( string $items, \stdClass $args ): string {
		if ( 'utility' !== (string) ( $args->theme_location ?? '' ) ) {
			return $items;
		}

		return $items . '<li class="menu-item menu-item--cart">' . self::cart_link_markup() . '</li>';
	}

	/**
	 * Update the utility cart count after AJAX add-to-cart requests.
	 *
	 * @param array<string, string> $fragments Existing WooCommerce cart fragments.
	 * @return array<string, string>
	 */
	public static function cart_link_fragment( array $fragments ): array {
		$fragments['.dish-cart-link'] = self::cart_link_markup();
		return $fragments;
	}

	private static function cart_link_markup(): string {
		$count = function_exists( 'WC' ) && WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;

		return sprintf(
			'<a class="dish-cart-link%s has--icon ico--cart" href="%s" aria-label="%s">%s</a>',
			( function_exists( 'is_cart' ) && is_cart() ) ? ' menu--selected' : '',
			esc_url( wc_get_cart_url() ),
			esc_attr( sprintf( _n( 'View cart, %s item', 'View cart, %s items', $count, 'basecamp' ), number_format_i18n( $count ) ) ),
			sprintf( esc_html__( 'Cart (%s)', 'basecamp' ), '<span class="dish-cart-count">' . esc_html( number_format_i18n( $count ) ) . '</span>' )
		);
	}

	public static function menu_is_selected( bool $is_active, $item, $args, int $depth ): bool {
		unset( $args, $depth );

		if ( $is_active || ! $item instanceof \WP_Post || ! function_exists( 'is_woocommerce' ) || ! is_woocommerce() ) {
			return $is_active;
		}

		$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';
		$shop_id  = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;

		if ( $shop_id > 0 && 'page' === (string) $item->object && $shop_id === (int) $item->object_id ) {
			return true;
		}

		if ( empty( $shop_url ) || empty( $item->url ) ) {
			return false;
		}

		return self::normalize_menu_url( $shop_url ) === self::normalize_menu_url( (string) $item->url );
	}

	private static function normalize_menu_url( string $url ): string {
		$url = (string) preg_replace( '/[?#].*$/', '', $url );
		return $url ? untrailingslashit( $url ) : '';
	}

	public static function remove_shortcode_wrapper( string $output, string $tag, array $attrs, array $matches ): string {
		unset( $attrs, $matches );

		if ( ! \in_array( $tag, [ 'featured_products', 'woocommerce_cart', 'woocommerce_checkout' ], true ) ) {
			return $output;
		}

		if ( ! preg_match( '/^\s*<div\b[^>]*>(.*)<\/div>\s*$/s', $output, $matched ) ) {
			return $output;
		}

		return trim( $matched[1] );
	}

	/**
	 * The utility menu is a site-wide cart-fragment consumer.
	 */
	public static function enqueue_cart_fragments(): void {
		wp_enqueue_script( 'wc-cart-fragments' );
	}

	public static function enqueue_product_gallery_assets(): void {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		// wp_enqueue_style( 'dish-swiper', site_url( '/assets/css/resources/swiper.min.css' ), [], '11.2.7' );
		wp_enqueue_script( 'dish-swiper', site_url( '/assets/js/resources/swiper.min.js' ), [], '11.2.7', true );
	}

	public static function enqueue_product_button_classes(): void {
		$is_woocommerce_page = function_exists( 'is_woocommerce' ) && is_woocommerce();
		$is_homepage         = is_front_page() || is_page_template( 'page-dish-home.php' );
		$is_class_page       = is_singular( 'dish_class_template' );

		if ( $is_woocommerce_page || $is_homepage || $is_class_page ) {
			self::enqueue_storefront_script();
		}
	}

	/**
	 * Ensure product shortcodes rendered outside standard WooCommerce pages get the enhancement script.
	 *
	 * @param string      $html    Add-to-cart link markup.
	 * @param \WC_Product $product Current product.
	 * @param array       $args    Link arguments.
	 * @return string
	 */
	public static function enqueue_product_button_classes_from_loop( string $html, $product, array $args ): string {
		unset( $product, $args );
		self::enqueue_storefront_script();
		return $html;
	}

	private static function enqueue_storefront_script(): void {
		$path = ABSPATH . 'assets/js/woocommerce/storefront.js';
		wp_enqueue_script(
			'basecamp-woocommerce-storefront',
			site_url( '/assets/js/woocommerce/storefront.js' ),
			[ 'wc-add-to-cart', 'wc-cart-fragments' ],
			file_exists( $path ) ? (string) filemtime( $path ) : '',
			true
		);
	}

	public static function remove_unused_frontend_scripts(): void {
		if ( function_exists( 'is_cart' ) && is_cart() ) {
			wp_dequeue_script( 'wc-password-strength-meter' );
			wp_dequeue_script( 'password-strength-meter' );
			wp_dequeue_script( 'zxcvbn-async' );
			wp_dequeue_script( 'selectWoo' );
			wp_dequeue_style( 'select2' );
		}
	}

	public static function checkout_field_markup( string $field, string $key, array $args, $value ): string {
		unset( $key, $args, $value );

		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return $field;
		}

		return str_replace(
			[ 'class="required"', 'class="optional"' ],
			[ 'class="required form--required"', 'class="optional form--optional"' ],
			$field
		);
	}

	public static function checkout_field_classes( array $args, string $key, $value ): array {
		unset( $key, $value );

		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return $args;
		}

		$args['class']       = array_values( array_unique( array_merge( (array) ( $args['class'] ?? [] ), [ 'form--row' ] ) ) );
		$args['label_class'] = array_values( array_unique( array_merge( (array) ( $args['label_class'] ?? [] ), [ 'form--label' ] ) ) );

		switch ( $args['type'] ?? 'text' ) {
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

		$args['input_class'] = array_values( array_unique( (array) ( $args['input_class'] ?? [] ) ) );
		$args['label_class'] = array_values( array_unique( $args['label_class'] ) );

		return $args;
	}
}
