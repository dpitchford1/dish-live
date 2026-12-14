<?php
/**
 * WooCommerce integration bootstrap for Basecamp.
 *
 * Loads focused storefront, checkout, and SEO modules only when WooCommerce is
 * active. The modules contain no commerce state and register only their own
 * hooks, keeping functions.php as the single theme bootstrap.
 *
 * @package basecamp
 */

declare( strict_types=1 );

namespace Basecamp\Ecommerce;

if ( ! \defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-woocommerce-storefront.php';
require_once __DIR__ . '/class-woocommerce-checkout.php';
require_once __DIR__ . '/class-woocommerce-seo.php';

final class WooCommerceIntegration {

	public static function init(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		WooCommerceStorefront::init();
		WooCommerceCheckout::init();
		WooCommerceSeo::init();
	}
}

WooCommerceIntegration::init();
