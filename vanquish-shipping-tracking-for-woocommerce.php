<?php

/**
 * Plugin Name:          Vanquish Shipping Tracking for WooCommerce
 * Plugin URI:           https://wordpress.org/plugins/vanquish-shipping-tracking-for-woocommerce/
 * Description:          Add shipping tracking numbers to WooCommerce orders and emails, and link customers to the carrier tracking page. Premium adds an in-site shipping timeline, delivery date estimates and more.
 * Version:              1.0.12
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
// Another copy already running?
// ---------------------------------------------------------------------------
// Freemius keeps the Premium package in its own directory (<slug>-premium), so
// both builds can sit in wp-content/plugins at the same time — which is exactly
// what happens when someone who owns Premium installs the free version from
// WordPress.org. The SDK handles that by deactivating the other version on
// activation, but it never gets the chance: WordPress includes this file inside
// plugin_sandbox_scrape() before any hook runs, and redeclaring the functions
// below while the other copy is loaded is a fatal error. The activation is then
// rolled back with nothing but "the plugin triggered a fatal error" to go on.
//
// Bailing out keeps the file harmless when it is loaded a second time, so the
// activation completes and the SDK can do its own swap.
if ( defined( 'VANSTR_VERSION' ) ) {
    add_action( 'admin_notices', function () {
        if ( !current_user_can( 'activate_plugins' ) ) {
            return;
        }
        echo '<div class="notice notice-warning"><p>';
        echo esc_html__( 'Two copies of Vanquish Shipping Tracking for WooCommerce are installed — the free one and the Premium one, which live in separate folders. Only one of them is running. Deactivate and delete the copy you do not want to keep.', 'vanquish-shipping-tracking-for-woocommerce' );
        echo '</p></div>';
    } );
    return;
}
// ---------------------------------------------------------------------------
// Constants
// ---------------------------------------------------------------------------
define( 'VANSTR_VERSION', '1.0.12' );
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
// The function_exists() wrappers are what actually make a second load of this
// file survivable, and the early return above is not enough on its own: PHP
// binds unconditional top-level functions while it COMPILES the file, so the
// redeclare would be fatal before a single statement had run. Declared inside a
// conditional they are bound at run time instead, which the return never
// reaches. Anything added below needs the same treatment.
if ( !function_exists( 'vanstr_bootstrap' ) ) {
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

}
if ( !function_exists( 'vanstr_notice_missing_woocommerce' ) ) {
    /**
     * Admin notice shown when WooCommerce is not active.
     */
    function vanstr_notice_missing_woocommerce() {
        echo '<div class="notice notice-error"><p>';
        echo esc_html__( 'Vanquish Shipping Tracking for WooCommerce requires WooCommerce to be installed and active.', 'vanquish-shipping-tracking-for-woocommerce' );
        echo '</p></div>';
    }

}
/**
 * Clean up on uninstall (Freemius after_uninstall hook).
 *
 * NOTHING the merchant created is deleted. Neither the per-order tracking meta
 * (_vanstr_*), which is part of the store's order history, nor the settings:
 * custom carriers, message templates and estimator rules can represent hours of
 * work, and a merchant who removes the plugin to reinstall or troubleshoot it
 * would silently lose all of it. Reinstalling restores a configured plugin, and
 * a handful of rows in wp_options is a small price for that.
 *
 * Only two things go, and neither is user data: the scheduled event, which would
 * otherwise keep firing for a plugin that is no longer installed, and the
 * transients, which are just caches that would expire on their own anyway.
 */
if ( !function_exists( 'vanstr_uninstall_cleanup' ) ) {
    function vanstr_uninstall_cleanup() {
        global $wpdb;
        // Scheduled events: an orphan cron entry for a removed plugin is a bug,
        // not data. Every scheduled hook the plugin registers must be listed here.
        wp_clear_scheduled_hook( 'vanstr_bulk_import_run' );
        wp_clear_scheduled_hook( 'vanstr_monitor_run' );
        // Leftover transients (provider cache, import batches, rate limiting). They
        // all use the vanstr_ prefix and would otherwise expire on their own; this
        // just removes them right away.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off cleanup at uninstall, no API for prefix deletes.
        $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_vanstr\\_%' OR option_name LIKE '\\_transient\\_timeout\\_vanstr\\_%'" );
    }

}