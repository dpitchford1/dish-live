<?php
/*
 Template Name: Sidebar Page
 
 * This is a default page with a sidebar. 
 * 
 * 
 * For more info: http://codex.wordpress.org/Page_Templates
 * 
 * Visual interactive WordPress template hierarchy: https://wphierarchy.com
*/
?>
<?php get_header(); ?>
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
            </div>
        </div>
    </div>
</section>

<?php the_subnav('label', 'Explore Dish:'); ?>

<div class="fluid-content has--aside">
    <main id="main-content" class="main--content inner--content">
        <?php // Edit the loop in /templates/loop. Or roll your own. ?>
        <?php get_template_part( 'templates/loop'); ?>

        <?php if ( is_page( 'studio-rental' ) ) : ?>
            <?php $gallery_ids = \Basecamp\ThemeFunctions\GalleryPage::get_gallery_ids(); ?>
            <?php if ( ! empty( $gallery_ids ) ) : ?>
                <section class="dish-template-gallery" aria-label="<?php esc_attr_e( 'Studio rental gallery', 'basecamp' ); ?>">
                    <div class="swiper dish-template-swiper basecamp-gallery-swiper">
                        <div class="swiper-wrapper">
                            <?php foreach ( $gallery_ids as $attachment_id ) : ?>
                                <div class="swiper-slide">
                                    <figure class="studio-rental-swiper__item">
                                        <?php echo wp_get_attachment_image( $attachment_id, 'basecamp-img-l', false, [ 'loading' => 'lazy' ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                    </figure>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="swiper-pagination"></div>
                        <button type="button" class="swiper-button-prev" aria-label="<?php esc_attr_e( 'Previous image', 'basecamp' ); ?>"></button>
                        <button type="button" class="swiper-button-next" aria-label="<?php esc_attr_e( 'Next image', 'basecamp' ); ?>"></button>
                    </div>
                </section>
            <?php endif; ?>
        <?php endif; ?>
    </main>
<?php get_sidebar(); ?>
</div>
<?php get_footer(); ?>
