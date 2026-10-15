<?php
/**
 * Premium upsell placement.
 *
 * @package Vanquish\ShippingTracking\Admin
 */

namespace Vanquish\ShippingTracking\Admin;

use Vanquish\ShippingTracking\Com\ProTeaser;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Puts the "Upgrade to Pro" teasers exactly where the premium controls would be.
 *
 * It hooks the very same extension points the premium build uses
 * (`vanstr_admin_menu`, `vanstr_settings_extra`), so the two can never both
 * render: this class bails out entirely when premium code is usable.
 *
 * Deliberately NOT hooked into the order metabox. That screen is a daily working
 * surface, and an advert on every single order edit would be nagging rather than
 * informing — the multiple-shipments feature is advertised on the Settings page
 * instead, where the merchant is already reading about what the plugin can do.
 */
class ProTeasers {

	/**
	 * Constructor.
	 */
	public function __construct() {
		if ( ! ProTeaser::should_show() ) {
			return;
		}

		add_action( 'vanstr_admin_menu', array( $this, 'register_tabs' ) );
		add_action( 'vanstr_settings_extra', array( $this, 'render_settings_cards' ) );
	}

	/**
	 * The premium screens that do not exist in this build.
	 *
	 * Each one fills the same tab of the same grouped page as the real premium
	 * screen, so an upgrade keeps every bookmark and menu position working.
	 *
	 * @return array
	 */
	private function pages() {
		return array(
			array(
				'group'       => PageGroups::DATES,
				'tab'         => 'products',
				'title'       => __( 'Estimated shipping date for products', 'vanquish-shipping-tracking-for-woocommerce' ),
				'description' => __( 'Show customers an estimated shipping date on the product page, in the cart, at checkout and in order emails, calculated from your own rules.', 'vanquish-shipping-tracking-for-woocommerce' ),
				'bullets'     => array(
					__( 'Rules per product, category or tag, with an explicit priority order.', 'vanquish-shipping-tracking-for-woocommerce' ),
					__( 'Shipping days, cut-off hour, processing days and holidays.', 'vanquish-shipping-tracking-for-woocommerce' ),
					__( 'An optional date range instead of a single date.', 'vanquish-shipping-tracking-for-woocommerce' ),
					__( 'A custom text for out-of-stock products.', 'vanquish-shipping-tracking-for-woocommerce' ),
				),
			),
			array(
				'group'       => PageGroups::DATES,
				'tab'         => 'methods',
				'title'       => __( 'Delivery time for each shipping method', 'vanquish-shipping-tracking-for-woocommerce' ),
				'description' => __( 'Attach a delivery time to each shipping method, shown next to the method in the cart and at checkout.', 'vanquish-shipping-tracking-for-woocommerce' ),
				'bullets'     => array(
					__( 'A "from / to" number of days for every method of every shipping zone.', 'vanquish-shipping-tracking-for-woocommerce' ),
					__( 'Reads as "3–5 days", "at least 3 days" or "up to 5 days".', 'vanquish-shipping-tracking-for-woocommerce' ),
					__( 'Works in both the block and the classic checkout.', 'vanquish-shipping-tracking-for-woocommerce' ),
				),
			),
			array(
				'group'       => PageGroups::DATES,
				'tab'         => 'customer',
				'title'       => __( 'Delivery date chosen by the customer', 'vanquish-shipping-tracking-for-woocommerce' ),
				'description' => __( 'Let customers choose the delivery date they prefer, and an optional time slot, while they check out.', 'vanquish-shipping-tracking-for-woocommerce' ),
				'bullets'     => array(
					__( 'You define the window: lead time, latest date, excluded weekdays and dates.', 'vanquish-shipping-tracking-for-woocommerce' ),
					__( 'Time slots you define yourself, so no arbitrary time gets through.', 'vanquish-shipping-tracking-for-woocommerce' ),
					__( 'Shown on the order page and in emails, and editable from the admin order screen.', 'vanquish-shipping-tracking-for-woocommerce' ),
					__( 'Works in both the block and the classic checkout.', 'vanquish-shipping-tracking-for-woocommerce' ),
				),
			),
			array(
				'group'       => PageGroups::BULK,
				'tab'         => 'import',
				'title'       => __( 'CSV import', 'vanquish-shipping-tracking-for-woocommerce' ),
				'description' => __( 'Import the tracking codes of many orders at once from a CSV file, instead of typing them in one by one.', 'vanquish-shipping-tracking-for-woocommerce' ),
				'bullets'     => array(
					__( 'One row per shipment, with the delimiter detected automatically.', 'vanquish-shipping-tracking-for-woocommerce' ),
					__( 'Imported in batches, with a progress bar.', 'vanquish-shipping-tracking-for-woocommerce' ),
					__( 'Can change the order status and notify customers as it goes.', 'vanquish-shipping-tracking-for-woocommerce' ),
				),
			),
			array(
				'group'       => PageGroups::BULK,
				'tab'         => 'scheduled',
				'title'       => __( 'Scheduled import', 'vanquish-shipping-tracking-for-woocommerce' ),
				'description' => __( 'Fetch a CSV from a URL on a schedule and import it on its own — for a feed your warehouse or fulfilment service publishes.', 'vanquish-shipping-tracking-for-woocommerce' ),
				'bullets'     => array(
					__( 'Hourly, twice daily or daily.', 'vanquish-shipping-tracking-for-woocommerce' ),
					__( 'The same columns as the manual import.', 'vanquish-shipping-tracking-for-woocommerce' ),
					__( 'Shows when it last ran and how many orders it updated.', 'vanquish-shipping-tracking-for-woocommerce' ),
				),
			),
			array(
				'group'       => PageGroups::BULK,
				'tab'         => 'quick',
				'title'       => __( 'Quick assign', 'vanquish-shipping-tracking-for-woocommerce' ),
				'description' => __( 'Fill in the tracking of many orders from a single screen, with one save.', 'vanquish-shipping-tracking-for-woocommerce' ),
				'bullets'     => array(
					__( 'Filter by status, search, or show only the orders without tracking.', 'vanquish-shipping-tracking-for-woocommerce' ),
					__( 'Apply one carrier to every row at once.', 'vanquish-shipping-tracking-for-woocommerce' ),
					__( 'A notification toggle per row, and an optional status change after saving.', 'vanquish-shipping-tracking-for-woocommerce' ),
					__( 'Add extra shipments inline, without leaving the screen.', 'vanquish-shipping-tracking-for-woocommerce' ),
				),
			),
		);
	}

	/**
	 * Put a teaser in each tab of the grouped pages.
	 *
	 * The menu entries themselves belong to PageGroups, which both builds share:
	 * that is what keeps the menu and its URLs identical before and after an
	 * upgrade. Only what a tab shows differs.
	 *
	 * @return void
	 */
	public function register_tabs() {
		foreach ( $this->pages() as $page ) {
			PageGroups::add_tab(
				$page['group'],
				$page['tab'],
				function () use ( $page ) {
					ProTeaser::box( $page['title'], $page['description'], $page['bullets'] );
				}
			);
		}
	}

	/**
	 * Cards standing in for the premium sections of the Settings page.
	 *
	 * @return void
	 */
	public function render_settings_cards() {
		ProTeaser::card(
			__( 'Shipping timeline', 'vanquish-shipping-tracking-for-woocommerce' ),
			__( 'Show the live shipment status (picked up, in transit, out for delivery, delivered) as a timeline on the order page and in emails, rendered by your own site. Bring your own API key from AfterShip, TrackingMore or track123 — or, with no account at all, show the steps of the parcel through the 17TRACK widget.', 'vanquish-shipping-tracking-for-woocommerce' )
		);

		ProTeaser::card(
			__( 'Multiple shipments and per-product tracking', 'vanquish-shipping-tracking-for-woocommerce' ),
			__( 'Split an order into several parcels, each with its own carrier, tracking number, dispatch date, note and the products it contains, and show each tracking link next to the products it actually covers.', 'vanquish-shipping-tracking-for-woocommerce' )
		);

		ProTeaser::card(
			__( '"Order shipped" notification email', 'vanquish-shipping-tracking-for-woocommerce' ),
			__( 'Send customers a dedicated shipping notification, configured under WooCommerce → Settings → Emails like every other WooCommerce email, with a per-shipment toggle so you decide when it goes out.', 'vanquish-shipping-tracking-for-woocommerce' )
		);
	}
}
