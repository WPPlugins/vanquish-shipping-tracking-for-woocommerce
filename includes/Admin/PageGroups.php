<?php
/**
 * Admin pages that group several screens behind tabs.
 *
 * @package Vanquish\ShippingTracking\Admin
 */

namespace Vanquish\ShippingTracking\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Two menu entries where there used to be five: "Bulk tracking" and "Delivery
 * dates".
 *
 * The premium menu had grown to eight entries, and three of them - Shipping
 * estimates, Delivery estimates, Requested delivery date - could not be told
 * apart even by the plugin's own author. Behind one entry, with tabs named after
 * WHAT each applies to (products, shipping methods, the customer's choice), the
 * difference is in the name.
 *
 * The groups also line up with the permissions: everything under Bulk tracking
 * needs edit_shop_orders (a shop manager entering tracking), everything under
 * Delivery dates needs manage_woocommerce (store configuration). One menu entry
 * has one capability, and nobody loses a screen they could open before.
 *
 * This class owns the menu entries, the tab bar and the old addresses. What a tab
 * shows is registered by whoever provides it - the premium screens, or in the
 * free build the teasers - so both builds share the same menu and the same URLs,
 * and upgrading changes nothing but the content of the tabs.
 */
class PageGroups {

	/**
	 * Menu slugs of the two groups.
	 *
	 * "vanstr-dates", not "vanstr-delivery-dates": one of the old pages was
	 * "vanstr-delivery-date", and two slugs one letter apart would be an easy
	 * mistake to make in a redirect map.
	 */
	const BULK  = 'vanstr-bulk-tracking';
	const DATES = 'vanstr-dates';

	/**
	 * What each tab shows: group => tab => callable.
	 *
	 * @var array
	 */
	private static $renderers = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'vanstr_admin_menu', array( $this, 'register' ) );

		// Early: before anything else reads the page parameter.
		add_action( 'admin_init', array( $this, 'redirect_old_pages' ), 1 );

		// 1.5.7: WordPress 7.2 stops on an admin page that is not registered
		// ("The requested page does not exist") before admin_init runs, so an
		// old address is sent on from here first.
		add_action( 'wp_admin_page_not_found', array( $this, 'redirect_old_pages' ), 1 );
	}

	/**
	 * The groups and their tabs, in menu order.
	 *
	 * @return array
	 */
	public static function groups() {
		return array(
			self::BULK  => array(
				'title'      => __( 'Bulk tracking', 'vanquish-shipping-tracking-for-woocommerce' ),
				'capability' => 'edit_shop_orders',
				'position'   => 2,
				'tabs'       => array(
					'quick'     => __( 'Quick assign', 'vanquish-shipping-tracking-for-woocommerce' ),
					'import'    => __( 'CSV import', 'vanquish-shipping-tracking-for-woocommerce' ),
					'scheduled' => __( 'Scheduled import', 'vanquish-shipping-tracking-for-woocommerce' ),
				),
			),
			self::DATES => array(
				'title'      => __( 'Delivery dates', 'vanquish-shipping-tracking-for-woocommerce' ),
				'capability' => 'manage_woocommerce',
				'position'   => 3,
				'tabs'       => array(
					'products' => __( 'Products', 'vanquish-shipping-tracking-for-woocommerce' ),
					'methods'  => __( 'Shipping methods', 'vanquish-shipping-tracking-for-woocommerce' ),
					'customer' => __( "Customer's choice", 'vanquish-shipping-tracking-for-woocommerce' ),
				),
			),
		);
	}

	/**
	 * The screens that had a menu entry of their own until 1.1.0.
	 *
	 * Old slug => array( group, tab ). Kept so that bookmarks, links in old
	 * emails and support answers still land on the right tab.
	 *
	 * @return array
	 */
	public static function old_pages() {
		return array(
			'vanstr-quick-assign'   => array( self::BULK, 'quick' ),
			'vanstr-bulk-import'    => array( self::BULK, 'import' ),
			'vanstr-estimator'      => array( self::DATES, 'products' ),
			'vanstr-delivery-times' => array( self::DATES, 'methods' ),
			'vanstr-delivery-date'  => array( self::DATES, 'customer' ),
		);
	}

	/**
	 * Register what a tab shows.
	 *
	 * @param string   $group    Group slug (one of the constants).
	 * @param string   $tab      Tab key.
	 * @param callable $renderer Prints the tab content, without the page title.
	 * @return void
	 */
	public static function add_tab( $group, $tab, $renderer ) {
		self::$renderers[ $group ][ $tab ] = $renderer;
	}

	/**
	 * The tab being shown in a group: the requested one, or the first.
	 *
	 * @param string $group Group slug.
	 * @return string
	 */
	public static function current_tab( $group ) {
		$groups = self::groups();

		if ( ! isset( $groups[ $group ] ) ) {
			return '';
		}

		$tabs = $groups[ $group ]['tabs'];

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: only picks the tab to display.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

		return isset( $tabs[ $tab ] ) ? $tab : (string) key( $tabs );
	}

	/**
	 * Whether a given tab of a given group is on screen.
	 *
	 * What the screens use to decide whether to load their scripts: the page hook
	 * alone no longer says which of the three screens is showing.
	 *
	 * @param string $group Group slug.
	 * @param string $tab   Tab key.
	 * @return bool
	 */
	public static function is_current( $group, $tab ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		return $group === $page && $tab === self::current_tab( $group );
	}

	/**
	 * Admin URL of a tab.
	 *
	 * @param string $group Group slug.
	 * @param string $tab   Tab key.
	 * @param array  $args  Extra query arguments (not yet URL-encoded).
	 * @return string
	 */
	public static function url( $group, $tab, array $args = array() ) {
		$query = array_merge(
			array(
				'page' => $group,
				'tab'  => $tab,
			),
			$args
		);

		return add_query_arg( rawurlencode_deep( $query ), admin_url( 'admin.php' ) );
	}

	/**
	 * Add the two menu entries.
	 *
	 * Placed between Messages and Settings, so Settings stays last as in every
	 * other plugin.
	 *
	 * @param string $parent_slug The plugin's top-level menu slug.
	 * @return void
	 */
	public function register( $parent_slug ) {
		foreach ( self::groups() as $slug => $group ) {
			add_submenu_page(
				$parent_slug,
				$group['title'],
				$group['title'],
				$group['capability'],
				$slug,
				function () use ( $slug ) {
					$this->render( $slug );
				},
				$group['position']
			);
		}
	}

	/**
	 * Print a group page: title, tab bar, and the content of the current tab.
	 *
	 * @param string $slug Group slug.
	 * @return void
	 */
	public function render( $slug ) {
		$groups = self::groups();

		if ( ! isset( $groups[ $slug ] ) || ! current_user_can( $groups[ $slug ]['capability'] ) ) {
			return;
		}

		$group   = $groups[ $slug ];
		$current = self::current_tab( $slug );
		?>
		<div class="wrap">
			<h1><?php echo esc_html( $group['title'] ); ?></h1>

			<nav class="nav-tab-wrapper vanstr-tabs">
				<?php foreach ( $group['tabs'] as $tab => $label ) : ?>
					<a href="<?php echo esc_url( self::url( $slug, $tab ) ); ?>" class="nav-tab<?php echo $tab === $current ? ' nav-tab-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<?php
			if ( isset( self::$renderers[ $slug ][ $current ] ) ) {
				call_user_func( self::$renderers[ $slug ][ $current ] );
			}
			?>
		</div>
		<?php
	}

	/**
	 * Send an old address to the tab that replaced it.
	 *
	 * Every other query argument travels along - the Quick assign filters and
	 * page number, the sample CSV download - so an old link does what it did.
	 * admin_init also runs for AJAX requests, which never carry a page and are
	 * left alone.
	 *
	 * @return void
	 */
	public function redirect_old_pages() {
		if ( wp_doing_ajax() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a redirect; the target page checks its own nonces.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$old  = self::old_pages();

		if ( ! isset( $old[ $page ] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- passed through unchanged to our own page, which sanitizes what it reads.
		$args = wp_unslash( $_GET );
		unset( $args['page'], $args['tab'] );

		wp_safe_redirect( self::url( $old[ $page ][0], $old[ $page ][1], $args ) );
		exit;
	}
}
