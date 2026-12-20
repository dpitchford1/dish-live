<?php
/**
 * Frontend asset enqueuer.
 *
 * Enqueues dish-events.css conditionally — only on pages that need it:
 *   – Any dish CPT single page (dish_class, dish_chef, dish_class_template, dish_format)
 *   – Any page / post whose content contains at least one [dish_*] shortcode
 *
 * This keeps the stylesheet off unrelated pages entirely.
 *
 * @package Dish\Events\Frontend
 */

declare( strict_types=1 );

namespace Dish\Events\Frontend;

use Dish\Events\Admin\Settings;
use Dish\Events\Core\Loader;
use Dish\Events\Data\ClassTemplateRepository;

/**
 * Class Assets
 */
final class Assets {

	/**
	 * Register hooks via the Loader.
	 */
	public function register_hooks( Loader $loader ): void {
		$loader->add_action( 'wp_enqueue_scripts', $this, 'enqueue' );
	}

	// -------------------------------------------------------------------------
	// Enqueue
	// -------------------------------------------------------------------------

	/**
	 * Enqueue plugin stylesheets on pages that need frontend plugin styles.
	 *
	 * dish-calendar.css is registered first (no deps) because it carries the
	 * :root design tokens. dish-events.css declares it as a dependency so the
	 * tokens are always resolved before component styles are parsed.
	 */
	public function enqueue(): void {
		wp_enqueue_style(
			'dish-calendar',
			DISH_EVENTS_URL . 'assets/css/dish-calendar.min.css',
			[],
			DISH_EVENTS_VERSION
		);

		wp_enqueue_style(
			'dish-events',
			DISH_EVENTS_URL . 'assets/css/dish-events.min.css',
			[ 'dish-calendar' ],
			DISH_EVENTS_VERSION
		);

		$this->enqueue_private_template_gallery();

		// Calendar JS — only on the classes/calendar page.
		$classes_page = (int) Settings::get( 'classes_page', 0 );

		if ( $classes_page && is_page( $classes_page ) ) {
			wp_enqueue_script(
				'fullcalendar',
				DISH_EVENTS_URL . 'assets/vendor/fullcalendar/fullcalendar.min.js',
				[],
				'6.1.15',
				true
			);

			wp_enqueue_script(
				'dish-calendar',
				DISH_EVENTS_URL . 'assets/js/dish-calendar.js',
				[ 'fullcalendar' ],
				DISH_EVENTS_VERSION,
				true
			);

			wp_localize_script( 'dish-calendar', 'dishCalendar', [
				'restUrl'         => rest_url( 'dish/v1/classes' ),
				'locale'          => str_replace( '_', '-', (string) get_locale() ),
				'hidePastClasses' => (bool) Settings::get( 'hide_past_classes', false ),
				'currencySymbol'  => Settings::get( 'currency_symbol', '$' ),
				'spotsThreshold'  => (int) Settings::get( 'spots_left_threshold', 0 ),
				'i18n'           => [
					'allFormats'   => __( 'All Formats', 'dish-events' ),
					'noEvents'     => __( 'No classes this period.', 'dish-events' ),
					'privateEvent' => __( 'Private Event', 'dish-events' ),
					'close'        => __( 'Close', 'dish-events' ),
					'bookIt'       => __( 'Book It', 'dish-events' ),
					'viewClass'    => __( 'View class details', 'dish-events' ),
				],
			] );
		}

		// Booking JS — only on the checkout page.
		$booking_page = (int) Settings::get( 'booking_page', 0 );

		if ( $booking_page && is_page( $booking_page ) ) {
			wp_enqueue_script(
				'dish-booking',
				DISH_EVENTS_URL . 'assets/js/dish-booking.js',
				[],
				DISH_EVENTS_VERSION,
				true
			);
		}
	}

	/**
	 * Load and initialize Swiper for a private class template with gallery images.
	 */
	private function enqueue_private_template_gallery(): void {
		if ( ! is_singular( 'dish_class_template' ) ) {
			return;
		}

		$template_id = get_queried_object_id();
		$format_id   = (int) \Dish\Events\Data\MetaRepository::get( $template_id, 'dish_format_id', true );
		$is_private  = $format_id && (bool) \Dish\Events\Data\MetaRepository::get( $format_id, 'dish_format_is_private', true );

		if ( ! $is_private || empty( ClassTemplateRepository::get_gallery_ids( $template_id ) ) ) {
			return;
		}

		// wp_enqueue_style( 'dish-swiper', site_url( '/assets/css/resources/swiper.min.css' ), [], '11.2.7' );
		wp_enqueue_script( 'dish-swiper', site_url( '/assets/js/resources/swiper.min.js' ), [], '11.2.7', true );
		wp_add_inline_script(
			'dish-swiper',
			'(function(){"use strict";function init(){document.querySelectorAll(".private-event-swiper").forEach(function(el){if(el.swiper){return}new Swiper(el,{loop:el.querySelectorAll(".swiper-slide").length>1,slidesPerView:1,spaceBetween:0,keyboard:{enabled:true,onlyInViewport:true},pagination:{el:el.querySelector(".swiper-pagination"),clickable:true},navigation:{nextEl:el.querySelector(".swiper-button-next"),prevEl:el.querySelector(".swiper-button-prev")}})})}if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",init)}else{init()}}());'
		);
	}

}
