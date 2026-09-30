<?php
/**
 * Plugin settings (native WordPress options — no ACF).
 *
 * @package Vanquish\ShippingTracking\Com
 */

namespace Vanquish\ShippingTracking\Com;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Read/write access to the general plugin settings, stored in a single option
 * array. Premium settings live in their own option, so this class never needs to
 * merge with premium data.
 */
class Settings {

	/**
	 * Option key that stores the general settings.
	 */
	const OPTION_KEY = 'vanstr_settings';

	/**
	 * Per-request cache.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Get all settings.
	 *
	 * @return array
	 */
	public function all() {
		if ( null === self::$cache ) {
			$opts        = get_option( self::OPTION_KEY, array() );
			self::$cache = is_array( $opts ) ? $opts : array();
		}

		return self::$cache;
	}

	/**
	 * Get a single setting.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	public function get( $key, $default = null ) {
		$all = $this->all();

		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * Persist the settings (merged with the existing ones).
	 *
	 * @param array $settings Settings to merge in.
	 * @return void
	 */
	public function save( array $settings ) {
		$merged = array_merge( $this->all(), $settings );
		update_option( self::OPTION_KEY, $merged );
		self::$cache = $merged;
	}

	/**
	 * Every option holding merchant configuration, as one list.
	 *
	 * This is the single place that knows what "the plugin's settings" are, so a
	 * new option only has to be declared once. Premium appends its own through the
	 * filter rather than being hardcoded here, because `includes/Premium/` does not
	 * exist in the free build and this class does.
	 *
	 * Internal bookkeeping is deliberately NOT listed (e.g. the legacy-migration
	 * flag): it is not something the merchant configured, and clearing it would
	 * just make the migration run again against options that are already gone.
	 *
	 * @return string[]
	 */
	public static function managed_options() {
		$options = array(
			self::OPTION_KEY,
			'vanstr_messages',
			'vanstr_custom_companies',
			'vanstr_enabled_carriers',
			'vanstr_default_carrier',
		);

		/**
		 * Options treated as merchant configuration.
		 *
		 * Used by the "reset settings" action; anything added here is wiped by it,
		 * so only list configuration, never order data.
		 *
		 * @param string[] $options Option names.
		 */
		return (array) apply_filters( 'vanstr_managed_options', $options );
	}

	/**
	 * Delete every managed option, returning the plugin to its defaults.
	 *
	 * Only configuration is removed. Per-order tracking meta is never touched: it
	 * is store history, not settings.
	 *
	 * @return int How many options were actually deleted.
	 */
	public static function reset() {
		$deleted = 0;

		foreach ( self::managed_options() as $option ) {
			if ( delete_option( $option ) ) {
				++$deleted;
			}
		}

		// Drop the per-request cache, or anything reading the settings later in
		// this same request would still get the values we just deleted — and the
		// settings page, which re-reads them straight after, would look unchanged.
		self::$cache = null;

		return $deleted;
	}

	/**
	 * Order statuses on which the tracking info is shown. Empty means "always".
	 *
	 * @return array Statuses without the "wc-" prefix.
	 */
	/**
	 * Whether the "mark as completed" toggle on the order screen starts on.
	 *
	 * Off by default, and that matters: pre-ticked, opening an order for any
	 * unrelated reason and pressing Update would silently complete it. Shops
	 * whose flow really is "tracking entered = shipped = completed" turn it on
	 * once and save a click on every order; everybody else never meets it.
	 *
	 * @return bool
	 */
	public function completes_on_save() {
		return (bool) $this->get( 'complete_on_save', false );
	}

	/**
	 * Whether the dispatch date box starts on today's date.
	 *
	 * The legacy CodeCanyon plugin had this ("Automatic dispatch date field
	 * filling") and the rewrite had lost it. A warehouse entering tracking all
	 * day types today's date on every single order, which is the same
	 * cost-per-repetition argument that brought back the "mark as completed"
	 * switch in 1.0.13.
	 *
	 * Off by default, like the legacy option was: it only makes sense for shops
	 * that enter the tracking on the day they ship, and a date silently filled in
	 * for everyone else would be a claim the merchant never made.
	 *
	 * @return bool
	 */
	public function prefills_dispatch_date() {
		return (bool) $this->get( 'prefill_dispatch_date', false );
	}

	/**
	 * Whether the daily summary of held trackings is emailed (free version).
	 *
	 * On by default: it is the one channel that reaches a merchant whose
	 * shipping runs on its own and who rarely opens the admin, and it is only
	 * ever sent when a tracking was actually held. See Integrations\HeldTrackings.
	 *
	 * @return bool
	 */
	public function sends_held_digest() {
		return (bool) $this->get( 'held_digest', true );
	}

	public function get_show_on_statuses() {
		$value = $this->get( 'show_on_statuses', array() );

		return is_array( $value ) ? $value : array();
	}

	/**
	 * The WooCommerce hook the tracking is rendered on inside emails.
	 *
	 * Defaults to BEFORE the order table: in a "your order has shipped" email the
	 * tracking is the point of the message, not a footnote after the product
	 * list. It is also where the legacy CodeCanyon plugin always put it, so a
	 * migrating merchant finds their emails unchanged.
	 *
	 * @return string
	 */
	public function get_email_hook() {
		return 'after' === $this->get( 'email_position', 'before' )
			? 'woocommerce_email_after_order_table'
			: 'woocommerce_email_before_order_table';
	}

	/**
	 * The WooCommerce hook the tracking is rendered on in the order details page.
	 *
	 * Defaults to AFTER the order table, which is both the current behaviour and
	 * the legacy default — nothing moves for anyone.
	 *
	 * @return string
	 */
	public function get_order_page_hook() {
		return 'before' === $this->get( 'order_page_position', 'after' )
			? 'woocommerce_order_details_before_order_table'
			: 'woocommerce_order_details_after_order_table';
	}

	/**
	 * The positions offered for each context.
	 *
	 * @return array position key => label
	 */
	public static function positions() {
		return array(
			'before' => __( 'Before the order table', 'vanquish-shipping-tracking-for-woocommerce' ),
			'after'  => __( 'After the order table', 'vanquish-shipping-tracking-for-woocommerce' ),
		);
	}

	/**
	 * Whether the tracking info is injected into WooCommerce emails.
	 *
	 * @return bool
	 */
	public function is_email_enabled() {
		$all = $this->all();

		// Enabled by default.
		return ! isset( $all['email_enabled'] ) || (bool) $all['email_enabled'];
	}
}
