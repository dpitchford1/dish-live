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

<?php $is_order_received = function_exists( 'is_order_received_page' ) && is_order_received_page(); ?>

<?php /* ── Hero ─────────────────────────────────────────── */ ?>
<section class="global--hero<?php echo $is_order_received ? ' global--hero-order-received' : ''; ?>">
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
                    <h1 class="hero-heading hero-heading--lg">
                        <?php echo $is_order_received ? esc_html__( 'Order Complete', 'dish-events' ) : esc_html( get_the_title() ); ?>
                    </h1>
                </div>
                <div class="hero-buttons">
                    <?php if ( $is_order_received ) : ?>
                        <a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" class="button button--primary"><?php esc_html_e( 'Continue shopping', 'dish-events' ); ?></a>
                        <a href="/classes/calendar/" class="button button--primary"><?php esc_html_e( 'Class Calendar', 'dish-events' ); ?></a>
                    <?php else : ?>
                        <a href="/cart/" class="button button--primary"><?php esc_html_e( '&larr; Back to Cart', 'dish-events' ); ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="content--region fluid-content">
    <?php echo do_shortcode( '[woocommerce_checkout]' ); ?>
</div>
<?php endif; ?><?php /* ── end while have_posts */ ?>
<?php get_footer(); ?>
