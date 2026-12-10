<?php
/**
 * The template for displaying product content within loops
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/content-product.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

// Check if the product is a valid WooCommerce product and ensure its visibility before proceeding.
if ( ! is_a( $product, WC_Product::class ) || ! $product->is_visible() ) {
	return;
}
$product_link = $product->get_permalink();
$image_id     = $product->get_image_id();

$can_add_to_cart = $product->is_purchasable() && $product->is_in_stock();
$supports_ajax  = $can_add_to_cart && $product->supports( 'ajax_add_to_cart' );

$button_classes = [
	'button',
	'button--primary',
	'product_type_' . $product->get_type(),
];

if ( $can_add_to_cart ) {
	$button_classes[] = 'add_to_cart_button';
}

if ( $supports_ajax ) {
	$button_classes[] = 'ajax_add_to_cart';
}

$button_classes = implode( ' ', array_filter( $button_classes ) );
$rating         = (float) $product->get_average_rating();
$price_html     = $product->get_price_html();
$cart_url       = $product->add_to_cart_url();
$stock_status   = $product->get_stock_status();
$stock_quantity = $product->get_manage_stock() ? $product->get_stock_quantity() : null;
$stock_label    = __( 'In stock', 'woocommerce' );
$stock_modifier = 'in-stock';

if ( 'outofstock' === $stock_status ) {
	$stock_label    = __( 'Out of stock', 'woocommerce' );
	$stock_modifier = 'out-of-stock';
} elseif ( 'onbackorder' === $stock_status ) {
	$stock_label    = __( 'Available on backorder', 'woocommerce' );
	$stock_modifier = 'on-backorder';
} elseif ( null !== $stock_quantity && $stock_quantity <= wc_get_low_stock_amount( $product ) ) {
	/* translators: %s: number of items left in stock. */
	$stock_label = sprintf( __( 'Low stock, %s left', 'basecamp' ), wc_format_stock_quantity_for_display( $stock_quantity, $product ) );
	$stock_modifier = 'low-stock';
}
?>
<section class="content-wrapper">
<article <?php // wc_product_class( 'card', $product ); ?> class="full--card">
	<a href="<?php echo esc_url( $product_link ); ?>" class="card--img">
		<?php if ( $product->is_on_sale() ) : ?>
			<span class="onsale"><?php esc_html_e( 'Sale!', 'woocommerce' ); ?></span>
		<?php endif; ?>

		<?php if ( $image_id ) : ?>
            <?php echo wp_get_attachment_image(  $image_id, 'basecamp-img-sq-md', false, [ 'class' => 'card__img', 'loading' => 'lazy' ] ); ?>
		<?php else : ?>
			<?php echo wc_placeholder_img( 'woocommerce_thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WooCommerce. ?>
		<?php endif; ?>
		<?php if ( wc_review_ratings_enabled() && $rating > 0 ) : ?>
			<div class="star-rating" role="img" aria-label="<?php echo esc_attr( sprintf( __( 'Rated %s out of 5', 'woocommerce' ), $rating ) ); ?>">
				<span style="width: <?php echo esc_attr( (string) ( ( $rating / 5 ) * 100 ) ); ?>%">
					<?php
					/* translators: %s: product rating. */
					printf( esc_html__( 'Rated %s out of 5', 'woocommerce' ), '<strong class="rating">' . esc_html( (string) $rating ) . '</strong>' );
					?>
				</span>
			</div>
		<?php endif; ?>
	</a>
    <div class="card--body">
        <div class="product-card--meta">
            <?php if ( $price_html ) : ?>
                <span class="price"><?php echo wp_kses_post( $price_html ); ?></span>
            <?php endif; ?>
            <span class="stock stock--<?php echo esc_attr( $stock_modifier ); ?>">
                <?php echo esc_html( $stock_label ); ?>
            </span>
        </div>
        <h3 class="content--title"><a href="<?php echo esc_url( $product_link ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h3>
        <?php if ( 'featured_products' !== wc_get_loop_prop( 'name' ) ) : ?>
            <p class="card--excerpt"><?php echo esc_html( $product->get_short_description() ); ?></p>
        <?php endif; ?>
        <div class="product-card--actions">
        <a href="<?php echo esc_url( $cart_url ); ?>"
            class="<?php echo esc_attr( $button_classes ); ?>"
            data-quantity="1"
            data-product_id="<?php echo esc_attr( (string) $product->get_id() ); ?>"
            data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
            aria-label="<?php echo esc_attr( wp_strip_all_tags( $product->add_to_cart_description() ) ); ?>"
            aria-describedby="woocommerce_loop_add_to_cart_link_describedby_<?php echo esc_attr( (string) $product->get_id() ); ?>"
            <?php if ( $cart_url !== $product_link ) : ?>rel="nofollow"<?php endif; ?>
            <?php if ( $supports_ajax && 'yes' === get_option( 'woocommerce_enable_ajax_add_to_cart' ) && 'yes' !== get_option( 'woocommerce_cart_redirect_after_add' ) ) : ?>role="button"<?php endif; ?>
            <?php if ( $product instanceof WC_Product_Simple ) : ?>data-success_message="<?php echo esc_attr( $product->add_to_cart_success_message() ); ?>"<?php endif; ?>
        >
            <?php echo esc_html( $product->add_to_cart_text() ); ?>
        </a>
        </div> <!-- .product-card--actions -->
    </div> <!-- .product-card--details -->
	<span id="woocommerce_loop_add_to_cart_link_describedby_<?php echo esc_attr( (string) $product->get_id() ); ?>" class="screen-reader-text">
		<?php echo esc_html( $product->add_to_cart_aria_describedby() ); ?>
	</span>
</article>
</section>