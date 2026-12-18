<?php
/**
 * Template Name: Dish Home
 *
 * Homepage template — pulls live Dish Events data into distinct sections:
 *   1. Hero     — page title + excerpt from the WP page itself
 *   2. Formats  — all published class formats (card grid)
 *   3. Upcoming — next 6 upcoming public dish_class instances
 *   4. Chefs    — all published chefs (card grid)
 *
 * Assign this template to whatever page is set as the static front page.
 *
 * @package basecamp
 */

use Dish\Events\Data\ChefRepository;
use Dish\Events\Frontend\Frontend;

get_header();
?>
<?php if ( have_posts() ) : the_post(); ?>

<?php /* ── Hero ─────────────────────────────────────────── */ ?>
<section class="global--hero">
    <?php if ( has_post_thumbnail() ) : ?>
        <?php Basecamp_Frontend::picture( get_post_thumbnail_id(), [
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
                <h1 class="hero-heading hero-heading--lg"><?php the_title(); ?></h1>
            </div>
            <div class="hero-buttons">
                <a href="/classes/calendar/" class="button button--primary"><?php esc_html_e( 'View Class Calendar', 'dish-events' ); ?></a>
                <a href="<?php echo esc_url( get_post_type_archive_link( 'dish_format' ) ); ?>" class="button button--primary"><?php esc_html_e( 'Explore Class Formats', 'dish-events' ); ?></a>
            </div>
            </div>
        </div>
    </div>
</section>

<main id="main-content" class="main--content">
    <?php /* ── Homepage Blurb */ ?>
    <section class="content-region fluid-content">
        <article class="entry--content text--centered entry--intro"><?php the_content(); ?></article>
        <!-- <?php if ( has_excerpt() ) : ?>
            <p class="excerpt"><?php the_excerpt(); ?></p>
        <?php endif; ?> -->
    </section>
<?php endif; ?><?php /* ── end while have_posts */ ?>

<?php
$_home_id = get_queried_object_id();
$_blocks  = [];
for ( $i = 1; $i <= 3; $i++ ) {
	$_blocks[] = [
		'title' => (string) get_post_meta( $_home_id, "dish_home_block_{$i}_title", true ),
		'text'  => (string) get_post_meta( $_home_id, "dish_home_block_{$i}_text",  true ),
	];
}
$_has_blocks = (bool) array_filter( $_blocks, fn( $b ) => $b['title'] !== '' || $b['text'] !== '' );
?>
<?php if ( $_has_blocks ) : ?>
<section class="content-region spotlight-wrapper fluid-content">
    <div class="grid-general grid--3col">
        <?php foreach ( $_blocks as $_block ) : ?>
            <?php if ( $_block['title'] !== '' || $_block['text'] !== '' ) : ?>
            <div class="region">
                <?php if ( $_block['title'] !== '' ) : ?>
                    <h3 class="section-title sizes-md has-icon"><?php echo esc_html( $_block['title'] ); ?></h3>
                <?php endif; ?>
                <?php if ( $_block['text'] !== '' ) : ?>
                    <p><?php echo wp_kses_post( $_block['text'] ); ?></p>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php /* ── 3. Upcoming Classes ─────────────────────────────────────────── */ ?>
<?php dish_the_upcoming_classes( [
	'limit'         => 4,
	'section_class' => 'dish-home-upcoming fluid-content',
	'grid_class'    => 'grid-general grid--4col',
    'dedupe_by_template'   => true,
] ); ?>

<?php
/* ── Promo Pages — Gift Cards + Our Store ───────────────────────────── */
// Slugs must match the page slugs set in WP Admin.
$promo_pages = array_filter( [
	get_page_by_path( 'gift-cards' ),
	get_page_by_path( 'shop' ),
] );
?>
<?php if ( ! empty( $promo_pages ) ) : ?>
<section class="content-region spotlight-wrapper fluid-content">
    <div class="grid-general grid--2col">
        <?php foreach ( $promo_pages as $promo_page ) : ?>
        <div class="region mini-card">
            <?php if ( has_post_thumbnail( $promo_page->ID ) ) : ?>
                <?php echo wp_get_attachment_image( get_post_thumbnail_id( $promo_page->ID ), 'basecamp-img-sq-sm', false, [ 'loading' => 'lazy', 'class' => 'mini-card--image' ] ); ?> 
            <?php endif; ?>
            <div class="mini-card--content">
                <h2 class="section-title sizes-md"><a href="<?php echo esc_url( get_permalink( $promo_page->ID ) ); ?>"><?php echo esc_html( get_the_title( $promo_page->ID ) ); ?></a></h2>
            <?php $excerpt = get_the_excerpt( $promo_page ); ?>
            <?php if ( $excerpt ) : ?>
                <p><?php echo esc_html( $excerpt ); ?></p>
            <?php endif; ?>
                <a href="<?php echo esc_url( get_permalink( $promo_page->ID ) ); ?>" class="button button--secondary"><?php esc_html_e( '', 'basecamp' ); ?> <?php echo esc_html( get_the_title( $promo_page->ID ) ); ?></a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="region content--newsletter">
        <h3 class="card-title sizes-md"><?php esc_html_e( 'Newsletter Sign Up', 'dish-events' ); ?></h3>
        <p><?php esc_html_e( 'Chances are you\'re as obsessed with food as us, and we\'re always cooking up something delicious.', 'dish-events' ); ?></p>
        <p><?php esc_html_e( 'Stay up to date on class schedules, classes we\'ve added to our offering & product releases in our weekly & monthly newsletters!', 'dish-events' ); ?></p>
        <?php echo do_shortcode('[mc4wp_form id=525]'); ?>
        <?php // echo do_shortcode('[mc4wp_form id=951]'); ?>
    </div>
</section>
<?php endif; ?>

<?php /* ── 2. Class Formats ────────────────────────────────────────────── */ ?>
<?php
$formats = get_posts( [
	'post_type'      => 'dish_format',
	'post_status'    => 'publish',
	'posts_per_page' => 4,
	'orderby'        => 'menu_order',
	'order'          => 'ASC',
	'meta_query'     => [
		'relation' => 'OR',
		[
			'key'     => 'dish_format_is_private',
			'compare' => 'NOT EXISTS',
		],
		[
			'key'     => 'dish_format_is_private',
			'value'   => '1',
			'compare' => '!=',
		],
	],
] );
?>
<?php if ( ! empty( $formats ) ) : ?>
<section class="content-region fluid-content">
    <span class="has--cta grid--2col">
    <h2 class="section-heading sizes-lg"><?php esc_html_e( 'Class Formats', 'dish-events' ); ?></h2>
    <p class="cta--item">View <a href="<?php echo esc_url( get_post_type_archive_link( 'dish_format' ) ); ?>"><?php esc_html_e( 'All Formats', 'dish-events' ); ?> &raquo;</a></p>
    </span> 
    <div class="grid-general grid--4col">
        <?php foreach ( $formats as $format ) : ?>
            <?php include Frontend::locate( 'formats/card.php' ); ?>
        <?php endforeach; ?>
    </div>
    <!-- <p class="region text--right"><a href="<?php echo esc_url( get_post_type_archive_link( 'dish_format' ) ); ?>" class="button button--primary"><?php esc_html_e( 'View All Formats', 'dish-events' ); ?></a></p> -->
</section>
<?php endif; ?>

<?php /* ── Store featured products ───────────────────────────── */ ?>
<section class="content-wrapper fluid-content">
    <div class="text--centered entry--blurb">
        <h2 class="section-heading sizes-lg"><?php esc_html_e( 'Let Us Take Care of Tonight\'s Dinner!', 'dish-events' ); ?></h2>
        <p class="">Online ordering now open for in store pick up, Monday to Friday 11am - 6pm! <a href="<?php echo esc_url( get_post_type_archive_link( 'product' ) ); ?>"><?php esc_html_e( 'Shop All  Dish &raquo;', 'dish-events' ); ?></a></p>
        <!-- <p class="region"><a href="<?php echo esc_url( get_post_type_archive_link( 'product' ) ); ?>" class="button button--secondary"><?php esc_html_e( 'Shop All  Dish', 'dish-events' ); ?></a></p> -->
    </div>
    <div class="grid-general grid--5col">
    <?php echo do_shortcode( '[featured_products per_page="5"]' ); ?>
    </div>
    
</section>

<?php /* ── 3.5. Class in the Spotlight ────────────────────────────────── */ ?>
<?php dish_the_spotlight_class(); ?>

<?php /* ── 4. Meet the Chefs ────────────────────────────────────────────── */ ?>
<?php $chefs = ChefRepository::query( [ 'exclude_team' => true ] ); ?>
<?php if ( ! empty( $chefs ) ) : ?>
<!-- <section class="content-region fluid-content">

    <h2 class="section-heading sizes-lg"><?php esc_html_e( 'Meet the Chefs', 'dish-events' ); ?></h2>

    <div class="grid-general grid--4col">
        <?php foreach ( $chefs as $chef ) : ?>
            <?php include Frontend::locate( 'chefs/card.php' ); ?>
        <?php endforeach; ?>
    </div>

    <p class="region"><a href="<?php echo esc_url( get_post_type_archive_link( 'dish_chef' ) ); ?>" class="button"><?php esc_html_e( 'Meet The Whole Team', 'dish-events' ); ?></a></p>

</section> -->
<?php endif; ?>

<section class="content-region fluid-content">
    <h2 class="section-heading sizes-lg"><?php esc_html_e( 'Corporate & Private Event Types', 'dish-events' ); ?></h2>
    <?php echo do_shortcode( '[dish_class_types private_only="1" limit="8" columns="4"]' ); ?>
</section>

</main>
<?php /* Main End */ ?>
<?php get_footer(); ?>
