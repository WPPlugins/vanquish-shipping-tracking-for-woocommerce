<?php
/**
 * "Upgrade to Pro" teasers.
 *
 * @package Vanquish\ShippingTracking\Com
 */

namespace Vanquish\ShippingTracking\Com;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Renders the upsell shown in place of a premium-only area.
 *
 * This class lives in the FREE build on purpose: `includes/Premium/` is stripped
 * from the free zip, so the premium settings cards and menu pages simply never
 * register there, and something has to take their place.
 *
 * Nothing here carries the premium-only suffix, so the Freemius preprocessor
 * leaves it alone. The gate is `should_show()`, which uses the plain
 * `can_use_premium_code()` (no suffix) — that method survives the strip and
 * answers correctly in both builds:
 *
 *   - free build            → false → teasers shown.
 *   - premium, valid licence → true  → teasers hidden, real UI shown.
 *   - premium, expired      → false → teasers shown (the real UI is inactive).
 */
class ProTeaser {

	/**
	 * Whether the upsell should be rendered.
	 *
	 * @return bool
	 */
	public static function should_show() {
		if ( ! function_exists( 'vanstr_fs' ) ) {
			return false;
		}

		return ! vanstr_fs()->can_use_premium_code();
	}

	/**
	 * The Freemius upgrade URL.
	 *
	 * @return string
	 */
	public static function upgrade_url() {
		return function_exists( 'vanstr_fs' ) ? vanstr_fs()->get_upgrade_url() : '#';
	}

	/**
	 * Inline styles.
	 *
	 * Deliberately inline rather than a stylesheet or a `<style>` block: these
	 * teasers can be rendered inside areas that run the markup through
	 * `wp_kses_post()`, which strips `<style>` but keeps `style` attributes.
	 *
	 * @param string $key Style key.
	 * @return string
	 */
	private static function style( $key ) {
		$styles = array(
			'badge'  => 'display:inline-block;font-size:11px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#7c3aed;border:1px solid #7c3aed;border-radius:999px;padding:2px 10px;margin:0 0 12px;',
			'title'  => 'margin:0 0 8px;font-size:1.3em;line-height:1.3;',
			'desc'   => 'margin:0 auto 16px;max-width:560px;color:#50575e;font-size:14px;line-height:1.6;',
			'button' => 'display:inline-block;background:#7c3aed;color:#fff;text-decoration:none;font-weight:600;padding:9px 22px;border-radius:5px;',
			'list'   => 'display:inline-block;margin:0 auto 18px;padding:0;text-align:left;color:#50575e;font-size:14px;line-height:1.8;list-style:none;',
			'item'   => 'padding-left:22px;position:relative;',
			'tick'   => 'position:absolute;left:0;color:#7c3aed;font-weight:700;',
		);

		return isset( $styles[ $key ] ) ? $styles[ $key ] : '';
	}

	/**
	 * A teaser section, standing in for a premium card on an existing options page.
	 *
	 * It reuses the WordPress `.card` wrapper every other section of the options
	 * pages uses, so a free install reads as one consistent page rather than a
	 * settings page with adverts bolted on.
	 *
	 * @param string $title       Feature name (the card heading).
	 * @param string $description What the premium feature does.
	 * @param bool   $echo        Whether to print it (default) or return it.
	 * @return string|void
	 */
	public static function card( $title, $description, $echo = true ) {
		ob_start();
		?>
		<div class="card vanstr-pro-teaser" style="max-width:90%;padding:2px 20px 22px;">
			<h2><?php echo esc_html( $title ); ?></h2>

			<div style="text-align:center;padding-top:4px;">
				<span style="<?php echo esc_attr( self::style( 'badge' ) ); ?>">
					<?php esc_html_e( 'Premium feature', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
				</span>

				<p style="<?php echo esc_attr( self::style( 'desc' ) ); ?>"><?php echo esc_html( $description ); ?></p>

				<a style="<?php echo esc_attr( self::style( 'button' ) ); ?>" href="<?php echo esc_url( self::upgrade_url() ); ?>">
					<?php esc_html_e( 'Upgrade to Pro', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
				</a>
			</div>
		</div>
		<?php
		$html = ob_get_clean();

		if ( $echo ) {
			echo wp_kses_post( $html );
			return;
		}

		return $html;
	}

	/**
	 * A full admin page standing in for a premium-only screen.
	 *
	 * The point is to explain what the feature actually does — a bare "buy this"
	 * screen would waste the click the merchant just spent.
	 *
	 * @param string   $title       Feature name (also the page heading).
	 * @param string   $description What the feature does.
	 * @param string[] $bullets     Optional highlights.
	 * @return void
	 */
	public static function page( $title, $description, $bullets = array() ) {
		?>
		<div class="wrap">
			<h1><?php echo esc_html( $title ); ?></h1>
			<?php self::box( $title, $description, $bullets ); ?>
		</div>
		<?php
	}

	/**
	 * The teaser box alone, without a page around it.
	 *
	 * What a tab of a grouped page shows in the free build (see
	 * Admin\PageGroups): the group already prints the title and the tab bar.
	 *
	 * @param string   $title       Feature name.
	 * @param string   $description What it does.
	 * @param string[] $bullets     Optional highlights.
	 * @return void
	 */
	public static function box( $title, $description, $bullets = array() ) {
		$box = 'border:1px solid #e2e4e7;border-radius:6px;background:#fff;text-align:center;padding:36px 24px;margin:20px 0;max-width:760px;';
		?>
			<div class="vanstr-pro-teaser" style="<?php echo esc_attr( $box ); ?>">
				<span style="<?php echo esc_attr( self::style( 'badge' ) ); ?>">
					<?php esc_html_e( 'Premium feature', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
				</span>

				<h2 style="<?php echo esc_attr( self::style( 'title' ) ); ?>"><?php echo esc_html( $title ); ?></h2>

				<p style="<?php echo esc_attr( self::style( 'desc' ) ); ?>"><?php echo esc_html( $description ); ?></p>

				<?php if ( ! empty( $bullets ) ) : ?>
					<ul style="<?php echo esc_attr( self::style( 'list' ) ); ?>">
						<?php foreach ( $bullets as $bullet ) : ?>
							<li style="<?php echo esc_attr( self::style( 'item' ) ); ?>">
								<span style="<?php echo esc_attr( self::style( 'tick' ) ); ?>" aria-hidden="true">&#10003;</span>
								<?php echo esc_html( $bullet ); ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<p style="margin:0;">
					<a style="<?php echo esc_attr( self::style( 'button' ) ); ?>" href="<?php echo esc_url( self::upgrade_url() ); ?>">
						<?php esc_html_e( 'Upgrade to Pro', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
					</a>
				</p>
			</div>
		<?php
	}
}
