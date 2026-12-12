<?php
/**
 * The Template for displaying product archives, including the main shop page which is a post type archive
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/archive-product.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 8.6.0
 */

defined( 'ABSPATH' ) || exit;

get_header( 'shop' );

$hero_title    = woocommerce_page_title( false );
$hero_image_id = 0;

if ( is_shop() ) {
	$hero_image_id = get_post_thumbnail_id( wc_get_page_id( 'shop' ) );
} elseif ( is_product_taxonomy() ) {
	$term = get_queried_object();
	if ( $term instanceof \WP_Term ) {
		$hero_image_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	}
}
?>

<?php /* ── Hero ─────────────────────────────────────────── */ ?>
<section class="global--hero">
<?php if ( $hero_image_id ) : ?>
    <?php Basecamp_Frontend::picture( $hero_image_id, [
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
                <h1 class="hero-heading hero-heading--lg"><?php echo esc_html( $hero_title ); ?></h1>
            </div>
           </div>
        </div>
    </div>
</section>

<?php /* ── Category menu ─────────────────────────────────────── */ ?>
<?php
$current_category_id = is_product_category() ? (int) get_queried_object_id() : 0;
$current_category    = $current_category_id ? get_queried_object() : null;
$nav_parent_id       = $current_category instanceof \WP_Term ? (int) $current_category->parent : 0;
$product_categories  = woocommerce_get_product_subcategories( $nav_parent_id );

if ( ! empty( $product_categories ) ) :
	?>
	<nav class="product-categories subnav--global fluid-content" aria-label="<?php esc_attr_e( 'Product categories', 'basecamp' ); ?>">
        <input type="checkbox" id="dropdown" class="subnav--checkbox" />
        <label for="dropdown" class="dropdown-btn">
            <span>Shop For:</span>
            <span class="arrow"></span>
        </label>
        <span class="filter-label">Shop For: </span>
		<ul class="subnav--menu"></ul>
		<ul class="subnav--menu">
			<?php if ( is_product_category() ) : ?>
				<li>
					<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'All products', 'basecamp' ); ?></a>
				</li>
			<?php endif; ?>
			<?php foreach ( $product_categories as $product_category ) : ?>
				<?php $category_link = get_term_link( $product_category ); ?>
				<?php if ( is_wp_error( $category_link ) ) continue; ?>
				<li>
					<a href="<?php echo esc_url( $category_link ); ?>"<?php echo is_product_category( $product_category->slug ) ? ' class="menu--selected" aria-current="page"' : ''; ?>><?php echo esc_html( $product_category->name ); ?></a>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>
<?php endif; ?>


<?php /* ── Main Content ───────────────────────────────────── */ ?>
<main id="main-content" class="main--content fluid-content">

<?php
if ( is_shop() ) {
	$archive_content = get_post_field( 'post_content', wc_get_page_id( 'shop' ) );
} else {
	$archive_content = term_description();
}
?>

<?php if ( $archive_content ) : ?>
    <section class="content-region">
        <article class="entry--content text--centered entry--blurb">
            <?php echo wp_kses_post( apply_filters( 'the_content', $archive_content ) ); ?>
        </article>
    </section>
    <?php the_subnav(); ?>
<?php endif; ?>

<?php
if ( WC() && WC()->structured_data instanceof \WC_Structured_Data ) {
	WC()->structured_data->generate_website_data();
}

woocommerce_output_all_notices();

if ( is_product_taxonomy() ) {
	$current_term = get_queried_object();
	$categories   = $current_term instanceof \WP_Term ? [ $current_term ] : [];
} else {
	$categories = get_terms( [
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'parent'     => 0,
		'orderby'    => 'menu_order',
		'order'      => 'ASC',
	] );
	if ( is_wp_error( $categories ) ) {
		$categories = [];
	}
}

$original_post = $GLOBALS['post'] ?? null;

if ( empty( $categories ) ) :
	wc_get_template( 'loop/no-products-found.php' );
else :
	foreach ( $categories as $category ) :
		$category_products = wc_get_products( [
			'category'   => $category->slug,
			'status'     => 'publish',
			'visibility' => 'visible',
			'limit'      => -1,
			'orderby'    => 'menu_order',
			'order'      => 'ASC',
		] );

		if ( empty( $category_products ) ) {
			continue;
		}
		?>
		<section class="content-wrapper" id="product-category-<?php echo esc_attr( $category->slug ); ?>">

            <h2 class="section-heading sizes-lg"><?php echo esc_html( $category->name ); ?></h2>
            <?php if ( ! empty( $category->description ) ) : ?>
                <?php echo wp_kses_post( wpautop( $category->description ) ); ?>
            <?php endif; ?>

			<div class="products grid-general grid--4col">
				<?php
				wc_setup_loop( [
					'name'         => 'product-category-' . $category->slug,
					'columns'      => 4,
					'is_shortcode' => true,
					'is_paginated' => false,
					'total'        => count( $category_products ),
					'total_pages'  => 1,
					'per_page'     => count( $category_products ),
				] );

				foreach ( $category_products as $category_product ) {
					$post = get_post( $category_product->get_id() );
					setup_postdata( $post );
					wc_setup_product_data( $post );

					do_action( 'woocommerce_shop_loop' );
					wc_get_template_part( 'content', 'product' );
				}

				wc_reset_loop();
				?>
			</div>
		</section>
	<?php endforeach; ?>
<?php endif;

if ( $original_post instanceof \WP_Post ) {
	setup_postdata( $original_post );
} else {
	wp_reset_postdata();
}
?>
</main>

<?php get_footer( 'shop' ); ?>
