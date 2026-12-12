<?php
/**
 * Product attributes
 *
 * Used by list_attributes() in the products class.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/single-product/product-attributes.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.3.0
 */

defined( 'ABSPATH' ) || exit;

if ( $product instanceof \WC_Product_Variable ) {
	$variation_products = array_filter( array_map( 'wc_get_product', $product->get_children() ) );

	if ( ! isset( $product_attributes['weight'] ) && array_filter( array_map( static fn( $variation ) => $variation->get_weight(), $variation_products ) ) ) {
		$product_attributes['weight'] = array(
			'label' => __( 'Weight', 'woocommerce' ),
			'value' => __( 'Select an option', 'woocommerce' ),
		);
	}

	if (
		! isset( $product_attributes['dimensions'] )
		&& apply_filters( 'wc_product_enable_dimensions_display', true )
		&& array_filter( array_map( static fn( $variation ) => implode( '', $variation->get_dimensions( false ) ), $variation_products ) )
	) {
		$product_attributes['dimensions'] = array(
			'label' => __( 'Dimensions', 'woocommerce' ),
			'value' => __( 'Select an option', 'woocommerce' ),
		);
	}
}

if ( ! $product_attributes ) {
	return;
}
?>
<?php foreach ( $product_attributes as $product_attribute_key => $product_attribute ) : ?>
    <dl class="is--flex-list woocommerce-product-attributes-item woocommerce-product-attributes-item--<?php echo esc_attr( $product_attribute_key ); ?>">
        <dt class="woocommerce-product-attributes-item__label"><?php echo wp_kses_post( $product_attribute['label'] ); ?>: </dt>
        <dd class="woocommerce-product-attributes-item__value"><?php echo wp_kses_post( $product_attribute['value'] ); ?></dd>
    </dl>
<?php endforeach; ?>
