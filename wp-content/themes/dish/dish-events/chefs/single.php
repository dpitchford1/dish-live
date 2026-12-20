<?php
declare( strict_types=1 );
/**
 * Template: dish_chef single page.
 *
 * Displays a chef's full profile — hero photo, name, role, bio, social links,
 * and a grid of upcoming classes they are assigned to teach.
 *
 * Theme override: {theme}/dish-events/chefs/single.php
 *
 * @package Dish\Events\Templates
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Dish\Events\Data\ClassRepository;
use Dish\Events\Data\ClassTemplateRepository;
use Dish\Events\Helpers\DateHelper;

get_header();

$chefs_page_id = (int) \Dish\Events\Admin\Settings::get( 'chefs_page' );
$chefs_page    = $chefs_page_id ? \Dish\Events\Data\PostRepository::get( $chefs_page_id ) : null;
$hero_image_id = $chefs_page && has_post_thumbnail( $chefs_page )
	? get_post_thumbnail_id( $chefs_page )
	: 0;

while ( have_posts() ) :
	the_post();

	$chef_id   = get_the_ID();
	$role      = (string) \Dish\Events\Data\MetaRepository::get( $chef_id, 'dish_chef_role',      true );
	$website   = (string) \Dish\Events\Data\MetaRepository::get( $chef_id, 'dish_chef_website',   true );
	$instagram = (string) \Dish\Events\Data\MetaRepository::get( $chef_id, 'dish_chef_instagram', true );
	$linkedin  = (string) \Dish\Events\Data\MetaRepository::get( $chef_id, 'dish_chef_linkedin',  true );
	$tiktok    = (string) \Dish\Events\Data\MetaRepository::get( $chef_id, 'dish_chef_tiktok',    true );

	// Gallery images.
	$raw_gallery   = \Dish\Events\Data\MetaRepository::get( $chef_id, 'dish_chef_gallery_ids', true ) ?: '[]';
	$chef_gallery  = array_values( array_filter( array_map( 'absint', (array) json_decode( $raw_gallery, true ) ) ) );

	// Query all upcoming public classes before filtering by chef. Limiting the
	// unfiltered query can omit chef classes that occur later in the schedule.
	$classes = ClassRepository::query( [
		'start_after' => time(),
		'is_private'  => false,
		'limit'       => -1,
		'order'       => 'ASC',
	] );

	$upcoming = [];
	foreach ( $classes as $class ) {
		if ( in_array( $chef_id, ClassRepository::get_chef_ids( $class->ID ), true ) ) {
			$upcoming[] = $class;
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
                <h1 class="hero-heading hero-heading--lg"><?php echo esc_html( sprintf( __( 'Dish Chef: %s', 'dish-events' ), get_the_title() ) ); ?></h1>
            </div>
           </div>
        </div>
    </div>
</section>

<?php /* ── Breadcrumb ─────────────────────────────────────────── */ ?>
<div class="fluid-content breadcrumb"><?php dish_the_breadcrumb(); ?></div>

<main id="main-content" class="main--content fluid-content event--region">
    <article class="grid-general grid--2col" id="post-<?php the_ID(); ?>">
        <div class="content-region">
        <?php if ( has_post_thumbnail() ) : ?>
            <div class="dish-chef-photo-wrap">
                <?php echo wp_get_attachment_image( get_post_thumbnail_id(), 'portait-m', false, [ 'class' => 'dish-chef-photo', 'loading' => 'eager' ] ); ?>
            </div>
            <?php endif; ?>
                <h2 class="dish-chef-title"><?php the_title(); ?></h2>
                <?php if ( $role ) : ?>
                    <p class="dish-chef-role"><?php echo esc_html( $role ); ?></p>
                <?php endif; ?>
                <?php if ( $website || $instagram || $linkedin || $tiktok ) : ?>
                <nav class="dish-chef-social" aria-label="<?php esc_attr_e( 'Chef social links', 'dish-events' ); ?>">
                    <?php if ( $website ) : ?>
                        <a href="<?php echo esc_url( $website ); ?>" class="dish-chef-social__link" target="_blank" rel="noopener noreferrer">
                            <?php esc_html_e( 'Website', 'dish-events' ); ?>
                        </a>
                    <?php endif; ?>
                    <?php if ( $instagram ) : ?>
                        <a href="<?php echo esc_url( $instagram ); ?>" class="dish-chef-social__link dish-chef-social__link--instagram" target="_blank" rel="noopener noreferrer">
                            <?php esc_html_e( 'Instagram', 'dish-events' ); ?>
                        </a>
                    <?php endif; ?>
                    <?php if ( $linkedin ) : ?>
                        <a href="<?php echo esc_url( $linkedin ); ?>" class="dish-chef-social__link dish-chef-social__link--linkedin" target="_blank" rel="noopener noreferrer">
                            <?php esc_html_e( 'LinkedIn', 'dish-events' ); ?>
                        </a>
                    <?php endif; ?>
                    <?php if ( $tiktok ) : ?>
                        <a href="<?php echo esc_url( $tiktok ); ?>" class="dish-chef-social__link dish-chef-social__link--tiktok" target="_blank" rel="noopener noreferrer">
                            <?php esc_html_e( 'TikTok', 'dish-events' ); ?>
                        </a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div> <!-- .content-region -->
    
        <?php if ( get_the_content() ) : ?>
            <div class="dish-chef-bios">
                <?php the_content(); ?>
            </div>
        <?php endif; ?>
    </article>

<!-- Chef Gallery -->
<?php if ( ! empty( $chef_gallery ) ) : ?>
    <section class="dish-chef-gallery dish-container" aria-label="<?php esc_attr_e( 'Chef gallery', 'dish-events' ); ?>">
        <div class="dish-gallery-grid">
            <?php foreach ( $chef_gallery as $gid ) :
                $src = wp_get_attachment_image_src( $gid, 'basecamp-img-xl' );
                if ( ! $src ) continue;
                $alt = (string) \Dish\Events\Data\MetaRepository::get( $gid, '_wp_attachment_image_alt', true );
            ?>
                <figure class="dish-gallery-grid__item">
                    <a href="<?php echo esc_url( $src[0] ); ?>" target="_blank" rel="noopener noreferrer">
                        <?php echo wp_get_attachment_image( $gid, 'basecamp-img-sm', false, [ 'alt' => $alt, 'loading' => 'lazy' ] ); ?>
                    </a>
                </figure>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<!-- Upcoming Classes -->
<?php if ( ! empty( $upcoming ) ) : ?>
    <section class="content-wrapper">
        <h3 class="section-heading sizes-lg">
            <?php
            printf(
                /* translators: %s: chef's name */
                esc_html__( 'Upcoming Classes for %s', 'dish-events' ),
                '<span class="dish-chef-upcoming__name">' . esc_html( get_the_title() ) . '</span>'
            );
            ?>
        </h3>
        <div class="grid-general grid--4col">
            <?php foreach ( $upcoming as $class ) : ?>
                <?php include \Dish\Events\Frontend\Frontend::locate( 'classes/card.php' ); ?>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
</main>

<?php endwhile; ?>

<?php get_footer(); ?>
