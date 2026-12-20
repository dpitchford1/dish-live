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

// When called as a WP archive template (not shortcode), prepare the bounded main query posts.
$is_shortcode = isset( $recipe_cards );

if ( ! $is_shortcode ) {
	get_header();
	global $wp_query;
	$columns      = 3;
	$recipe_cards = \Dish\Recipes\Data\RecipeRepository::prepare_card_data( $wp_query->posts );
	$categories   = \Dish\Recipes\Data\RecipeRepository::get_taxonomy_navigation( 'dish_recipe_category' );
	$tags         = \Dish\Recipes\Data\RecipeRepository::get_taxonomy_navigation( 'dish_recipe_tag' );
	$loader       = new \Dish\Recipes\Frontend\TemplateLoader();
}
?>
<?php if ( ! $is_shortcode ) : ?>
<?php /* ── Hero ─────────────────────────────────────────── */ ?>
<?php
$hero_image_id  = dish_recipes_get_hero_image_id();
$archive_heading = is_tax() ? single_term_title( '', false ) : __( 'Dish Recipes', 'dish-recipes' );
?>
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
                <h1 class="hero-heading hero-heading--lg"><?php echo esc_html( $archive_heading ); ?></h1>
            </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

    <?php /* Category filter nav */ ?>
    <?php
    if ( ! empty( $categories ) ) :
        $current_term_id = \Dish\Recipes\Data\RecipeRepository::get_current_term_id( 'dish_recipe_category' );

        $subnav_items = [ [
            'title'   => __( 'All', 'dish-recipes' ),
            'url'     => get_post_type_archive_link( 'dish_recipe' ),
            'current' => ! is_tax( [ 'dish_recipe_category', 'dish_recipe_tag' ] ),
            'class'   => 'recipe-filter-btn',
        ] ];
        foreach ( $categories as $cat ) {
            $subnav_items[] = [
                'title'   => $cat['name'],
                'url'     => $cat['url'],
                'current' => $current_term_id === $cat['id'],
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

    <?php
    if ( ! empty( $tags ) ) :
        $current_tag_id = \Dish\Recipes\Data\RecipeRepository::get_current_term_id( 'dish_recipe_tag' );
        ?>
        <nav class="recipe-tag-nav content--utility fluid-content" aria-label="<?php esc_attr_e( 'Filter recipes by tag', 'dish-recipes' ); ?>">
            <span class="filter-label"><?php esc_html_e( 'Browse by tag', 'dish-recipes' ); ?></span>
            <ul class="recipe-tags is--flex-list">
                <?php foreach ( $tags as $tag ) : ?>
                    <li>
                        <a href="<?php echo esc_url( $tag['url'] ); ?>" class="recipe-tag<?php echo ( $current_tag_id === $tag['id'] ) ? ' menu--selected' : ''; ?>"<?php echo ( $current_tag_id === $tag['id'] ) ? ' aria-current="page"' : ''; ?>>
                            #<?php echo esc_html( $tag['name'] ); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<?php if ( ! $is_shortcode ) : ?>
<?php /* ── Main Content ─────────────────────────────────────────── */ ?>
<main id="main-content" class="main--content fluid-content event--region">
<?php endif; ?>

<?php if ( ! $is_shortcode ) : ?>
    <?php if ( ! $hero_image_id ) : ?>
        <h1 class="section-heading sizes-lg"><?php echo esc_html( $archive_heading ); ?></h1>
    <?php endif; ?>
    <?php if ( ! is_tax() ) : ?>
        <h2 class="section-heading sizes-lg"><?php esc_html_e( 'Dish Recipe Collection', 'dish-recipes' ); ?></h2>
        <p><?php esc_html_e( 'Explore our collection of delicious dish recipes.', 'dish-recipes' ); ?></p>
    <?php endif; ?>
<?php endif; ?>

<?php if ( ! empty( $recipe_cards ) ) : ?>
    <div class="grid-general grid--<?php echo esc_attr( $is_shortcode ? (int) $columns : 4 ); ?>col">
        <?php foreach ( $recipe_cards as $recipe ) :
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