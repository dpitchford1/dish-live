<?php
/**
 * Recipe card partial.
 *
 * Used in:
 *   - archive.php grid
 *   - related-recipes.php on class template pages
 *   - [dish_recipe id=""] shortcode
 *
 * Theme override: {theme}/dish-recipes/card.php
 *
 * @package Dish\Recipes
 *
 * @var \WP_Post $recipe  The recipe post object.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! isset( $recipe ) || ! is_array( $recipe ) || empty( $recipe['id'] ) ) {
	return;
}
?>

<article class="recipe-card">
    <?php if ( $recipe['category_name'] ) : ?>
        <span class="card--category"><?php echo esc_html( $recipe['category_name'] ); ?></span>
    <?php endif; ?>
	<a href="<?php echo esc_url( $recipe['url'] ); ?>" class="recipe-card--link" tabindex="-1" aria-hidden="true">
		<?php if ( $recipe['thumbnail_id'] ) : ?>
			
		<?php echo wp_get_attachment_image( $recipe['thumbnail_id'], 'medium', false, [ 'class' => 'recipe-card--img', 'alt' => esc_attr( $recipe['title'] ) ] ); ?>
			
		<?php endif; ?>
	</a>

	<div class="recipe-card--body">
		<h3 class="card-title sizes-sm"><a href="<?php echo esc_url( $recipe['url'] ); ?>"><?php echo esc_html( $recipe['title'] ); ?></a></h3>

		<?php if ( $recipe['excerpt'] ) : ?>
			<p class="recipe-card--excerpt"><?php echo esc_html( $recipe['excerpt'] ); ?></p>
		<?php endif; ?>

		<?php if ( ! empty( $recipe['tags'] ) ) : ?>
			<ul class="recipe-tags recipe-card--tags is--flex-list" aria-label="<?php esc_attr_e( 'Recipe tags', 'dish-recipes' ); ?>">
				<?php foreach ( $recipe['tags'] as $tag ) : ?>
					<li><a href="<?php echo esc_url( $tag['url'] ); ?>" class="recipe-tag">#<?php echo esc_html( $tag['name'] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
</article>
