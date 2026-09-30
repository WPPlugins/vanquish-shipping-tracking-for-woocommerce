<?php
/**
 * Shipping companies admin page.
 *
 * @package Vanquish\ShippingTracking\Admin
 */

namespace Vanquish\ShippingTracking\Admin;

use Vanquish\ShippingTracking\Com\AdminAssets;
use Vanquish\ShippingTracking\Com\Carriers;
use Vanquish\ShippingTracking\Com\CustomCompanies;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Renders the admin page where the merchant picks the carriers offered on the
 * order screen and the one preselected on new orders, and manages their own
 * custom companies.
 *
 * Two tabs, each its own form — see save_from() for why that matters.
 */
class CompaniesPage {

	/**
	 * Tab identifiers, also sent back by each form as vanstr_tab.
	 */
	const TAB_CARRIERS = 'carriers';
	const TAB_CUSTOM   = 'custom';

	/**
	 * Whether the settings were just saved.
	 *
	 * @var bool
	 */
	private $saved = false;

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Late priority so WooCommerce has already registered selectWoo/select2.
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ), 100 );
	}

	/**
	 * Enqueue the page assets on this page only.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue( $hook ) {
		if ( false === strpos( (string) $hook, AdminMenu::MENU_SLUG ) ) {
			return;
		}

		// selectWoo/select2 ship with WooCommerce; we never bundle our own copy.
		// Still needed for the default-carrier dropdown.
		AdminAssets::enqueue_enhanced_select();

		wp_enqueue_style( 'dashicons' );

		wp_enqueue_style(
			'vanstr-admin',
			VANSTR_URL . 'assets/css/vanstr-admin.css',
			array(),
			VANSTR_VERSION
		);

		wp_enqueue_script(
			'vanstr-admin-companies',
			VANSTR_URL . 'assets/js/vanstr-admin-companies.js',
			array( 'jquery' ),
			VANSTR_VERSION,
			true
		);
	}

	/**
	 * The tab being shown.
	 *
	 * @return string One of the TAB_* constants.
	 */
	private function current_tab() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: only picks which tab to display.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

		return self::TAB_CUSTOM === $tab ? self::TAB_CUSTOM : self::TAB_CARRIERS;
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

		$this->maybe_save();

		$tab    = $this->current_tab();
		$custom = ( new CustomCompanies() )->get_all();
		$base   = admin_url( 'admin.php?page=' . AdminMenu::MENU_SLUG );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Shipping Tracking', 'vanquish-shipping-tracking-for-woocommerce' ); ?></h1>

			<?php if ( $this->saved ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></p></div>
			<?php endif; ?>

			<nav class="nav-tab-wrapper vanstr-tabs">
				<a href="<?php echo esc_url( $base ); ?>" class="nav-tab<?php echo self::TAB_CARRIERS === $tab ? ' nav-tab-active' : ''; ?>"><?php esc_html_e( 'Carriers', 'vanquish-shipping-tracking-for-woocommerce' ); ?></a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', self::TAB_CUSTOM, $base ) ); ?>" class="nav-tab<?php echo self::TAB_CUSTOM === $tab ? ' nav-tab-active' : ''; ?>">
					<?php
					printf(
						/* translators: %s: number of custom companies. */
						esc_html__( 'Custom companies (%s)', 'vanquish-shipping-tracking-for-woocommerce' ),
						esc_html( number_format_i18n( count( $custom ) ) )
					);
					?>
				</a>
			</nav>

			<?php
			if ( self::TAB_CUSTOM === $tab ) {
				$this->render_custom_tab( $custom );
			} else {
				$this->render_carriers_tab( $custom );
			}
			?>
		</div>
		<?php
	}

	/**
	 * The Carriers tab: the default carrier, then the carriers themselves.
	 *
	 * All 1,662 cards are rendered, and the page script shows either the
	 * merchant's own or the search results. The ones that start hidden are
	 * hidden by the server, not the script, so the page does not flash the whole
	 * catalogue before the script runs.
	 *
	 * @param array $custom Custom companies, keyed by id.
	 * @return void
	 */
	private function render_carriers_tab( array $custom ) {
		$service = new Carriers();
		$all     = $service->get_all();
		$stored  = get_option( Carriers::ENABLED_OPTION, null );

		// "Never chosen" is its own state and it matters: until the merchant
		// picks, the order screen offers EVERY carrier (see get_enabled()). The
		// grid starts empty all the same, and the notice below says what is
		// actually on offer, so the page never contradicts the order screen.
		$chosen  = is_array( $stored );
		$enabled = $chosen ? array_intersect_key( array_flip( array_map( 'strval', $stored ) ), $all ) : array();

		$countries = $this->country_names();
		$offered   = $service->get_enabled();
		$default   = Carriers::get_default();
		$total     = number_format_i18n( count( $all ) );
		?>
		<form method="post">
			<?php wp_nonce_field( 'vanstr_save_companies', 'vanstr_companies_nonce' ); ?>
			<input type="hidden" name="vanstr_tab" value="<?php echo esc_attr( self::TAB_CARRIERS ); ?>" />
			<input type="hidden" name="vanstr_enabled_carriers_list" id="vanstr-enabled-carriers-list" value="<?php echo esc_attr( implode( ',', array_keys( $enabled ) ) ); ?>" />

			<div class="card" style="max-width:90%;padding:2px 20px 14px;">
				<h2><?php esc_html_e( 'Default carrier', 'vanquish-shipping-tracking-for-woocommerce' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Optional. The carrier already selected when you open an order that has no tracking yet — useful when nearly everything ships with the same courier. It does not change any order on its own: it is only what the dropdown starts on.', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
				</p>
				<select name="vanstr_default_carrier" class="vanstr-enhanced-select" style="width:100%;max-width:420px;">
					<option value=""><?php esc_html_e( '— No default —', 'vanquish-shipping-tracking-for-woocommerce' ); ?></option>
					<?php if ( ! empty( $custom ) ) : ?>
						<optgroup label="<?php esc_attr_e( 'Custom companies', 'vanquish-shipping-tracking-for-woocommerce' ); ?>">
							<?php foreach ( $custom as $company_id => $company ) : ?>
								<?php
								if ( empty( $company['name'] ) ) {
									continue;
								}
								?>
								<option value="<?php echo esc_attr( $company_id ); ?>" <?php selected( $default, (string) $company_id ); ?>><?php echo esc_html( $company['name'] ); ?></option>
							<?php endforeach; ?>
						</optgroup>
					<?php endif; ?>
					<optgroup label="<?php esc_attr_e( 'Carriers', 'vanquish-shipping-tracking-for-woocommerce' ); ?>">
						<?php foreach ( $offered as $slug => $carrier ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $default, (string) $slug ); ?>><?php echo esc_html( $carrier['name'] ); ?></option>
						<?php endforeach; ?>
					</optgroup>
				</select>
			</div>

			<div class="card vanstr-carriers" style="max-width:90%;padding:2px 20px 18px;">
				<h2><?php esc_html_e( 'Your carriers', 'vanquish-shipping-tracking-for-woocommerce' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'The carriers offered when you assign tracking to an order. Switch on the ones you ship with.', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
					<?php esc_html_e( 'The code under each name is the carrier slug — the identifier you can use in the carrier column of a CSV import (the carrier name works there too).', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
				</p>

				<?php if ( ! $chosen ) : ?>
					<div class="notice notice-info inline vanstr-carriers__unchosen">
						<p>
							<?php
							printf(
								/* translators: %s: total number of carriers. */
								esc_html__( 'You have not picked your carriers yet, so all %s are offered on the order screen. Pick the ones you ship with and only those will appear.', 'vanquish-shipping-tracking-for-woocommerce' ),
								esc_html( $total )
							);
							?>
						</p>
					</div>
				<?php endif; ?>

				<div class="vanstr-carriers__toolbar">
					<div class="vanstr-carriers__views" role="group" aria-label="<?php esc_attr_e( 'Which carriers to show', 'vanquish-shipping-tracking-for-woocommerce' ); ?>">
						<button type="button" class="button vanstr-carriers__view is-active" data-view="mine" aria-pressed="true">
							<?php esc_html_e( 'Your carriers', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
							<span class="vanstr-carriers__count"><?php echo esc_html( number_format_i18n( count( $enabled ) ) ); ?></span>
						</button>
						<button type="button" class="button vanstr-carriers__view" data-view="all" aria-pressed="false">
							<?php esc_html_e( 'All carriers', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
							<span class="vanstr-carriers__count"><?php echo esc_html( $total ); ?></span>
						</button>
					</div>

					<input type="search" class="vanstr-carriers__search" placeholder="<?php esc_attr_e( 'Search by name, country or slug…', 'vanquish-shipping-tracking-for-woocommerce' ); ?>" aria-label="<?php esc_attr_e( 'Search carriers', 'vanquish-shipping-tracking-for-woocommerce' ); ?>" />

					<button type="button" class="button vanstr-carriers__enable-results" hidden disabled><?php esc_html_e( 'Enable all results', 'vanquish-shipping-tracking-for-woocommerce' ); ?></button>
					<button type="button" class="button-link vanstr-carriers__deselect"<?php echo empty( $enabled ) ? ' hidden' : ''; ?>><?php esc_html_e( 'Deselect all', 'vanquish-shipping-tracking-for-woocommerce' ); ?></button>
				</div>

				<p class="vanstr-carriers__message vanstr-carriers__empty"<?php echo empty( $enabled ) ? '' : ' hidden'; ?>><?php esc_html_e( 'No carriers picked yet. Use “Add carriers” to choose the ones you ship with.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></p>
				<p class="vanstr-carriers__message vanstr-carriers__hint" hidden><?php esc_html_e( 'Type in the search box to narrow the list; “Enable all results” then switches on every match at once — all the carriers of one country, for instance.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></p>
				<p class="vanstr-carriers__message vanstr-carriers__noresults" hidden><?php esc_html_e( 'No carrier matches your search. Some carriers have no country in the list, so try the name as well.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></p>

				<div class="vanstr-carriers__grid">
					<button type="button" class="vanstr-carrier vanstr-carrier--add">
						<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
						<?php esc_html_e( 'Add carriers', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
					</button>
					<?php
					foreach ( $all as $slug => $carrier ) {
						$code    = Carriers::normalize_country( $carrier['country'] );
						$country = ( '' !== $code && isset( $countries[ $code ] ) ) ? $countries[ $code ] : '';
						$is_on   = isset( $enabled[ $slug ] );

						CarrierCard::render( $carrier, $is_on, $country, $is_on );
					}
					?>
				</div>
			</div>

			<?php submit_button(); ?>
		</form>
		<?php
	}

	/**
	 * The Custom companies tab.
	 *
	 * @param array $custom Custom companies, keyed by id.
	 * @return void
	 */
	private function render_custom_tab( array $custom ) {
		?>
		<form method="post">
			<?php wp_nonce_field( 'vanstr_save_companies', 'vanstr_companies_nonce' ); ?>
			<input type="hidden" name="vanstr_tab" value="<?php echo esc_attr( self::TAB_CUSTOM ); ?>" />

			<div class="card" style="max-width:90%;padding:2px 20px 14px;">
				<h2><?php esc_html_e( 'Custom companies', 'vanquish-shipping-tracking-for-woocommerce' ); ?></h2>
				<p class="description">
					<?php
					printf(
						/* translators: 1: the "%s" token, 2: the "%post_code" token, 3: the "%country_code" token — literal placeholders the merchant types into the tracking URL template, do not translate them. */
						esc_html__( 'Define your own carriers. Use %1$s in the URL as a placeholder for the tracking code (you can also use %2$s and %3$s). Leave the URL empty if the carrier has no tracking page: the name will be shown without a link.', 'vanquish-shipping-tracking-for-woocommerce' ),
						'<code>%s</code>',
						'<code>%post_code</code>',
						'<code>%country_code</code>'
					);
					?>
				</p>

				<table id="vanstr-custom-companies" class="widefat striped" style="width:100%;" data-next-index="0">
					<thead>
						<tr>
							<th style="width:1%;" title="<?php esc_attr_e( 'The identifier to use in a CSV import (the name works too)', 'vanquish-shipping-tracking-for-woocommerce' ); ?>"><?php esc_html_e( 'ID', 'vanquish-shipping-tracking-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Name', 'vanquish-shipping-tracking-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Tracking URL', 'vanquish-shipping-tracking-for-woocommerce' ); ?></th>
							<th style="width:1%;"></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $custom as $id => $company ) : ?>
							<tr>
								<td><code><?php echo esc_html( $id ); ?></code></td>
								<td><input type="text" name="vanstr_custom_company[<?php echo esc_attr( $id ); ?>][name]" value="<?php echo esc_attr( $company['name'] ); ?>" class="regular-text" /></td>
								<td><input type="text" name="vanstr_custom_company[<?php echo esc_attr( $id ); ?>][url]" value="<?php echo esc_attr( $company['url'] ); ?>" class="large-text" placeholder="https://carrier.com/track?code=%s" /></td>
								<td><button type="button" class="button-link vanstr-remove-company" title="<?php esc_attr_e( 'Remove this company', 'vanquish-shipping-tracking-for-woocommerce' ); ?>" aria-label="<?php esc_attr_e( 'Remove this company', 'vanquish-shipping-tracking-for-woocommerce' ); ?>"><span class="dashicons dashicons-trash" aria-hidden="true"></span></button></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<p>
					<button type="button" class="button" id="vanstr-add-company"><?php esc_html_e( '+ Add company', 'vanquish-shipping-tracking-for-woocommerce' ); ?></button>
					<span class="description" style="margin-left:8px;"><?php esc_html_e( 'Added and removed rows take effect when you save.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></span>
				</p>

				<script type="text/html" id="vanstr-company-row-template">
					<tr>
						<td><code>&mdash;</code></td>
						<td><input type="text" name="vanstr_custom_company[__INDEX__][name]" value="" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. My Courier', 'vanquish-shipping-tracking-for-woocommerce' ); ?>" /></td>
						<td><input type="text" name="vanstr_custom_company[__INDEX__][url]" value="" class="large-text" placeholder="https://carrier.com/track?code=%s" /></td>
						<td><button type="button" class="button-link vanstr-remove-company" title="<?php esc_attr_e( 'Remove this company', 'vanquish-shipping-tracking-for-woocommerce' ); ?>" aria-label="<?php esc_attr_e( 'Remove this company', 'vanquish-shipping-tracking-for-woocommerce' ); ?>"><span class="dashicons dashicons-trash" aria-hidden="true"></span></button></td>
					</tr>
				</script>
			</div>

			<?php submit_button(); ?>
		</form>
		<?php
	}

	/**
	 * WooCommerce's translated country names, keyed by ISO code.
	 *
	 * @return array
	 */
	private function country_names() {
		if ( ! function_exists( 'WC' ) || ! isset( WC()->countries ) ) {
			return array();
		}

		$names = array();

		foreach ( (array) WC()->countries->get_countries() as $code => $name ) {
			// A few names come back with HTML entities in them; decode so that
			// esc_html() on the way out does not print them double-encoded.
			$names[ $code ] = html_entity_decode( (string) $name, ENT_QUOTES, 'UTF-8' );
		}

		return $names;
	}

	/**
	 * Handle the form submission.
	 *
	 * @return void
	 */
	private function maybe_save() {
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
			return;
		}

		if ( ! isset( $_POST['vanstr_companies_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vanstr_companies_nonce'] ) ), 'vanstr_save_companies' ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		// Everything above is the guard; everything below is the logic, and it
		// lives in its own method so it can be exercised without a request.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized field by field in save_from().
		$this->save_from( wp_unslash( $_POST ) );

		$this->saved = true;
	}

	/**
	 * Persist a submitted form.
	 *
	 * Split out of maybe_save() so the part worth testing — reading the fields,
	 * sanitizing them and writing them — can be called with a plain array,
	 * without a request, a nonce or a logged-in user. The caller is responsible
	 * for the nonce, the capability and unslashing.
	 *
	 * Each tab is its own form and must save ONLY its own section. Both sections
	 * treat a missing field as a deliberate choice: the custom-companies logic
	 * deletes every stored company missing from the form, and a missing carriers
	 * list means "offer them all". So a tab that saved the other's section would
	 * wipe it — saving the Carriers tab would delete every custom company, and
	 * saving the Custom tab would reset the carrier choice. A form that names no
	 * tab has the single-form shape this page used to have, and saves both.
	 *
	 * @param array $input Unslashed form data (the shape of $_POST).
	 * @return void
	 */
	public function save_from( array $input ) {
		$tab = isset( $input['vanstr_tab'] ) ? sanitize_key( (string) $input['vanstr_tab'] ) : '';

		if ( self::TAB_CUSTOM !== $tab ) {
			$this->save_carriers( $input );
		}

		if ( self::TAB_CARRIERS !== $tab ) {
			$this->save_custom_companies( $input );
		}
	}

	/**
	 * The enabled carriers and the default one.
	 *
	 * @param array $input Unslashed form data.
	 * @return void
	 */
	private function save_carriers( array $input ) {
		$enabled = $this->enabled_from( $input );

		// An empty choice is stored as NO option, never as an empty list: an
		// absent option means "offer every carrier", an empty list would mean
		// "offer none" and leave the order screen with an empty dropdown.
		if ( empty( $enabled ) ) {
			delete_option( Carriers::ENABLED_OPTION );
		} else {
			update_option( Carriers::ENABLED_OPTION, $enabled );
		}

		// Default carrier, preselected on orders that have none yet. Stored even
		// when it is not in the enabled list: the merchant may enable it again
		// later, and silently dropping their choice would be worse than keeping
		// a setting that currently shows nothing.
		$default = isset( $input['vanstr_default_carrier'] )
			? sanitize_text_field( (string) $input['vanstr_default_carrier'] )
			: '';

		if ( '' === $default ) {
			delete_option( Carriers::DEFAULT_OPTION );
		} else {
			update_option( Carriers::DEFAULT_OPTION, $default );
		}
	}

	/**
	 * The enabled carriers, read from the form and checked against the catalogue.
	 *
	 * The page sends them as ONE comma-separated field, not one checkbox per
	 * carrier. PHP drops every input past max_input_vars (1,000 by default)
	 * without an error, so with 1,662 carriers on the page a form of individual
	 * checkboxes could silently lose part of the selection. The switches on the
	 * cards carry no name; the page script keeps this field in step with them.
	 * The array field is still read, for the single-form shape this page had.
	 *
	 * Only slugs that exist are kept — the same rule the legacy migration
	 * follows, so no write path can store a list that names no carrier.
	 *
	 * @param array $input Unslashed form data.
	 * @return string[]
	 */
	private function enabled_from( array $input ) {
		if ( isset( $input['vanstr_enabled_carriers_list'] ) ) {
			$raw = explode( ',', (string) $input['vanstr_enabled_carriers_list'] );
		} elseif ( isset( $input['vanstr_enabled_carriers'] ) ) {
			$raw = (array) $input['vanstr_enabled_carriers'];
		} else {
			$raw = array();
		}

		$catalogue = ( new Carriers() )->get_all();
		$enabled   = array();

		foreach ( $raw as $slug ) {
			$slug = sanitize_key( (string) $slug );

			if ( isset( $catalogue[ $slug ] ) ) {
				$enabled[] = $slug;
			}
		}

		return array_values( array_unique( $enabled ) );
	}

	/**
	 * The custom companies table.
	 *
	 * @param array $input Unslashed form data.
	 * @return void
	 */
	private function save_custom_companies( array $input ) {
		// Each field is sanitized where it is read below (sanitize_text_field on
		// the name, the URL through CustomCompanies).
		$service = new CustomCompanies();

		$submitted = isset( $input['vanstr_custom_company'] ) ? (array) $input['vanstr_custom_company'] : array();

		// A row removed from the table is simply no longer submitted, so anything
		// stored that is missing from the form has been deleted by the user.
		foreach ( array_keys( $service->get_all() ) as $stored_id ) {
			if ( ! isset( $submitted[ $stored_id ] ) ) {
				$service->delete( $stored_id );
			}
		}

		foreach ( $submitted as $key => $row ) {
			$name   = isset( $row['name'] ) ? sanitize_text_field( $row['name'] ) : '';
			$url    = isset( $row['url'] ) ? (string) $row['url'] : '';
			$is_new = ( 0 === strpos( (string) $key, 'new_' ) );

			if ( $is_new ) {
				if ( '' !== $name ) {
					$service->add( $name, $url );
				}
			} elseif ( '' === $name ) {
				$service->delete( $key );
			} else {
				$service->update( $key, $name, $url );
			}
		}
	}
}
