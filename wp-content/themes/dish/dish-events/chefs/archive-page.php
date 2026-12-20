<?php
declare( strict_types=1 );
/**
 * Template: dish_chef archive page — "Meet the Team".
 *
 * Served when WordPress routes to the native dish_chef post type archive
 * (e.g. /chef/). Wraps the theme header and footer around a full chef grid
 * queried from the main WP loop.
 *
 * Theme override: {theme}/dish-events/chefs/archive-page.php
 *
 * @package Dish\Events\Templates
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Dish\Events\Data\ChefRepository;

get_header();

$chefs_page_id = (int) \Dish\Events\Admin\Settings::get( 'chefs_page' );
$chefs_page    = $chefs_page_id ? \Dish\Events\Data\PostRepository::get( $chefs_page_id ) : null;

$chefs = ChefRepository::query( [ 'exclude_team' => true ] );
$team  = ChefRepository::query( [ 'team_only'    => true ] );
?>
<?php /* ── Hero ─────────────────────────────────────────── */ ?>
<section class="global--hero">
    <?php if ( $chefs_page && has_post_thumbnail( $chefs_page ) ) : ?>
        <?php Basecamp_Frontend::picture( get_post_thumbnail_id( $chefs_page ), [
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
                    <?php if ( $chefs_page ) : ?>
                        <h1 class="hero-heading hero-heading--lg">Dish <?php echo esc_html( get_the_title( $chefs_page ) ); ?></h1>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<main id="main-content" class="main--content inner--content">
    <div class="fluid-content">
        <?php if ( $chefs_page ) : ?>
        <div class="entry--content entry--intro text--centered">
            <h2 class="section-heading sizes-lg"><?php esc_html_e( 'Meet the Team', 'dish-events' ); ?></h2>
            <?php echo wp_kses_post( apply_filters( 'the_content', get_post_field( 'post_content', $chefs_page ) ) ); ?>
        </div>
        <?php if ( has_excerpt( $chefs_page ) ) : ?>
            <!-- <p><?php echo esc_html( get_the_excerpt( $chefs_page ) ); ?></p> -->
        <?php endif; ?>
    <?php endif; ?>

    <?php /* ── No chefs */ ?>
    <?php if ( empty( $chefs ) && empty( $team ) ) : ?>
    <div class="content-region">
        <p><?php esc_html_e( 'No chefs to display at the moment. Check back soon!', 'dish-events' ); ?></p>
    </div>
    <?php else : ?>

    <?php /* ── The chefs loop */ ?>
    <?php if ( ! empty( $chefs ) ) : ?>
    <section class="content-region">
        <?php if ( ! empty( $team ) ) : ?>
            <h3 class="section-heading sizes-lg"><?php esc_html_e( 'The Chefs', 'dish-events' ); ?></h3>
        <?php endif; ?>
        <div class="grid-general grid--5col">
            <?php foreach ( $chefs as $chef ) : ?>
                <?php include \Dish\Events\Frontend\Frontend::locate( 'chefs/card.php' ); ?>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php /* ── The team loop */ ?>
    <?php if ( ! empty( $team ) ) : ?>
    <section class="content-region">
        <h3 class="section-heading sizes-lg"><?php esc_html_e( 'The Team', 'dish-events' ); ?></h3>
        <div class="grid-general grid--4col">
            <?php foreach ( $team as $chef ) : ?>
                <?php include \Dish\Events\Frontend\Frontend::locate( 'chefs/card.php' ); ?>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

<?php endif; ?>
    </div>
</main>

<?php get_footer(); ?>
