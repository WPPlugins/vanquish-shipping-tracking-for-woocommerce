<?php
/**
 * The translations made for the old plugin, where they still fit.
 *
 * @package Vanquish\ShippingTracking\Com
 */

namespace Vanquish\ShippingTracking\Com;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Reuses the old plugin's translation files for the texts left unchanged.
 *
 * The CodeCanyon "WooCommerce Shipping Tracking" translated under a text
 * domain of its own, woocommerce-shipping-tracking, so a shop that had it in
 * French -- a Loco Translate file, or the French one it shipped -- sees this
 * plugin in English the day it switches over: what the customer read in the
 * shop's language came from those files.
 *
 * Most texts were rewritten and cannot be matched, but some the customer
 * meets did not change: "Shipping tracking", "Tracking number", "Dispatch
 * date", "Tracking link", "Track". For those, when this plugin has no
 * translation of its own, the old one is used. Nothing is copied or written:
 * the old files are only read, and a real translation of this plugin always
 * wins.
 *
 * The tracking messages are another matter: the merchant's own wording is
 * migrated with the settings (Migration), and the old plugin's default
 * messages were plain English, never translated, so there is nothing to
 * rebuild there.
 *
 * Found where WordPress and Loco Translate keep them, so the old plugin does
 * not have to be installed; its own folder is looked in too, while it is.
 *
 * The same class as in Attach Me and Order Approval (shared playbook, section
 * 3-terdecies): only the namespace, the text domain of the filters, DOMAINS and
 * ALIASES differ.
 */
class LegacyTranslations {

	/**
	 * The old plugin's text domain.
	 */
	const DOMAINS = array( 'woocommerce-shipping-tracking' );

	/**
	 * Texts that changed only in their capitals: new => old.
	 */
	const ALIASES = array(
		'Tracking number'   => 'Tracking Number',
		'Shipping Tracking' => 'Shipping tracking',
		'DD/MM/YYYY'        => 'dd/mm/yyyy',
		'MM/DD/YYYY'        => 'mm/dd/yyyy',
		'YYYY-MM-DD'        => 'yyyy-mm-dd',
	);

	/**
	 * Loaded translations, by locale: a list of files, empty where there are none.
	 *
	 * @var array
	 */
	private static $catalogs = array();

	/**
	 * Register hooks.
	 */
	public function __construct() {
		// Whether there is anything to read is decided by the files
		// themselves, looked for once, the first time a text has no
		// translation: the old plugin's settings are no sign, they were saved
		// only if someone saved them.
		add_filter( 'gettext_vanquish-shipping-tracking-for-woocommerce', array( $this, 'gettext' ), 10, 2 );
		add_filter( 'ngettext_vanquish-shipping-tracking-for-woocommerce', array( $this, 'ngettext' ), 10, 4 );
	}

	/**
	 * A text this plugin could not translate, from the old translations.
	 *
	 * @param string $translation Translated text.
	 * @param string $text        Original text.
	 * @return string
	 */
	public function gettext( $translation, $text ) {
		if ( $translation !== $text || ! self::ready() ) {
			return $translation;
		}

		$old = self::translate( $text, self::locale() );

		return '' !== $old ? $old : $translation;
	}

	/**
	 * The same, for texts with a plural.
	 *
	 * @param string $translation Translated text.
	 * @param string $single      Original singular.
	 * @param string $plural      Original plural.
	 * @param int    $number      Count.
	 * @return string
	 */
	public function ngettext( $translation, $single, $plural, $number ) {
		if ( ( $translation !== $single && $translation !== $plural ) || ! self::ready() ) {
			return $translation;
		}

		foreach ( self::catalog( self::locale() ) as $file ) {
			if ( $file instanceof \MO ) {
				$found = $file->translate_plural( $single, $plural, $number );
			} else {
				// The PHP files keep a plural as "single\0plural", its forms
				// joined the same way.
				$forms = $file->translate( $single . "\0" . $plural );
				$forms = is_string( $forms ) ? explode( "\0", $forms ) : array();
				$index = $file->get_plural_form( (int) $number );
				$found = isset( $forms[ $index ] ) ? $forms[ $index ] : '';
			}

			if ( is_string( $found ) && '' !== $found && $found !== $single && $found !== $plural ) {
				return $found;
			}
		}

		return $translation;
	}

	/**
	 * An unchanged text in the old translation of a language, or '' when
	 * there is none.
	 *
	 * @param string $text   Original (English) text.
	 * @param string $locale Locale, such as fr_FR.
	 * @return string
	 */
	public static function translate( $text, $locale ) {
		$asked = array( $text );

		if ( isset( self::ALIASES[ $text ] ) ) {
			$asked[] = self::ALIASES[ $text ];
		}

		foreach ( self::catalog( $locale ) as $file ) {
			foreach ( $asked as $original ) {
				$found = $file->translate( $original );

				if ( is_string( $found ) && '' !== $found && $found !== $original ) {
					return $found;
				}
			}
		}

		return '';
	}

	/**
	 * The old translation files found for a language.
	 *
	 * @param string $locale Locale.
	 * @param string $domain Only this old plugin's; '' for all.
	 * @return string[] Paths.
	 */
	public static function files( $locale, $domain = '' ) {
		$paths = array();

		foreach ( self::candidates( $locale ) as $path ) {
			if ( '' !== $domain && 0 !== strpos( basename( $path ), $domain . '-' ) ) {
				continue;
			}

			if ( is_readable( $path ) ) {
				$paths[] = $path;
			}
		}

		return $paths;
	}

	/**
	 * Whether it is late enough to ask which language is showing.
	 *
	 * is_locale_switched() reads the locale switcher, which wp-settings.php
	 * creates after plugins_loaded and setup_theme: a text of this plugin
	 * translated before that -- by another plugin reading the cron schedules
	 * on plugins_loaded, say -- took the whole site down with a fatal error
	 * (Upload Files found it, 26 October 2026). That early, the text is left
	 * as it is; WordPress already warns that it was translated too early.
	 *
	 * @return bool
	 */
	private static function ready() {
		return isset( $GLOBALS['wp_locale_switcher'] ) && is_object( $GLOBALS['wp_locale_switcher'] );
	}

	/**
	 * The language being displayed: the one an email was switched to, or the
	 * visitor's.
	 *
	 * @return string
	 */
	private static function locale() {
		return is_locale_switched() || ! function_exists( 'determine_locale' ) ? get_locale() : determine_locale();
	}

	/**
	 * Where the old translations of a language may be, in the order they win.
	 *
	 * Loco Translate's own folder first, as Loco itself does, then the
	 * WordPress languages folder, then the old plugin's folder. In each, the
	 * PHP file WordPress 6.5 and later writes beside the .mo, then the .mo.
	 *
	 * @param string $locale Locale.
	 * @return string[]
	 */
	private static function candidates( $locale ) {
		if ( '' === $locale || 'en_US' === $locale ) {
			return array();
		}

		$plugins = trailingslashit( WP_PLUGIN_DIR );
		$paths   = array();

		foreach ( self::DOMAINS as $domain ) {
			$folders = array(
				WP_LANG_DIR . '/loco/plugins/',
				WP_LANG_DIR . '/plugins/',
				$plugins . $domain . '/languages/',
			);

			foreach ( $folders as $folder ) {
				$paths[] = $folder . $domain . '-' . $locale . '.l10n.php';
				$paths[] = $folder . $domain . '-' . $locale . '.mo';
			}
		}

		return $paths;
	}

	/**
	 * The old translations of a language, ready to look texts up in.
	 *
	 * @param string $locale Locale.
	 * @return array Translation files, first match wins.
	 */
	private static function catalog( $locale ) {
		if ( isset( self::$catalogs[ $locale ] ) ) {
			return self::$catalogs[ $locale ];
		}

		self::$catalogs[ $locale ] = array();

		foreach ( self::files( $locale ) as $path ) {
			$file = self::open( $path );

			if ( $file ) {
				self::$catalogs[ $locale ][] = $file;
			}
		}

		return self::$catalogs[ $locale ];
	}

	/**
	 * One translation file.
	 *
	 * WordPress always loads the MO class (wp-settings.php does, for its own
	 * translations), so it is not required here.
	 *
	 * @param string $path Path.
	 * @return \MO|\WP_Translation_File|null
	 */
	private static function open( $path ) {
		if ( '.php' === substr( $path, -4 ) ) {
			// Only WordPress 6.5 and later write them, and read them.
			if ( ! class_exists( '\WP_Translation_File' ) ) {
				return null;
			}

			$file = \WP_Translation_File::create( $path );

			return $file && ! $file->error() ? $file : null;
		}

		if ( ! class_exists( '\MO' ) ) {
			return null;
		}

		$mo = new \MO();

		return $mo->import_from_file( $path ) ? $mo : null;
	}
}
