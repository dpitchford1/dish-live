<?php
/**
 * Basecamp SEO integration for Dish Recipes.
 *
 * @package Dish\Recipes\SEO
 */

declare( strict_types=1 );

namespace Dish\Recipes\SEO;

use Dish\Recipes\Admin\CategoryMeta;
use Dish\Recipes\Admin\Settings;

/**
 * Supplies recipe context to Basecamp's title and metadata filters.
 */
final class RecipeSeo {

	private const SEP = ' - ';

	/**
	 * Register hooks and the Basecamp title extension.
	 *
	 * @param \Dish\Recipes\Core\Loader $loader
	 * @return void
	 */
	public function register_hooks( \Dish\Recipes\Core\Loader $loader ): void {
		$loader->add_action( 'init', $this, 'register_title_extension', 20 );
		$loader->add_filter( 'basecamp_og_title', $this, 'social_title' );
		$loader->add_filter( 'basecamp_meta_description', $this, 'meta_description' );
		$loader->add_filter( 'basecamp_og_image', $this, 'social_image' );
	}

	/**
	 * Register this plugin's title extension once the theme SEO module is loaded.
	 *
	 * @return void
	 */
	public function register_title_extension(): void {
		if ( class_exists( 'Basecamp\SEO\TitleManager' ) ) {
			\Basecamp\SEO\TitleManager::register_extension( self::class );
		}
	}

	/**
	 * Return a hierarchical title for recipe contexts.
	 *
	 * @param string|null $title Existing title.
	 * @return string|null
	 */
	public static function maybe_title( $title ) {
		if ( ! self::is_recipe_context() ) {
			return null;
		}

		$site = get_bloginfo( 'name' );

		if ( is_singular( 'dish_recipe' ) ) {
			$parts = [ get_the_title() ];
			$categories = get_the_terms( get_the_ID(), 'dish_recipe_category' );
			if ( is_array( $categories ) && ! empty( $categories ) ) {
				$parts[] = $categories[0]->name;
			}
			$parts[] = __( 'Recipes', 'dish-recipes' );
			$parts[] = $site;
			return implode( self::SEP, array_filter( $parts ) );
		}

		if ( is_tax( 'dish_recipe_category' ) ) {
			$term = get_queried_object();
			if ( $term instanceof \WP_Term ) {
				return implode( self::SEP, [ $term->name, __( 'Recipes', 'dish-recipes' ), $site ] );
			}
		}

		if ( is_tax( 'dish_recipe_tag' ) ) {
			$term = get_queried_object();
			if ( $term instanceof \WP_Term ) {
				return implode( self::SEP, [ $term->name, __( 'Recipe Tags', 'dish-recipes' ), __( 'Recipes', 'dish-recipes' ), $site ] );
			}
		}

		if ( is_post_type_archive( 'dish_recipe' ) ) {
			return implode( self::SEP, [ __( 'Recipes', 'dish-recipes' ), $site ] );
		}

		return null;
	}

	/**
	 * Apply recipe titles to Open Graph and Twitter titles.
	 */
	public function social_title( string $title ): string {
		$result = self::maybe_title( $title );
		return null !== $result ? $result : $title;
	}

	/**
	 * Supply recipe-specific descriptions for theme meta output.
	 */
	public function meta_description( string $description ): string {
		if ( is_singular( 'dish_recipe' ) ) {
			global $post;
			if ( $post instanceof \WP_Post ) {
				if ( has_excerpt( $post->ID ) ) {
					return wp_strip_all_tags( get_the_excerpt( $post ) );
				}
				$content = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
				if ( '' !== trim( $content ) ) {
					return wp_trim_words( $content, 30, '...' );
				}
			}
		}

		if ( is_tax( [ 'dish_recipe_category', 'dish_recipe_tag' ] ) ) {
			$term = get_queried_object();
			if ( $term instanceof \WP_Term && '' !== trim( (string) $term->description ) ) {
				return wp_strip_all_tags( $term->description );
			}
		}

		if ( is_post_type_archive( 'dish_recipe' ) ) {
			$post_type = get_post_type_object( 'dish_recipe' );
			if ( $post_type instanceof \WP_Post_Type && '' !== trim( (string) $post_type->description ) ) {
				return wp_strip_all_tags( $post_type->description );
			}
		}

		return $description;
	}

	/**
	 * Supply recipe, category, or archive imagery to social metadata.
	 */
	public function social_image( string $image ): string {
		if ( is_singular( 'dish_recipe' ) ) {
			$image_id = (int) get_post_thumbnail_id( get_the_ID() );
			if ( $image_id ) {
				$url = wp_get_attachment_image_url( $image_id, 'full' );
				if ( $url ) {
					return esc_url( $url );
				}
			}
		}

		if ( is_tax( 'dish_recipe_category' ) ) {
			$term = get_queried_object();
			if ( $term instanceof \WP_Term ) {
				$image_id = CategoryMeta::get_image_id( $term );
				if ( $image_id ) {
					$url = wp_get_attachment_image_url( $image_id, 'full' );
					if ( $url ) {
						return esc_url( $url );
					}
				}
			}
		}

		if ( self::is_recipe_context() ) {
			$image_id = (int) Settings::get( 'archive_image_id', 0 );
			if ( $image_id ) {
				$url = wp_get_attachment_image_url( $image_id, 'full' );
				if ( $url ) {
					return esc_url( $url );
				}
			}
		}

		return $image;
	}

	private static function is_recipe_context(): bool {
		return is_singular( 'dish_recipe' )
			|| is_post_type_archive( 'dish_recipe' )
			|| is_tax( [ 'dish_recipe_category', 'dish_recipe_tag' ] );
	}
}
