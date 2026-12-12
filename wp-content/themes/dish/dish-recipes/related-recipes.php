<?php
/**
 * Related recipes block — rendered on dish_class_template single pages.
 *
 * Loaded by RelatedRecipes::render() via TemplateLoader.
 * Theme override: {theme}/dish-recipes/related-recipes.php
 *
 * @package Dish\Recipes
 *
 * @var \WP_Post[]                           $recipes
 * @var \Dish\Recipes\Frontend\TemplateLoader $loader
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( empty( $recipes ) ) {
	return;
}
?>

<section class="related-recipes">
	<h2 class="section-heading sizes-lg text--centered"><?php esc_html_e( 'Dish Recipes You May Like', 'dish-recipes' ); ?></h2>

	<div class="grid-general grid--3col tight--grid">
		<?php foreach ( $recipes as $recipe ) :
			$loader->load_template( 'card.php', [
				'recipe' => $recipe,
				'loader' => $loader,
			] );
		endforeach; ?>
	</div>
</section>
