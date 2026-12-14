<?php
/**
 * Recipe archive template.
 *
 * Used for:
 *   - is_post_type_archive('dish_recipe')   → /recipes/
 *   - is_tax('dish_recipe_category')        → /recipes/mains/ etc.
 *   - is_tax('dish_recipe_tag')             → /recipes/tags/quick/ etc.
 *
 * Loaded by TemplateLoader. Theme override: {theme}/dish-recipes/archive.php
 *
 * When called from [dish_recipes] shortcode, $recipes and $loader are
 * passed via extract() by TemplateLoader::load_template().
 * When loaded as the WP archive template, the standard loop is used.
 *
 * @package Dish\Recipes
 *
 * @var \WP_Post[]             $recipes  (set when called from shortcode only)
 * @var int                    $columns  (set when called from shortcode only)
 * @var \Dish\Recipes\Frontend\TemplateLoader $loader
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// When called as a WP archive template (not shortcode), collect posts from loop.
$is_shortcode = isset( $recipes );

if ( ! $is_shortcode ) {
	get_header();
	$columns = 3;
	$recipes = [];
	while ( have_posts() ) {
		the_post();
		$recipes[] = get_post();
	}
	$loader = new \Dish\Recipes\Frontend\TemplateLoader();
}
?>
<?php if ( ! $is_shortcode ) : ?>
<?php /* ── Hero ─────────────────────────────────────────── */ ?>
<?php $hero_image_id = dish_recipes_get_hero_image_id(); ?>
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
                <h1 class="hero-heading hero-heading--lg"><?php echo is_tax() ? esc_html( single_term_title( '', false ) ) : esc_html__( 'Dish Recipes', 'dish-recipes' ); ?></h1>
            </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

    <?php /* Category filter nav */ ?>
    <?php
    $categories = get_terms( [
        'taxonomy'   => 'dish_recipe_category',
        'hide_empty' => true,
        'orderby'    => 'name',
    ] );
    if ( ! is_wp_error( $categories ) && ! empty( $categories ) ) :
        $current_term = is_tax( 'dish_recipe_category' ) ? get_queried_object() : null;

        $subnav_items = [ [
            'title'   => __( 'All', 'dish-recipes' ),
            'url'     => get_post_type_archive_link( 'dish_recipe' ),
            'current' => ! is_tax( [ 'dish_recipe_category', 'dish_recipe_tag' ] ),
            'class'   => 'recipe-filter-btn',
        ] ];
        foreach ( $categories as $cat ) {
            $category_link = get_term_link( $cat );
            if ( is_wp_error( $category_link ) ) {
                continue;
            }
            $subnav_items[] = [
                'title'   => $cat->name,
                'url'     => $category_link,
                'current' => $current_term && $current_term->term_id === $cat->term_id,
                'class'   => 'recipe-filter-btn',
            ];
        }
        the_subnav( [
            'label'      => __( 'Filter By category:', 'dish-recipes' ),
            'aria_label' => __( 'Filter recipes by category', 'dish-recipes' ),
            'items'      => $subnav_items,
        ] );
    endif;
    ?>

    <?php /*
    $tags = get_terms( [
        'taxonomy'   => 'dish_recipe_tag',
        'hide_empty' => true,
        'orderby'    => 'name',
    ] );
    if ( ! is_wp_error( $tags ) && ! empty( $tags ) ) :
        $current_tag = is_tax( 'dish_recipe_tag' ) ? get_queried_object() : null;
        ?>
        <nav class="recipe-tag-nav content--utility fluid-content" aria-label="<?php esc_attr_e( 'Filter recipes by tag', 'dish-recipes' ); ?>">
            <span class="filter-label"><?php esc_html_e( 'Browse by tag', 'dish-recipes' ); ?></span>
            <ul class="recipe-tags is--flex-list">
                <?php foreach ( $tags as $tag ) : ?>
                    <li>
                        <a href="<?php echo esc_url( get_term_link( $tag ) ); ?>" class="recipe-tag<?php echo ( $current_tag && $current_tag->term_id === $tag->term_id ) ? ' menu--selected' : ''; ?>">
                            #<?php echo esc_html( $tag->name ); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    <?php endif; */ ?>
<?php endif; ?>

<?php if ( ! $is_shortcode ) : ?>
<?php /* ── Main Content ─────────────────────────────────────────── */ ?>
<main id="main-content" class="main--content fluid-content event--region">
<?php endif; ?>

<?php if ( ! $is_shortcode ) : ?>
    <?php if ( is_tax() ) : ?>
        <h2 class="section-heading sizes-lg"><?php single_term_title(); ?></h2>
    <?php else : ?>
        <h2 class="section-heading sizes-lg"><?php esc_html_e( 'Dish Recipe Collection', 'dish-recipes' ); ?></h2>
        <p><?php esc_html_e( 'Explore our collection of delicious dish recipes.', 'dish-recipes' ); ?></p>
    <?php endif; ?>
<?php endif; ?>

<?php if ( ! empty( $recipes ) ) : ?>
    <div class="grid-general grid--<?php echo esc_attr( $is_shortcode ? (int) $columns : 4 ); ?>col">
        <?php foreach ( $recipes as $recipe ) :
            $loader->load_template( 'card.php', [
                'recipe' => $recipe,
                'loader' => $loader,
            ] );
        endforeach; ?>
    </div>
<?php else : ?>
    <p class="recipe-archive__empty"><?php esc_html_e( 'No recipes found.', 'dish-recipes' ); ?></p>
<?php endif; ?>

<?php if ( ! $is_shortcode ) : ?>
    <?php the_posts_pagination(); ?>
<?php endif; ?>

<?php if ( ! $is_shortcode ) : ?>
</main>
<?php get_footer(); ?>
<?php endif; ?>