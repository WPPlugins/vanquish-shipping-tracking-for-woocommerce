<?php
/**
 * Tracking info in WooCommerce emails.
 *
 * @package Vanquish\ShippingTracking\Frontend
 */

namespace Vanquish\ShippingTracking\Frontend;

use Vanquish\ShippingTracking\Com\Messages;
use Vanquish\ShippingTracking\Com\Settings;
use Vanquish\ShippingTracking\Com\Shipments;
use Vanquish\ShippingTracking\Com\Template;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Injects the tracking information into the standard WooCommerce order emails.
 *
 * The dedicated "order shipped" notification email (custom subject / heading /
 * from) is a separate premium feature and lives in includes/Premium/.
 */
class Email {

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Which hook is a setting: both WooCommerce hooks pass the same four
		// arguments, so only the position in the email changes.
		add_action( ( new Settings() )->get_email_hook(), array( $this, 'display' ), 10, 4 );
	}

	/**
	 * Render the tracking info inside a WooCommerce email.
	 *
	 * @param \WC_Order $order         Order object.
	 * @param bool      $sent_to_admin Whether the email is sent to the admin.
	 * @param bool      $plain_text    Whether the email is plain text.
	 * @param mixed     $email         Email object (unused).
	 * @return void
	 */
	public function display( $order, $sent_to_admin = false, $plain_text = false, $email = null ) {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		// Tracking is customer-facing; skip admin notifications.
		if ( $sent_to_admin ) {
			return;
		}

		$settings = new Settings();
		if ( ! $settings->is_email_enabled() ) {
			return;
		}

		$statuses = $settings->get_show_on_statuses();
		if ( ! empty( $statuses ) && ! in_array( $order->get_status(), $statuses, true ) ) {
			return;
		}

		$shipments = ( new Shipments() )->get_for_order( $order );
		if ( empty( $shipments ) ) {
			return;
		}

		$messages = new Messages();
		$template = $messages->get_email_message();

		if ( $plain_text ) {
			$text = '';
			foreach ( $shipments as $shipment ) {
				$text .= $messages->render_plain( $template, $order, $shipment ) . "\n\n";
			}

			// Plain-text email body: render_plain() already strips every tag, and
			// escaping here would leak HTML entities into the message.
			// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
			echo "\n" . $text;
			// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
			return;
		}

		foreach ( $shipments as $index => $shipment ) {
			$shipments[ $index ]['message'] = $messages->render_html( $template, $order, $shipment );
		}

		Template::render(
			'emails/tracking.php',
			array(
				'shipments' => $shipments,
				'order'     => $order,
			)
		);
	}
}
