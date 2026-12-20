<?php
declare( strict_types=1 );
/**
 * Template: dish_class_template single page — Private Events.
 *
 * Used exclusively when the assigned dish_format has dish_format_is_private = 1.
 * Completely separate structure from class-templates/single.php — designed for
 * bespoke / enquiry-driven events rather than the standard bookable class page.
 *
 * Theme override: {theme}/dish-events/class-templates/single-private.php
 *
 * @package Dish\Events\Templates
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Dish\Events\Admin\Settings;
use Dish\Events\Data\ClassTemplateRepository;

get_header();

while ( have_posts() ) :
	the_post();

	$template_id     = get_the_ID();
	$format_id       = (int) \Dish\Events\Data\MetaRepository::get( $template_id, 'dish_format_id', true );
	$format          = $format_id ? \Dish\Events\Data\PostRepository::get( $format_id ) : null;
	$format_color    = $format ? ( (string) \Dish\Events\Data\MetaRepository::get( $format_id, 'dish_format_color', true ) ?: '#c0392b' ) : '';
	$format_title    = $format ? $format->post_title : '';
	$gallery_ids     = ClassTemplateRepository::get_gallery_ids( $template_id );

	// Enquiry page URL.
	$enquiry_page_id  = (int) Settings::get( 'enquiry_page', 0 );
	$enquiry_url      = $enquiry_page_id
		? (string) get_permalink( $enquiry_page_id )
		: 'mailto:' . Settings::get( 'studio_email', (string) get_bloginfo( 'admin_email' ) );

	?>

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
                <h1 class="hero-heading hero-heading--lg">Private Event: <?php the_title(); ?></h1>
            </div>
           </div>
        </div>
    </div>
</section>
<?php /* ── Breadcrumb ─────────────────────────────────────────── */ ?>
<div class="fluid-content breadcrumb"><?php dish_the_breadcrumb(); ?></div>

<?php /* ── Main Content ─────────────────────────────────────────── */ ?>


<main id="main-content" class="main--content fluid-content event--region">

    <section class="grid-general grid--2col" id="post-<?php the_ID(); ?>">

    <!-- <section id="post-<?php the_ID(); ?>" <?php post_class( 'private-event' ); ?>> -->

        <?php // ── Body content ─────────────────────────────────────────── ?>
        <?php if ( get_the_content() ) : ?>
            <article class="layout--tweak entry--content">
                <?php the_content(); ?>
            </article>
        <?php endif; ?>


        <!-- <div class="private-event__hero-content">
            <?php if ( $format_title ) : ?>
                <p class="private-event__format-label" style="color:<?php echo esc_attr( $format_color ); ?>">
                    <?php echo esc_html( $format_title ); ?>
                </p>
            <?php endif; ?>

            <?php if ( has_excerpt() ) : ?>
                <p class="private-event__intro"><?php echo wp_kses_post( get_the_excerpt() ); ?></p>
            <?php endif; ?>
        </div> -->

    

    <?php // ── Gallery ───────────────────────────────────────────────── ?>
    <?php if ( ! empty( $gallery_ids ) ) : ?>
        <section class="featured--gallery featured-sidebar--type" aria-label="<?php esc_attr_e( 'Private event gallery', 'dish-events' ); ?>">
            <?php if ( $format_title ) : ?>
                <p class="private-event__format-label" style="color:<?php echo esc_attr( $format_color ); ?>">
                    <?php echo esc_html( $format_title ); ?>
                </p>
            <?php endif; ?>
            <div class="content-wrapper">
                <a href="<?php echo esc_url( $enquiry_url ); ?>" class="button button--secondary"><?php esc_html_e( 'Enquire About This Event', 'dish-events' ); ?></a>
                <a class="button button--primary" href="https://www.dishcookingstudio.com/s/Dish-Event-Package-2026.pdf" download="Download Our Events Package">Download Our Events Package</a>
            </div>
            <div class="swiper dish-template-swiper private-event-swiper">
                <div class="swiper-wrapper">
                    <?php foreach ( $gallery_ids as $attachment_id ) :
                        $image = wp_get_attachment_image( $attachment_id, 'basecamp-img-m', false, [ 'loading' => 'lazy' ] );
                        if ( ! $image ) {
                            continue;
                        }
                    ?>
                        <div class="swiper-slide">
                            <figure class="dish-template-swiper__item">
                                <?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </figure>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="swiper-pagination"></div>
                <button type="button" class="swiper-button-prev" aria-label="<?php esc_attr_e( 'Previous image', 'dish-events' ); ?>"></button>
                <button type="button" class="swiper-button-next" aria-label="<?php esc_attr_e( 'Next image', 'dish-events' ); ?>"></button>
            </div>
        </section>
    <?php endif; ?>

        <?php // ── Enquiry CTA ───────────────────────────────────────────── ?>
        <!-- <p class="private-event__cta">
            <a href="<?php echo esc_url( $enquiry_url ); ?>" class="button button--secondary"><?php esc_html_e( 'Enquire About This Event', 'dish-events' ); ?></a>
        </p> -->

    </section>
    
</main>

<section class="fluid-content spotlight-wrapper content-region has-card--bg">
    <h2 class="section-heading sizes-lg">Our Private Class Types</h2>
    <p class="section-intro">Explore the different types of private classes we offer at Dish Cooking Studio.</p>
    <?php echo do_shortcode('[dish_class_types format_id="38" columns="5"]'); ?>
    <?php // echo do_shortcode('[dish_class_types private_only="1"]'); ?>
</section>
	<?php
endwhile;

get_footer();
