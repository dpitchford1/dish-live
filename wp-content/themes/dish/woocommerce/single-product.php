<?php
/**
 * The Template for displaying all single products
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/single-product.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see         https://woocommerce.com/document/template-structure/
 * @package     WooCommerce\Templates
 * @version     1.6.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header( 'shop' );

while ( have_posts() ) :
	the_post();

	$product_id       = get_the_ID();
	$product_title    = get_the_title();
	$product_image_id = get_post_thumbnail_id( $product_id );
	?>

	<?php /* ── Hero ─────────────────────────────────────────── */ ?>
	<section class="global--hero">
		<?php if ( $product_image_id ) : ?>
			<?php Basecamp_Frontend::picture( $product_image_id, [
				'landscape_size' => 'basecamp-img-xl',
				'loading'        => 'eager',
				'fetchpriority'  => 'high',
				'img_class'      => 'hero--img size-basecamp-img-xl',
			] ); ?>
		<?php endif; ?>
		<div class="hero--wrapper">
			<div class="hero--text-block">
				<div class="hero--cta">
					<div class="hero--content">
						<h1 class="hero--heading"><?php echo esc_html( $product_title ); ?></h1>
					</div>
				</div>
			</div>
		</div>
	</section>

	<?php /* ── Breadcrumb ─────────────────────────────────────── */ ?>
	<div class="fluid-content breadcrumb">
		<?php woocommerce_breadcrumb(); ?>
	</div>

	<?php /* ── Main Content ───────────────────────────────────── */ ?>
	<main id="main-content" class="main--content fluid-content woocommerce-main woocommerce-main--product">
        <h2 class="product-title"><?php echo esc_html( $product_title ); ?></h2>


		<?php
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_title', 5 );
		wc_get_template_part( 'content', 'single-product' );
		?>
	</main>

<?php endwhile; ?>

<?php get_footer( 'shop' );
