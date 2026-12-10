<?php
/**
 * Content wrappers
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/global/wrapper-start.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see         https://woocommerce.com/document/template-structure/
 * @package     WooCommerce\Templates
 * @version     3.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$classes = [ 'main--content', 'fluid-content', 'woocommerce-main' ];

if ( is_product() ) {
	$classes[] = 'woocommerce-main--product';
} elseif ( is_product_taxonomy() ) {
	$classes[] = 'woocommerce-main--taxonomy';
} elseif ( is_shop() ) {
	$classes[] = 'woocommerce-main--shop';
} else {
	$classes[] = 'woocommerce-main--archive';
}

$classes = array_map( 'sanitize_html_class', $classes );
$classes = apply_filters( 'basecamp_woocommerce_main_classes', $classes );

echo '<main id="main-content" class="' . esc_attr( implode( ' ', $classes ) ) . '">';
