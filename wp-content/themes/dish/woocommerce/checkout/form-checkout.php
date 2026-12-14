<?php
/**
 * Checkout Form
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/form-checkout.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// If checkout registration is disabled and not logged in, the user cannot checkout.
if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'woocommerce' ) ) );
	return;
}

?>

<div class="woocommerce-checkout-layout woocommerce">
	<?php woocommerce_checkout_login_form(); ?>
	<?php woocommerce_checkout_coupon_form(); ?>

<form name="checkout" method="post" class="checkout woocommerce-checkout has--aside" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" aria-label="<?php echo esc_attr__( 'Checkout', 'woocommerce' ); ?>">

	<main id="main-content" class="main--content inner--content">
		<?php woocommerce_output_all_notices(); ?>

	<?php if ( $checkout->get_checkout_fields() ) : ?>

		<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>

		<section class="content-wrapper" id="customer_details">
            <h2 class="section-heading sizes-lg has--underline"><?php esc_html_e( 'Customer Details', 'woocommerce' ); ?></h2>
            <?php do_action( 'woocommerce_checkout_billing' ); ?>
            <?php do_action( 'woocommerce_checkout_shipping' ); ?>
            <?php // do_action( 'woocommerce_checkout_shipping' ); ?>
        </section>
		<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>

	<?php endif; ?>
	</main>

	<aside class="aside checkout--summary" aria-labelledby="order_review_heading">
	<?php do_action( 'woocommerce_checkout_before_order_review_heading' ); ?>
	
	<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>

	<div id="order_review" class="woocommerce-checkout-review-order cart-totals">

        <h2 class="section-title"><?php esc_html_e( 'Order Review', 'woocommerce' ); ?></h2>
		<?php do_action( 'woocommerce_checkout_order_review' ); ?>
	</div>

	<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>
	</aside>
</form>

<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
</div>
