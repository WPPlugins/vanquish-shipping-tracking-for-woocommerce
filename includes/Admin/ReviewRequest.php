<?php
/**
 * Asking for a review on WordPress.org, once the plugin has proved itself.
 *
 * @package Vanquish\ShippingTracking\Admin
 */

namespace Vanquish\ShippingTracking\Admin;

use Vanquish\ShippingTracking\Com\Order;
use Vanquish\ShippingTracking\Com\OrderQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * A short notice asking for a review, shown only when it is fair to ask:
 *   - at least 14 days after the plugin first ran on the site (a site that came
 *     from the old plugin, or already had this one, counts from then too);
 *   - and after the plugin did its job at least once: an order with a tracking
 *     number;
 *   - to users who manage the site, on the plugin's own screens only, never on
 *     the dashboard; and never next to another notice of the plugin.
 *
 * "Leave a review" opens the review form and does not ask again; "Maybe later"
 * asks again in 30 days; "Don't ask again" means it. Remembered per user.
 *
 * What WordPress.org forbids is left out on purpose: nothing is offered in
 * exchange, and nothing sorts happy users towards the review form and unhappy
 * ones elsewhere - every answer is the same three buttons.
 *
 * Since 1.5.6.
 */
class ReviewRequest {

	/**
	 * Option: when the plugin first ran on this site (timestamp).
	 */
	const SINCE = 'vanstr_first_run';

	/**
	 * Option: whether the plugin has done its job once (1 once true).
	 */
	const USED = 'vanstr_review_used';

	/**
	 * Transient: while no order has a tracking yet, look again at most daily.
	 */
	const USED_CHECKED = 'vanstr_review_used_checked';

	/**
	 * User meta: 'done', 'never', or the timestamp to ask again at.
	 */
	const STATE = 'vanstr_review_request';

	/**
	 * Admin-post action recording the answer.
	 */
	const ACTION = 'vanstr_review_answer';

	/**
	 * Where the review form is.
	 */
	const URL = 'https://wordpress.org/support/plugin/vanquish-shipping-tracking-for-woocommerce/reviews/#new-post';

	/**
	 * Days to wait after the first run, and after "Maybe later".
	 */
	const WAIT_DAYS  = 14;
	const LATER_DAYS = 30;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'note_first_run' ) );
		// Last, so the plugin's other notices have already said whether they showed.
		add_action( 'admin_notices', array( $this, 'render' ), 99 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'answer' ) );
	}

	/**
	 * Remember when the plugin first ran here.
	 *
	 * @return void
	 */
	public function note_first_run() {
		if ( ! get_option( self::SINCE ) ) {
			update_option( self::SINCE, time(), false );
		}
	}

	/**
	 * Whether to ask, from the facts alone.
	 *
	 * @param int        $now          Current timestamp.
	 * @param int        $since        When the plugin first ran (0 = unknown).
	 * @param string|int $state        The user's last answer: '', 'done', 'never' or a timestamp.
	 * @param bool       $page_talking Whether the page already shows a notice of the plugin.
	 * @return bool
	 */
	public static function decide( $now, $since, $state, $page_talking ) {
		if ( 'done' === $state || 'never' === $state || ( is_numeric( $state ) && $now < (int) $state ) ) {
			return false;
		}

		if ( $since <= 0 || $now - $since < self::WAIT_DAYS * DAY_IN_SECONDS ) {
			return false;
		}

		return ! $page_talking;
	}

	/**
	 * The script removing the notice once "Leave a review" is clicked.
	 *
	 * @return void
	 */
	public function enqueue() {
		if ( ! $this->on_plugin_screen() ) {
			return;
		}

		wp_enqueue_script(
			'vanstr-admin-notices',
			VANSTR_URL . 'assets/js/admin-notices.js',
			array(),
			VANSTR_VERSION,
			true
		);
	}

	/**
	 * Print the notice, when every condition holds.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! $this->is_due() ) {
			return;
		}

		$link = function ( $answer ) {
			return wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION . '&answer=' . $answer ), self::ACTION );
		};
		?>
		<div class="notice notice-info vanstr-review" data-vanstr-review>
			<p><?php esc_html_e( 'Is Vanquish Shipping Tracking doing its job? A short review on WordPress.org helps other store owners find it.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( $link( 'review' ) ); ?>" target="_blank" rel="noopener noreferrer" data-vanstr-review-close>
					<?php esc_html_e( 'Leave a review', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
				</a>
				<a class="button" href="<?php echo esc_url( $link( 'later' ) ); ?>">
					<?php esc_html_e( 'Maybe later', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
				</a>
				<a class="button-link" href="<?php echo esc_url( $link( 'never' ) ); ?>">
					<?php esc_html_e( 'Don\'t ask again', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Record the answer, then go where it leads.
	 *
	 * @return void
	 */
	public function answer() {
		check_admin_referer( self::ACTION );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'vanquish-shipping-tracking-for-woocommerce' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked above.
		$answer = isset( $_GET['answer'] ) ? sanitize_key( wp_unslash( $_GET['answer'] ) ) : '';

		if ( 'later' === $answer ) {
			update_user_meta( get_current_user_id(), self::STATE, time() + self::LATER_DAYS * DAY_IN_SECONDS );
		} elseif ( 'review' === $answer || 'never' === $answer ) {
			update_user_meta( get_current_user_id(), self::STATE, 'review' === $answer ? 'done' : 'never' );
		}

		if ( 'review' === $answer ) {
			// A fixed address on WordPress.org, so not a safe (same-site) redirect.
			wp_redirect( self::URL ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
			exit;
		}

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}

	// -----------------------------------------------------------------------
	// Internals
	// -----------------------------------------------------------------------

	/**
	 * Whether to ask now, on this screen, this user.
	 *
	 * The cheap tests first; the database is only asked whether the plugin was
	 * ever used when everything else already says yes, and only until it was.
	 *
	 * @return bool
	 */
	private function is_due() {
		if ( ! current_user_can( 'manage_options' ) || ! $this->on_plugin_screen() ) {
			return false;
		}

		// One notice at a time: not on a page that is already saying something
		// (a save or a reset answers a POST; the other notices of the plugin
		// announce themselves through the action).
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only check of what the page is showing.
		$page_talking = ! empty( $_POST ) || did_action( 'vanstr_admin_notice_shown' ) > 0;

		$due = self::decide(
			time(),
			(int) get_option( self::SINCE ),
			get_user_meta( get_current_user_id(), self::STATE, true ),
			$page_talking
		);

		return $due && $this->was_used();
	}

	/**
	 * Whether this is one of the plugin's own admin screens.
	 *
	 * @return bool
	 */
	private function on_plugin_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen ) {
			return false;
		}

		// The plugin's pages; not the licensing pages (account, pricing,
		// contact, support forum) that share the menu and its slug prefix.
		$pages = array( AdminMenu::MENU_SLUG, MessagesPage::SLUG, PageGroups::BULK, PageGroups::DATES, SettingsPage::SLUG );

		foreach ( $pages as $page ) {
			if ( '_page_' . $page === substr( (string) $screen->id, -strlen( '_page_' . $page ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether the plugin has done its job at least once: an order with a
	 * tracking number. Remembered once true; while false, asked once a day.
	 *
	 * @return bool
	 */
	private function was_used() {
		if ( get_option( self::USED ) ) {
			return true;
		}

		if ( get_transient( self::USED_CHECKED ) || ! function_exists( 'wc_get_orders' ) ) {
			return false;
		}

		$ids = wc_get_orders(
			OrderQuery::with_meta(
				array(
					'limit'  => 1,
					'return' => 'ids',
					'status' => array_keys( wc_get_order_statuses() ),
				),
				array(
					array(
						'key'     => Order::META_TRACKING_NUMBER,
						'value'   => '',
						'compare' => '!=',
					),
				)
			)
		);

		if ( ! empty( $ids ) ) {
			update_option( self::USED, 1, false );
			return true;
		}

		set_transient( self::USED_CHECKED, 1, DAY_IN_SECONDS );

		return false;
	}
}
