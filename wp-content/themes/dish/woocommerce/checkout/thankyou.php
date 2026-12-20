<?php
/**
 * Thankyou page
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/thankyou.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 11.2.0
 *
 * @var WC_Order $order
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="woocommerce-order order-complete content-region">

<?php if ( $order ) : ?>
    <?php do_action( 'woocommerce_before_thankyou', $order->get_id() ); ?>

    <?php if ( $order->has_status( 'failed' ) ) : ?>
        <?php
        $default_order_failed_text = esc_html__( 'Unfortunately your order cannot be processed as the originating bank/merchant has declined your transaction. Please attempt your purchase again.', 'woocommerce' );
        $order_failed_text         = apply_filters( 'woocommerce_thankyou_order_failed_text', $default_order_failed_text, $order );
        $order_failed_text         = is_string( $order_failed_text ) ? $order_failed_text : $default_order_failed_text;
        ?>
        <div class="order-complete__message order-complete__message--failed">
            <p class="woocommerce-notice woocommerce-notice--error woocommerce-thankyou-order-failed"><?php echo wp_kses_post( $order_failed_text ); ?></p>
            <p class="woocommerce-notice woocommerce-thankyou-order-failed-actions">
                <a href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>" class="button pay"><?php esc_html_e( 'Pay', 'woocommerce' ); ?></a>
                <?php if ( is_user_logged_in() ) : ?>
                    <a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" class="button pay"><?php esc_html_e( 'My account', 'woocommerce' ); ?></a>
                <?php endif; ?>
            </p>
        </div>
    <?php else : ?>
        <?php
        $message = apply_filters(
            'woocommerce_thankyou_order_received_text',
            esc_html__( 'Thank you, your order has been received!', 'woocommerce' ),
            $order
        );
        $message = is_string( $message ) ? $message : esc_html__( 'Thank you, your order has been received!', 'woocommerce' );

        $order_items        = $order->get_items( apply_filters( 'woocommerce_purchase_order_item_types', 'line_item' ) );
        $show_purchase_note = $order->has_status( apply_filters( 'woocommerce_purchase_note_order_statuses', array( 'completed', 'processing' ) ) );
        $downloads          = $order->get_downloadable_items();
        $actions            = array_filter(
            wc_get_account_orders_actions( $order ),
            static fn( $key ) => 'view' !== $key,
            ARRAY_FILTER_USE_KEY
        );
        $order_key             = isset( $_GET['key'] ) && is_string( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $show_customer_details = $order->get_user_id() === get_current_user_id() && ( is_user_logged_in() || hash_equals( $order->get_order_key(), $order_key ) );
        $show_shipping         = ! wc_ship_to_billing_address_only() && $order->needs_shipping_address();
        $pickup_value    = (string) $order->get_meta( '_dish_pickup_datetime' );
        $pickup_date     = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $pickup_value, wp_timezone() );
        $pickup_datetime = $pickup_date ? $pickup_date->format( 'D, M j — g:i A' ) : '';
        ?>

        <p class="woocommerce-notice woocommerce-notice--success woocommerce-thankyou-order-received"><?php echo wp_kses_post( $message ); ?></p>

        <main class="grid-general grid--2col">
            <section class="order-complete__summary content-region">
                <h2 class="section-heading sizes-lg"><?php esc_html_e( 'Thank you for Shopping with Us!', 'woocommerce' ); ?></h2>
                <p><?php esc_html_e( 'We appreciate your business! Your order has been received and is being processed, you will receive an email confirmation shortly.', 'woocommerce' ); ?></p>
                <p><?php esc_html_e( 'You can view your order details below, surf around our website, or continue shopping.', 'woocommerce' ); ?></p>
                <h3 class="section-heading sizes-md"><?php esc_html_e( 'Your Order Details', 'woocommerce' ); ?></h3>
                <ul class="woocommerce-order-overview woocommerce-thankyou-order-details order_details">
                    <li class="woocommerce-order-overview__order order">
                        <?php esc_html_e( 'Order number:', 'woocommerce' ); ?>
                        <strong><?php echo esc_html( $order->get_order_number() ); ?></strong>
                    </li>
                    <li class="woocommerce-order-overview__date date">
                        <?php esc_html_e( 'Date:', 'woocommerce' ); ?>
                        <strong><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></strong>
                    </li>
                    <?php if ( $order->get_billing_email() ) : ?>
                        <li class="woocommerce-order-overview__email email">
                            <?php esc_html_e( 'Email:', 'woocommerce' ); ?>
                            <strong><?php echo esc_html( $order->get_billing_email() ); ?></strong>
                        </li>
                    <?php endif; ?>
                    <li class="woocommerce-order-overview__total total">
                        <?php esc_html_e( 'Total:', 'woocommerce' ); ?>
                        <strong><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong>
                    </li>
                    <?php if ( $order->get_payment_method_title() ) : ?>
                        <li class="woocommerce-order-overview__payment-method method">
                            <?php esc_html_e( 'Payment method:', 'woocommerce' ); ?>
                            <strong><?php echo wp_kses_post( $order->get_payment_method_title() ); ?></strong>
                        </li>
                    <?php endif; ?>
                </ul>
                <?php do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() ); ?>

                <?php if ( $show_customer_details ) : ?>
            <div class="order-complete__customer">

                <h3 class="section-heading sizes-md"><?php esc_html_e( 'Billing address for this order', 'woocommerce' ); ?></h3>
                <address>
                    <?php echo wp_kses_post( $order->get_formatted_billing_address( esc_html__( 'N/A', 'woocommerce' ) ) ); ?>
                    <?php if ( $order->get_billing_phone() ) : ?>
                        <p class="woocommerce-customer-details--phone"><?php echo esc_html( $order->get_billing_phone() ); ?></p>
                    <?php endif; ?>
                    <?php if ( $order->get_billing_email() ) : ?>
                        <p class="woocommerce-customer-details--email"><?php echo esc_html( $order->get_billing_email() ); ?></p>
                    <?php endif; ?>
                    <?php do_action( 'woocommerce_order_details_after_customer_address', 'billing', $order ); ?>
                </address>

                <?php if ( $show_shipping ) : ?>
                    <div class="order-complete__shipping-address">
                        <h3 class="section-heading sizes-md"><?php esc_html_e( 'Shipping address for this order', 'woocommerce' ); ?></h3>
                        <address>
                            <?php echo wp_kses_post( $order->get_formatted_shipping_address( esc_html__( 'N/A', 'woocommerce' ) ) ); ?>
                            <?php if ( $order->get_shipping_phone() ) : ?>
                                <p><?php echo esc_html( $order->get_shipping_phone() ); ?></p>
                            <?php endif; ?>
                            <?php do_action( 'woocommerce_order_details_after_customer_address', 'shipping', $order ); ?>
                        </address>
                    </div>
                <?php endif; ?>

                <?php do_action( 'woocommerce_order_details_after_customer_details', $order ); ?>

            </div>
        <?php endif; ?>
            </section>

            <section class="woocommerce-order-details cart-totals">
                <?php
                if ( $downloads ) {
                    wc_get_template( 'order/order-downloads.php', array( 'downloads' => $downloads, 'show_title' => true ) );
                }
                do_action( 'woocommerce_order_details_before_order_table', $order );
                ?>
                <h3 class="card-title"><?php esc_html_e( 'Order Receipt', 'woocommerce' ); ?></h3>
                <table class="shop_table totals-table">
                    <thead>
                        <tr class="table-row">
                            <th class="product-name"><?php esc_html_e( 'Product', 'woocommerce' ); ?></th>
                            <th class="product-total"><?php esc_html_e( 'Total', 'woocommerce' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        do_action( 'woocommerce_order_details_before_order_table_items', $order );
                        foreach ( $order_items as $item_id => $item ) {
                            $product = method_exists( $item, 'get_product' ) ? $item->get_product() : null;
                            wc_get_template(
                                'order/order-details-item.php',
                                array(
                                    'order'              => $order,
                                    'item_id'            => $item_id,
                                    'item'               => $item,
                                    'show_purchase_note' => $show_purchase_note,
                                    'purchase_note'      => $product ? $product->get_purchase_note() : '',
                                    'product'            => $product,
                                )
                            );
                        }
                        do_action( 'woocommerce_order_details_after_order_table_items', $order );
                        ?>
                    </tbody>
                    <tfoot>
                        <?php foreach ( $order->get_order_item_totals() as $total_key => $total ) : ?>
                            <?php
                            $total_value = (string) $total['value'];
                            if ( 'shipping' === $total_key && $pickup_datetime ) {
                                $pickup_value = preg_replace( '/set\s+a\s+time/i', esc_html( $pickup_datetime ), $total_value ) ?: $total_value;
                                $total_value  = $pickup_value === $total_value
                                    ? $total_value . '<br><small>' . esc_html( $pickup_datetime ) . '</small>'
                                    : $pickup_value;
                            }
                            ?>
                            <tr class="table-row">
                                <th scope="row"><?php echo esc_html( $total['label'] ); ?></th>
                                <td><?php echo wp_kses_post( $total_value ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ( $order->get_customer_note() ) : ?>
                            <tr class="table-row">
                                <th><?php esc_html_e( 'Note:', 'woocommerce' ); ?></th>
                                <td><?php echo wp_kses_post( nl2br( wc_wptexturize_order_note( $order->get_customer_note() ) ) ); ?></td>
                            </tr>
                        <?php endif; ?>
                    </tfoot>
                </table>
                <div class="order-receipt--footer">
                    <?php
                    remove_action(
                        'woocommerce_order_details_after_order_table',
                        array( \Basecamp\Ecommerce\WooCommerceCheckout::class, 'show_pickup_datetime_customer' ),
                        10
                    );
                    do_action( 'woocommerce_order_details_after_order_table', $order );
                    ?>
                </div>
            </section>

            <?php do_action( 'woocommerce_after_order_details', $order ); ?>
        </main>

        <?php if ( $actions ) : ?>
            <div class="order-complete__actions">
                <?php foreach ( $actions as $key => $action ) : ?>
                    <?php
                    $button_class = wc_wp_theme_get_element_class_name( 'button' );
                    $aria_label   = ! empty( $action['aria-label'] )
                        ? $action['aria-label']
                        : sprintf( __( '%1$s order number %2$s', 'woocommerce' ), $action['name'], $order->get_order_number() );
                    ?>
                    <a href="<?php echo esc_url( $action['url'] ); ?>" class="woocommerce-button button <?php echo esc_attr( $button_class ); ?> <?php echo esc_attr( sanitize_html_class( $key ) ); ?> order-actions-button" aria-label="<?php echo esc_attr( $aria_label ); ?>"><?php echo esc_html( $action['name'] ); ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php
        // The order table is rendered above, but third-party thank-you callbacks still run.
        remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', 10 );
        do_action( 'woocommerce_thankyou', $order->get_id() );
        ?>
    <?php endif; ?>
<?php else : ?>
    <p class="woocommerce-notice woocommerce-notice--success woocommerce-thankyou-order-received">
        <?php echo wp_kses_post( apply_filters( 'woocommerce_thankyou_order_received_text', esc_html__( 'Thank you, your order has been received!', 'woocommerce' ), false ) ); ?>
    </p>
<?php endif; ?>
</div>
