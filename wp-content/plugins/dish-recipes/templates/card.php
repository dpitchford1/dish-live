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
	<a href="<?php echo esc_url( $recipe['url'] ); ?>" class="recipe-card__link" tabindex="-1" aria-hidden="true">
		<?php if ( $recipe['thumbnail_id'] ) : ?>
			<div class="recipe-card__picture">
				<?php echo wp_get_attachment_image( $recipe['thumbnail_id'], 'medium', false, [ 'class' => 'recipe-card__img', 'alt' => esc_attr( $recipe['title'] ) ] ); ?>
			</div>
		<?php endif; ?>
	</a>

	<div class="recipe-card__body">
		<?php if ( $recipe['category_name'] ) : ?>
			<span class="recipe-card__category"><?php echo esc_html( $recipe['category_name'] ); ?></span>
		<?php endif; ?>

		<h3 class="recipe-card__title">
			<a href="<?php echo esc_url( $recipe['url'] ); ?>">
				<?php echo esc_html( $recipe['title'] ); ?>
			</a>
		</h3>

		<?php if ( $recipe['excerpt'] ) : ?>
			<p class="recipe-card__excerpt"><?php echo esc_html( $recipe['excerpt'] ); ?></p>
		<?php endif; ?>

		<?php if ( ! empty( $recipe['tags'] ) ) : ?>
			<ul class="recipe-tags recipe-card__tags" aria-label="<?php esc_attr_e( 'Recipe tags', 'dish-recipes' ); ?>">
				<?php foreach ( $recipe['tags'] as $tag ) : ?>
					<li><a href="<?php echo esc_url( $tag['url'] ); ?>" class="recipe-tag">#<?php echo esc_html( $tag['name'] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<div class="recipe-card__meta">
			<?php if ( $recipe['computed_total'] ) : ?>
				<span class="recipe-card__time"><?php echo (int) $recipe['computed_total']; ?> <?php esc_html_e( 'min', 'dish-recipes' ); ?></span>
			<?php endif; ?>
			<?php if ( $recipe['difficulty_label'] ) : ?>
				<span class="recipe-card__difficulty recipe-card__difficulty--<?php echo esc_attr( $recipe['difficulty'] ); ?>">
					<?php echo esc_html( $recipe['difficulty_label'] ); ?>
				</span>
			<?php endif; ?>
		</div>
	</div>
</article>
