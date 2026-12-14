<?php
/*
 Template Name: Gallery Template
 
 * This is a 2 column page with a Gallery.
 * Also has a custom component or 2 
 * 
 * 
 * For more info: http://codex.wordpress.org/Page_Templates
 * 
 * Visual interactive WordPress template hierarchy: https://wphierarchy.com
*/
?>


<?php get_header(); ?>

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
            </div>
        </div>
    </div>
</section>

<main id="main-content" class="main--content fluid-content event--region">

    <section class="grid-general grid--2col">

        <article class="entry--content">
            <?php the_content(); ?>
        </article>

        <?php $gallery_ids = \Basecamp\ThemeFunctions\GalleryPage::get_gallery_ids(); ?>
        <?php if ( ! empty( $gallery_ids ) ) : ?>
            <div class="featured--gallery featured-sidebar--type">
                <div class="content-wrapper">
                    <a class="button button--primary" href="https://www.dishcookingstudio.com/s/Dish-Event-Package-2026.pdf" download="Download Our Events Package">Download Our Events Package</a>
                    <a class="button button--secondary" href="/contact-us/private-event-enquiry/">Inquire About A Booking</a>
                </div>
                <div class="dish-template-gallery">
                    <div class="swiper dish-template-swiper basecamp-gallery-swiper">
                        <div class="swiper-wrapper">
                            <?php foreach ( $gallery_ids as $attachment_id ) : ?>
                                <div class="swiper-slide">
                                    <figure class="dish-template-swiper__item">
                                        <?php echo wp_get_attachment_image( $attachment_id, 'basecamp-img-m', false, [ 'loading' => 'lazy' ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                    </figure>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="swiper-pagination"></div>
                        <button type="button" class="swiper-button-prev" aria-label="<?php esc_attr_e( 'Previous image', 'basecamp' ); ?>"></button>
                        <button type="button" class="swiper-button-next" aria-label="<?php esc_attr_e( 'Next image', 'basecamp' ); ?>"></button>
                    </div>
                </div>
                <?php if ( \Basecamp\ThemeFunctions\GalleryPage::get_secondary_content() ) : ?>
                <article class="entry--content-secondary">
                    <?php \Basecamp\ThemeFunctions\GalleryPage::the_secondary_content(); ?>
                </article>
            <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
    
    

<?php endif; ?><?php /* ── end while have_posts */ ?>

</main>
<section class="fluid-content spotlight-wrapper content-region has-card--bg">
    <h2 class="section-heading sizes-lg">Our Private Class Types</h2>
    <?php if ( has_excerpt() ) : ?>
        <p class="excerpt"><?php the_excerpt(); ?></p>
    <?php endif; ?>
    <?php echo do_shortcode('[dish_class_types format_id="38" columns="5"]'); ?>
    <?php // echo do_shortcode('[dish_class_types private_only="1"]'); ?>
</section>
<?php get_footer(); ?>
