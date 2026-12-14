<?php

declare(strict_types=1);
/**
 * Subnav template tag.
 *
 * Outputs a contextual secondary navigation for pages that have children,
 * or are themselves a child of a parent page.
 *
 * Behaviour:
 *   - Current page has children  → lists those children.
 *   - Current page is a child    → lists its siblings (parent's children).
 *   - Neither                    → outputs nothing.
 *
 * The active page's <li> receives the class `menu--selected` and its <a>
 * receives aria-current="page" for accessibility.
 *
 * Usage:
 *   Default:       <?php the_subnav(); ?>
 *   Custom label:  <?php the_subnav( 'label', 'About' ); ?>
 *
 * @package Basecamp\Frontend
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Output a contextual subnav for the current page.
 *
 * The optional key/value pair allows template-specific presentation settings.
 * A single string is also accepted as shorthand for a custom label.
 *
 * Array mode accepts label, aria_label, class, and items (title, url,
 * current, and optional link class). This is intended for plugin navigation.
 *
 * @param string|array $option Option name, label, or configuration array.
 * @param string       $value  Option value.
 * @return void
 */
function the_subnav( string|array $option = '', string $value = '' ): void {
	static $instance = 0;

	if ( is_array( $option ) ) {
		$args = wp_parse_args( $option, [
			'label'      => __( 'Filter By:', 'basecamp' ),
			'aria_label' => __( 'Section navigation', 'basecamp' ),
			'class'      => '',
			'items'      => [],
		] );
		$items      = (array) $args['items'];
		$label      = (string) $args['label'];
		$aria_label = (string) $args['aria_label'];
		$class_name = (string) $args['class'];
	} else {
		if ( ! is_page() ) {
			return;
		}

		$current_id = (int) get_queried_object_id();
		$post       = get_post( $current_id );

		if ( ! $post ) {
			return;
		}

		$parent_id = (int) $post->post_parent;
		$parent    = $parent_id ? get_post( $parent_id ) : $post;
		if ( ! $parent ) {
			return;
		}

		$children = get_pages( [
			'parent'      => $parent->ID,
			'sort_column' => 'menu_order',
			'sort_order'  => 'ASC',
			'post_status' => 'publish',
		] );
		if ( empty( $children ) ) {
			return;
		}

		$items = [ [
			'title'   => get_the_title( $parent ),
			'url'     => get_permalink( $parent ),
			'current' => $parent->ID === $current_id,
		] ];
		foreach ( $children as $child ) {
			$items[] = [
				'title'   => get_the_title( $child ),
				'url'     => get_permalink( $child ),
				'current' => $child->ID === $current_id,
			];
		}

		$label      = 'label' === $option && '' !== $value ? $value : $option;
		$label      = '' === $label ? __( 'Filter By:', 'basecamp' ) : $label;
		$aria_label = sprintf( __( '%s navigation', 'basecamp' ), get_the_title( $parent ) );
		$class_name = '';
	}

	if ( empty( $items ) ) {
		return;
	}

	++$instance;
	$input_id = 'subnav-dropdown-' . $instance;
	$classes  = trim( 'subnav--global fluid-content ' . sanitize_html_class( $class_name ) );

	?>
	<nav class="<?php echo esc_attr( $classes ); ?>" aria-label="<?php echo esc_attr( $aria_label ); ?>">
		<input type="checkbox" id="<?php echo esc_attr( $input_id ); ?>" class="subnav--checkbox" />
		<label for="<?php echo esc_attr( $input_id ); ?>" class="dropdown-btn">
			<span><?php echo esc_html( $label ); ?></span>
			<span class="arrow"></span>
		</label>
		<span class="filter-label"><?php echo esc_html( $label ); ?></span>
		<ul class="subnav--menu">
			<?php foreach ( $items as $item ) :
				if ( ! is_array( $item ) || empty( $item['title'] ) || empty( $item['url'] ) ) {
					continue;
				}
				$is_current = ! empty( $item['current'] );
				$link_class = trim( ( $is_current ? 'menu--selected ' : '' ) . sanitize_html_class( (string) ( $item['class'] ?? '' ) ) );
				?>
				<li>
					<a href="<?php echo esc_url( (string) $item['url'] ); ?>"<?php echo $link_class ? ' class="' . esc_attr( $link_class ) . '"' : ''; ?><?php echo $is_current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( (string) $item['title'] ); ?></a>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>
	<?php
}
