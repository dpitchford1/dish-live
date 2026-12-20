<?php
declare( strict_types=1 );
/**
 * Template: Booking confirmation page.
 *
 * Served when the WordPress page assigned to `booking_details_page` in plugin
 * settings is requested with `booking_id` and `key` query parameters.
 *
 * The `key` parameter is verified via PublicAjax::verify_booking_key() so that
 * random visitors cannot enumerate other people's bookings.
 *
 * Displays:
 *   – Booking reference and status badge
 *   – Class name, date, time, and chef names
 *   – Customer name and number of tickets
 *   – Total amount and payment status
 *   – Add-to-calendar links (Google Calendar + plain .ics stub)
 *   – "What happens next" guidance
 *
 * Theme override: {theme}/dish-events/booking/confirmation.php
 *
 * @package Dish\Events\Templates
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Dish\Events\Data\BookingRepository;
use Dish\Events\Data\ClassRepository;
use Dish\Events\Admin\Settings;
use Dish\Events\Helpers\DateHelper;
use Dish\Events\Helpers\MoneyHelper;

// ── Resolve and verify the booking ───────────────────────────────────────────
$booking_id = absint( $_GET['booking_id'] ?? 0 );
$key        = preg_replace( '/[^a-f0-9]/', '', (string) ( $_GET['key'] ?? '' ) );

if ( ! $booking_id || ! BookingRepository::verify_booking_key( $booking_id, $key ) ) {
	wp_redirect( home_url( '/' ) );
	exit;
}

$booking = BookingRepository::get( $booking_id );

if ( ! $booking ) {
	wp_redirect( home_url( '/' ) );
	exit;
}

// ── Booking meta ──────────────────────────────────────────────────────────────
$customer_name  = (string) \Dish\Events\Data\MetaRepository::get( $booking_id, 'dish_customer_name',      true );
$customer_email = (string) \Dish\Events\Data\MetaRepository::get( $booking_id, 'dish_customer_email',     true );
$ticket_qty     = (int)    \Dish\Events\Data\MetaRepository::get( $booking_id, 'dish_ticket_qty',         true );
$total_cents    = (int)    \Dish\Events\Data\MetaRepository::get( $booking_id, 'dish_ticket_total_cents', true );
$class_id       = (int)    \Dish\Events\Data\MetaRepository::get( $booking_id, 'dish_class_id',           true );
$payment_gateway = (string) \Dish\Events\Data\MetaRepository::get( $booking_id, 'dish_gateway',             true );
$paid_online      = $total_cents > 0 && 'manual' !== $payment_gateway;
$wc_order_id      = (int) \Dish\Events\Data\MetaRepository::get( $booking_id, 'dish_wc_order_id', true );
$wc_order         = $wc_order_id && function_exists( 'wc_get_order' ) ? wc_get_order( $wc_order_id ) : null;
$addon_items      = [];
$pickup_label     = '';
$pickup_method    = '';

if ( $wc_order instanceof \WC_Order ) {
	foreach ( $wc_order->get_items( 'line_item' ) as $item ) {
		if ( $item->get_meta( '_dish_booking_id', true ) ) {
			continue;
		}

		$addon_items[] = [
			'name'     => $item->get_name(),
			'quantity' => (int) $item->get_quantity(),
			'total'    => $wc_order->get_formatted_line_subtotal( $item ),
		];
	}

	$pickup_value = (string) $wc_order->get_meta( '_dish_pickup_datetime' );
	$pickup_date  = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $pickup_value, wp_timezone() );
	$pickup_label = $pickup_date ? $pickup_date->format( 'D, M j — g:i A' ) : '';
	$pickup_method = $wc_order->get_shipping_method();
	if ( $pickup_label ) {
		$updated_method = preg_replace( '/set\s+a\s+time/i', $pickup_label, $pickup_method );
		$pickup_method  = $updated_method && $updated_method !== $pickup_method
			? $updated_method
			: trim( $pickup_method . ' — ' . $pickup_label );
	}
}

// ── Class metadata ────────────────────────────────────────────────────────────
$class       = $class_id ? \Dish\Events\Data\PostRepository::get( $class_id ) : null;
$template_id = $class ? (int) \Dish\Events\Data\MetaRepository::get( $class_id, 'dish_template_id', true ) : 0;
$template    = $template_id ? \Dish\Events\Data\PostRepository::get( $template_id ) : null;
$class_title = $template ? $template->post_title : ( $class ? $class->post_title : '' );

// ── Related recipes ──────────────────────────────────────────────────────────
$related_recipes = [];
if ( $template_id && post_type_exists( 'dish_recipe' ) && class_exists( 'Dish\\Recipes\\Data\\RecipeRepository' ) ) {
	$related_recipes = \Dish\Recipes\Data\RecipeRepository::prepare_card_data(
		\Dish\Recipes\Data\RecipeRepository::get_by_template_id( $template_id )
	);
}

$start_epoch = $class_id ? (int) \Dish\Events\Data\MetaRepository::get( $class_id, 'dish_start_datetime', true ) : 0;
$end_epoch   = $class_id ? (int) \Dish\Events\Data\MetaRepository::get( $class_id, 'dish_end_datetime',   true ) : 0;

$dt_fmt = Settings::get( 'date_format' ) ?: get_option( 'date_format' );
$tm_fmt = Settings::get( 'time_format' ) ?: get_option( 'time_format' );

$date_label = '';
$time_label = '';

if ( $start_epoch ) {
	$date_label = DateHelper::format( $start_epoch, $dt_fmt );
	$time_label = DateHelper::format( $start_epoch, $tm_fmt );
	if ( $end_epoch && $end_epoch > $start_epoch ) {
		$time_label .= ' – ' . DateHelper::format( $end_epoch, $tm_fmt );
	}
} else {
	$date_label = esc_html__( 'Date unavailable', 'dish-events' );
}

// ── Chefs ─────────────────────────────────────────────────────────────────────
$chefs = [];
if ( $class_id ) {
	foreach ( ClassRepository::get_chef_ids( $class_id ) as $cid ) {
		$chef = \Dish\Events\Data\PostRepository::get( $cid );
		if ( $chef && 'dish_chef' === $chef->post_type && 'publish' === $chef->post_status ) {
			$chefs[] = $chef;
		}
	}
}

// ── Add to Google Calendar URL ────────────────────────────────────────────────
$gcal_url = '';
if ( $start_epoch && $class_title ) {
	$venue_name    = (string) Settings::get( 'venue_name', '' );
	$venue_address = (string) Settings::get( 'venue_address', '' );
	$location      = $venue_name ? trim( $venue_name . ( $venue_address ? ', ' . $venue_address : '' ) ) : '';

	$gcal_start = DateHelper::format_utc( $start_epoch, 'Ymd\THis\Z' );
	$gcal_end   = DateHelper::format_utc(
		$end_epoch ?: $start_epoch + 2 * HOUR_IN_SECONDS,
		'Ymd\THis\Z'
	);

	$gcal_url = add_query_arg(
		array_map( 'rawurlencode', [
			'action'   => 'TEMPLATE',
			'text'     => $class_title,
			'dates'    => $gcal_start . '/' . $gcal_end,
			'location' => $location,
			'details'  => sprintf(
				__( 'Booking reference: #%d — Dish Cooking Studio', 'dish-events' ),
				$booking_id
			),
		] ),
		'https://www.google.com/calendar/render'
	);
}

get_header();
?>

<?php /* ── Hero ─────────────────────────────────────────── */ ?>
<section class="global--hero">
    <?php if ( has_post_thumbnail() ) : ?>
        <?php Basecamp_Frontend::picture( get_post_thumbnail_id(), [
        'landscape_size' => 'basecamp-img-xl',
        'loading'        => 'eager',
        'fetchpriority'  => 'high',
        'img_class'      => 'hero--img size-basecamp-img-xl',
    ] ); ?>
    <?php endif; ?>
    <div class="hero--wrapper">
        <div class="hero--text-block">
            <div class="hero--cta">
                <div class="hero--content">
                    <h1 class="hero-heading hero-heading--lg"><?php the_title(); ?></h1>
                <?php if ( has_excerpt() ) : ?>
                    <p class="hero--excerpt"><?php // the_excerpt(); ?></p>
                <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="content--region has--aside fluid-content">

<main id="main-content" class="main--content inner--content">
	<div class="dish-container dish-confirmation">

        <?php /* ── Success header ─────────────────────────────────────────── */ ?>
		<div class="dish-confirmation--hero">
			<div class="dish-confirmation__icon" aria-hidden="true">✓</div>
			<h2 class="section-heading sizes-lg"><?php esc_html_e( "You're booked!", 'dish-events' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: %s: customer first name */
					esc_html__( 'Thanks %s — we look forward to cooking with you!', 'dish-events' ),
					esc_html( strtok( $customer_name, ' ' ) ?: $customer_name )
				);
				?>
			</p>
		</div>

        <?php /* ── Booking card ─────────────────────────────────────────── */ ?>
		<div class="dish-confirmation--card">

			<div class="dish-confirmation--ref">
				<span class="dish-confirmation--ref-label"><?php esc_html_e( 'Booking reference', 'dish-events' ); ?></span>
				<span class="dish-confirmation--ref-value">#<?php echo esc_html( (string) $booking_id ); ?></span>
			</div>

			<h3 class="card-title sizes-sm"><?php echo esc_html( $class_title ); ?></h3>

			<ul class="icon-list--default">

				<?php if ( $date_label ) : ?>
					<li class="ico--date">
						<time datetime="<?php echo esc_attr( DateHelper::format( $start_epoch, 'c' ) ); ?>"><?php echo esc_html( $date_label ); ?></time>
					</li>
				<?php endif; ?>

				<?php if ( $time_label ) : ?>
					<li class="ico--time"><?php echo esc_html( $time_label ); ?></li>
				<?php endif; ?>

				<?php if ( ! empty( $chefs ) ) : ?>
					<li class="ico--person">Chef: <?php echo esc_html( implode( ', ', array_map( fn( $c ) => $c->post_title, $chefs ) ) ); ?></li>
				<?php endif; ?>

				<?php if ( ! empty( $settings['venue_name'] ) ) : ?>
					<li class="ico--location">
						<?php echo esc_html( $settings['venue_name'] ); ?>
						<?php if ( ! empty( $settings['venue_address'] ) ) : ?>
							— <?php echo esc_html( $settings['venue_address'] ); ?>
						<?php endif; ?>
					</li>
				<?php endif; ?>

				<li class="ico--ticket">
					<?php echo esc_html( sprintf(
						/* translators: %d: number of tickets */
						_n( '%d ticket', '%d tickets', $ticket_qty, 'dish-events' ),
						$ticket_qty
					) ); ?>
					<?php if ( $total_cents ) : ?>
						— <?php echo esc_html( MoneyHelper::cents_to_display( $total_cents ) ); ?>
					<?php endif; ?>
				</li>
			</ul>

			<?php if ( ! empty( $addon_items ) ) : ?>
				<div class="dish-confirmation--addons">
					<h4 class="dish-confirmation--addons-title"><?php esc_html_e( 'Add-on products', 'dish-events' ); ?></h4>
					<ul class="dish-confirmation--addon-list">
						<?php foreach ( $addon_items as $addon_item ) : ?>
							<li>
								<span><?php echo esc_html( $addon_item['name'] ); ?> × <?php echo esc_html( (string) $addon_item['quantity'] ); ?></span>
								<strong><?php echo wp_kses_post( $addon_item['total'] ); ?></strong>
							</li>
						<?php endforeach; ?>
					</ul>
					<?php if ( $pickup_method ) : ?>
						<p class="dish-confirmation--pickup">
							<strong><?php esc_html_e( 'Pickup:', 'dish-events' ); ?></strong>
							<?php echo esc_html( $pickup_method ); ?>
						</p>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $total_cents ) : ?>
				<p class="dish-confirmation--payment-note">
					<?php
					echo esc_html( $paid_online
						? __( 'Payment received securely online.', 'dish-events' )
						: __( 'Payment is due at the studio on the day of your class.', 'dish-events' )
					);
					?>
				</p>
			<?php endif; ?>

		</div><!-- .dish-confirmation--card -->

        <?php /* ── What happens next ─────────────────────────────────────────── */ ?>
		<div class="class-details-panel">
			<h3 class="card-title sizes-sm"><?php esc_html_e( 'What happens next?', 'dish-events' ); ?></h3>
			<ol class="">
				<li><?php esc_html_e( 'A confirmation email is on its way to you.', 'dish-events' ); ?></li>
				<li><?php esc_html_e( 'Arrive 10 minutes before your class starts — aprons are provided.', 'dish-events' ); ?></li>
				<li><?php esc_html_e( 'Bring your appetite! All food and equipment is included.', 'dish-events' ); ?></li>
				<?php if ( $total_cents && ! $paid_online ) : ?>
					<li>
						<?php echo esc_html( sprintf(
							/* translators: %s: amount */
							__( 'Payment of %s is due at the studio.', 'dish-events' ),
							MoneyHelper::cents_to_display( $total_cents )
						) ); ?>
					</li>
				<?php endif; ?>
			</ol>
		</div>

        <?php /* ── Calendar links ─────────────────────────────────────────── */ ?>
		<?php if ( $gcal_url ) : ?>
			<div class="dish-confirmation--calendar content-region">
				<h3 class="card-title sizes-sm"><?php esc_html_e( "Don't forget to add it to your calendar!", 'dish-events' ); ?></h3>
				<div class="dish-confirmation--calendar-actions">
					<a href="<?php echo esc_url( $gcal_url ); ?>" class="button button--secondary" target="_blank" rel="noopener noreferrer"><?php esc_html_e( '+ Add to Google Calendar', 'dish-events' ); ?></a>
				</div>
			</div>
		<?php endif; ?>

        <?php /* ── Related recipes ───────────────────────────────── */ ?>
		<?php if ( ! empty( $related_recipes ) && class_exists( 'Dish\\Recipes\\Frontend\\TemplateLoader' ) ) : ?>
			<?php
			$recipe_loader = new \Dish\Recipes\Frontend\TemplateLoader();
			$recipe_loader->load_template( 'related-recipes.php', [
				'recipes' => $related_recipes,
				'loader'  => $recipe_loader,
			] );
			?>
		<?php endif; ?>

        <?php /* ── CTA ─────────────────────────────────────────── */ ?>
		<div class="dish-confirmation--cta">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="button">
				<?php esc_html_e( '← Back to the home page', 'dish-events' ); ?>
			</a>
		</div>



	</div><!-- .dish-container -->
</main>
<?php get_sidebar(); ?>

</div><!-- .content--region -->
<?php get_footer(); ?>
