<?php
declare( strict_types=1 );
/**
 * Template: dish_format single page.
 *
 * Displays the format's editorial content (title, featured image, body)
 * followed by:
 *   1. Upcoming scheduled classes for this format (when any exist)
 *   2. Archived class types with no upcoming scheduled occurrence
 *
 * Theme override: {theme}/dish-events/formats/single.php
 *
 * @package Dish\Events\Templates
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Dish\Events\Data\ClassRepository;

get_header();

while ( have_posts() ) :
	the_post();

	$format_id    = get_the_ID();
	$format_title = get_the_title();

	// All published templates for this format.
	$templates = \Dish\Events\Data\PostRepository::query( [
		'post_type'      => 'dish_class_template',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'meta_query'     => [ [
			'key'   => 'dish_format_id',
			'value' => $format_id,
			'type'  => 'NUMERIC',
		] ],
	] );

	// Partition into featured and standard templates.
	$featured_templates = array_values( array_filter( $templates, fn( $t ) => (bool) \Dish\Events\Data\MetaRepository::get( $t->ID, 'dish_is_featured', true ) ) );
	$standard_templates = array_values( array_filter( $templates, fn( $t ) => ! (bool) \Dish\Events\Data\MetaRepository::get( $t->ID, 'dish_is_featured', true ) ) );

	// Archive the standard class types that are not currently scheduled.
	$standard_template_ids = wp_list_pluck( $standard_templates, 'ID' );
	$upcoming_template_ids = [];

	if ( ! empty( $standard_template_ids ) ) {
		$upcoming_classes = ClassRepository::query( [
			'template_ids' => $standard_template_ids,
			'start_after'  => time(),
			'is_private'   => false,
			'limit'        => -1,
		] );

		foreach ( $upcoming_classes as $class ) {
			$template_id = (int) \Dish\Events\Data\MetaRepository::get( $class->ID, 'dish_template_id', true );
			if ( $template_id ) {
				$upcoming_template_ids[] = $template_id;
			}
		}
	}

	$other_templates = array_values( array_filter(
		$standard_templates,
		fn( $template ) => ! in_array( (int) $template->ID, $upcoming_template_ids, true )
	) );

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
                <h1 class="hero-heading hero-heading--lg"><?php echo esc_html( sprintf( __( 'Class Format: %s', 'dish-events' ), get_the_title() ) ); ?></h1>
            </div>
           </div>
        </div>
    </div>
</section>
<?php /* ── Breadcrumb ─────────────────────────────────────────── */ ?>
<div class="fluid-content breadcrumb"><?php dish_the_breadcrumb(); ?></div>

<?php /* ── Main Content ─────────────────────────────────────────── */ ?>
<main id="main-content" class="main--content fluid-content event--region">

    <?php /* ── If featured exists ───────── */ ?>
    <?php if ( ! empty( $featured_templates ) ) : ?>

        <?php /* ── load 2 column with Content and featured card ───────── */ ?>
        <section class="grid-general grid--2col">

        <?php if ( get_the_content() ) : ?>
            <article class="entry--content">
                <?php the_content(); ?>
            </article>
        <?php endif; ?>
        
        <div class="featured-sidebar--type">
            <h3 class="card-title sizes-sm"><?php echo esc_html( sprintf( __( 'Word on the street:', 'dish-events' ), get_the_title() ) ); ?></h3>
            <?php $suppress_format_pill = true; ?>
            <?php foreach ( $featured_templates as $template ) : ?>
                <?php include locate_template( 'dish-events/class-templates/card.php' ); ?>
            <?php endforeach; ?>
        </div>

        </section>
<?php /* ── No featured — show secondary image (or featured image) alongside content ───────── */ ?>
    <?php else : ?>
        <?php
        $secondary_img_id = (int) \Dish\Events\Data\MetaRepository::get( $format_id, 'dish_format_secondary_image', true );
        $sidebar_img_id   = $secondary_img_id ?: get_post_thumbnail_id();
        ?>
        <section class="grid-general grid--2col">
        <?php if ( get_the_content() ) : ?>
            <article class="entry--content">
                <?php the_content(); ?>
            </article>
        <?php endif; ?>

        <?php if ( $sidebar_img_id ) : ?>
        <div class="general--imgs">
            <?php Basecamp_Frontend::picture( $sidebar_img_id, [
                'landscape_size' => 'basecamp-img-sm',
                'loading'        => 'lazy',
                'fetchpriority'  => 'low',
                'img_class'      => 'general--img',
            ] ); ?>
        </div>
        <?php endif; ?>
        </section>
    <?php endif; ?>

    <div id="post-<?php the_ID(); ?>" class="content--region">

        <?php if ( ! \Dish\Events\Data\MetaRepository::get( $format_id, 'dish_format_is_private', true ) ) : ?>
        <?php dish_the_upcoming_classes( [
            'template_ids'         => ! empty( $templates ) ? wp_list_pluck( $templates, 'ID' ) : [],
            'dedupe_by_template'   => true,
            /* translators: %s: format name e.g. "Hands On" */
            'heading'              => sprintf( __( 'Upcoming %s Classes', 'dish-events' ), $format_title ),
            'suppress_format_pill' => true,
        ] ); ?>
        <?php endif; ?>

        <?php if ( ! empty( $other_templates ) ) : ?>
            <section class="dish-template-listings dish-template-listing--standards">
                <h2 class="section-heading sizes-lg">
                    <?php echo esc_html( sprintf( __( 'Other %s Classes', 'dish-events' ), $format_title ) ); /* translators: %s: format name e.g. "Hands On" */?>
                </h2>
                <div class="grid-general grid--5col">
                    <?php $suppress_format_pill = true; ?>
                    <?php $view_details_only = true; ?>
                    <?php foreach ( $other_templates as $template ) : ?>
                        <?php include locate_template( 'dish-events/class-templates/card.php' ); ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php elseif ( empty( $featured_templates ) && empty( $upcoming_template_ids ) ) : ?>
            <p class="dish-no-classes"><?php esc_html_e( 'No classes currently available in this format.', 'dish-events' ); ?></p>
        <?php endif; ?>

    </div>
</main>

<?php endwhile; ?>

<?php get_footer(); ?>
