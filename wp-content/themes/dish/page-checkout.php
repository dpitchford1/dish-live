<?php
/*
 Template Name: Checkout Template
 
 * This is a 2 column page with a sidebar. 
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
                <div class="hero-buttons">
                    <a href="/cart/" class="button button--primary"><?php esc_html_e( '&larr; Back to Cart', 'dish-events' ); ?></a>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="content--region fluid-content">
            
    <?php echo do_shortcode( '[woocommerce_checkout]' ); ?>
    <?php endif; ?><?php /* ── end while have_posts */ ?>
</div>
<?php get_footer(); ?>
