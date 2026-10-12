<?php
/**
 * Order tracking block for HTML emails.
 *
 * This template can be overridden by copying it to
 * yourtheme/vanquish-shipping-tracking/emails/tracking.php
 *
 * The block is a bordered box, so the tracking stands out from the order
 * details around it and never runs into the text that follows. It is a table
 * with every size written inline because that is what email clients honour:
 * Outlook ignores the padding of a <div>, and WooCommerce's own email
 * stylesheet gives nested table cells a padding of its own, which only an
 * inline value overrides.
 *
 * @package Vanquish\ShippingTracking
 *
 * @var array     $shipments List of shipments, each with a rendered 'message'.
 * @var \WC_Order $order     Order object.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- loop variables in a template rendered inside Template::render().
?>
<table role="presentation" border="0" cellspacing="0" cellpadding="0" width="100%" style="width:100%;margin:0 0 24px;border:1px solid #e5e5e5;border-radius:4px;border-collapse:separate;">
	<tr>
		<td style="padding:18px 20px 0;">
			<h2 style="margin:0;"><?php esc_html_e( 'Shipping tracking', 'vanquish-shipping-tracking-for-woocommerce' ); ?></h2>
		</td>
	</tr>
	<?php foreach ( array_values( $shipments ) as $index => $shipment ) : ?>
		<tr>
			<?php // One row per shipment; from the second on, a line sets it apart. ?>
			<td style="padding:<?php echo 0 === $index ? '12px 20px 18px' : '16px 20px 18px;border-top:1px solid #e5e5e5'; ?>;">
				<?php echo wp_kses_post( $shipment['message'] ); ?>
			</td>
		</tr>
	<?php endforeach; ?>
</table>
