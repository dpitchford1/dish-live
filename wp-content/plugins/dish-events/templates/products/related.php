<?php
/**
 * Recommended WooCommerce products for a dated class.
 *
 * Expects $related_products (WC_Product[]) and $display_class (WP_Post|null).
 *
 * @package Dish\Events\Templates
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) || empty( $related_products ) ) {
	return;
}
?>
<section class="dish-related-products" aria-labelledby="dish-related-products-heading">
	<h2 id="dish-related-products-heading" class="dish-related-products__heading section-heading sizes-lg">
		<?php esc_html_e( 'Recommended for This Class', 'dish-events' ); ?>
	</h2>
	<div class="dish-related-products__grid grid-general grid--3col">
		<?php foreach ( $related_products as $product ) : ?>
			<article class="dish-related-product cards full--card">
				<a href="<?php echo esc_url( $product->get_permalink() ); ?>" class="dish-related-product__image card--img" tabindex="-1" aria-hidden="true">
					<?php echo wp_kses_post( $product->get_image( 'basecamp-img-sm', [ 'class' => 'card__img', 'loading' => 'lazy' ] ) ); ?>
				</a>
				<div class="dish-related-product__body card--body">
					<h3 class="dish-related-product__title card-title sizes-sm">
						<a href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
					</h3>
					<?php if ( $product->get_short_description() ) : ?>
						<div class="dish-related-product__excerpt"><?php echo wp_kses_post( wpautop( $product->get_short_description() ) ); ?></div>
					<?php endif; ?>
					<div class="dish-related-product__price card--meta"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>
					<div class="dish-related-product__actions card--actions">
						<a href="<?php echo esc_url( $product->get_permalink() ); ?>" class="button button--secondary"><?php esc_html_e( 'View Product', 'dish-events' ); ?></a>
						<a href="<?php echo esc_url( $product->add_to_cart_url() ); ?>" class="button button--primary add_to_cart_button ajax_add_to_cart product_type_simple" data-product_id="<?php echo esc_attr( (string) $product->get_id() ); ?>" data-quantity="1" rel="nofollow"><?php esc_html_e( 'Add to Cart', 'dish-events' ); ?></a>
					</div>
				</div>
			</article>
		<?php endforeach; ?>
	</div>
</section>
