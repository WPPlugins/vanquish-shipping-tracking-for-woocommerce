<?php
/**
 * Customer tracking form ([vanstr_tracking_form]) and its result.
 *
 * This template can be overridden by copying it to
 * yourtheme/vanquish-shipping-tracking/shortcode/tracking-form.php
 *
 * @package Vanquish\ShippingTracking
 *
 * @var string         $title     Optional heading.
 * @var string         $error     Error message ('' when none).
 * @var array          $shipments Shipments found ('' when none).
 * @var \WC_Order|null $order     The matched order, when found.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
?>
<div class="vanstr-tracking-form">

	<?php if ( '' !== $title ) : ?>
		<h2 class="vanstr-tracking-form__title"><?php echo esc_html( $title ); ?></h2>
	<?php endif; ?>

	<?php if ( '' !== $error ) : ?>
		<p class="vanstr-tracking-form__error woocommerce-error" role="alert"><?php echo esc_html( $error ); ?></p>
	<?php endif; ?>

	<?php if ( ! empty( $shipments ) ) : ?>

		<div class="vanstr-tracking-form__results">
			<?php foreach ( $shipments as $shipment ) : // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- loop variable in a template rendered inside Template::render(). ?>
				<div class="vanstr-order-tracking__shipment">
					<div class="vanstr-order-tracking__message"><?php echo wp_kses_post( $shipment['message'] ); ?></div>

					<?php
					/**
					 * After a shipment's message. Premium renders the in-site timeline here.
					 *
					 * @param array          $shipment The shipment.
					 * @param \WC_Order|null $order    The order.
					 * @param string         $context  Where it is rendered.
					 */
					do_action( 'vanstr_after_shipment', $shipment, $order, 'shortcode' );
					?>
				</div>
			<?php endforeach; ?>
		</div>

	<?php else : ?>

		<form class="vanstr-tracking-form__form" method="post">
			<?php wp_nonce_field( 'vanstr_track_order', 'vanstr_track_nonce' ); ?>

			<div class="vanstr-tracking-form__fields">
				<label for="vanstr_order_id"><?php esc_html_e( 'Order number', 'vanquish-shipping-tracking-for-woocommerce' ); ?>&nbsp;<span class="required">*</span></label>
				<input type="text" id="vanstr_order_id" name="vanstr_order_id" class="input-text" autocomplete="off" required />

				<label for="vanstr_billing_email"><?php esc_html_e( 'Billing email', 'vanquish-shipping-tracking-for-woocommerce' ); ?>&nbsp;<span class="required">*</span></label>
				<input type="email" id="vanstr_billing_email" name="vanstr_billing_email" class="input-text" autocomplete="email" required />
			</div>

			<p class="vanstr-tracking-form__actions">
				<button type="submit" class="button wp-element-button vanstr-tracking-form__submit"><?php esc_html_e( 'Track', 'vanquish-shipping-tracking-for-woocommerce' ); ?></button>
			</p>
		</form>

	<?php endif; ?>

</div>
