<?php
/**
 * Order tracking block (order details / My Account view order).
 *
 * This template can be overridden by copying it to
 * yourtheme/vanquish-shipping-tracking/order/tracking.php
 *
 * @package Vanquish\ShippingTracking
 *
 * @var array     $shipments List of shipments, each with a rendered 'message'.
 * @var \WC_Order $order     Order object.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
?>
<section class="woocommerce-order-tracking vanstr-order-tracking">
	<h2 class="woocommerce-order-tracking__title"><?php esc_html_e( 'Shipping tracking', 'vanquish-shipping-tracking-for-woocommerce' ); ?></h2>

	<?php foreach ( $shipments as $shipment ) : // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- loop variable in a template rendered inside Template::render(). ?>
		<div class="vanstr-order-tracking__shipment">
			<div class="vanstr-order-tracking__message"><?php echo wp_kses_post( $shipment['message'] ); ?></div>

			<?php
			/**
			 * After a shipment's message. Premium renders the in-site timeline here.
			 *
			 * @param array     $shipment The shipment.
			 * @param \WC_Order $order    The order.
			 * @param string    $context  Where it is rendered.
			 */
			do_action( 'vanstr_after_shipment', $shipment, $order, 'order' );
			?>
		</div>
	<?php endforeach; ?>
</section>
