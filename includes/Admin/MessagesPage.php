<?php
/**
 * Messages configuration admin page.
 *
 * @package Vanquish\ShippingTracking\Admin
 */

namespace Vanquish\ShippingTracking\Admin;

use Vanquish\ShippingTracking\Com\Locale;
use Vanquish\ShippingTracking\Com\Messages;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Renders the admin page to configure the tracking messages shown on the order
 * details page and in WooCommerce emails, including the supported placeholders.
 */
class MessagesPage {

	/**
	 * Menu/page slug.
	 */
	const SLUG = 'vanstr-messages';

	/**
	 * Whether the messages were just saved.
	 *
	 * @var bool
	 */
	private $saved = false;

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

		$messages = new Messages();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Shipping Tracking — Messages', 'vanquish-shipping-tracking-for-woocommerce' ); ?></h1>

			<?php if ( $this->saved ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Messages saved.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></p></div>
			<?php endif; ?>

			<?php echo Locale::notice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns pre-escaped HTML. ?>

			<form method="post">
				<?php wp_nonce_field( 'vanstr_save_messages', 'vanstr_messages_nonce' ); ?>

				<div class="card" style="max-width:90%;padding:2px 20px 14px;">
				<h2><?php esc_html_e( 'Messages', 'vanquish-shipping-tracking-for-woocommerce' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Order page message', 'vanquish-shipping-tracking-for-woocommerce' ); ?></th>
						<td>
							<?php $this->render_i18n_editor( 'vanstr_order_message', $messages->raw_message( 'order_message' ), $messages->default_order_message() ); ?>
							<p class="description"><?php esc_html_e( 'Shown on the order details / My Account page. Use the Visual or Text (HTML) tab.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Email message', 'vanquish-shipping-tracking-for-woocommerce' ); ?></th>
						<td>
							<?php $this->render_i18n_editor( 'vanstr_email_message', $messages->raw_message( 'email_message' ), $messages->default_email_message() ); ?>
							<p class="description"><?php esc_html_e( 'Shown in WooCommerce order emails. Use the Visual or Text (HTML) tab.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></p>
						</td>
					</tr>
				</table>
				</div>

				<div class="card" style="max-width:90%;padding:2px 20px 14px;">
				<h2><?php esc_html_e( 'Available placeholders', 'vanquish-shipping-tracking-for-woocommerce' ); ?></h2>
				<table class="widefat striped" style="width:100%;">
					<tbody>
						<?php foreach ( $messages->placeholders() as $tag => $desc ) : ?>
							<tr>
								<td><code><?php echo esc_html( $tag ); ?></code></td>
								<td><?php echo esc_html( $desc ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				</div>

				<div class="card" style="max-width:90%;padding:2px 20px 14px;">
				<h2><?php esc_html_e( 'Customer tracking form', 'vanquish-shipping-tracking-for-woocommerce' ); ?></h2>
				<p class="description">
					<?php
					printf(
						/* translators: 1: the shortcode, 2: the same shortcode with a title attribute. */
						esc_html__( 'Put %1$s on any page and customers can look up their own tracking: they enter an order number and the billing email of that order, and get back the order page message above. Failed attempts are rate limited, so the form cannot be used to fish for order numbers. Add a heading with %2$s.', 'vanquish-shipping-tracking-for-woocommerce' ),
						'<code>[vanstr_tracking_form]</code>',
						'<code>[vanstr_tracking_form title="Track your order"]</code>'
					);
					?>
				</p>
				</div>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render a WordPress rich editor (Visual / Text tabs) with no media button,
	 * so the user can enter HTML or edit visually but cannot upload files/media.
	 *
	 * @param string      $id      Editor id. Lowercase + underscores.
	 * @param string      $content Current content.
	 * @param string|null $name    Field name (defaults to the id).
	 * @return void
	 */
	private function render_editor( $id, $content, $name = null ) {
		wp_editor(
			$content,
			$id,
			array(
				'textarea_name' => null === $name ? $id : $name,
				'media_buttons' => false,
				'textarea_rows' => 6,
				'quicktags'     => true,
				'tinymce'       => array(
					'toolbar1'     => 'formatselect,bold,italic,underline,bullist,numlist,link,unlink,undo,redo',
					'toolbar2'     => '',
					// Keep placeholders like [url_track] intact inside href attributes.
					'convert_urls' => false,
				),
			)
		);
	}

	/**
	 * Render the message editor once per active language (or a single editor on a
	 * single-language site), so every language is edited on the same screen.
	 *
	 * @param string $base_id Base editor id / field name.
	 * @param mixed  $stored  Stored value (per-language array or a string).
	 * @param string $default Default message (pre-fills an empty language).
	 * @return void
	 */
	private function render_i18n_editor( $base_id, $stored, $default ) {
		foreach ( Locale::field_variants( $base_id, $stored, $default ) as $variant ) {
			if ( '' !== $variant['code'] ) {
				// Locale::badge() returns pre-escaped HTML.
				echo '<p style="margin:14px 0 4px;">' . Locale::badge( $variant ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				$editor_id = $base_id . '_' . preg_replace( '/[^a-z0-9_]/i', '_', $variant['code'] );
			} else {
				$editor_id = $base_id;
			}

			$content = '' !== $variant['value'] ? $variant['value'] : $variant['placeholder'];

			$this->render_editor( $editor_id, $content, $variant['name'] );
		}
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

		if ( ! isset( $_POST['vanstr_messages_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vanstr_messages_nonce'] ) ), 'vanstr_save_messages' ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		// Everything above is the guard; everything below is the logic, and it
		// lives in its own method so it can be exercised without a request.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized with wp_kses_post in Messages::save().
		$this->save_from( wp_unslash( $_POST ) );

		$this->saved = true;
	}

	/**
	 * Persist a submitted form.
	 *
	 * Split out of maybe_save() so the part worth testing — reading the fields
	 * and writing them — can be called with a plain array, without a request, a
	 * nonce or a logged-in user. The caller is responsible for the nonce, the
	 * capability and unslashing.
	 *
	 * The messages stay raw here on purpose: Messages::save() runs them through
	 * wp_kses_post, per language.
	 *
	 * @param array $input Unslashed form data (the shape of $_POST).
	 * @return void
	 */
	public function save_from( array $input ) {
		$order_message = isset( $input['vanstr_order_message'] ) ? $input['vanstr_order_message'] : '';
		$email_message = isset( $input['vanstr_email_message'] ) ? $input['vanstr_email_message'] : '';

		( new Messages() )->save( $order_message, $email_message );
	}
}
