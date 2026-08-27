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
 * Renders the admin page to choose which predefined carriers are enabled and to
 * manage user-defined custom companies.
 */
class CompaniesPage {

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
	 * Enqueue the searchable-select assets on this page only.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue( $hook ) {
		if ( false === strpos( (string) $hook, AdminMenu::MENU_SLUG ) ) {
			return;
		}

		// selectWoo/select2 ship with WooCommerce; we never bundle our own copy.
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
	 * Render the page.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$this->maybe_save();

		$all_carriers = ( new Carriers() )->get_all();
		$enabled      = get_option( Carriers::ENABLED_OPTION, null );
		$enabled      = is_array( $enabled ) ? $enabled : array();
		$custom       = ( new CustomCompanies() )->get_all();

		// The default-carrier list offers what the order screen will actually
		// offer: the enabled carriers, or all of them when nothing is enabled
		// (which is what an empty selection means everywhere else here).
		$offered_carriers = ( new Carriers() )->get_enabled();
		$default_carrier  = Carriers::get_default();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Shipping Tracking', 'vanquish-shipping-tracking-for-woocommerce' ); ?></h1>

			<?php if ( $this->saved ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></p></div>
			<?php endif; ?>

			<form method="post">
				<?php wp_nonce_field( 'vanstr_save_companies', 'vanstr_companies_nonce' ); ?>

				<div class="card" style="max-width:90%;padding:2px 20px 14px;">
				<h2><?php esc_html_e( 'Enabled carriers', 'vanquish-shipping-tracking-for-woocommerce' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Choose which predefined carriers are available when assigning tracking to an order. Leave empty to offer all of them.', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
					<?php esc_html_e( 'The value in brackets is the carrier slug — the identifier you can use in the carrier column of a CSV import (the carrier name works there too).', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
				</p>
				<select name="vanstr_enabled_carriers[]" multiple="multiple" class="vanstr-enhanced-select" style="width:100%;" data-placeholder="<?php esc_attr_e( 'All carriers', 'vanquish-shipping-tracking-for-woocommerce' ); ?>">
					<?php foreach ( $all_carriers as $slug => $carrier ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( in_array( $slug, $enabled, true ) ); ?>>
							<?php
							/* translators: 1: carrier name, 2: carrier slug. */
							echo esc_html( sprintf( '%1$s (%2$s)', $carrier['name'], $slug ) );
							?>
						</option>
					<?php endforeach; ?>
				</select>
				</div>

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
								<?php if ( empty( $company['name'] ) ) { continue; } ?>
								<option value="<?php echo esc_attr( $company_id ); ?>" <?php selected( $default_carrier, (string) $company_id ); ?>><?php echo esc_html( $company['name'] ); ?></option>
							<?php endforeach; ?>
						</optgroup>
					<?php endif; ?>
					<optgroup label="<?php esc_attr_e( 'Carriers', 'vanquish-shipping-tracking-for-woocommerce' ); ?>">
						<?php foreach ( $offered_carriers as $slug => $carrier ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $default_carrier, (string) $slug ); ?>><?php echo esc_html( $carrier['name'] ); ?></option>
						<?php endforeach; ?>
					</optgroup>
				</select>
				</div>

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
		</div>
		<?php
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
	 * @param array $input Unslashed form data (the shape of $_POST).
	 * @return void
	 */
	public function save_from( array $input ) {
		// Enabled carriers (empty selection => offer all).
		$enabled = isset( $input['vanstr_enabled_carriers'] )
			? array_map( 'sanitize_text_field', (array) $input['vanstr_enabled_carriers'] )
			: array();
		$enabled = array_values( array_filter( $enabled ) );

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

		// Custom companies. Each field is sanitized where it is read below
		// (sanitize_text_field on the name, the URL through CustomCompanies).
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
