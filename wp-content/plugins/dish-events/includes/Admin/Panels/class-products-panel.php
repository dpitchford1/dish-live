<?php
/**
 * WooCommerce product recommendations for a class instance.
 *
 * @package Dish\Events\Admin\Panels
 */

declare( strict_types=1 );

namespace Dish\Events\Admin\Panels;

/**
 * Render and save the class Products panel.
 */
final class ProductsPanel {

	/**
	 * @param array<string,mixed> $meta
	 */
	public function render( array $meta ): void {
		$selected_ids = \is_array( $meta['dish_related_product_ids'] ?? null )
			? array_map( 'absint', $meta['dish_related_product_ids'] )
			: [];

		$booking_product_id = (int) get_option( 'dish_wc_booking_product_id', 0 );
		$products = class_exists( 'WooCommerce' )
			? wc_get_products( [
				'status'  => 'publish',
				'limit'   => -1,
				'orderby' => 'title',
				'order'   => 'ASC',
				'return'  => 'objects',
			] )
			: [];
		?>
		<div class="dish-metabox__panel" data-panel="products" hidden>
			<?php if ( ! class_exists( 'WooCommerce' ) ) : ?>
				<p class="description"><?php esc_html_e( 'Activate WooCommerce to associate products with this class.', 'dish-events' ); ?></p>
			<?php elseif ( empty( $products ) ) : ?>
				<p class="description"><?php esc_html_e( 'No published WooCommerce products were found.', 'dish-events' ); ?></p>
			<?php else : ?>
				<label for="dish_related_product_ids"><?php esc_html_e( 'Recommended products', 'dish-events' ); ?></label>
				<select name="dish_related_product_ids[]" id="dish_related_product_ids" multiple size="12" style="width:100%;max-width:48rem;min-height:14rem;">
					<?php foreach ( $products as $product ) : ?>
						<?php if ( $product instanceof \WC_Product && $product->is_type( 'simple' ) && $product->is_visible() && $product->is_purchasable() && $product->get_id() !== $booking_product_id ) : ?>
							<option value="<?php echo esc_attr( (string) $product->get_id() ); ?>" <?php selected( \in_array( $product->get_id(), $selected_ids, true ) ); ?>>
								<?php echo esc_html( $product->get_name() . ' — #' . $product->get_id() . ( $product->get_sku() ? ' / ' . $product->get_sku() : '' ) ); ?>
							</option>
						<?php endif; ?>
					<?php endforeach; ?>
				</select>
				<p class="description"><?php esc_html_e( 'Hold Ctrl or Command to select multiple products. These recommendations apply only to this class occurrence.', 'dish-events' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * @param int $post_id
	 */
	public function save( int $post_id ): void {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return;
		}

		$raw_ids = isset( $_POST['dish_related_product_ids'] ) && \is_array( $_POST['dish_related_product_ids'] )
			? $_POST['dish_related_product_ids']
			: [];
		$product_ids       = [];
		$booking_product_id = (int) get_option( 'dish_wc_booking_product_id', 0 );

		foreach ( array_map( 'absint', $raw_ids ) as $product_id ) {
			if ( $product_id === $booking_product_id ) {
				continue;
			}
			$product = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : false;
			if (
				$product instanceof \WC_Product
				&& $product->is_type( 'simple' )
				&& $product->is_visible()
				&& $product->is_purchasable()
			) {
				$product_ids[] = $product_id;
			}
		}

		\Dish\Events\Data\MetaRepository::set( $post_id, 'dish_related_product_ids', wp_json_encode( array_values( array_unique( $product_ids ) ) ) );
	}
}
