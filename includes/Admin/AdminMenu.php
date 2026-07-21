<?php
/**
 * Admin menu registration.
 *
 * @package Vanquish\ShippingTracking\Admin
 */

namespace Vanquish\ShippingTracking\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Registers the plugin admin menu. The main page slug
 * (vanstr-shipping-companies) matches the Freemius menu slug, so Freemius
 * attaches its own sub-pages (Account, Upgrade, …) under it.
 */
class AdminMenu {

	/**
	 * Main menu page slug.
	 */
	const MENU_SLUG = 'vanstr-shipping-companies';

	/**
	 * Companies page.
	 *
	 * @var CompaniesPage
	 */
	private $companies_page;

	/**
	 * Messages page.
	 *
	 * @var MessagesPage
	 */
	private $messages_page;

	/**
	 * Settings page.
	 *
	 * @var SettingsPage
	 */
	private $settings_page;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->companies_page = new CompaniesPage();
		$this->messages_page  = new MessagesPage();
		$this->settings_page  = new SettingsPage();

		add_action( 'admin_menu', array( $this, 'register' ) );
	}

	/**
	 * Register the menu and sub-pages.
	 *
	 * @return void
	 */
	public function register() {
		add_menu_page(
			__( 'Shipping Tracking', 'vanquish-shipping-tracking-for-woocommerce' ),
			__( 'Shipping Tracking', 'vanquish-shipping-tracking-for-woocommerce' ),
			'manage_woocommerce',
			self::MENU_SLUG,
			array( $this->companies_page, 'render' ),
			'dashicons-location',
			56
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Shipping companies', 'vanquish-shipping-tracking-for-woocommerce' ),
			__( 'Shipping companies', 'vanquish-shipping-tracking-for-woocommerce' ),
			'manage_woocommerce',
			self::MENU_SLUG,
			array( $this->companies_page, 'render' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Messages', 'vanquish-shipping-tracking-for-woocommerce' ),
			__( 'Messages', 'vanquish-shipping-tracking-for-woocommerce' ),
			'manage_woocommerce',
			MessagesPage::SLUG,
			array( $this->messages_page, 'render' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Settings', 'vanquish-shipping-tracking-for-woocommerce' ),
			__( 'Settings', 'vanquish-shipping-tracking-for-woocommerce' ),
			'manage_woocommerce',
			SettingsPage::SLUG,
			array( $this->settings_page, 'render' )
		);

		/**
		 * Extension point for premium admin pages.
		 *
		 * @param string $parent_slug The plugin's top-level menu slug.
		 */
		do_action( 'vanstr_admin_menu', self::MENU_SLUG );
	}
}
