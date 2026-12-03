<?php
declare(strict_types=1);

/**
 * Translations.
 *
 * The plugin is translated the way any WordPress plugin is: WordPress decides
 * the locale of the request, the catalogues in `languages/` are read in it, and
 * nothing here filters `locale` or keeps a language of its own. Whatever the
 * site setting, a multilingual plugin or the theme decided is the answer this
 * class reads — which is also what makes one switch reach the plugin's screens,
 * every add-on's labels and an Easy Digital Downloads button at the same time.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class I18n.
 */
class I18n {

	/**
	 * Add-on text domains this request loaded, and where from.
	 *
	 * A domain is remembered even when no `.mo` was found for the first locale:
	 * a site that switches language later than the package loads (every
	 * multilingual plugin does) still has to be able to pick one up.
	 *
	 * @var array<string,string>
	 */
	private static $addon_textdomains = array();

	/**
	 * The locale each add-on domain was last loaded in.
	 *
	 * @var array<string,string>
	 */
	private static $addon_textdomain_locales = array();

	/**
	 * Guard so a reload cannot re-enter itself.
	 *
	 * @var bool
	 */
	private static $reloading = false;

	/**
	 * Guard so the translation bridge cannot re-enter itself.
	 *
	 * @var bool
	 */
	private static $bridging = false;

	/**
	 * Register the request handlers.
	 *
	 * @return void
	 */
	public function init() {
		// Add-ons that translated their labels into a domain of their own still
		// read in the site's language for every string the core already has.
		add_filter( 'gettext', array( $this, 'bridge_addon_string' ), 10, 3 );

		// A multilingual plugin switches the locale in the middle of the request:
		// Polylang, WPML and TranslatePress all resolve the language long after
		// the packages loaded their translations, so a package that chose its
		// `.mo` at load time would keep the previous language on a page that
		// switched. `switch_to_locale()` announces itself; the others do not, so
		// the same sync runs once more when the page is about to be rendered.
		add_action( 'change_locale', array( __CLASS__, 'reload_addon_textdomains' ) );
		add_action( 'wp', array( __CLASS__, 'sync_addon_textdomains' ), 1 );
	}

	/**
	 * The language this request is served in.
	 *
	 * `determine_locale()` is WordPress' own answer to that question, and the
	 * one every core screen and every well-behaved plugin reads: the site
	 * language on a single-language site, the signed-in person's account
	 * language in the dashboard, and whatever a multilingual plugin or the
	 * theme resolved for the page being served.
	 *
	 * @return string A locale such as `fa_IR`.
	 */
	public static function current_locale(): string {
		if ( function_exists( 'determine_locale' ) ) {
			$locale = (string) determine_locale();

			if ( '' !== $locale ) {
				return $locale;
			}
		}

		return (string) ( function_exists( 'get_locale' ) ? get_locale() : 'en_US' );
	}

	/**
	 * The language add-ons are printed in.
	 *
	 * The same answer as the core's own screens, read through one hook so an
	 * add-on never picks a language for itself.
	 *
	 * @return string A locale such as `fa_IR`.
	 */
	public static function addon_locale(): string {
		/**
		 * Filter the language add-ons are printed in.
		 *
		 * @param string $locale Locale resolved for this request.
		 */
		return (string) apply_filters( 'usercraft_addon_locale', self::current_locale() );
	}

	/**
	 * Load an add-on's own translations, falling back to English.
	 *
	 * `load_plugin_textdomain()` only looks for the exact locale, so a package
	 * translated to `fa` shows English on a `fa_IR` site. This tries the exact
	 * locale, then its language, then nothing at all — and nothing at all is a
	 * supported outcome: every string in this project is written in English, so
	 * a language without a translation gets English rather than a guess.
	 *
	 * @param string $domain   Text domain.
	 * @param string $dir      Absolute path to the folder holding `{domain}-{locale}.mo`.
	 * @return bool Whether a translation file was loaded.
	 */
	public static function load_addon_textdomain( string $domain, string $dir = '' ): bool {
		$domain = (string) preg_replace( '/[^a-z0-9\-_]/i', '', $domain );

		if ( '' === $domain || 'usercraft-membership' === $domain || ! function_exists( 'load_textdomain' ) ) {
			return false;
		}

		$dir = '' !== $dir ? trailingslashit( $dir ) : trailingslashit( WP_LANG_DIR . '/plugins' );

		$locale     = self::addon_locale();
		$candidates = array( $locale );
		$language   = strtok( $locale, '_' );

		if ( is_string( $language ) && '' !== $language && $language !== $locale ) {
			$candidates[] = $language;
		}

		// Remember the package even when this locale has no file for it: the page
		// may still switch language, and then the file this locale lacks is the
		// one the next locale has.
		self::$addon_textdomains[ $domain ]        = $dir;
		self::$addon_textdomain_locales[ $domain ] = self::addon_locale();

		foreach ( $candidates as $candidate ) {
			foreach ( array( $dir . $domain . '-' . $candidate . '.mo', WP_LANG_DIR . '/plugins/' . $domain . '-' . $candidate . '.mo' ) as $file ) {
				if ( is_readable( $file ) ) {
					return (bool) load_textdomain( $domain, $file );
				}
			}
		}

		return false;
	}

	/**
	 * Load the add-ons' translations again, in the language now in force.
	 *
	 * Every package that loaded a text domain is reloaded from the folder it
	 * came from, so a language switch reaches the add-ons and not just the
	 * core. The old catalogue is unloaded first — `load_textdomain()` merges in
	 * that case, and a merged catalogue would keep the previous language's
	 * strings for every key the new file also has.
	 *
	 * @return void
	 */
	public static function reload_addon_textdomains(): void {
		if ( self::$reloading || ! self::$addon_textdomains ) {
			return;
		}

		self::$reloading = true;

		foreach ( self::$addon_textdomains as $domain => $dir ) {
			if ( function_exists( 'unload_textdomain' ) ) {
				unload_textdomain( $domain, true );
			}

			unset( self::$addon_textdomain_locales[ $domain ] );

			self::load_addon_textdomain( (string) $domain, (string) $dir );
		}

		self::$reloading = false;
	}

	/**
	 * Catch a language switch that never announced itself.
	 *
	 * Most multilingual plugins resolve the language through `determine_locale`
	 * without calling `switch_to_locale()`. Comparing what each package was
	 * loaded in with what the request resolved to is the only reliable signal,
	 * and by `wp` the answer has stopped moving.
	 *
	 * @return void
	 */
	public static function sync_addon_textdomains(): void {
		$locale = self::addon_locale();

		foreach ( self::$addon_textdomain_locales as $loaded ) {
			if ( (string) $loaded !== $locale ) {
				self::reload_addon_textdomains();
				return;
			}
		}
	}

	/**
	 * Fill in a missing add-on translation from the core's own catalogue.
	 *
	 * Most packages here share the core's `usercraft-membership` domain, so they inherit
	 * its translations already. A package that ships a domain of its own (the
	 * storefront add-on does) repeats plenty of the same English words — and a
	 * Persian `usercraft` catalogue already knows what “Downloads” is. This
	 * fills those in, and leaves anything it does not know exactly as it was.
	 *
	 * @param string $translation Translated text.
	 * @param string $text        Source text.
	 * @param string $domain      Text domain.
	 * @return string
	 */
	public function bridge_addon_string( $translation, $text, $domain ) {
		// The core's own domain is the answer, never the question: translating
		// into `usercraft-membership` from here would run this filter again,
		// and a string the catalogue does not hold — every string on an
		// English site — would recurse until PHP ran out of memory.
		if ( self::$bridging || 'usercraft-membership' === $domain ) {
			return $translation;
		}

		if ( (string) $translation !== (string) $text || ! is_string( $domain ) || 0 !== strpos( $domain, 'usercraft-' ) ) {
			return $translation;
		}

		/**
		 * Filter whether add-ons borrow the core's translations.
		 *
		 * @param bool   $inherit Whether to borrow.
		 * @param string $domain  The add-on's text domain.
		 */
		if ( ! (bool) apply_filters( 'usercraft_addon_inherit_translations', true, $domain ) ) {
			return $translation;
		}

		self::$bridging = true;

		// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText, WordPress.WP.I18n.LowLevelTranslationFunction -- the string comes from the add-on and its domain is the one being translated, so neither can be a literal here; resolving a catalogue at runtime rather than translating a literal string.
		$core = translate( (string) $text, 'usercraft-membership' );

		self::$bridging = false;

		return ( is_string( $core ) && '' !== $core && $core !== $text ) ? $core : $translation;
	}
}
