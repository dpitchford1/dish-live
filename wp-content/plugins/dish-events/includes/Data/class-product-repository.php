<?php
/**
 * WooCommerce product relationships for class instances.
 *
 * @package Dish\Events\Data
 */

declare( strict_types=1 );

namespace Dish\Events\Data;

/**
 * Read products associated with a dish_class.
 */
final class ProductRepository {

	/**
	 * @return int[]
	 */
	public static function get_related_ids( int $class_id ): array {
		$raw = get_post_meta( $class_id, 'dish_related_product_ids', true );
		$ids = json_decode( (string) $raw, true );

		return \is_array( $ids )
			? array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) )
			: [];
	}

	/**
	 * @return \WC_Product[]
	 */
	public static function get_related_products( int $class_id ): array {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return [];
		}

		$products          = [];
		$booking_product_id = (int) get_option( 'dish_wc_booking_product_id', 0 );
		foreach ( self::get_related_ids( $class_id ) as $product_id ) {
			if ( $product_id === $booking_product_id ) {
				continue;
			}
			$product = wc_get_product( $product_id );
			if (
				$product instanceof \WC_Product
				&& $product->is_type( 'simple' )
				&& $product->is_visible()
				&& $product->is_purchasable()
				&& $product->is_in_stock()
			) {
				$products[] = $product;
			}
		}

		return $products;
	}
}
