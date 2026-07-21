<?php
/**
 * Order tracking block for HTML emails.
 *
 * This template can be overridden by copying it to
 * yourtheme/vanquish-shipping-tracking/emails/tracking.php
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
<h2><?php esc_html_e( 'Shipping tracking', 'vanquish-shipping-tracking-for-woocommerce' ); ?></h2>

<?php foreach ( $shipments as $shipment ) : // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- loop variable in a template rendered inside Template::render(). ?>
	<div><?php echo wp_kses_post( $shipment['message'] ); ?></div>
<?php endforeach; ?>
