<?php
/**
 * WooCommerce SEO integration.
 *
 * @package basecamp
 */

declare( strict_types=1 );

namespace Basecamp\Ecommerce;

if ( ! \defined( 'ABSPATH' ) ) {
	exit;
}

final class WooCommerceSeo {

	public static function init(): void {
		\Basecamp\SEO\TitleManager::register_extension( WooCommerceTitle::class );
		add_filter( 'basecamp_og_title', [ __CLASS__, 'social_title' ] );
		add_filter( 'basecamp_meta_description', [ __CLASS__, 'meta_description' ] );
	}

	public static function social_title( string $title ): string {
		$result = WooCommerceTitle::maybe_title( $title );
		return null !== $result ? $result : $title;
	}

	public static function meta_description( string $description ): string {
		if ( ! function_exists( 'is_woocommerce' ) || ! is_woocommerce() ) {
			return $description;
		}

		if ( function_exists( 'is_product_category' ) && is_product_category() ) {
			$term = get_queried_object();
			if ( $term instanceof \WP_Term && '' !== trim( (string) $term->description ) ) {
				return wp_strip_all_tags( $term->description );
			}
		}

		if ( function_exists( 'is_product_tag' ) && is_product_tag() ) {
			$term = get_queried_object();
			if ( $term instanceof \WP_Term && '' !== trim( (string) $term->description ) ) {
				return wp_strip_all_tags( $term->description );
			}
		}

		if ( function_exists( 'is_product' ) && is_product() ) {
			global $post;
			if ( $post instanceof \WP_Post ) {
				if ( has_excerpt( $post->ID ) ) {
					return wp_strip_all_tags( get_the_excerpt( $post ) );
				}
				$excerpt = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
				if ( '' !== trim( $excerpt ) ) {
					return wp_trim_words( $excerpt, 30, '...' );
				}
			}
		}

		if ( function_exists( 'is_shop' ) && is_shop() ) {
			$shop_id = (int) wc_get_page_id( 'shop' );
			if ( $shop_id > 0 ) {
				if ( has_excerpt( $shop_id ) ) {
					return wp_strip_all_tags( get_the_excerpt( $shop_id ) );
				}
				$shop = \Dish\Events\Data\PostRepository::get( $shop_id );
				if ( $shop instanceof \WP_Post ) {
					$excerpt = wp_strip_all_tags( strip_shortcodes( $shop->post_content ) );
					if ( '' !== trim( $excerpt ) ) {
						return wp_trim_words( $excerpt, 30, '...' );
					}
				}
			}
		}

		return $description;
	}
}

final class WooCommerceTitle {

	public static function maybe_title( $title ): ?string {
		unset( $title );

		if ( ! function_exists( 'is_woocommerce' ) ) {
			return null;
		}

		if (
			! is_woocommerce()
			&& ! ( function_exists( 'is_cart' ) && is_cart() )
			&& ! ( function_exists( 'is_checkout' ) && is_checkout() )
		) {
			return null;
		}

		$site = get_bloginfo( 'name' );

		if ( function_exists( 'is_product' ) && is_product() ) {
			return get_the_title() . ' - Shop - ' . $site;
		}

		if ( ( function_exists( 'is_product_category' ) && is_product_category() ) || ( function_exists( 'is_product_tag' ) && is_product_tag() ) ) {
			$term = get_queried_object();
			if ( $term instanceof \WP_Term ) {
				return $term->name . ' - Shop - ' . $site;
			}
		}

		if ( function_exists( 'is_shop' ) && is_shop() ) {
			$shop_id    = (int) wc_get_page_id( 'shop' );
			$title_text = $shop_id > 0 ? get_the_title( $shop_id ) : __( 'Shop', 'woocommerce' );
			return $title_text . ' - ' . $site;
		}

		if ( function_exists( 'is_cart' ) && is_cart() ) {
			return __( 'Cart', 'woocommerce' ) . ' - ' . $site;
		}

		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			return __( 'Checkout', 'woocommerce' ) . ' - ' . $site;
		}

		return null;
	}
}
