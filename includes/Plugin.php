<?php

/**
 * Plugin bootstrap / orchestrator.
 *
 * @package Vanquish\ShippingTracking
 */
namespace Vanquish\ShippingTracking;

if ( !defined( 'ABSPATH' ) ) {
    exit;
    // Exit if accessed directly.
}
/**
 * Wires up the plugin components.
 */
final class Plugin {
    /**
     * Singleton instance.
     *
     * @var Plugin|null
     */
    private static $instance = null;

    /**
     * Whether run() has already executed.
     *
     * @var bool
     */
    private $booted = false;

    /**
     * Get the singleton instance.
     *
     * @return Plugin
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Private constructor (singleton).
     */
    private function __construct() {
    }

    /**
     * Boot the plugin.
     */
    public function run() {
        if ( $this->booted ) {
            return;
        }
        $this->booted = true;
        // Translations are loaded automatically (just-in-time) by WordPress since
        // 4.6, from the plugin's own languages/ folder — no load_plugin_textdomain
        // call is needed (and it is discouraged for wp.org plugins).
        $this->load_free();
        $this->load_premium();
    }

    /**
     * Instantiate the free (always-on) components.
     */
    private function load_free() {
        // Note: Com\Carriers, Com\CustomCompanies and Com\Order are stateless
        // services instantiated on demand by the components below, so they are
        // not booted here.
        // wc_get_orders() by meta, on the classic order storage as well as on HPOS.
        Com\OrderQuery::boot();
        // Common (hook registrars).
        new Com\Migration();
        // The translations made for the old CodeCanyon plugin, for the texts
        // that did not change. Not admin-only: the customer sees them.
        new Com\LegacyTranslations();
        new Com\Settings();
        new Com\Shortcodes();
        // Trackings sent by other systems. Not admin-only: they arrive through
        // REST requests and cron, and the summary email is sent by cron.
        new Integrations\HeldTrackings();
        // The shipment-tracking REST routes of the official extension, answered
        // by this plugin when neither it nor AST is active.
        add_action( 'rest_api_init', array(Integrations\RestController::class, 'boot') );
        // The tracking ShipStation for WooCommerce reports when it ships.
        new Integrations\ShipStation();
        // The tracking the official Shipment Tracking extension left on orders.
        new Integrations\OfficialImport();
        // Frontend.
        new Frontend\Assets();
        new Frontend\OrderDisplay();
        new Frontend\Email();
        // Admin. AdminMenu owns the menu pages (CompaniesPage, …).
        if ( is_admin() ) {
            new Admin\AdminMenu();
            // The two tabbed entries (Bulk tracking, Delivery dates). Free code,
            // so both builds share the menu and its URLs: premium fills the tabs
            // with the real screens, the free build with the teasers.
            new Admin\PageGroups();
            new Admin\OrderMetabox();
            new Admin\OrderListColumn();
            // Stands in for the premium screens when premium code is unavailable.
            // It hooks the same extension points the premium build uses and bails
            // out on its own when a licence is active, so the two never collide.
            new Admin\ProTeasers();
            // Tells whoever has already bought how to actually get Premium: the
            // free package has no licence field, which is correct but leaves a
            // paying customer with nowhere to go. Only active in the free build.
            new Admin\PremiumActivation();
            // Other Vanquish plugins that work with this one, in Settings, and a
            // review request once the plugin has done its job (1.5.6).
            new Admin\Companions();
            new Admin\ReviewRequest();
        }
    }

    /**
     * Instantiate the premium components.
     *
     * The whole includes/Premium/ folder is physically removed from the free
     * build by Freemius (see the premium-only file list in the main plugin file
     * header), so this code never ships in the free zip. The early return keeps
     * local development safe before the Freemius SDK is wired.
     */
    private function load_premium() {
        if ( !function_exists( 'vanstr_fs' ) ) {
            return;
        }
    }

}
