<?php
/**
 * One-way migration from the legacy CodeCanyon plugin.
 *
 * @package Vanquish\ShippingTracking\Com
 */

namespace Vanquish\ShippingTracking\Com;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Moves the settings left behind by the legacy "WooCommerce Shipping Tracking"
 * (CodeCanyon) plugin onto the new schema.
 *
 * This is the global-settings half of the migration. The rest happens lazily and
 * lives with the data it converts:
 *  - per-order tracking meta -> Com\Order::maybe_migrate()
 *  - custom carriers         -> Com\CustomCompanies (on first read)
 *  - extra shipments, notes  -> Premium\AdditionalShipments (per order)
 *
 * Runs once, on the first admin page load, and only when legacy keys are
 * actually present. It never overwrites a setting the merchant has already
 * configured in the new plugin: someone who set things up by hand before the
 * legacy data was noticed must not have their work undone.
 *
 * The legacy options are NOT deleted. They are the merchant's only copy if they
 * ever roll back, they cost a few rows, and deleting them would make this
 * one-way conversion destructive for no benefit.
 */
class Migration {

	/**
	 * Flag option that marks the global settings migration as done.
	 */
	const DONE_FLAG = 'vanstr_migrated_from_legacy';

	/**
	 * Legacy option holding the message templates.
	 */
	const LEGACY_MESSAGES = 'wcst_template_messages';

	/**
	 * Legacy option holding the general settings.
	 */
	const LEGACY_GENERAL = 'wcst_general_options';

	/**
	 * Legacy option holding the carriers: one key per carrier the merchant
	 * ticked, plus 'favorite' for the one preselected on new orders.
	 */
	const LEGACY_CARRIERS = 'wcst_options';

	/**
	 * Flag marking the carriers as migrated.
	 *
	 * Kept apart from DONE_FLAG on purpose. The carriers were left out of the
	 * migration until 1.1.0, so every site that switched before then already
	 * has DONE_FLAG set and would never get them — and those are exactly the
	 * merchants who ran into the gap. Their legacy options were never deleted,
	 * so the data is still there to be read, once.
	 */
	const CARRIERS_FLAG = 'vanstr_migrated_legacy_carriers';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'maybe_migrate' ) );
	}

	/**
	 * Convert the legacy settings, once.
	 *
	 * @return void
	 */
	public function maybe_migrate() {
		// Before the check below, not after it: see CARRIERS_FLAG.
		$this->maybe_migrate_carriers();

		if ( get_option( self::DONE_FLAG ) ) {
			return;
		}

		$messages = get_option( self::LEGACY_MESSAGES, null );
		$general  = get_option( self::LEGACY_GENERAL, null );

		// Nothing from the old plugin on this site: record that we looked, so the
		// check does not run on every admin page load forever.
		if ( ! is_array( $messages ) && ! is_array( $general ) ) {
			update_option( self::DONE_FLAG, 1 );
			return;
		}

		if ( is_array( $messages ) ) {
			$this->migrate_messages( $messages );
		}

		if ( is_array( $general ) ) {
			$this->migrate_general( $general );
		}

		update_option( self::DONE_FLAG, 1 );

		/**
		 * The legacy settings were converted.
		 *
		 * @param array|null $messages Raw legacy messages.
		 * @param array|null $general  Raw legacy general options.
		 */
		do_action( 'vanstr_legacy_settings_migrated', $messages, $general );
	}

	/**
	 * Convert the message templates.
	 *
	 * The placeholders are identical in both plugins ([tracking_number],
	 * [company_name], [url_track], [order_id], …), so the text carries over
	 * verbatim — no rewriting, and nothing silently lost in translation.
	 *
	 * @param array $legacy Raw legacy option.
	 * @return void
	 */
	private function migrate_messages( array $legacy ) {
		$messages = new Messages();

		// Never clobber messages the merchant already wrote here.
		if ( '' !== (string) $messages->raw_message( 'order_message' ) || '' !== (string) $messages->raw_message( 'email_message' ) ) {
			return;
		}

		$order_message = $this->extract_message( $legacy, 'wcst_order_details_page_message' );
		$email_message = $this->extract_message( $legacy, 'wcst_mail_message' );

		if ( '' === $order_message && '' === $email_message ) {
			return;
		}

		$messages->save( $order_message, $email_message );
	}

	/**
	 * Pull one message out of the legacy structure.
	 *
	 * The legacy option is either flat (single language) or keyed by language
	 * code with WPML, which is the same shape our own storage uses — so a
	 * multilingual site keeps every translation instead of only the default one.
	 *
	 * @param array  $legacy Raw legacy option.
	 * @param string $key    Legacy message key.
	 * @return string|array Message, or a per-language array.
	 */
	private function extract_message( array $legacy, $key ) {
		// Flat: single-language site.
		if ( isset( $legacy[ $key ] ) ) {
			return stripslashes( (string) $legacy[ $key ] );
		}

		// Keyed by language code: keep every language that has this message.
		$per_language = array();

		foreach ( $legacy as $code => $values ) {
			if ( is_array( $values ) && isset( $values[ $key ] ) && '' !== (string) $values[ $key ] ) {
				$per_language[ sanitize_key( (string) $code ) ] = stripslashes( (string) $values[ $key ] );
			}
		}

		return empty( $per_language ) ? '' : $per_language;
	}

	/**
	 * Convert the general settings.
	 *
	 * Only the one setting that survived the rewrite: which order statuses show
	 * the tracking. Most of the legacy options page was workarounds for problems
	 * this plugin no longer has, and porting them would carry the cruft over.
	 *
	 * @param array $legacy Raw legacy option.
	 * @return void
	 */
	private function migrate_general( array $legacy ) {
		// Independent of the statuses below, and deliberately before the early
		// return: a merchant could have set one and not the other, and this must
		// not be swallowed by a missing email_options key.
		$this->migrate_dispatch_prefill( $legacy );

		if ( ! isset( $legacy['email_options']['show_tracking_info_by_order_statuses'] ) ) {
			return;
		}

		$legacy_statuses = (array) $legacy['email_options']['show_tracking_info_by_order_statuses'];

		$settings = new Settings();

		// Already configured here: leave it alone.
		if ( ! empty( $settings->get_show_on_statuses() ) ) {
			return;
		}

		$statuses = array();

		foreach ( $legacy_statuses as $status => $enabled ) {
			// The legacy plugin wrote both true and the string "true".
			if ( ! empty( $enabled ) && 'false' !== $enabled ) {
				$statuses[] = sanitize_key( preg_replace( '/^wc-/', '', (string) $status ) );
			}
		}

		$statuses = array_values( array_filter( array_unique( $statuses ) ) );

		// Every status ticked means the same as none ticked ("always show"), and
		// the empty form is the friendlier of the two to land on.
		if ( empty( $statuses ) ) {
			return;
		}

		$settings->save( array( 'show_on_statuses' => $statuses ) );
	}

	/**
	 * Bring across the carriers the merchant had picked in the legacy plugin.
	 *
	 * The legacy kept them in an option of their own, wcst_options, which the
	 * first version of this migration never read. A merchant who had narrowed
	 * the list down to the five couriers they actually use found all 1,600+
	 * back on the order screen and no default carrier — although both features
	 * exist here, and the default carrier had been restored in 1.0.12 precisely
	 * because a migrating merchant missed it. The feature came back; its value
	 * did not.
	 *
	 * @return void
	 */
	private function maybe_migrate_carriers() {
		if ( get_option( self::CARRIERS_FLAG ) ) {
			return;
		}

		$legacy = get_option( self::LEGACY_CARRIERS, null );

		if ( is_array( $legacy ) ) {
			$this->migrate_enabled_carriers( $legacy );
			$this->migrate_default_carrier( $legacy );
		}

		update_option( self::CARRIERS_FLAG, 1 );
	}

	/**
	 * The carriers offered on the order screen.
	 *
	 * Only carriers that exist in today's catalogue are kept, and nothing at all
	 * is written when none of them do. That second guard is load-bearing, for a
	 * reason that is easy to miss: LegacyCarrierMap hands back the RAW legacy
	 * code when it cannot convert one, so "the list is not empty" does not mean
	 * "the list names real carriers". And the difference matters, because an
	 * absent option means "offer every carrier" while a list naming none of
	 * them means an empty dropdown. Leaving the option absent is the safe
	 * failure: too many carriers on offer, never none.
	 *
	 * Custom companies are skipped: this plugin always offers them.
	 *
	 * @param array $legacy Raw wcst_options.
	 * @return void
	 */
	private function migrate_enabled_carriers( array $legacy ) {
		// Never overwrite a choice made here; an absent option is "not chosen".
		if ( null !== get_option( Carriers::ENABLED_OPTION, null ) ) {
			return;
		}

		$catalogue = ( new Carriers() )->get_all();
		$map       = new LegacyCarrierMap();
		$enabled   = array();

		foreach ( $legacy as $code => $ticked ) {
			if ( 'favorite' === (string) $code || empty( $ticked ) ) {
				continue;
			}

			$slug = $map->to_new_carrier( (string) $code );

			if ( isset( $catalogue[ $slug ] ) ) {
				$enabled[] = $slug;
			}
		}

		$enabled = array_values( array_unique( $enabled ) );

		if ( empty( $enabled ) ) {
			return;
		}

		update_option( Carriers::ENABLED_OPTION, $enabled );
	}

	/**
	 * The carrier preselected on an order that has none (the legacy "favorite").
	 *
	 * The legacy wrote -1 for "no default" and NOTRACK for "No Tracking"; both,
	 * like any code the map cannot convert, end up here as nothing to write.
	 *
	 * @param array $legacy Raw wcst_options.
	 * @return void
	 */
	private function migrate_default_carrier( array $legacy ) {
		if ( '' !== (string) get_option( Carriers::DEFAULT_OPTION, '' ) ) {
			return;
		}

		if ( ! isset( $legacy['favorite'] ) ) {
			return;
		}

		$carrier = ( new LegacyCarrierMap() )->to_new_carrier( (string) $legacy['favorite'] );

		if ( '' === $carrier ) {
			return;
		}

		// Same guard as above, for the same raw-code reason: a default naming a
		// carrier that does not exist would preselect nothing, and look to the
		// merchant like a setting that silently failed to save.
		$is_predefined = array_key_exists( $carrier, ( new Carriers() )->get_all() );
		$is_custom     = null !== ( new CustomCompanies() )->get( $carrier );

		if ( ! $is_predefined && ! $is_custom ) {
			return;
		}

		update_option( Carriers::DEFAULT_OPTION, $carrier );
	}

	/**
	 * Bring across the legacy "Automatic dispatch date field filling" option.
	 *
	 * It sat at the top level of wcst_general_options as the string "yes"/"no".
	 * A merchant who had it on had it on for a reason, and making them find the
	 * equivalent switch here would be the fourth legacy habit this rewrite asked
	 * them to rebuild by hand.
	 *
	 * @param array $legacy Raw legacy option.
	 * @return void
	 */
	private function migrate_dispatch_prefill( array $legacy ) {
		if ( ! isset( $legacy['dispatch_date_automatic_fill_with_today_date'] ) ) {
			return;
		}

		$settings = new Settings();

		// Never overwrite a choice already made here. null means "never set",
		// which false does not: false is a merchant who turned it off.
		if ( null !== $settings->get( 'prefill_dispatch_date', null ) ) {
			return;
		}

		$settings->save(
			array(
				'prefill_dispatch_date' => 'yes' === $legacy['dispatch_date_automatic_fill_with_today_date'],
			)
		);
	}
}
