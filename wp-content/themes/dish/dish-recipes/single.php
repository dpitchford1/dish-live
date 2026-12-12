<?php
/**
 * Single recipe template.
 *
 * Loaded by TemplateLoader for is_singular('dish_recipe').
 * Theme override: {theme}/dish-recipes/single.php
 *
 * Available via the global WP loop:
 *   get_the_ID(), get_the_title(), get_the_content(), etc.
 *
 * @package Dish\Recipes
 */

declare( strict_types=1 );

use Dish\Recipes\Data\RecipeRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();

	$recipe_id   = get_the_ID();
	$prep_time   = (int) get_post_meta( $recipe_id, 'dish_recipe_prep_time',  true );
	$cook_time   = (int) get_post_meta( $recipe_id, 'dish_recipe_cook_time',  true );
	$total_time  = (int) get_post_meta( $recipe_id, 'dish_recipe_total_time', true );
	$yield       = get_post_meta( $recipe_id, 'dish_recipe_yield',      true );
	$difficulty  = get_post_meta( $recipe_id, 'dish_recipe_difficulty', true );
	$cuisine     = get_post_meta( $recipe_id, 'dish_recipe_cuisine',    true );
	$course      = get_post_meta( $recipe_id, 'dish_recipe_course',     true );
	$notes       = get_post_meta( $recipe_id, 'dish_recipe_notes',      true );
	$pdf_id      = (int) get_post_meta( $recipe_id, 'dish_recipe_pdf_id', true );
	$ingredients = RecipeRepository::get_ingredients( $recipe_id );
	$method      = RecipeRepository::get_method( $recipe_id );

	$dietary_raw = get_post_meta( $recipe_id, 'dish_recipe_dietary_flags', true );
	$dietary     = $dietary_raw ? (array) json_decode( $dietary_raw, true ) : [];

	$computed_total = $total_time ?: ( $prep_time + $cook_time );

	$difficulty_labels = [ 'easy' => 'Easy', 'medium' => 'Medium', 'advanced' => 'Advanced' ];
	$recipe_tags       = get_the_terms( $recipe_id, 'dish_recipe_tag' );
	$recipe_tags       = ( is_array( $recipe_tags ) ) ? $recipe_tags : [];
	?>

<?php /* ── Hero ─────────────────────────────────────────── */ ?>
<?php $hero_image_id = dish_recipes_get_single_hero_image_id( $recipe_id ); ?>
<?php if ( $hero_image_id ) : ?>
<section class="global--hero">
<?php Basecamp_Frontend::picture( $hero_image_id, [
    'landscape_size' => 'basecamp-img-xl',
    'loading'        => 'eager',
    'fetchpriority'  => 'high',
    'img_class'      => 'hero--img size-basecamp-img-xl',
] ); ?>
    <div class="hero--wrapper">
        <div class="hero--text-block">
            <div class="hero--cta">
            <div class="hero--content">
                <span class="hero-heading hero-heading--lg is--block">Dish Recipes<?php //the_title(); ?></span>
            </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php /* ── Filter by Category ─────────────────────────────────────────── */ ?>
<?php
$categories = get_terms( [
    'taxonomy'   => 'dish_recipe_category',
    'hide_empty' => true,
    'orderby'    => 'name',
] );
if ( ! is_wp_error( $categories ) && ! empty( $categories ) ) :
    // On a single recipe, highlight the recipe's own category.
    $recipe_terms   = get_the_terms( $recipe_id, 'dish_recipe_category' );
    $current_cat_id = ( $recipe_terms && ! is_wp_error( $recipe_terms ) ) ? $recipe_terms[0]->term_id : 0;
?>
<nav class="subnav--global fluid-content" aria-label="<?php esc_attr_e( 'Filter recipes by category', 'dish-recipes' ); ?>">
    <input type="checkbox" id="dropdown" class="subnav--checkbox" />
    <label for="dropdown" class="dropdown-btn">
        <span>Filter By category:</span>
        <span class="arrow"></span>
    </label>
    <span class="filter-label">Filter By category: </span>
    <ul class="subnav--menu">
        <!-- <li><span class="filter-label"><?php esc_html_e( 'Filter by category', 'dish-recipes' ); ?></span></li> -->
        <li><a href="<?php echo esc_url( get_post_type_archive_link( 'dish_recipe' ) ); ?>" class="recipe-filter-btn<?php echo ! $current_cat_id ? ' menu--selected' : ''; ?>"><?php esc_html_e( 'All', 'dish-recipes' ); ?></a></li>
        <?php foreach ( $categories as $cat ) : ?>
            <li><a href="<?php echo esc_url( get_term_link( $cat ) ); ?>" class="recipe-filter-btn<?php echo ( $current_cat_id && $current_cat_id === $cat->term_id ) ? ' menu--selected' : ''; ?>"><?php echo esc_html( $cat->name ); ?></a></li>
        <?php endforeach; ?>
    </ul>
</nav>
<?php endif; ?>

<section class="content-region spotlight-wrapper fluid-content recipe--content">
    <div class="grid-general grid--2col">

    <div class="content--region feature-content">
        <h1 class="section-title sizes-lg"><?php the_title(); ?></h1>
        <?php /* ── The Content ─────────────────────────────────────────── */ ?>
        <?php $content = get_the_content(); if ( $content ) : ?>
            <?php the_content(); ?>
        <?php endif; ?>

        <div class="content--region recipe-meta--table">
            <h2 class="section-title sizes-md"><?php esc_html_e( 'Overview', 'dish-recipes' ); ?></h2>
            <ul class="is--flex-list" aria-label="<?php esc_attr_e( 'Recipe Overview', 'dish-recipes' ); ?>">

                
            <!-- <li><span class="label"><?php esc_html_e( 'Format', 'dish-events' ); ?></span> <span class="dish-template-format" style="color: <?php echo esc_attr( $format_color ); ?>;"><?php echo esc_html( $format->post_title ); ?></span></li> -->

            <?php if ( $prep_time ) : ?>
            <li>
                <span class="label"><?php esc_html_e( 'Prep Time:', 'dish-recipes' ); ?></span>
                <span class="value"><?php echo (int) $prep_time; ?> <?php esc_html_e( 'min', 'dish-recipes' ); ?></span>
            </li>
            <?php endif; ?>

            <?php if ( $cook_time ) : ?>
            <li>
                <span class="label"><?php esc_html_e( 'Cook Time:', 'dish-recipes' ); ?></span>
                <span class="value"><?php echo (int) $cook_time; ?> <?php esc_html_e( 'min', 'dish-recipes' ); ?></span>
            </li>
            <?php endif; ?>

            <?php if ( $computed_total ) : ?>
            <li>
                <span class="label"><?php esc_html_e( 'Total Time:', 'dish-recipes' ); ?></span>
                <span class="value"><?php echo (int) $computed_total; ?> <?php esc_html_e( 'min', 'dish-recipes' ); ?></span>
            </li>
            <?php endif; ?>

            <?php if ( $yield ) : ?>
            <li>
                <span class="label"><?php esc_html_e( 'Yield:', 'dish-recipes' ); ?></span>
                <span class="value"><?php echo esc_html( $yield ); ?></span>
            </li>
            <?php endif; ?>

            <?php if ( $difficulty && isset( $difficulty_labels[ $difficulty ] ) ) : ?>
            <li>
                <span class="label"><?php esc_html_e( 'Difficulty:', 'dish-recipes' ); ?></span>
                <span class="value recipe-difficulty--<?php echo esc_attr( $difficulty ); ?>">
                    <?php echo esc_html( $difficulty_labels[ $difficulty ] ); ?>
                </span>
            </li>
            <?php endif; ?>

            <?php if ( $cuisine ) : ?>
            <li>
                <span class="label"><?php esc_html_e( 'Cuisine:', 'dish-recipes' ); ?></span>
                <span class="value"><?php echo esc_html( $cuisine ); ?></span>
            </li>
            <?php endif; ?>
        </ul>
        <?php /* ── Dietary Flags ─────────────────────────────────────────── */ ?>
        <?php if ( ! empty( $dietary ) ) : ?>
        <div class="dietary--meta-flags txt--sm">
            <p><em><?php esc_html_e( 'Dietary Flags: ', 'dish-recipes' ); ?></em>
            <?php foreach ( $dietary as $flag ) : ?>
                <span class="recipe-dietary-badge recipe-dietary-badge--<?php echo esc_attr( $flag ); ?>">
                    <?php echo esc_html( ucwords( str_replace( '-', ' ', $flag ) ) ); ?>, 
                </span>
            <?php endforeach; ?>
            </p>
        </div>
        <?php endif; ?>
        <?php if ( ! empty( $recipe_tags ) ) : ?>
        <nav class="recipe-tags--list txt--sm" aria-label="<?php esc_attr_e( 'Recipe tags', 'dish-recipes' ); ?>">
            <span class="recipe-tags__label"><?php esc_html_e( 'Filed under:', 'dish-recipes' ); ?></span>
            <ul class="recipe-tags inline--list">
                <?php foreach ( $recipe_tags as $recipe_tag ) : ?>
                    <li>
                        <a href="<?php echo esc_url( get_term_link( $recipe_tag ) ); ?>" class="recipe-tag">#<?php echo esc_html( $recipe_tag->name ); ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
        <?php endif; ?>
        <?php /* ── Legacy PDF Download ─────────────────────────────────────────── */ ?>
            <?php if ( $pdf_id ) : $pdf_url = wp_get_attachment_url( $pdf_id ); if ( $pdf_url ) : ?>
            <p class="recipe-single__pdf">
                <a href="<?php echo esc_url( $pdf_url ); ?>" class="button button--secondary" target="_blank" rel="noopener" download="Download PDF"><?php esc_html_e( 'Download PDF', 'dish-recipes' ); ?></a>
            </p>
            <?php endif; endif; ?>
        </div>


    </div>
    <div class="content--region">
        <?php if ( has_post_thumbnail( $recipe_id ) ) : ?>
            <?php echo wp_get_attachment_image( get_post_thumbnail_id( $recipe_id ), 'basecamp-img-sm', false, [ 'loading' => 'lazy', 'class' => 'card--img' ] ); ?>
        <?php endif; ?>
    </div>


    </div>
   
    </div>
</section>


<div class="has--aside fluid-content">
    <?php /* ── Main Content ─────────────────────────────────────────── */ ?>
    <main id="main-content" class="main--content inner--content">

        <article class="" id="recipe-<?php echo (int) $recipe_id; ?>">
            <?php /*<div class="grid-general grid--2col the-content">
             ── The Content ─────────────────────────────────────────── */ ?>
            <?php /*<?php $content = get_the_content(); if ( $content ) : ?>
                <?php the_content(); ?>
            <?php endif; ?>

            <?php if ( has_post_thumbnail( $recipe_id ) ) : ?>
                <?php echo wp_get_attachment_image( get_post_thumbnail_id( $recipe_id ), 'basecamp-img-s', false, [ 'loading' => 'lazy', 'class' => 'card--img' ] ); ?>
            <?php endif; ?>
            </div> <!-- .grid-general.grid--2col -->

        <?php if ( has_excerpt() ) : ?>
            <!-- <div class="recipe-single__excerpt"><?php the_excerpt(); ?></div> -->
        <?php endif; ?>

             ── Meta Strip ─────────────────────────────────────────── */ ?>
            <?php /*<div class="content--region recipe-meta--table">
                <h2 class="section--title"><?php esc_html_e( 'Recipe Overview', 'dish-recipes' ); ?></h2>
                <ul class="is--flex-list" aria-label="<?php esc_attr_e( 'Recipe Overview', 'dish-events' ); ?>">

                
                <!-- <li><span class="label"><?php esc_html_e( 'Format', 'dish-events' ); ?></span> <span class="dish-template-format" style="color: <?php echo esc_attr( $format_color ); ?>;"><?php echo esc_html( $format->post_title ); ?></span></li> -->

                <?php if ( $prep_time ) : ?>
                    <li>
                        <span class="label"><?php esc_html_e( 'Prep Time:', 'dish-recipes' ); ?></span>
                        <span class="value"><?php echo (int) $prep_time; ?> <?php esc_html_e( 'min', 'dish-recipes' ); ?></span>
                    </li>
                <?php endif; ?>

                <?php if ( $cook_time ) : ?>
                    <li>
                        <span class="label"><?php esc_html_e( 'Cook Time:', 'dish-recipes' ); ?></span>
                        <span class="value"><?php echo (int) $cook_time; ?> <?php esc_html_e( 'min', 'dish-recipes' ); ?></span>
                    </li>
                <?php endif; ?>

                <?php if ( $computed_total ) : ?>
                    <li>
                        <span class="label"><?php esc_html_e( 'Total Time:', 'dish-recipes' ); ?></span>
                        <span class="value"><?php echo (int) $computed_total; ?> <?php esc_html_e( 'min', 'dish-recipes' ); ?></span>
                    </li>
                <?php endif; ?>

                <?php if ( $yield ) : ?>
                    <li>
                        <span class="label"><?php esc_html_e( 'Yield:', 'dish-recipes' ); ?></span>
                        <span class="value"><?php echo esc_html( $yield ); ?></span>
                    </li>
                <?php endif; ?>

                <?php if ( $difficulty && isset( $difficulty_labels[ $difficulty ] ) ) : ?>
                    <li>
                        <span class="label"><?php esc_html_e( 'Difficulty:', 'dish-recipes' ); ?></span>
                        <span class="value recipe-difficulty--<?php echo esc_attr( $difficulty ); ?>">
                            <?php echo esc_html( $difficulty_labels[ $difficulty ] ); ?>
                        </span>
                    </li>
                <?php endif; ?>

                <?php if ( $cuisine ) : ?>
                    <li>
                        <span class="label"><?php esc_html_e( 'Cuisine:', 'dish-recipes' ); ?></span>
                        <span class="value"><?php echo esc_html( $cuisine ); ?></span>
                    </li>
                <?php endif; ?>

                 ── Legacy PDF Download ─────────────────────────────────────────── 
    <?php if ( $pdf_id ) :
        $pdf_url = wp_get_attachment_url( $pdf_id );
        if ( $pdf_url ) :
            ?>
        <li class="recipe-single__pdf">
            <a href="<?php echo esc_url( $pdf_url ); ?>" target="_blank" rel="noopener" download="Download PDF"><?php esc_html_e( 'Download PDF', 'dish-recipes' ); ?></a>
        </li>
        <?php
        endif;
    endif;
    ?>
                </ul>*/ ?>
                <?php /* ── Dietary Flags ─────────────────────────────────────────── 
            <?php if ( ! empty( $dietary ) ) : ?>
                <div class="dietary--meta-flags txt--sm">
                    <p><em><?php esc_html_e( 'Dietary Flags: ', 'dish-recipes' ); ?></em>
                    <?php foreach ( $dietary as $flag ) : ?>
                        <span class="recipe-dietary-badge recipe-dietary-badge--<?php echo esc_attr( $flag ); ?>">
                            <?php echo esc_html( ucwords( str_replace( '-', ' ', $flag ) ) ); ?>, 
                        </span>
                    <?php endforeach; ?>
                    </p>
                </div>
            <?php endif; ?>
                <?php if ( ! empty( $recipe_tags ) ) : ?>
                <nav class="recipe-tags--list txt--sm" aria-label="<?php esc_attr_e( 'Recipe tags', 'dish-recipes' ); ?>">
                    <span class="recipe-tags__label"><?php esc_html_e( 'Filed under:', 'dish-recipes' ); ?></span>
                    <ul class="recipe-tags inline--list">
                        <?php foreach ( $recipe_tags as $recipe_tag ) : ?>
                            <li>
                                <a href="<?php echo esc_url( get_term_link( $recipe_tag ) ); ?>" class="recipe-tag">#<?php echo esc_html( $recipe_tag->name ); ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </nav>
            <?php endif; ?>
            </div>*/ ?>

            <?php /* ── Ingredients ─────────────────────────────────────────── */ ?>
            <?php if ( ! empty( $ingredients ) ) : ?>
                <section class="recipe--details">
                    <h2 class="section-heading sizes-lg"><?php esc_html_e( 'Recipe Ingredients', 'dish-recipes' ); ?></h2>
                    <div class="grid-general grid--2col">
                    <?php foreach ( $ingredients as $section ) : ?>
                        <div class="recipe-ingredient-section">
                            <?php if ( ! empty( $section['heading'] ) ) : ?>
                                <h3 class="card-title sizes-sm"><?php echo esc_html( $section['heading'] ); ?></h3>
                            <?php endif; ?>

                            <?php if ( ! empty( $section['items'] ) ) : ?>
                                <ul class="recipe-ingredient-list">
                                    <?php foreach ( $section['items'] as $ing ) :
                                        $qty  = trim( $ing['qty']  ?? '' );
                                        $unit = trim( $ing['unit'] ?? '' );
                                        $item = trim( $ing['item'] ?? '' );
                                        $note = trim( $ing['note'] ?? '' );

                                        if ( ! $item ) continue;
                                        ?>
                                        <li class="recipe-ingredient">
                                            <?php if ( $qty || $unit ) : ?>
                                                <span class="ingredient--qty-unit"><?php echo esc_html( trim( "{$qty} {$unit}" ) ); ?></span>
                                            <?php endif; ?>
                                            <span class="ingredient--item"><?php echo esc_html( $item ); ?></span>
                                            <?php if ( $note ) : ?>
                                                <span class="ingredient--note">- <?php echo esc_html( $note ); ?></span>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php /* ── Method ─────────────────────────────────────────── */ ?>
            <?php if ( ! empty( $method ) ) : ?>
                <section class="recipe--details">
                    <h2 class="section-heading sizes-lg"><?php esc_html_e( 'Method', 'dish-recipes' ); ?></h2>

                    <?php foreach ( $method as $section ) : ?>
                        <div class="content-wrapper">
                            <?php if ( ! empty( $section['heading'] ) ) : ?>
                                <h3 class="card-title sizes-sm"><?php echo esc_html( $section['heading'] ); ?></h3>
                            <?php endif; ?>

                            <?php if ( ! empty( $section['steps'] ) ) : ?>
                                <ol class="recipe-method-steps">
                                    <?php foreach ( $section['steps'] as $step ) : ?>
                                        <?php if ( ! empty( $step['text'] ) ) : ?>
                                            <li class="recipe-method-step"><?php echo esc_html( $step['text'] ); ?></li>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </ol>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>

            <?php /* ── Notes / Tips ─────────────────────────────────────────── */ ?>
            <?php if ( $notes ) : ?>
                <section class="recipe-single__notes">
                    <h2><?php esc_html_e( 'Notes', 'dish-recipes' ); ?></h2>
                    <div class="recipe-notes__content"><?php echo wp_kses_post( wpautop( $notes ) ); ?></div>
                </section>
            <?php endif; ?>
        </article>

    <?php endwhile; ?>

        

    </main>
    <aside class="aside class--aside">
        <h2 class="section-subtitle"><?php esc_html_e( 'More Dish', 'dish-recipes' ); ?></h2>

    <?php /* ── Related Class Templates (if dish-events active) ─────────────────────────────────────────── */ ?>
    <?php
    if ( defined( 'DISH_EVENTS_VERSION' ) ) :
        $template_ids = RecipeRepository::get_template_ids( $recipe_id );
        if ( ! empty( $template_ids ) ) :
            $class_templates = get_posts( [
                'post_type'      => 'dish_class_template',
                'post_status'    => 'publish',
                'post__in'       => $template_ids,
                'posts_per_page' => count( $template_ids ),
                'orderby'        => 'post__in',
            ] );
            ?>
        <section class="aside-section aside-recipes">
            <h3 class="aside-heading"><?php esc_html_e( 'This Recipe Is Featured In', 'dish-recipes' ); ?></h3>
            
            <?php foreach ( $class_templates as $tmpl ) : ?>
                <article class="styled-list--mini">
                    <!-- class img -->
                    <?php if ( has_post_thumbnail( $tmpl->ID ) ) : ?>
                        <a href="<?php echo esc_url( get_permalink( $tmpl->ID ) ); ?>" tabindex="-1" aria-hidden="true">
                            <?php //echo get_the_post_thumbnail( $tmpl->ID, 'thumbnail' ); ?>

                            <?php echo wp_get_attachment_image( get_post_thumbnail_id( $tmpl->ID ), 'basecamp-img-sq-sm', false, [ 'class' => 'styled-list--mini-img', 'loading' => 'lazy' ] ); ?>
                        </a>
                    <?php endif; ?>
                    <div class="styled-list--mini-body">
                        <h4 class="styled-list--mini-title"><a href="<?php echo esc_url( get_permalink( $tmpl->ID ) ); ?>"><?php echo esc_html( $tmpl->post_title ); ?></a></h4>
                    </div>
                </article>
            <?php endforeach; ?>
            
        </section>
            <?php
        endif;
    endif;
    ?>

        <?php /* ── More Recipes ─────────────────────────────────────────── */ ?>
        <?php dish_recipes_more_recipes( $recipe_id ); ?>
    </aside>
    
</div>
<?php /* ── Complete Menu ─────────────────────────────────────────── */ ?>
<?php dish_recipes_complete_menu( $recipe_id ); ?>
<?php get_footer(); ?>
