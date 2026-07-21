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
	 * Order statuses on which the tracking info is shown. Empty means "always".
	 *
	 * @return array Statuses without the "wc-" prefix.
	 */
	public function get_show_on_statuses() {
		$value = $this->get( 'show_on_statuses', array() );

		return is_array( $value ) ? $value : array();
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
