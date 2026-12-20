<?php
/**
 * Recipe data repository.
 *
 * Stateless static class — retrieval and view-data preparation only.
 * Query methods return bounded collections of WP_Post objects; view helpers
 * return prepared arrays for templates.
 *
 * @package Dish\Recipes\Data
 */

declare( strict_types=1 );

namespace Dish\Recipes\Data;

/**
 * Class RecipeRepository
 */
final class RecipeRepository {

	private const MAX_COLLECTION_ITEMS       = 100;
	private const MAX_RELATED_RECIPES        = 24;
	private const MAX_RELATED_TEMPLATE_IDS   = 20;
	private const MAX_MENU_CATEGORIES        = 12;
	private const MAX_MENU_CANDIDATE_RECIPES = 72;
	private const DIFFICULTY_LABELS          = [
		'easy'     => 'Easy',
		'medium'   => 'Medium',
		'advanced' => 'Advanced',
	];

	/**
	 * Normalize a public collection limit.
	 */
	private static function bounded_limit( int $limit, int $default, int $maximum = self::MAX_COLLECTION_ITEMS ): int {
		return min( max( 1, $limit > 0 ? $limit : $default ), $maximum );
	}

	/**
	 * Decode the bounded related-template ID list stored on a recipe.
	 *
	 * @return int[]
	 */
	private static function decode_template_ids( int $recipe_id ): array {
		$raw = get_post_meta( $recipe_id, 'dish_recipe_template_ids', true );
		if ( ! $raw ) {
			return [];
		}

		$decoded = json_decode( $raw, true );
		if ( ! is_array( $decoded ) ) {
			return [];
		}

		return array_slice(
			array_values( array_unique( array_filter( array_map( 'absint', $decoded ) ) ) ),
			0,
			self::MAX_RELATED_TEMPLATE_IDS
		);
	}

	/**
	 * Remove recipes that are no longer publicly viewable.
	 *
	 * @param \WP_Post[] $posts
	 * @return \WP_Post[]
	 */
	private static function filter_publicly_viewable( array $posts ): array {
		return array_values(
			array_filter(
				$posts,
				static fn( $post ): bool => $post instanceof \WP_Post
					&& 'dish_recipe' === $post->post_type
					&& 'publish' === $post->post_status
					&& is_post_publicly_viewable( $post )
					&& ! post_password_required( $post )
			)
		);
	}

	// -------------------------------------------------------------------------
	// Single record
	// -------------------------------------------------------------------------

	/**
	 * Retrieve a single recipe post by ID.
	 *
	 * @param int $recipe_id Post ID of the dish_recipe.
	 * @return \WP_Post|null
	 */
	public static function get( int $recipe_id ): ?\WP_Post {
		$post = get_post( $recipe_id );

		if ( ! self::can_view_recipe( $post ) ) {
			return null;
		}

		return $post;
	}

	/**
	 * Determine whether a recipe may be rendered in the current context.
	 */
	private static function can_view_recipe( mixed $post ): bool {
		if ( ! $post instanceof \WP_Post || 'dish_recipe' !== $post->post_type ) {
			return false;
		}

		if ( 'publish' === $post->post_status ) {
			return is_post_publicly_viewable( $post ) && ! post_password_required( $post );
		}

		return is_preview()
			&& in_array( $post->post_status, [ 'draft', 'future', 'pending', 'private' ], true )
			&& current_user_can( 'read_post', $post->ID );
	}

	// -------------------------------------------------------------------------
	// Collections
	// -------------------------------------------------------------------------

	/**
	 * Get all published recipes that reference a given class template ID.
	 *
	 * This is the single-source-of-truth lookup for the recipe ↔ class
	 * relationship. Relationships are stored on the recipe via
	 * dish_recipe_template_ids (JSON int array). dish-events stores nothing.
	 *
	 * @param int $template_id Post ID of the dish_class_template.
	 * @return \WP_Post[]
	 */
	public static function get_by_template_id( int $template_id, int $limit = 6 ): array {
		$query = new \WP_Query( [
			'post_type'      => 'dish_recipe',
			'post_status'    => 'publish',
			'posts_per_page' => self::bounded_limit( $limit, 6, self::MAX_RELATED_RECIPES ),
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
			'meta_query'     => [
				[
					'key'     => 'dish_recipe_template_ids',
					'value'   => '"' . $template_id . '"',
					'compare' => 'LIKE', // IDs stored as JSON string array e.g. ["123","456"]
				],
			],
		] );

		return self::filter_publicly_viewable( $query->posts );
	}

	/**
	 * Get published recipes filtered by dish_recipe_category term slug.
	 *
	 * @param string $category_slug Term slug.
	 * @param int    $limit         Max posts to return.
	 * @return \WP_Post[]
	 */
	public static function get_by_category( string $category_slug, int $limit = 12 ): array {
		$query = new \WP_Query( [
			'post_type'      => 'dish_recipe',
			'post_status'    => 'publish',
			'posts_per_page' => self::bounded_limit( $limit, 12 ),
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
			'tax_query'      => [
				[
					'taxonomy' => 'dish_recipe_category',
					'field'    => 'slug',
					'terms'    => $category_slug,
				],
			],
		] );

		return self::filter_publicly_viewable( $query->posts );
	}

	/**
	 * Get the most recently published recipes.
	 *
	 * @param int $limit Max posts to return.
	 * @return \WP_Post[]
	 */
	public static function get_recent( int $limit = 6 ): array {
		$query = new \WP_Query( [
			'post_type'      => 'dish_recipe',
			'post_status'    => 'publish',
			'posts_per_page' => self::bounded_limit( $limit, 6 ),
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		] );

		return self::filter_publicly_viewable( $query->posts );
	}

	/**
	 * Get recipes from the same category as a given recipe, excluding itself.
	 *
	 * Uses a deterministic offset derived from $recipe_id so the same recipe
	 * always surfaces the same suggestions — no rand() DB overhead, no cache
	 * busting on every page load.
	 *
	 * @param int $recipe_id  The current recipe post ID.
	 * @param int $limit      Number of recipes to return.
	 * @return \WP_Post[]
	 */
	public static function get_same_category( int $recipe_id, int $limit = 3 ): array {
		$limit = self::bounded_limit( $limit, 3, self::MAX_RELATED_RECIPES );
		$terms = get_the_terms( $recipe_id, 'dish_recipe_category' );

		if ( ! $terms || is_wp_error( $terms ) ) {
			return [];
		}

		$term_ids = wp_list_pluck( $terms, 'term_id' );
		$pool     = ( new \WP_Query( [
			'post_type'      => 'dish_recipe',
			'post_status'    => 'publish',
			'posts_per_page' => min( $limit * 8, self::MAX_RELATED_RECIPES ),
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
			'post__not_in'   => [ $recipe_id ],
			'tax_query'      => [
				[
					'taxonomy' => 'dish_recipe_category',
					'field'    => 'term_id',
					'terms'    => $term_ids,
					'operator' => 'IN',
				],
			],
		] ) )->posts;
		$pool = self::filter_publicly_viewable( $pool );

		if ( empty( $pool ) ) {
			return [];
		}

		$offset = $recipe_id % count( $pool );
		$pool   = array_merge( array_slice( $pool, $offset ), array_slice( $pool, 0, $offset ) );

		return array_slice( $pool, 0, $limit );
	}

	/**
	 * Get one recipe from each category the given recipe does NOT belong to.
	 *
	 * Intended for a "Complete the Menu" feature. Returns an associative array
	 * keyed by category term ID, each value a single WP_Post.
	 * Categories with no eligible recipes are omitted.
	 *
	 * Uses the same deterministic offset strategy as get_same_category().
	 *
	 * @param int $recipe_id  The current recipe post ID.
	 * @return array<int, array{ term: \WP_Term, recipe: \WP_Post }>
	 */
	public static function get_one_per_other_category( int $recipe_id ): array {
		$current_terms = get_the_terms( $recipe_id, 'dish_recipe_category' );
		$current_ids   = ( $current_terms && ! is_wp_error( $current_terms ) )
			? wp_list_pluck( $current_terms, 'term_id' )
			: [];
		$all_terms = get_terms( [
			'taxonomy'   => 'dish_recipe_category',
			'hide_empty' => true,
			'orderby'    => 'name',
			'order'      => 'ASC',
			'number'     => self::MAX_MENU_CATEGORIES,
			'exclude'    => $current_ids,
		] );

		if ( is_wp_error( $all_terms ) || empty( $all_terms ) ) {
			return [];
		}

		$term_ids  = wp_list_pluck( $all_terms, 'term_id' );
		$candidates = self::filter_publicly_viewable(
			( new \WP_Query( [
				'post_type'      => 'dish_recipe',
				'post_status'    => 'publish',
				'posts_per_page' => self::MAX_MENU_CANDIDATE_RECIPES,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
				'post__not_in'   => [ $recipe_id ],
				'tax_query'      => [
					[
						'taxonomy' => 'dish_recipe_category',
						'field'    => 'term_id',
						'terms'    => $term_ids,
						'operator' => 'IN',
					],
				],
			] ) )->posts
		);
		$candidate_ids = wp_list_pluck( $candidates, 'ID' );
		update_object_term_cache( $candidate_ids, 'dish_recipe_category' );
		$pools = array_fill_keys( $term_ids, [] );

		foreach ( $candidates as $recipe ) {
			$recipe_terms = get_the_terms( $recipe->ID, 'dish_recipe_category' );
			if ( ! is_array( $recipe_terms ) ) {
				continue;
			}

			foreach ( $recipe_terms as $recipe_term ) {
				if ( isset( $pools[ $recipe_term->term_id ] ) ) {
					$pools[ $recipe_term->term_id ][] = $recipe;
				}
			}
		}

		$result = [];
		foreach ( $all_terms as $term ) {
			$pool = $pools[ $term->term_id ];
			if ( empty( $pool ) ) {
				continue;
			}

			$offset = ( $recipe_id + $term->term_id ) % count( $pool );
			$result[ $term->term_id ] = [
				'term'   => $term,
				'recipe' => $pool[ $offset ],
			];
		}

		return $result;
	}

	/**
	 * Get all published recipes, optionally limited.
	 *
	 * @param int $limit Max posts to return.
	 * @return \WP_Post[]
	 */
	public static function get_all( int $limit = 12 ): array {
		$query = new \WP_Query( [
			'post_type'      => 'dish_recipe',
			'post_status'    => 'publish',
			'posts_per_page' => self::bounded_limit( $limit, 12 ),
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		] );

		return self::filter_publicly_viewable( $query->posts );
	}

	/**
	 * Prepare recipe cards in one bounded cache warm-up pass.
	 *
	 * @param \WP_Post[] $posts Recipe posts.
	 * @return array<int, array<string, mixed>>
	 */
	public static function prepare_card_data( array $posts ): array {
		$posts = array_slice( self::filter_publicly_viewable( $posts ), 0, self::MAX_COLLECTION_ITEMS );
		$ids   = wp_list_pluck( $posts, 'ID' );

		update_meta_cache( 'post', $ids );
		update_object_term_cache( $ids, [ 'dish_recipe_category', 'dish_recipe_tag' ] );
		$cards = [];

		foreach ( $posts as $post ) {
			$prep_time  = (int) get_post_meta( $post->ID, 'dish_recipe_prep_time', true );
			$cook_time  = (int) get_post_meta( $post->ID, 'dish_recipe_cook_time', true );
			$total_time = (int) get_post_meta( $post->ID, 'dish_recipe_total_time', true );
			$difficulty = (string) get_post_meta( $post->ID, 'dish_recipe_difficulty', true );
			$categories = get_the_terms( $post->ID, 'dish_recipe_category' );
			$tag_terms  = get_the_terms( $post->ID, 'dish_recipe_tag' );
			$tags       = [];

			if ( is_array( $tag_terms ) ) {
				foreach ( $tag_terms as $tag ) {
					$url = get_term_link( $tag );
					if ( ! is_wp_error( $url ) ) {
						$tags[] = [ 'name' => $tag->name, 'url' => $url ];
					}
				}
			}

			$cards[] = [
				'id'               => (int) $post->ID,
				'title'            => $post->post_title,
				'url'              => (string) get_permalink( $post ),
				'excerpt'          => $post->post_excerpt ? wp_trim_words( $post->post_excerpt, 20 ) : '',
				'thumbnail_id'     => (int) get_post_thumbnail_id( $post ),
				'category_name'    => is_array( $categories ) && ! empty( $categories ) ? $categories[0]->name : '',
				'tags'             => $tags,
				'difficulty'       => $difficulty,
				'difficulty_label' => self::DIFFICULTY_LABELS[ $difficulty ] ?? '',
				'yield'            => (string) get_post_meta( $post->ID, 'dish_recipe_yield', true ),
				'computed_total'   => $total_time ?: ( $prep_time + $cook_time ),
			];
		}

		return $cards;
	}

	/**
	 * Get bounded taxonomy navigation entries with primed links.
	 *
	 * @return array<int, array{id: int, name: string, url: string}>
	 */
	public static function get_taxonomy_navigation( string $taxonomy, int $limit = 50 ): array {
		$terms = get_terms( [
			'taxonomy'   => $taxonomy,
			'hide_empty' => true,
			'orderby'    => 'name',
			'number'     => self::bounded_limit( $limit, 50 ),
		] );

		if ( is_wp_error( $terms ) ) {
			return [];
		}

		$items = [];
		foreach ( $terms as $term ) {
			$url = get_term_link( $term );
			if ( ! is_wp_error( $url ) ) {
				$items[] = [
					'id'   => (int) $term->term_id,
					'name' => $term->name,
					'url'  => $url,
				];
			}
		}

		return $items;
	}

	/**
	 * Get the current queried recipe ID.
	 */
	public static function get_current_recipe_id(): int {
		return is_singular( 'dish_recipe' ) ? (int) get_queried_object_id() : 0;
	}

	/**
	 * Get the queried term ID without requiring templates to read term state.
	 */
	public static function get_current_term_id( string $taxonomy ): int {
		if ( ! is_tax( $taxonomy ) ) {
			return 0;
		}

		return (int) get_queried_object_id();
	}

	/**
	 * Prepare a recipe's single-view data.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_single_view_data( int $recipe_id ): array {
		$recipe = self::get( $recipe_id );
		if ( ! $recipe ) {
			return [];
		}

		$prep_time  = (int) get_post_meta( $recipe_id, 'dish_recipe_prep_time', true );
		$cook_time  = (int) get_post_meta( $recipe_id, 'dish_recipe_cook_time', true );
		$total_time = (int) get_post_meta( $recipe_id, 'dish_recipe_total_time', true );
		$dietary    = json_decode( (string) get_post_meta( $recipe_id, 'dish_recipe_dietary_flags', true ), true );
		$tags       = get_the_terms( $recipe_id, 'dish_recipe_tag' );
		$categories = get_the_terms( $recipe_id, 'dish_recipe_category' );
		$tag_data   = [];

		if ( is_array( $tags ) ) {
			foreach ( $tags as $tag ) {
				$url = get_term_link( $tag );
				if ( ! is_wp_error( $url ) ) {
					$tag_data[] = [ 'name' => $tag->name, 'url' => $url ];
				}
			}
		}

		return [
			'id'                => $recipe_id,
			'title'             => $recipe->post_title,
			'content'           => (string) apply_filters( 'the_content', $recipe->post_content ),
			'excerpt'           => (string) apply_filters( 'the_excerpt', get_the_excerpt( $recipe ) ),
			'thumbnail_id'      => (int) get_post_thumbnail_id( $recipe ),
			'prep_time'         => $prep_time,
			'cook_time'         => $cook_time,
			'total_time'        => $total_time,
			'computed_total'    => $total_time ?: ( $prep_time + $cook_time ),
			'yield'             => (string) get_post_meta( $recipe_id, 'dish_recipe_yield', true ),
			'difficulty'        => (string) get_post_meta( $recipe_id, 'dish_recipe_difficulty', true ),
			'difficulty_labels' => self::DIFFICULTY_LABELS,
			'cuisine'           => (string) get_post_meta( $recipe_id, 'dish_recipe_cuisine', true ),
			'course'            => (string) get_post_meta( $recipe_id, 'dish_recipe_course', true ),
			'notes'             => (string) get_post_meta( $recipe_id, 'dish_recipe_notes', true ),
			'dietary'           => is_array( $dietary ) ? $dietary : [],
			'tags'              => $tag_data,
			'category_id'       => is_array( $categories ) && ! empty( $categories ) ? (int) $categories[0]->term_id : 0,
			'categories'        => self::get_taxonomy_navigation( 'dish_recipe_category' ),
			'pdf_url'           => self::get_pdf_attachment_url( $recipe_id ),
			'ingredients'       => self::get_ingredients( $recipe_id ),
			'method'            => self::get_method( $recipe_id ),
			'class_templates'   => self::get_related_class_templates( $recipe_id ),
		];
	}

	/**
	 * Return prepared, publicly viewable related class templates.
	 *
	 * @return array<int, array{id: int, title: string, url: string, thumbnail_id: int}>
	 */
	public static function get_related_class_templates( int $recipe_id ): array {
		if ( ! post_type_exists( 'dish_class_template' ) ) {
			return [];
		}

		$ids = self::decode_template_ids( $recipe_id );
		if ( empty( $ids ) ) {
			return [];
		}

		$posts = get_posts( [
			'post_type'      => 'dish_class_template',
			'post_status'    => 'publish',
			'post__in'       => $ids,
			'posts_per_page' => count( $ids ),
			'orderby'        => 'post__in',
			'no_found_rows'  => true,
		] );
		$data = [];
		foreach ( $posts as $post ) {
			if ( ! is_post_publicly_viewable( $post ) ) {
				continue;
			}
			$data[] = [
				'id'           => (int) $post->ID,
				'title'        => $post->post_title,
				'url'          => (string) get_permalink( $post ),
				'thumbnail_id' => (int) get_post_thumbnail_id( $post ),
			];
		}

		return $data;
	}

	// -------------------------------------------------------------------------
	// Meta helpers
	// -------------------------------------------------------------------------

	/**
	 * Get the ingredient sections for a recipe.
	 *
	 * @param int $recipe_id
	 * @return array<int, array{heading: string, items: array<int, array{qty: string, unit: string, item: string, note: string}>}>
	 */
	public static function get_ingredients( int $recipe_id ): array {
		$raw = get_post_meta( $recipe_id, 'dish_recipe_ingredients', true );

		if ( ! $raw ) {
			return [];
		}

		$decoded = json_decode( $raw, true );

		return is_array( $decoded ) ? $decoded : [];
	}

	/**
	 * Get the method sections for a recipe.
	 *
	 * @param int $recipe_id
	 * @return array<int, array{heading: string, steps: array<int, array{step: int, text: string}>}>
	 */
	public static function get_method( int $recipe_id ): array {
		$raw = get_post_meta( $recipe_id, 'dish_recipe_method', true );

		if ( ! $raw ) {
			return [];
		}

		$decoded = json_decode( $raw, true );

		return is_array( $decoded ) ? $decoded : [];
	}

	/**
	 * Get the related class template IDs for a recipe.
	 *
	 * @param int $recipe_id
	 * @return int[]
	 */
	public static function get_template_ids( int $recipe_id ): array {
		if ( ! post_type_exists( 'dish_class_template' ) ) {
			return [];
		}

		$ids = self::decode_template_ids( $recipe_id );
		if ( empty( $ids ) ) {
			return [];
		}

		$posts = get_posts( [
			'post_type'      => 'dish_class_template',
			'post_status'    => 'publish',
			'post__in'       => $ids,
			'posts_per_page' => count( $ids ),
			'orderby'        => 'post__in',
			'no_found_rows'  => true,
		] );
		$valid_ids = [];
		foreach ( $posts as $post ) {
			if ( is_post_publicly_viewable( $post ) ) {
				$valid_ids[] = (int) $post->ID;
			}
		}

		return $valid_ids;
	}

	/**
	 * Get a validated PDF attachment URL for a recipe.
	 *
	 * @param int $recipe_id
	 * @return string
	 */
	public static function get_pdf_attachment_url( int $recipe_id ): string {
		$attachment_id = (int) get_post_meta( $recipe_id, 'dish_recipe_pdf_id', true );
		$attachment    = get_post( $attachment_id );

		if (
			! $attachment instanceof \WP_Post
			|| 'attachment' !== $attachment->post_type
			|| 'application/pdf' !== $attachment->post_mime_type
		) {
			return '';
		}

		return (string) wp_get_attachment_url( $attachment_id );
	}

	/**
	 * Flatten all ingredient sections into a simple string array for schema output.
	 *
	 * Google's recipeIngredient spec does not support sections — all items are
	 * flattened to "qty unit item, note" strings regardless of section heading.
	 *
	 * @param int $recipe_id
	 * @return string[]
	 */
	public static function get_ingredients_flat( int $recipe_id ): array {
		$sections = self::get_ingredients( $recipe_id );
		$flat     = [];

		foreach ( $sections as $section ) {
			foreach ( $section['items'] ?? [] as $ing ) {
				$qty  = trim( $ing['qty']  ?? '' );
				$unit = trim( $ing['unit'] ?? '' );
				$item = trim( $ing['item'] ?? '' );
				$note = trim( $ing['note'] ?? '' );

				if ( '' === $item ) {
					continue;
				}

				$string = trim( "{$qty} {$unit} {$item}" );

				if ( '' !== $note ) {
					$string .= ", {$note}";
				}

				$flat[] = $string;
			}
		}

		return $flat;
	}
}
