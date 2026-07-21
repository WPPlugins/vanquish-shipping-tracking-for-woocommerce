<?php

/**
 * Plugin Name:          Vanquish Shipping Tracking for WooCommerce
 * Plugin URI:           https://wordpress.org/plugins/vanquish-shipping-tracking-for-woocommerce/
 * Description:          Add shipping tracking numbers to WooCommerce orders and emails, and link customers to the carrier tracking page. Premium adds an in-site shipping timeline, delivery date estimates and more.
 * Version:              1.0.1
 * Requires at least:    5.8
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * Author:               Vanquish
 * Author URI:           https://vanquishplugins.com/
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          vanquish-shipping-tracking-for-woocommerce
 * Domain Path:          /languages
 * WC requires at least: 8.2
 * WC tested up to:      10.9
 *
 *
 * @package Vanquish\ShippingTracking
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
    // Exit if accessed directly.
}
// ---------------------------------------------------------------------------
// Constants
// ---------------------------------------------------------------------------
define( 'VANSTR_VERSION', '1.0.1' );
define( 'VANSTR_FILE', __FILE__ );
define( 'VANSTR_DIR', plugin_dir_path( __FILE__ ) );
define( 'VANSTR_URL', plugin_dir_url( __FILE__ ) );
define( 'VANSTR_BASENAME', plugin_basename( __FILE__ ) );
// ---------------------------------------------------------------------------
// Autoloading
// ---------------------------------------------------------------------------
// Composer autoloader (for third-party deps), if present.
if ( file_exists( VANSTR_DIR . 'vendor/autoload.php' ) ) {
    require_once VANSTR_DIR . 'vendor/autoload.php';
}
// Lightweight PSR-4 autoloader so the plugin runs even without a Composer install.
// Maps Vanquish\ShippingTracking\ => includes/.
spl_autoload_register( function ( $class ) {
    $prefix = 'Vanquish\\ShippingTracking\\';
    $len = strlen( $prefix );
    if ( strncmp( $prefix, $class, $len ) !== 0 ) {
        return;
    }
    $relative = substr( $class, $len );
    $path = VANSTR_DIR . 'includes/' . str_replace( '\\', '/', $relative ) . '.php';
    if ( file_exists( $path ) ) {
        require_once $path;
    }
} );
// ---------------------------------------------------------------------------
// Freemius
// ---------------------------------------------------------------------------
if ( !function_exists( 'vanstr_fs' ) && file_exists( VANSTR_DIR . 'vendor/freemius/start.php' ) ) {
    /**
     * Freemius SDK accessor.
     *
     * @return Freemius
     */
    function vanstr_fs() {
        global $vanstr_fs;
        if ( !isset( $vanstr_fs ) ) {
            require_once VANSTR_DIR . 'vendor/freemius/start.php';
            $vanstr_fs = fs_dynamic_init( array(
                'id'               => '34506',
                'slug'             => 'vanquish-shipping-tracking-for-woocommerce',
                'type'             => 'plugin',
                'public_key'       => 'pk_3e4c9ec603c7e310ae3d82bf5da25',
                'is_premium'       => false,
                'premium_suffix'   => 'Premium',
                'has_addons'       => false,
                'has_paid_plans'   => true,
                'is_org_compliant' => true,
                'menu'             => array(
                    'slug'    => 'vanstr-shipping-companies',
                    'contact' => false,
                    'support' => false,
                ),
                'is_live'          => true,
            ) );
        }
        return $vanstr_fs;
    }

    vanstr_fs();
    do_action( 'vanstr_fs_loaded' );
    // Uninstall cleanup. Freemius requires the logic on its after_uninstall hook
    // instead of an uninstall.php file (the SDK owns the uninstall flow).
    vanstr_fs()->add_action( 'after_uninstall', 'vanstr_uninstall_cleanup' );
    // Custom Freemius product icon (opt-in / account / pricing screens).
    //
    // The filter wants a filesystem path, which Freemius turns into a URL. Note
    // that VANSTR_DIR already ends with a slash (plugin_dir_path), so the path
    // must NOT start with one — otherwise the URL ends up with a double slash.
    // The icon also ships in the free build, since the opt-in screen appears there
    // too, so it must stay out of the premium-only file list in the plugin header.
    // (Never write that directive's literal name in a comment: the Freemius
    // deployment preprocessor picks it up wherever it appears and fails the build.)
    vanstr_fs()->add_filter( 'plugin_icon', function () {
        return VANSTR_DIR . 'assets/img/icon-plugin.png';
    } );
}
// ---------------------------------------------------------------------------
// HPOS (High-Performance Order Storage) compatibility
// ---------------------------------------------------------------------------
add_action( 'before_woocommerce_init', function () {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', VANSTR_FILE, true );
    }
} );
// ---------------------------------------------------------------------------
// Bootstrap
// ---------------------------------------------------------------------------
add_action( 'plugins_loaded', 'vanstr_bootstrap' );
/**
 * Boot the plugin once all plugins are loaded.
 */
function vanstr_bootstrap() {
    if ( !class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', 'vanstr_notice_missing_woocommerce' );
        return;
    }
    \Vanquish\ShippingTracking\Plugin::instance()->run();
}

/**
 * Admin notice shown when WooCommerce is not active.
 */
function vanstr_notice_missing_woocommerce() {
    echo '<div class="notice notice-error"><p>';
    echo esc_html__( 'Vanquish Shipping Tracking for WooCommerce requires WooCommerce to be installed and active.', 'vanquish-shipping-tracking-for-woocommerce' );
    echo '</p></div>';
}

/**
 * Remove the plugin data on uninstall (Freemius after_uninstall hook).
 *
 * Options, scheduled events and leftover transients are removed. The per-order
 * tracking meta (_vanstr_*) is deliberately KEPT: it is part of the store's order
 * history, and deleting it would silently destroy data the merchant may need
 * (and could not recover) — the same choice WooCommerce itself makes.
 */
function vanstr_uninstall_cleanup() {
    global $wpdb;
    $options = array(
        // Free.
        'vanstr_settings',
        'vanstr_messages',
        'vanstr_custom_companies',
        'vanstr_enabled_carriers',
        'vanstr_migrated_from_legacy',
        // Premium.
        'vanstr_premium_settings',
        'vanstr_estimation_rules',
        'vanstr_estimator_display',
        'vanstr_delivery_date',
        'vanstr_delivery_times',
        'vanstr_bulk_import',
        'vanstr_item_tracking_enabled',
    );
    foreach ( $options as $option ) {
        delete_option( $option );
    }
    // Scheduled bulk import.
    wp_clear_scheduled_hook( 'vanstr_bulk_import_run' );
    // Leftover transients (provider cache, import batches, rate limiting). They
    // all use the vanstr_ prefix and would otherwise expire on their own; this
    // just removes them right away.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off cleanup at uninstall, no API for prefix deletes.
    $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_vanstr\\_%' OR option_name LIKE '\\_transient\\_timeout\\_vanstr\\_%'" );
}
