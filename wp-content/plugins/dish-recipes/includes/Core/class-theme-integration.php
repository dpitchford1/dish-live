<?php
/**
 * Basecamp integration owned by Dish Recipes.
 *
 * @package Dish\Recipes\Core
 */

declare( strict_types=1 );

namespace Dish\Recipes\Core;

use Dish\Recipes\SEO\RecipeSchema;

/**
 * Routes recipe schema through Basecamp when it is active, with a standalone
 * wp_head fallback for themes that do not provide the Basecamp schema output.
 */
final class ThemeIntegration {

	private RecipeSchema $schema;

	public function __construct( RecipeSchema $schema ) {
		$this->schema = $schema;
	}

	/**
	 * Register schema hooks through the plugin Loader.
	 */
	public function register_hooks( Loader $loader ): void {
		$loader->add_filter( 'basecamp_schema_graphs', $this, 'inject_schema_graph' );
		$loader->add_action( 'wp_head', $this->schema, 'output' );
	}

	/**
	 * Append Recipe structured data to Basecamp's JSON-LD graph output.
	 *
	 * @param array<int, mixed> $graphs Existing schema graphs.
	 * @return array<int, mixed>
	 */
	public function inject_schema_graph( array $graphs ): array {
		$recipe = $this->schema->current_graph();
		if ( null !== $recipe ) {
			$graphs[] = $recipe;
		}

		return array_values( array_filter( $graphs ) );
	}

	/**
	 * Whether Basecamp registered its schema wp_head output.
	 *
	 * If another SEO plugin disables Basecamp output, the recipe fallback remains
	 * available instead of being suppressed solely because the class exists.
	 */
	public static function is_basecamp_schema_active(): bool {
		if ( ! class_exists( 'Basecamp\\SEO\\Schema' ) ) {
			return false;
		}

		return false !== has_action( 'wp_head', [ 'Basecamp\\SEO\\Schema', 'output' ] );
	}
}
