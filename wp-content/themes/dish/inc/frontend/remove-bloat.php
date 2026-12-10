<?php

declare(strict_types=1);
/**
 * RemoveBloat — frontend cleanup for Basecamp theme.
 *
 * Removes WP default cruft: emoji scripts, feed links, REST/oEmbed head tags,
 * jQuery Migrate, heartbeat, useless stylesheets, and pingback URL.
 *
 * @package basecamp
 */

namespace Basecamp\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class RemoveBloat {

	/**
	 * Register all cleanup hooks.
	 */
	public static function init(): void {
		add_action( 'init',                   [ __CLASS__, 'disable_emojis' ] );
		add_action( 'stop_heartbeat',         [ __CLASS__, 'stop_heartbeat' ] );
		add_action( 'wp_enqueue_scripts',     [ __CLASS__, 'remove_useless_styles' ], 20 );
		add_action( 'wp_default_scripts',     [ __CLASS__, 'remove_jquery_migrate' ] );

		add_filter( 'tiny_mce_plugins',       [ __CLASS__, 'disable_emojis_tinymce' ] );
		add_filter( 'wp_resource_hints',      [ __CLASS__, 'disable_emojis_dns_prefetch' ], 10, 2 );
		add_filter( 'feed_links_show_comments_feed', '__return_false' );
		add_filter( 'the_generator',          '__return_empty_string' );
		add_filter( 'xmlrpc_enabled',         '__return_false' );
		add_filter( 'bloginfo_url',           [ __CLASS__, 'remove_pingback_url' ], 11, 2 );
		add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );
		add_filter( 'wp_theme_json_data_theme', [ __CLASS__, 'disable_inter_font' ], 100 );

		// Contact Form 7: dequeue its scripts/styles on pages that don't contain a CF7 shortcode.
		// Prevents wp-i18n and wp-hooks from loading globally on every page.
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'conditionally_load_cf7' ], 99 );

		remove_action( 'wp_head', 'feed_links',                  2 );
		remove_action( 'wp_head', 'feed_links_extra',            3 );
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );
		remove_action( 'wp_head', 'rest_output_link_wp_head',    10 );
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		remove_action( 'wp_head', 'wp_oembed_add_host_js' );
		remove_action( 'template_redirect', 'rest_output_link_header', 11 );
		remove_filter( 'oembed_dataparse',    'wp_filter_oembed_result',  10 );
		remove_filter( 'the_content',         'convert_smilies' );
		remove_filter( 'the_excerpt',         'wpautop' );
		remove_action( 'set_comment_cookies', 'wp_set_comment_cookies' );
		remove_action( 'wp_enqueue_scripts',  'wp_enqueue_global_styles' );
		remove_action( 'wp_body_open',        'wp_global_styles_render_svg_filters' );

        add_filter( 'should_load_separate_core_block_assets', '__return_false' );

		// Hide the admin bar on the frontend for anyone who cannot edit posts
		// (i.e. subscribers and customers). Admins/editors are unaffected.
		add_filter( 'show_admin_bar', [ __CLASS__, 'hide_admin_bar_for_subscribers' ] );
	}

	/**
	 * Show the admin bar only to users with backend access (edit_posts capability).
	 *
	 * @param bool $show Whether to show the admin bar.
	 * @return bool
	 */
	public static function hide_admin_bar_for_subscribers( bool $show ): bool {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		return current_user_can( 'edit_posts' ) ? $show : false;
	}

	/**
	 * Disable the Heartbeat API script.
	 */
	public static function stop_heartbeat(): void {
		wp_deregister_script( 'heartbeat' );
	}

	/**
	 * Remove WooCommerce's bundled fonts from the theme JSON data.
	 *
	 * @param mixed $theme_json Theme JSON data object.
	 * @return mixed
	 */
	public static function disable_inter_font( $theme_json ) {
		$theme_data = $theme_json->get_data();
		$font_data  = $theme_data['settings']['typography']['fontFamilies']['theme'] ?? [];
		$font_names = [ 'Inter', 'Cardo' ];

		$font_data = array_values( array_filter(
			$font_data,
			static fn ( array $font ): bool => ! isset( $font['name'] ) || ! in_array( $font['name'], $font_names, true )
		) );

		$theme_json->update_with( [
			'version'  => 1,
			'settings' => [
				'typography' => [
					'fontFamilies' => [
						'theme' => $font_data,
					],
				],
			],
		] );

		return $theme_json;
	}

	/**
	 * Remove all emoji-related scripts, styles, and DNS prefetch hints.
	 */
	public static function disable_emojis(): void {
		remove_action( 'wp_head',             'print_emoji_detection_script', 7 );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'wp_print_styles',     'print_emoji_styles' );
		remove_action( 'admin_print_styles',  'print_emoji_styles' );
		remove_filter( 'the_content_feed',    'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss',    'wp_staticize_emoji' );
		remove_filter( 'wp_mail',             'wp_staticize_emoji_for_email' );
	}

	/**
	 * Remove the TinyMCE emoji plugin.
	 *
	 * @param  array $plugins Registered TinyMCE plugins.
	 * @return array
	 */
	public static function disable_emojis_tinymce( array $plugins ): array {
		return array_diff( $plugins, [ 'wpemoji' ] );
	}

	/**
	 * Remove the emoji CDN from DNS prefetch hints.
	 *
	 * @param  array  $urls          Resource hint URLs.
	 * @param  string $relation_type Hint type (dns-prefetch, preconnect, etc.).
	 * @return array
	 */
	public static function disable_emojis_dns_prefetch( array $urls, string $relation_type ): array {
		if ( 'dns-prefetch' === $relation_type ) {
			$emoji_svg_url = apply_filters( 'emoji_svg_url', 'https://s.w.org/images/core/emoji/2/svg/' );
			$urls = array_diff( $urls, [ $emoji_svg_url ] );
		}
		return $urls;
	}

	/**
	 * Dequeue unwanted core stylesheet handles.
	 */
	public static function remove_useless_styles(): void {
		//wp_dequeue_style( 'classic-theme-styles' );
		//wp_dequeue_style( 'global-styles' );
		wp_dequeue_style( 'wp-block-library' );

        wp_dequeue_style( 'classic-theme-styles' );
        wp_deregister_style( 'global-styles' );
        wp_dequeue_style( 'global-styles' );

        wp_deregister_style( 'global-styles-inline-css' );
        wp_dequeue_style( 'global-styles-inline-css' );

        wp_dequeue_style( 'quick-and-easy-faqs' );

        wp_deregister_style( 'woocommerce-coming-soon' );
        wp_dequeue_style( 'woocommerce-coming-soon' );

        wp_deregister_style( 'dish-events' );
        wp_dequeue_style( 'dish-events' );

        wp_deregister_style( 'dish-calendar' );
        wp_dequeue_style( 'dish-calendar' );

        wp_deregister_style( 'dish-recipes' );
        wp_dequeue_style( 'dish-recipes' );

        wp_deregister_style( 'woocommerce-layout' );
        wp_dequeue_style( 'woocommerce-layout' );
        
        wp_deregister_style( 'woocommerce-smallscreen' );
        wp_dequeue_style( 'woocommerce-smallscreen' );

        wp_deregister_style( 'woocommerce-general' );
        wp_dequeue_style( 'woocommerce-general' );

        wp_deregister_style( 'select2' );
        wp_dequeue_style( 'select2' );

        // wp_deregister_style( 'photoswipe' );
        // wp_dequeue_style( 'photoswipe' );

        // wp_deregister_style( 'photoswipe-default-skin' );
        // wp_dequeue_style( 'photoswipe-default-skin' );
	}

	/**
	 * Remove jQuery Migrate from the jquery bundle on the frontend.
	 *
	 * @param \WP_Scripts $scripts The WP_Scripts instance.
	 */
	public static function remove_jquery_migrate( \WP_Scripts $scripts ): void {
		if ( ! is_admin() && ! empty( $scripts->registered['jquery'] ) ) {
			$scripts->registered['jquery']->deps = array_diff(
				$scripts->registered['jquery']->deps,
				[ 'jquery-migrate' ]
			);
		}
	}

	/**
	 * Remove the pingback URL from bloginfo output.
	 *
	 * @param  string $output   Original value.
	 * @param  string $property Requested property name.
	 * @return string|null
	 */
	public static function remove_pingback_url( string $output, string $property ): ?string {
		return ( 'pingback_url' === $property ) ? null : $output;
	}

	/**
	 * Dequeue Contact Form 7 scripts and styles on pages that don't need them.
	 *
	 * CF7 loads wp-i18n → wp-hooks on every page by default. We explicitly
	 * define the slugs that contain forms and dequeue CF7 everywhere else.
	 *
	 * @return void
	 */
	public static function conditionally_load_cf7(): void {
		if ( ! function_exists( 'wpcf7_enqueue_scripts' ) ) {
			return;
		}

		$cf7_page_slugs = [ 'contact-us' ];

		// Allow the current page and any of its ancestors to load CF7.
		$post = get_post();
		if ( is_page( $cf7_page_slugs ) ) {
			return;
		}
		if ( $post instanceof \WP_Post && $post->post_parent ) {
			$ancestors = get_post_ancestors( $post );
			foreach ( $ancestors as $ancestor_id ) {
				if ( in_array( get_post_field( 'post_name', $ancestor_id ), $cf7_page_slugs, true ) ) {
					return;
				}
			}
		}

		wp_dequeue_script( 'contact-form-7' );
		wp_deregister_script( 'contact-form-7' );
		wp_dequeue_script( 'swv' );
		wp_deregister_script( 'swv' );
		wp_dequeue_style( 'contact-form-7' );
		wp_deregister_style( 'contact-form-7' );

        wp_dequeue_style( 'cf7apps-honeypot-frontend' );
		wp_deregister_style( 'cf7apps-honeypot-frontend' );
	}
    
}

RemoveBloat::init();
