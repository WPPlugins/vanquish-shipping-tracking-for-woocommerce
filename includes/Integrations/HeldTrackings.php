<?php
/**
 * Tells the merchant about the trackings the free version could not show.
 *
 * @package Vanquish\ShippingTracking\Integrations
 */

namespace Vanquish\ShippingTracking\Integrations;

use Vanquish\ShippingTracking\Com\ProTeaser;
use Vanquish\ShippingTracking\Com\Settings;
use Vanquish\ShippingTracking\Com\TrackingLink;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * The free version shows one tracking per order. When a shipping service or
 * ShipStation sends a second one, Intake keeps it on the order ("held") and
 * the customer does not see it. Saying so in an order note alone would be
 * saying it where nobody looks, so the merchant hears about it three more ways,
 * each for a different habit:
 *
 *  - on the order itself, in the Shipping tracking box — for whoever opens it;
 *  - in the admin, a notice listing the orders — for whoever works in the
 *    dashboard and the orders list rather than inside each order; it can be
 *    dismissed and only comes back when another tracking is held;
 *  - by email, at most once a day, a summary of what was held since the last
 *    one — for the merchant whose shipping runs on its own and who rarely logs
 *    in at all. It can be turned off in the settings.
 *
 * All of it is plain information — this tracking arrived, your customer cannot
 * see it — with the premium version named as the way to show it, never a nag:
 * nothing appears unless a tracking was actually held.
 */
class HeldTrackings {

	/**
	 * Option: what the admin notice reports (count, orders, since).
	 */
	const NOTICE_OPTION = 'vanstr_held_notice';

	/**
	 * Option: what the next summary email reports.
	 */
	const DIGEST_OPTION = 'vanstr_held_digest';

	/**
	 * Cron hook of the summary email.
	 */
	const DIGEST_HOOK = 'vanstr_held_digest';

	/**
	 * Most orders listed in the notice and the email.
	 */
	const MAX_LISTED = 20;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'vanstr_intake_held', array( $this, 'record' ), 10, 3 );
		add_action( self::DIGEST_HOOK, array( $this, 'send_digest' ) );

		add_action( 'vanstr_order_metabox_extra', array( $this, 'render_order_notice' ), 5 );
		add_action( 'admin_notices', array( $this, 'render_admin_notice' ) );
		add_action( 'admin_init', array( $this, 'maybe_dismiss' ) );
	}

	/**
	 * Note a held tracking for the admin notice and the next summary.
	 *
	 * Not for the trackings imported from the official extension's orders:
	 * those are old parcels, most of them delivered long ago, and a migration
	 * would otherwise turn into days of notices and emails about them. The
	 * order's own box still shows them, where they matter.
	 *
	 * @param \WC_Order $order    Order.
	 * @param array     $shipment carrier, number, dispatch_date.
	 * @param string    $source   Where it came from.
	 * @return void
	 */
	public function record( $order, $shipment, $source = '' ) {
		if ( ! $order instanceof \WC_Order || Intake::SOURCE_OFFICIAL === $source ) {
			return;
		}

		$order_id = $order->get_id();

		$notice = get_option( self::NOTICE_OPTION, array() );
		$notice = is_array( $notice ) ? $notice : array();

		$notice['count']  = ( isset( $notice['count'] ) ? (int) $notice['count'] : 0 ) + 1;
		$notice['orders'] = isset( $notice['orders'] ) && is_array( $notice['orders'] ) ? $notice['orders'] : array();

		$notice['orders'][ $order_id ] = (string) $order->get_order_number();

		update_option( self::NOTICE_OPTION, $notice, false );

		$digest   = get_option( self::DIGEST_OPTION, array() );
		$digest   = is_array( $digest ) ? $digest : array();
		$digest[] = array(
			'order_id'     => $order_id,
			'order_number' => (string) $order->get_order_number(),
			'number'       => (string) $shipment['number'],
			'carrier_name' => ( new TrackingLink() )->get_carrier_name( $shipment['carrier'] ),
		);

		update_option( self::DIGEST_OPTION, $digest, false );

		// One summary a day at most: the first tracking held after the last
		// summary sets the next one a day later, and everything held in between
		// goes into it. No event at all while nothing is held.
		if ( ! wp_next_scheduled( self::DIGEST_HOOK ) ) {
			wp_schedule_single_event( time() + DAY_IN_SECONDS, self::DIGEST_HOOK );
		}
	}

	/**
	 * Send the summary email, if there is anything to say and it is wanted.
	 *
	 * @return bool Whether an email was sent.
	 */
	public function send_digest() {
		$digest = get_option( self::DIGEST_OPTION, array() );

		delete_option( self::DIGEST_OPTION );

		if ( ! is_array( $digest ) || empty( $digest ) || ! ( new Settings() )->sends_held_digest() ) {
			return false;
		}

		$orders = array();

		foreach ( $digest as $entry ) {
			$orders[ (int) $entry['order_id'] ][] = $entry;
		}

		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$count = count( $digest );

		$subject = sprintf(
			/* translators: 1: site name, 2: number of trackings. */
			_n( '[%1$s] %2$d tracking your customers cannot see', '[%1$s] %2$d trackings your customers cannot see', $count, 'vanquish-shipping-tracking-for-woocommerce' ),
			$site,
			$count
		);

		$lines   = array();
		$lines[] = _n(
			'Since the last summary, this tracking arrived from a shipping service for an order that already had one.',
			'Since the last summary, these trackings arrived from a shipping service for orders that already had one.',
			$count,
			'vanquish-shipping-tracking-for-woocommerce'
		);
		$lines[] = __( 'The free version of Shipping Tracking shows one tracking per order, so your customers do not see them. They are kept on each order, nothing is lost.', 'vanquish-shipping-tracking-for-woocommerce' );
		$lines[] = '';

		foreach ( array_slice( $orders, 0, self::MAX_LISTED, true ) as $order_id => $entries ) {
			$order = wc_get_order( $order_id );

			/* translators: %s: order number. */
			$lines[] = sprintf( __( 'Order #%s', 'vanquish-shipping-tracking-for-woocommerce' ), $entries[0]['order_number'] );

			foreach ( $entries as $entry ) {
				$lines[] = '  - ' . ( '' !== $entry['carrier_name'] ? $entry['number'] . ' (' . $entry['carrier_name'] . ')' : $entry['number'] );
			}

			if ( $order instanceof \WC_Order ) {
				$lines[] = '  ' . $order->get_edit_order_url();
			}

			$lines[] = '';
		}

		if ( count( $orders ) > self::MAX_LISTED ) {
			/* translators: %d: number of orders not listed. */
			$lines[] = sprintf( __( '…and %d more orders.', 'vanquish-shipping-tracking-for-woocommerce' ), count( $orders ) - self::MAX_LISTED );
			$lines[] = '';
		}

		if ( ProTeaser::should_show() ) {
			$lines[] = __( 'The premium version shows every parcel to your customer, each with its own tracking link, and the ones kept so far appear by themselves once it is active:', 'vanquish-shipping-tracking-for-woocommerce' );
			$lines[] = ProTeaser::upgrade_url();
			$lines[] = '';
		}

		/* translators: %s: URL of the plugin's settings page. */
		$lines[] = sprintf( __( 'You can turn this summary off under Shipping Tracking > Settings: %s', 'vanquish-shipping-tracking-for-woocommerce' ), admin_url( 'admin.php?page=' . \Vanquish\ShippingTracking\Admin\SettingsPage::SLUG ) );

		return (bool) wp_mail( get_option( 'admin_email' ), $subject, implode( "\n", $lines ) );
	}

	/**
	 * The held trackings of an order, in its Shipping tracking box.
	 *
	 * @param \WC_Order $order Order.
	 * @return void
	 */
	public function render_order_notice( $order ) {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$held = ( new Intake() )->held( $order );

		if ( empty( $held ) ) {
			return;
		}

		$link = new TrackingLink();
		?>
		<div class="vanstr-held notice notice-warning inline" style="margin:12px 0;padding:8px 12px;">
			<p style="margin:0 0 6px;">
				<strong>
					<?php esc_html_e( 'Also received for this order, not shown to your customer:', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
				</strong>
			</p>
			<ul style="margin:0 0 6px 16px;list-style:disc;">
				<?php foreach ( $held as $entry ) : ?>
					<?php
					$name = $link->get_carrier_name( $entry['carrier'] );
					$url  = $link->get_url( $entry['carrier'], $entry['number'], $order );
					?>
					<li>
						<?php if ( '' !== $url ) : ?>
							<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $entry['number'] ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $entry['number'] ); ?>
						<?php endif; ?>
						<?php if ( '' !== $name ) : ?>
							(<?php echo esc_html( $name ); ?>)
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
			<p style="margin:0;">
				<?php esc_html_e( 'The free version shows one tracking per order.', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
				<?php if ( ProTeaser::should_show() ) : ?>
					<?php esc_html_e( 'With Premium every parcel gets its own link, and these appear by themselves.', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
					<a href="<?php echo esc_url( ProTeaser::upgrade_url() ); ?>"><?php esc_html_e( 'Upgrade to Premium', 'vanquish-shipping-tracking-for-woocommerce' ); ?></a>
				<?php endif; ?>
			</p>
		</div>
		<?php
	}

	/**
	 * The admin notice: which orders received trackings the customer cannot see.
	 *
	 * Only on the screens where orders are dealt with — the dashboard, the
	 * orders list and the plugin's own pages — not on every admin page.
	 *
	 * @return void
	 */
	public function render_admin_notice() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! $this->is_notice_screen() ) {
			return;
		}

		$notice = get_option( self::NOTICE_OPTION, array() );

		if ( ! is_array( $notice ) || empty( $notice['count'] ) || empty( $notice['orders'] ) ) {
			return;
		}

		$count  = (int) $notice['count'];
		$orders = array_slice( $notice['orders'], 0, self::MAX_LISTED, true );
		$links  = array();

		foreach ( $orders as $order_id => $order_number ) {
			$order = wc_get_order( $order_id );

			if ( $order instanceof \WC_Order ) {
				$links[] = '<a href="' . esc_url( $order->get_edit_order_url() ) . '">#' . esc_html( $order_number ) . '</a>';
			}
		}

		if ( empty( $links ) ) {
			return;
		}

		$dismiss = wp_nonce_url( add_query_arg( 'vanstr_dismiss_held', '1' ), 'vanstr_dismiss_held' );

		/** One notice of the plugin at a time: the review request waits (1.5.6). */
		do_action( 'vanstr_admin_notice_shown' );
		?>
		<div class="notice notice-warning">
			<p>
				<strong><?php esc_html_e( 'Shipping Tracking', 'vanquish-shipping-tracking-for-woocommerce' ); ?>:</strong>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: number of trackings. */
						_n(
							'%d tracking arrived from a shipping service for an order that already had one. The free version shows one tracking per order, so your customer does not see it; it is kept on the order.',
							'%d trackings arrived from a shipping service for orders that already had one. The free version shows one tracking per order, so your customers do not see them; they are kept on each order.',
							$count,
							'vanquish-shipping-tracking-for-woocommerce'
						),
						$count
					)
				);
				?>
			</p>
			<p>
				<?php esc_html_e( 'Orders:', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
				<?php echo wp_kses_post( implode( ', ', $links ) ); ?>
			</p>
			<p>
				<?php if ( ProTeaser::should_show() ) : ?>
					<a class="button button-primary" href="<?php echo esc_url( ProTeaser::upgrade_url() ); ?>"><?php esc_html_e( 'Show every parcel with Premium', 'vanquish-shipping-tracking-for-woocommerce' ); ?></a>
				<?php endif; ?>
				<a class="button" href="<?php echo esc_url( $dismiss ); ?>"><?php esc_html_e( 'Dismiss', 'vanquish-shipping-tracking-for-woocommerce' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Dismiss the admin notice until another tracking is held.
	 *
	 * @return void
	 */
	public function maybe_dismiss() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verified just below.
		if ( ! isset( $_GET['vanstr_dismiss_held'] ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		check_admin_referer( 'vanstr_dismiss_held' );

		delete_option( self::NOTICE_OPTION );

		wp_safe_redirect( remove_query_arg( array( 'vanstr_dismiss_held', '_wpnonce' ) ) );
		exit;
	}

	/**
	 * Whether the current screen is one where the notice belongs.
	 *
	 * @return bool
	 */
	private function is_notice_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen ) {
			return false;
		}

		$id = (string) $screen->id;

		return 'dashboard' === $id
			|| 'edit-shop_order' === $id
			|| 'woocommerce_page_wc-orders' === $id
			|| false !== strpos( $id, 'vanstr-' );
	}
}
