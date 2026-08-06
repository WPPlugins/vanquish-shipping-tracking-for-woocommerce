<?php
/**
 * Frontend order tracking display.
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
 * Shows the tracking information on the order details page (order-received /
 * thank-you and the My Account "view order" page), honouring the "show on these
 * order statuses" setting.
 */
class OrderDisplay {

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Which hook is a setting: both WooCommerce hooks pass the order, so only
		// the position on the page changes.
		add_action( ( new Settings() )->get_order_page_hook(), array( $this, 'display' ), 10, 1 );
	}

	/**
	 * Render the tracking block for an order.
	 *
	 * @param \WC_Order $order Order object.
	 * @return void
	 */
	public function display( $order ) {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		if ( ! $this->status_allows_display( $order ) ) {
			return;
		}

		$shipments = ( new Shipments() )->get_for_order( $order );
		if ( empty( $shipments ) ) {
			return;
		}

		$messages = new Messages();
		$template = $messages->get_order_message();

		foreach ( $shipments as $index => $shipment ) {
			$shipments[ $index ]['message'] = $messages->render_html( $template, $order, $shipment );
		}

		Template::render(
			'order/tracking.php',
			array(
				'shipments' => $shipments,
				'order'     => $order,
			)
		);
	}

	/**
	 * Whether the order status allows showing the tracking block.
	 *
	 * @param \WC_Order $order Order object.
	 * @return bool
	 */
	private function status_allows_display( $order ) {
		$statuses = ( new Settings() )->get_show_on_statuses();

		if ( ! empty( $statuses ) ) {
			return in_array( $order->get_status(), $statuses, true );
		}

		return true;
	}
}
