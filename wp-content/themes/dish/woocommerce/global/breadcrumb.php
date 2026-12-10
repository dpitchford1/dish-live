<?php
/**
 * Shop breadcrumb
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/global/breadcrumb.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see         https://woocommerce.com/document/template-structure/
 * @package     WooCommerce\Templates
 * @version     2.3.0
 * @see         woocommerce_breadcrumb()
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$site_home = untrailingslashit( home_url( '/' ) );
$breadcrumb = array_values(
	array_filter(
		$breadcrumb,
		static function ( array $crumb ) use ( $site_home ): bool {
			$url = ! empty( $crumb[1] ) ? untrailingslashit( $crumb[1] ) : '';
			return '' === $url || $url !== $site_home;
		}
	)
);

$crumbs = array_map(
	static function ( array $crumb ): array {
		return [
			'url'   => ! empty( $crumb[1] ) ? $crumb[1] : null,
			'label' => $crumb[0],
		];
	},
	$breadcrumb
);
?>

<!-- <div class="fluid-content breadcrumb"> -->
	<?php dish_the_breadcrumb( $crumbs ); ?>
<!-- </div> -->
 

