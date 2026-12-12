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
                <div class="hero--content"><h1 class="hero-heading hero-heading--lg"><?php echo esc_html( $product_title ); ?></h1></div>
            </div>
        </div>
    </div>
</section>

<?php /* ── Category menu ─────────────────────────────────────── */ ?>
<?php
$product_category_ids = wc_get_product_cat_ids( $product_id );
$current_category     = null;

foreach ( $product_category_ids as $product_category_id ) {
	$category = get_term( (int) $product_category_id, 'product_cat' );
	if ( $category instanceof \WP_Term && 0 === (int) $category->parent ) {
		$current_category = $category;
		break;
	}
}

if ( ! $current_category instanceof \WP_Term && ! empty( $product_category_ids ) ) {
	$assigned_category = get_term( (int) $product_category_ids[0], 'product_cat' );
	if ( $assigned_category instanceof \WP_Term ) {
		$current_category = $assigned_category;
	}
}

$nav_parent_id      = $current_category instanceof \WP_Term ? (int) $current_category->parent : 0;
$product_categories = woocommerce_get_product_subcategories( $nav_parent_id );

if ( ! empty( $product_categories ) ) :
	?>
	<nav class="product-categories subnav--global fluid-content" aria-label="<?php esc_attr_e( 'Product categories', 'basecamp' ); ?>">
        <input type="checkbox" id="dropdown" class="subnav--checkbox" />
        <label for="dropdown" class="dropdown-btn">
            <span>Shop For:</span>
            <span class="arrow"></span>
        </label>
        <span class="filter-label">Shop For: </span>
		<ul class="subnav--menu">
			<li>
				<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'All products', 'basecamp' ); ?></a>
			</li>
			<?php foreach ( $product_categories as $product_category ) : ?>
				<?php $category_link = get_term_link( $product_category ); ?>
				<?php if ( is_wp_error( $category_link ) ) continue; ?>
				<li>
					<?php $is_product_category = $current_category instanceof \WP_Term && (int) $current_category->term_id === (int) $product_category->term_id; ?>
					<a href="<?php echo esc_url( $category_link ); ?>"<?php echo $is_product_category ? ' class="menu--selected" aria-current="page"' : ''; ?>><?php echo esc_html( $product_category->name ); ?></a>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>
<?php endif; ?>

<?php /* ── Breadcrumb ─────────────────────────────────────── */ ?>
<div class="fluid-content breadcrumb">
    <?php woocommerce_breadcrumb(); ?>
</div>

<?php /* ── Main Content ───────────────────────────────────── */ ?>
<main id="main-content" class="main--content fluid-content event--region">
    <?php
    remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_title', 5 );
    wc_get_template_part( 'content', 'single-product' );
    ?>
</main>
<?php endwhile; ?>

<section class="content-region">
    <h2 class="section-heading sizes-lg text--centered">Dish Recipes You May Like</h2>
    <p class="text--centered txt--lg">While you're here, check out some of our delicious Dish recipes!</p>
    <div class="fluid-content spotlight-wrapper content-region">
    <?php echo do_shortcode( '[dish_recipes category="mains" limit="4" columns="4"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    </div>
</section>

<div class="fluid-content">
<?php /* ── 3. Upcoming Classes ─────────────────────────────────────────── */ ?>
<?php dish_the_upcoming_classes( [
    'limit'         => 4,
    'section_class' => 'dish-home-upcoming',
    'grid_class'    => 'grid-general grid--4col',
    'dedupe_by_template'   => true,
] ); ?>
</div>

<?php /* ── 3.5. Class in the Spotlight ────────────────────────────────── */ ?>
<?php dish_the_spotlight_class(); ?>

<?php get_footer( 'shop' );
