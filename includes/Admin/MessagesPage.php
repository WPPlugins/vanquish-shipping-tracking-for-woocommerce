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
	 * The tab the form was saved from: 'order' or 'email'.
	 *
	 * @var string
	 */
	private $tab = 'order';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueue the preview on this page only.
	 *
	 * The sample values are computed here, by the same code that fills the real
	 * messages (Messages::sample_replacements()), and handed to the script: the
	 * preview only has to put them in place of the tags, so what it shows is
	 * what the customer gets - logo, button, escaping and all.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue( $hook ) {
		if ( false === strpos( (string) $hook, self::SLUG ) ) {
			return;
		}

		$messages = new Messages();

		wp_enqueue_style( 'vanstr-admin', VANSTR_URL . 'assets/css/vanstr-admin.css', array(), VANSTR_VERSION );
		wp_enqueue_script( 'vanstr-messages', VANSTR_URL . 'assets/js/messages-preview.js', array( 'jquery' ), VANSTR_VERSION, true );

		wp_localize_script(
			'vanstr-messages',
			'vanstrMessages',
			array(
				// Two made-up parcels: the preview shows one or both.
				'html'      => array( $messages->sample_replacements( false, 0 ), $messages->sample_replacements( false, 1 ) ),
				'plain'     => array( $messages->sample_replacements( true, 0 ), $messages->sample_replacements( true, 1 ) ),
				'email'     => $this->email_colours(),
				'site'      => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'templates' => array(
					'order' => array_column( $this->templates( 'order' ), 'text' ),
					'email' => array_column( $this->templates( 'email' ), 'text' ),
				),
				'i18n'      => array(
					// The heading both templates print above the messages.
					'heading' => __( 'Shipping tracking', 'vanquish-shipping-tracking-for-woocommerce' ),
					'replace' => __( 'Replace the message in the editor with this template?', 'vanquish-shipping-tracking-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * Ready-made messages the merchant can start from.
	 *
	 * Not a setting: a click copies the text into the editor, where it is
	 * theirs to change, and nothing remembers which one it was. Built only
	 * from placeholders that never leave a dangling label behind — a line like
	 * "Dispatched on [dispatch_date]" would read "Dispatched on" on every
	 * order without a date.
	 *
	 * The link is written as in the default message of each kind: on the order
	 * page the carrier's site opens in a new tab, in an email it is a plain link.
	 *
	 * @param string $kind 'order' or 'email'.
	 * @return array List of array( 'label' => string, 'text' => string ).
	 */
	public function templates( $kind = 'order' ) {
		$link = 'email' === $kind
			? '<a href="[url_track]">[tracking_number]</a>'
			: '<a href="[url_track]" target="_blank" rel="noopener noreferrer">[tracking_number]</a>';

		return array(
			array(
				'label' => __( 'Simple line', 'vanquish-shipping-tracking-for-woocommerce' ),
				'text'  => "[company_icon] [company_name]\n" . $link,
			),
			array(
				'label' => __( 'Line + Track button', 'vanquish-shipping-tracking-for-woocommerce' ),
				'text'  => "[company_icon] [company_name] &middot; " . $link . "\n[track_button]",
			),
			array(
				'label' => __( 'Full sentence', 'vanquish-shipping-tracking-for-woocommerce' ),
				/* translators: [company_name] is a placeholder: keep it as it is. */
				'text'  => __( 'Your parcel is on its way with [company_name].', 'vanquish-shipping-tracking-for-woocommerce' ) . "\n"
					/* translators: %s: the tracking number, as a link. Keep it. */
					. sprintf( __( 'Tracking number: %s', 'vanquish-shipping-tracking-for-woocommerce' ), $link ) . "\n[track_button]",
			),
		);
	}

	/**
	 * The colours of the store's WooCommerce emails (WooCommerce > Settings >
	 * Emails), for the email preview.
	 *
	 * Each one is checked to be a hex colour: they end up in a stylesheet.
	 *
	 * @return array
	 */
	public function email_colours() {
		$colour = function ( $option, $fallback ) {
			$value = (string) get_option( $option, $fallback );

			return 1 === preg_match( '/^#([0-9a-f]{3}){1,2}$/i', $value ) ? $value : $fallback;
		};

		$base = $colour( 'woocommerce_email_base_color', '#7f54b3' );

		return array(
			'base'       => $base,
			'baseText'   => function_exists( 'wc_light_or_dark' ) ? wc_light_or_dark( $base, '#202020', '#ffffff' ) : '#ffffff',
			'background' => $colour( 'woocommerce_email_background_color', '#f7f7f7' ),
			'body'       => $colour( 'woocommerce_email_body_background_color', '#ffffff' ),
			'text'       => $colour( 'woocommerce_email_text_color', '#3c3c3c' ),
		);
	}

	/**
	 * Render the page.
	 *
	 * Both messages sit in the same form and are always saved together
	 * (save_from() writes both), so the tabs only show and hide: an editor in a
	 * tab that was not open is still sent, never wiped. Without JavaScript both
	 * are simply shown one after the other, with no preview.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$this->maybe_save();

		$messages = new Messages();
		$tab      = $this->current_tab();
		$panels   = array(
			'order' => array(
				'tab'         => __( 'Order page', 'vanquish-shipping-tracking-for-woocommerce' ),
				'title'       => __( 'Order page message', 'vanquish-shipping-tracking-for-woocommerce' ),
				'description' => __( 'Shown on the order details / My Account page, once per shipment.', 'vanquish-shipping-tracking-for-woocommerce' ),
				'field'       => 'vanstr_order_message',
				'stored'      => $messages->raw_message( 'order_message' ),
				'default'     => $messages->default_order_message(),
			),
			'email' => array(
				'tab'         => __( 'Email', 'vanquish-shipping-tracking-for-woocommerce' ),
				'title'       => __( 'Email message', 'vanquish-shipping-tracking-for-woocommerce' ),
				'description' => __( 'Shown in WooCommerce order emails, once per shipment.', 'vanquish-shipping-tracking-for-woocommerce' ),
				'field'       => 'vanstr_email_message',
				'stored'      => $messages->raw_message( 'email_message' ),
				'default'     => $messages->default_email_message(),
			),
		);
		?>
		<div class="wrap vanstr-messages">
			<h1><?php esc_html_e( 'Shipping Tracking — Messages', 'vanquish-shipping-tracking-for-woocommerce' ); ?></h1>

			<?php if ( $this->saved ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Messages saved.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></p></div>
			<?php endif; ?>

			<?php echo Locale::notice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns pre-escaped HTML. ?>

			<form method="post">
				<?php wp_nonce_field( 'vanstr_save_messages', 'vanstr_messages_nonce' ); ?>
				<input type="hidden" name="vanstr_messages_tab" value="<?php echo esc_attr( $tab ); ?>" />

				<nav class="nav-tab-wrapper vanstr-tabs vanstr-messages-tabs" role="tablist">
					<?php foreach ( $panels as $key => $panel ) : ?>
						<a href="#vanstr-panel-<?php echo esc_attr( $key ); ?>" class="nav-tab<?php echo $key === $tab ? ' nav-tab-active' : ''; ?>" role="tab" data-panel="<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $key === $tab ? 'true' : 'false'; ?>"><?php echo esc_html( $panel['tab'] ); ?></a>
					<?php endforeach; ?>
				</nav>

				<?php foreach ( $panels as $key => $panel ) : ?>
					<div class="card vanstr-msg-panel<?php echo $key !== $tab ? ' is-hidden' : ''; ?>" id="vanstr-panel-<?php echo esc_attr( $key ); ?>" data-kind="<?php echo esc_attr( $key ); ?>" role="tabpanel">
						<h2><?php echo esc_html( $panel['title'] ); ?></h2>
						<p class="description"><?php echo esc_html( $panel['description'] ); ?></p>

						<div class="vanstr-msg-layout">
							<div class="vanstr-msg-editor">
								<?php $this->render_i18n_editor( $panel['field'], $panel['stored'], $panel['default'] ); ?>
								<?php $this->render_templates(); ?>
								<?php $this->render_placeholders( $messages ); ?>
							</div>

							<div class="vanstr-msg-preview">
								<div class="vanstr-msg-preview__head">
									<strong><?php esc_html_e( 'Preview', 'vanquish-shipping-tracking-for-woocommerce' ); ?></strong>
									<span class="vanstr-msg-preview__switches">
										<?php if ( 'email' === $key ) : ?>
											<span class="vanstr-segmented" role="group" aria-label="<?php esc_attr_e( 'Email format', 'vanquish-shipping-tracking-for-woocommerce' ); ?>">
												<button type="button" class="button is-active" data-set="format" data-value="html" aria-pressed="true"><?php esc_html_e( 'HTML', 'vanquish-shipping-tracking-for-woocommerce' ); ?></button>
												<button type="button" class="button" data-set="format" data-value="plain" aria-pressed="false"><?php esc_html_e( 'Plain text', 'vanquish-shipping-tracking-for-woocommerce' ); ?></button>
											</span>
										<?php endif; ?>
										<span class="vanstr-segmented" role="group" aria-label="<?php esc_attr_e( 'Parcels in the preview', 'vanquish-shipping-tracking-for-woocommerce' ); ?>">
											<button type="button" class="button is-active" data-set="count" data-value="1" aria-pressed="true"><?php esc_html_e( '1 parcel', 'vanquish-shipping-tracking-for-woocommerce' ); ?></button>
											<button type="button" class="button" data-set="count" data-value="2" aria-pressed="false"><?php esc_html_e( '2 parcels', 'vanquish-shipping-tracking-for-woocommerce' ); ?></button>
										</span>
										<span class="vanstr-segmented" role="group" aria-label="<?php esc_attr_e( 'Preview width', 'vanquish-shipping-tracking-for-woocommerce' ); ?>">
											<button type="button" class="button is-active" data-set="width" data-value="desktop" aria-pressed="true"><?php esc_html_e( 'Desktop', 'vanquish-shipping-tracking-for-woocommerce' ); ?></button>
											<button type="button" class="button" data-set="width" data-value="mobile" aria-pressed="false"><?php esc_html_e( 'Mobile', 'vanquish-shipping-tracking-for-woocommerce' ); ?></button>
										</span>
									</span>
								</div>
								<iframe class="vanstr-msg-preview__frame" title="<?php esc_attr_e( 'Preview', 'vanquish-shipping-tracking-for-woocommerce' ); ?>" sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"></iframe>
								<p class="description">
									<?php
									if ( 'email' === $key ) {
										esc_html_e( 'A made-up shipment, in your WooCommerce email colours. It updates as you type.', 'vanquish-shipping-tracking-for-woocommerce' );
									} else {
										esc_html_e( 'A made-up shipment. It updates as you type; on your store, fonts and colours come from your theme.', 'vanquish-shipping-tracking-for-woocommerce' );
									}
									?>
								</p>
							</div>
						</div>
					</div>
				<?php endforeach; ?>

				<div class="card vanstr-msg-card">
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
	 * The placeholders of a message, each with what it does: a click inserts
	 * the tag where the cursor is. Without JavaScript it is simply the list.
	 *
	 * @param Messages $messages Messages service.
	 * @return void
	 */
	private function render_placeholders( Messages $messages ) {
		?>
		<p class="vanstr-ph-title"><?php esc_html_e( 'Insert a placeholder', 'vanquish-shipping-tracking-for-woocommerce' ); ?></p>
		<div class="vanstr-ph-grid">
			<?php foreach ( $messages->placeholders() as $tag => $desc ) : ?>
				<button type="button" class="vanstr-ph" data-tag="<?php echo esc_attr( $tag ); ?>">
					<code><?php echo esc_html( $tag ); ?></code>
					<span><?php echo esc_html( $desc ); ?></span>
				</button>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * The "Start from a template" buttons (see templates()).
	 *
	 * Needs the script, so it stays hidden without it.
	 *
	 * @return void
	 */
	private function render_templates() {
		?>
		<div class="vanstr-templates">
			<span class="vanstr-templates__label"><?php esc_html_e( 'Start from a template:', 'vanquish-shipping-tracking-for-woocommerce' ); ?></span>
			<?php foreach ( $this->templates() as $index => $template ) : ?>
				<button type="button" class="button button-small vanstr-template" data-index="<?php echo esc_attr( $index ); ?>"><?php echo esc_html( $template['label'] ); ?></button>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * The tab to open: the one the form was saved from, else ?tab=, else the
	 * order page.
	 *
	 * @return string
	 */
	private function current_tab() {
		if ( $this->saved ) {
			return $this->tab;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: only picks which tab to display.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

		return 'email' === $tab ? 'email' : 'order';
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
		$variants = Locale::field_variants( $base_id, $stored, $default );

		// A single-language site: just the editor.
		if ( 1 === count( $variants ) && '' === $variants[0]['code'] ) {
			$this->render_editor( $base_id, '' !== $variants[0]['value'] ? $variants[0]['value'] : $variants[0]['placeholder'], $variants[0]['name'] );
			return;
		}

		$ids = array();

		foreach ( $variants as $index => $variant ) {
			$ids[ $index ] = $base_id . '_' . preg_replace( '/[^a-z0-9_]/i', '_', $variant['code'] );
		}

		// One tab per language instead of one editor under the other. The script
		// shows them; without it the editors simply follow each other, each under
		// its own badge.
		echo '<div class="vanstr-segmented vanstr-lang-tabs" role="tablist" aria-label="' . esc_attr__( 'Language', 'vanquish-shipping-tracking-for-woocommerce' ) . '">';

		foreach ( $variants as $index => $variant ) {
			printf(
				'<button type="button" class="button%1$s" role="tab" data-editor="%2$s" aria-selected="%3$s" title="%4$s">%5$s%6$s</button>',
				0 === $index ? ' is-active' : '',
				esc_attr( $ids[ $index ] ),
				0 === $index ? 'true' : 'false',
				esc_attr( $variant['label'] ),
				esc_html( strtoupper( $variant['code'] ) ),
				// Nothing saved for this language yet: the editor shows the default text.
				'' === $variant['value'] ? ' <small>&middot; ' . esc_html__( 'default text', 'vanquish-shipping-tracking-for-woocommerce' ) . '</small>' : ''
			);
		}

		echo '</div>';

		foreach ( $variants as $index => $variant ) {
			echo '<div class="vanstr-lang-pane' . ( 0 === $index ? '' : ' is-hidden' ) . '" data-editor="' . esc_attr( $ids[ $index ] ) . '">';
			// Locale::badge() returns pre-escaped HTML.
			echo '<p class="vanstr-lang-pane__badge">' . Locale::badge( $variant ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

			$this->render_editor( $ids[ $index ], '' !== $variant['value'] ? $variant['value'] : $variant['placeholder'], $variant['name'] );

			echo '</div>';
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

		// Reopen the tab the merchant was on.
		$tab       = isset( $_POST['vanstr_messages_tab'] ) ? sanitize_key( wp_unslash( $_POST['vanstr_messages_tab'] ) ) : '';
		$this->tab = 'email' === $tab ? 'email' : 'order';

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
