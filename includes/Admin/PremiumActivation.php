<?php
/**
 * "I bought Premium — now what?" guidance.
 *
 * @package Vanquish\ShippingTracking\Admin
 */

namespace Vanquish\ShippingTracking\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Explains, inside the free plugin, how to move to Premium after buying.
 *
 * Freemius deliberately offers no licence field in the free build — and it is
 * right not to: the premium code is not disabled there, it is physically absent
 * from the package, so a licence key would unlock nothing. What Premium takes is
 * installing a different zip.
 *
 * That is perfectly logical once you know it, and completely invisible if you do
 * not. A customer who has just paid goes looking for somewhere to type their key,
 * finds nothing, and concludes the plugin is broken. This page is the missing
 * step between "I paid" and "I have it".
 *
 * Shown only in the free build (`! is_premium()`): in the premium package the
 * SDK already provides Activate License, both on the Plugins screen and in the
 * opt-in dialog.
 */
class PremiumActivation {

	/**
	 * Menu/page slug.
	 */
	const SLUG = 'vanstr-activate-premium';

	/**
	 * Constructor.
	 */
	public function __construct() {
		if ( ! self::is_free_build() ) {
			return;
		}

		add_action( 'vanstr_admin_menu', array( $this, 'register_page' ) );

		// Also on the Plugins screen: that is where "Activate License" lives in
		// the premium build, so it is where someone who has bought will look
		// first, out of habit.
		add_filter( 'plugin_action_links_' . VANSTR_BASENAME, array( $this, 'action_link' ) );

		add_action( 'admin_notices', array( $this, 'downgraded_notice' ) );
	}

	/**
	 * Tell a paying customer that they are running the free build.
	 *
	 * Both packages share the WordPress.org slug, and the SDK only replaces the
	 * .org entry in the updates transient once it finds a newer premium version
	 * — which it can only look up with an active licence. Without one, what
	 * WordPress offers on a premium install is the free build from .org, and
	 * taking that update silently overwrites Premium with Free. Every premium
	 * menu disappears at once with nothing to explain it: the first customer it
	 * happened to reported it as "a totally different plugin".
	 *
	 * The licence lives in the options rather than in the package, so the free
	 * build can still see it and name what happened. Deliberately not
	 * dismissible: this is a plugin someone is paying for, running without the
	 * features they are paying for, and that is not a state to let anyone settle
	 * into — the link ends it in two minutes.
	 *
	 * @return void
	 */
	public function downgraded_notice() {
		if ( ! function_exists( 'vanstr_fs' ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		// is_paying(): registered, on a paid plan, licence currently valid. An
		// expired licence is left alone — that merchant needs to renew, which is
		// a different conversation and one Freemius is already having with them.
		if ( ! vanstr_fs()->is_paying() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading which screen is open, not acting on input.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		if ( self::SLUG === $page ) {
			return;
		}

		/** One notice of the plugin at a time: the review request waits (1.5.6). */
		do_action( 'vanstr_admin_notice_shown' );
		?>
		<div class="notice notice-warning">
			<p>
				<strong><?php esc_html_e( 'Vanquish Shipping Tracking: your Premium licence is active, but the free version is installed.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></strong>
			</p>
			<p>
				<?php esc_html_e( 'The premium features are not part of this package, so they stay unavailable until you install the Premium one. This usually happens after taking the update offered on the Plugins screen: that update comes from WordPress.org, which only ever serves the free version. Your settings and the tracking saved on your orders are not affected.', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
			</p>
			<p>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ); ?>" class="button button-primary">
					<?php esc_html_e( 'How to restore Premium', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Whether this is the free package.
	 *
	 * Deliberately not the licence gate used by the upsell cards: a premium
	 * install whose licence lapsed already HAS the premium files, so telling it
	 * to go and download them would be wrong.
	 *
	 * @return bool
	 */
	public static function is_free_build() {
		return function_exists( 'vanstr_fs' ) && ! vanstr_fs()->is_premium();
	}

	/**
	 * Register the page.
	 *
	 * @param string $parent_slug The plugin's top-level menu slug.
	 * @return void
	 */
	public function register_page( $parent_slug ) {
		add_submenu_page(
			$parent_slug,
			__( 'Activate Premium', 'vanquish-shipping-tracking-for-woocommerce' ),
			__( 'Activate Premium', 'vanquish-shipping-tracking-for-woocommerce' ),
			'manage_woocommerce',
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Add the link to the Plugins screen row.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function action_link( $links ) {
		$link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ),
			esc_html__( 'Activate Premium', 'vanquish-shipping-tracking-for-woocommerce' )
		);

		array_unshift( $links, $link );

		return $links;
	}

	/**
	 * Render the page.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$upgrade_url = function_exists( 'vanstr_fs' ) ? vanstr_fs()->get_upgrade_url() : '';
		$card        = 'max-width:90%;padding:2px 20px 20px;';
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Activate Premium', 'vanquish-shipping-tracking-for-woocommerce' ); ?></h1>

			<div class="card" style="<?php echo esc_attr( $card ); ?>">
				<h2><?php esc_html_e( 'Already bought Premium? Here is how to get it', 'vanquish-shipping-tracking-for-woocommerce' ); ?></h2>

				<p class="description" style="max-width:700px;font-size:14px;">
					<?php esc_html_e( 'Premium is a separate download rather than a key you type in here. This copy is the free version from WordPress.org, and it does not contain the premium features at all — so activating a licence on it would have nothing to unlock. Installing the Premium package takes about two minutes and keeps everything you have set up.', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
				</p>

				<ol style="max-width:700px;font-size:14px;line-height:1.8;">
					<li>
						<?php
						printf(
							/* translators: %s: link to the Freemius user dashboard. */
							esc_html__( 'Sign in to %s with the email address you used for the purchase.', 'vanquish-shipping-tracking-for-woocommerce' ),
							'<a href="https://customers.freemius.com" target="_blank" rel="noopener"><strong>customers.freemius.com</strong></a>'
						);
						?>
						<br />
						<span style="color:#646970;">
							<?php esc_html_e( 'If you converted a CodeCanyon purchase code, use the email address you gave during the conversion.', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
						</span>
					</li>
					<li><?php esc_html_e( 'Download the Premium version of this plugin (a .zip file).', 'vanquish-shipping-tracking-for-woocommerce' ); ?></li>
					<li>
						<?php
						printf(
							/* translators: %s: the WordPress menu path for uploading a plugin. */
							esc_html__( 'In WordPress, go to %s and upload that .zip.', 'vanquish-shipping-tracking-for-woocommerce' ),
							'<strong>' . esc_html__( 'Plugins → Add New Plugin → Upload Plugin', 'vanquish-shipping-tracking-for-woocommerce' ) . '</strong>'
						);
						?>
					</li>
					<li><?php esc_html_e( 'WordPress will tell you a version of the plugin is already installed: choose to replace it.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></li>
					<li>
						<?php esc_html_e( 'Activate it, then enter your licence key when prompted.', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
						<br />
						<span style="color:#646970;">
							<?php esc_html_e( 'Do not skip this step: the licence is also what delivers Premium updates. Without it the only update WordPress can offer is the free version from WordPress.org, and installing that one would put you back on the free build.', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
						</span>
					</li>
				</ol>

				<p style="max-width:700px;font-size:14px;">
					<strong><?php esc_html_e( 'Nothing is lost in the process.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></strong>
					<?php esc_html_e( 'Your settings, your carriers, your messages and the tracking saved on every order all stay exactly where they are: the Premium package is the same plugin with the advanced features included.', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
				</p>

				<p style="margin-bottom:0;">
					<a href="https://customers.freemius.com" class="button button-primary" target="_blank" rel="noopener">
						<?php esc_html_e( 'Open my Freemius account', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
					</a>
				</p>
			</div>

			<?php if ( '' !== $upgrade_url ) : ?>
				<div class="card" style="<?php echo esc_attr( $card ); ?>">
					<h2><?php esc_html_e( 'Not bought it yet?', 'vanquish-shipping-tracking-for-woocommerce' ); ?></h2>

					<p class="description" style="max-width:700px;font-size:14px;">
						<?php esc_html_e( 'Premium adds the in-site shipping timeline, multiple shipments per order, shipping and delivery estimates, the requested delivery date at checkout, bulk import, quick assign and automatic shipment monitoring.', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
					</p>

					<p style="margin-bottom:0;">
						<a href="<?php echo esc_url( $upgrade_url ); ?>" class="button">
							<?php esc_html_e( 'See the plans', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
						</a>
					</p>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
