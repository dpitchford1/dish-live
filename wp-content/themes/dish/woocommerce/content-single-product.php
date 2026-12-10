<?php
/**
 * The template for displaying product content in the single-product.php template
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/content-single-product.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.6.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! $product instanceof \WC_Product ) {
	return;
}

wc_print_notices();

if ( post_password_required() ) {
	echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_the_password_form() returns WordPress-generated form markup.
	return;
}

$description = (string) $product->get_description();
$has_details = $product->has_attributes() || $product->has_weight() || $product->has_dimensions();
$upsell_ids  = $product->get_upsell_ids();
$upsells     = array();

if ( $upsell_ids ) {
	_prime_post_caches( $upsell_ids );
	$upsells = wc_products_array_orderby(
		array_filter( array_map( 'wc_get_product', $upsell_ids ), 'wc_products_array_filter_visible' ),
		'rand',
		'desc'
	);
	_prime_post_caches( array_filter( array_map( static fn( $upsell ) => (int) $upsell->get_image_id(), $upsells ) ) );
}

$related_products    = array();
$related_product_ids = wc_get_related_products( $product->get_id(), 4, $upsell_ids );

if ( $related_product_ids ) {
	_prime_post_caches( $related_product_ids );
	$related_products = wc_products_array_orderby(
		array_filter( array_map( 'wc_get_product', $related_product_ids ), 'wc_products_array_filter_visible' ),
		'rand',
		'desc'
	);
	_prime_post_caches( array_filter( array_map( static fn( $related_product ) => (int) $related_product->get_image_id(), $related_products ) ) );
}
?>
<article id="product-<?php echo esc_attr( $product->get_id() ); ?>" <?php wc_product_class( 'product', $product ); ?>>
	<div class="product__main">
		<div class="product__gallery">
			<div class="product__sale-flash">
				<?php wc_get_template( 'single-product/sale-flash.php' ); ?>
			</div>
			<div class="product__images">
				<?php wc_get_template( 'single-product/product-image.php' ); ?>
			</div>
		</div>

		<div class="product__summary summary entry-summary">
			<div class="product__price">
				<?php wc_get_template( 'single-product/price.php' ); ?>
			</div>
			<div class="product__short-description">
				<?php wc_get_template( 'single-product/short-description.php' ); ?>
			</div>
			<div class="product__add-to-cart">
				<?php
				switch ( $product->get_type() ) {
					case 'grouped':
						woocommerce_grouped_add_to_cart();
						break;
					case 'variable':
						woocommerce_variable_add_to_cart();
						break;
					case 'external':
						woocommerce_external_add_to_cart();
						break;
					case 'simple':
						wc_get_template( 'single-product/add-to-cart/simple.php' );
						break;
				}
				?>
			</div>
			<div class="product__meta">
				<?php wc_get_template( 'single-product/meta.php' ); ?>
			</div>
		</div>
	</div>

	<?php if ( $description || $has_details ) : ?>
		<div class="product__details">
			<?php if ( $description ) : ?>
				<section class="product__description">
					<?php wc_get_template( 'single-product/tabs/description.php' ); ?>
				</section>
			<?php endif; ?>

			<?php if ( $has_details ) : ?>
				<section class="product__additional-information">
					<?php wc_get_template( 'single-product/tabs/additional-information.php' ); ?>
				</section>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="product__upsells">
		<?php
		wc_set_loop_prop( 'name', 'up-sells' );
		wc_set_loop_prop( 'columns', 4 );
		wc_get_template(
			'single-product/up-sells.php',
			array(
				'upsells'        => $upsells,
				'posts_per_page' => -1,
				'orderby'        => 'rand',
				'columns'        => 4,
			)
		);
		?>
	</div>

	<div class="product__related">
		<?php
		wc_set_loop_prop( 'name', 'related' );
		wc_set_loop_prop( 'columns', 4 );
		wc_get_template( 'single-product/related.php', array( 'related_products' => $related_products ) );
		?>
	</div>
</article>
<?php
if ( isset( WC()->structured_data ) ) {
	WC()->structured_data->generate_product_data( $product );
}
?>
