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

<div class="recipe-archive">

	<?php if ( ! $is_shortcode ) : ?>
		<header class="recipe-archive__header">
			<?php if ( is_tax() ) : ?>
				<h1 class="recipe-archive__title"><?php single_term_title(); ?></h1>
			<?php else : ?>
				<h1 class="recipe-archive__title"><?php esc_html_e( 'Recipes', 'dish-recipes' ); ?></h1>
			<?php endif; ?>
		</header>

		<?php /* Category filter nav */ ?>
		<?php
		if ( ! empty( $categories ) ) :
			$current_term_id = \Dish\Recipes\Data\RecipeRepository::get_current_term_id( 'dish_recipe_category' );
			?>
			<nav class="recipe-archive__filter" aria-label="<?php esc_attr_e( 'Filter recipes by category', 'dish-recipes' ); ?>">
				<a href="<?php echo esc_url( get_post_type_archive_link( 'dish_recipe' ) ); ?>"
					class="recipe-filter-btn<?php echo ! is_tax( [ 'dish_recipe_category', 'dish_recipe_tag' ] ) ? ' menu--selected' : ''; ?>"<?php echo ! is_tax( [ 'dish_recipe_category', 'dish_recipe_tag' ] ) ? ' aria-current="page"' : ''; ?>>
					<?php esc_html_e( 'All', 'dish-recipes' ); ?>
				</a>
				<?php foreach ( $categories as $cat ) : ?>
					<a href="<?php echo esc_url( $cat['url'] ); ?>"
						class="recipe-filter-btn<?php echo ( $current_term_id === $cat['id'] ) ? ' menu--selected' : ''; ?>"<?php echo ( $current_term_id === $cat['id'] ) ? ' aria-current="page"' : ''; ?> >
						<?php echo esc_html( $cat['name'] ); ?>
					</a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>

		<?php
		if ( ! empty( $tags ) ) :
			$current_tag_id = \Dish\Recipes\Data\RecipeRepository::get_current_term_id( 'dish_recipe_tag' );
			?>
			<nav class="recipe-tag-nav" aria-label="<?php esc_attr_e( 'Filter recipes by tag', 'dish-recipes' ); ?>">
				<span class="filter-label"><?php esc_html_e( 'Browse by tag', 'dish-recipes' ); ?></span>
				<ul class="recipe-tags">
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

	<?php if ( ! empty( $recipe_cards ) ) : ?>
		<div class="recipe-archive__grid recipe-archive__grid--cols-<?php echo (int) $columns; ?>">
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
		<?php get_footer(); ?>
	<?php endif; ?>

</div><!-- .recipe-archive -->
