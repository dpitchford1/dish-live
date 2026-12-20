<?php
declare( strict_types=1 );
/**
 * Partial: dish_format card.
 *
 * Used in both the format archive and the [dish_formats] shortcode.
 * Expects $format (WP_Post) to be in scope from the including loop.
 *
 * Theme override: {theme}/dish-events/formats/card.php
 *
 * @package Dish\Events\Templates
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! isset( $format ) || ! ( $format instanceof WP_Post ) ) {
	return;
}

$card_url    = get_permalink( $format );
$card_title  = get_the_title( $format );
$card_thumb  = has_post_thumbnail( $format->ID );
$card_color  = (string) \Dish\Events\Data\MetaRepository::get( $format->ID, 'dish_format_color', true ) ?: '#c0392b';
?>
<article class="dish-card dish-format-card" id="format-<?php echo esc_attr( $format->ID ); ?>" style="--format-color:<?php echo esc_attr( $card_color ); ?>">

	<?php if ( $card_thumb ) : ?>
		<a href="<?php echo esc_url( $card_url ); ?>" class="dish-card__image-link" tabindex="-1" aria-hidden="true">
			<?php echo get_the_post_thumbnail( $format->ID, 'medium' ); ?>
		</a>
	<?php endif; ?>

	<div class="dish-card__body">
		<h3 class="dish-card__title">
			<a href="<?php echo esc_url( $card_url ); ?>">
				<?php echo esc_html( $card_title ); ?>
			</a>
		</h3>

		<?php if ( $format->post_excerpt ) : ?>
			<p class="dish-card__excerpt"><?php echo esc_html( $format->post_excerpt ); ?></p>
		<?php endif; ?>

		<a href="<?php echo esc_url( $card_url ); ?>" class="dish-card__link button button--secondary">
			<?php esc_html_e( 'Read More', 'dish-events' ); ?>
		</a>
	</div>

</article>
