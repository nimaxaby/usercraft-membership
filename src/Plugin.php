<?php
declare(strict_types=1);

/**
 * Core plugin class: lifecycle, path handling and service locator.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Plugin.
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Absolute path with trailing slash.
	 *
	 * @var string
	 */
	public $path = '';

	/**
	 * Base URL with trailing slash.
	 *
	 * @var string
	 */
	public $url = '';

	/**
	 * Main plugin file.
	 *
	 * @var string
	 */
	public $file = '';

	/**
	 * Lazily created service instances.
	 *
	 * @var array<string,object>
	 */
	private $services = array();

	/**
	 * Admin controller instance (null on front end).
	 *
	 * @var \Usercraft\Admin\Admin|null
	 */
	public $admin = null;

	/**
	 * Retrieve the singleton.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor: registers lifecycle hooks only.
	 */
	private function __construct() {
		$this->path = USERCRAFT_DIR;
		$this->url  = USERCRAFT_URL;
		$this->file = USERCRAFT_FILE;

		register_activation_hook( USERCRAFT_FILE, array( $this, 'activate' ) );
		register_deactivation_hook( USERCRAFT_FILE, array( $this, 'deactivate' ) );

		// Priority 1: the locale filters must be in place before WordPress builds
		// WP_Locale and loads the default textdomain (both run right after
		// `plugins_loaded`).
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ), 5 );
		add_action( 'init', array( $this, 'init' ), 5 );

		if ( is_admin() ) {
			$this->admin = new \Usercraft\Admin\Admin( $this );
		}
	}

	/**
	 * Load a catalogue the package itself carries.
	 *
	 * WordPress.org translates a plugin for you: the language packs live in
	 * `wp-content/languages/plugins` and WordPress loads them by itself, so
	 * there is no `load_plugin_textdomain()` call here. A build that ships its
	 * own catalogues (the copy the project's own store hands out) is the one
	 * case WordPress cannot know about, and only that case is read here.
	 *
	 * @return bool True when a translation was loaded.
	 */
	public function load_textdomain() {
		if ( ! function_exists( 'load_textdomain' ) || is_textdomain_loaded( 'usercraft-membership' ) ) {
			return false;
		}

		$locale = function_exists( 'determine_locale' ) ? (string) determine_locale() : (string) get_locale();
		$file   = USERCRAFT_DIR . 'languages/usercraft-membership-' . $locale . '.mo';

		if ( '' === $locale || ! is_readable( $file ) ) {
			return false;
		}

		return (bool) load_textdomain( 'usercraft-membership', $file );
	}

	/**
	 * Front-end and shared initialisation.
	 *
	 * @return void
	 */
	public function init() {
		$this->i18n()->init();
		$this->cpt()->register();

		// Add-ons boot before the upgrade routine and the services below: an
		// upgrade may ask a service whether its feature is installed (the recipe
		// form is only created when that add-on is there), and a service is
		// built once per request, from whatever answers its filter first.
		$this->addons()->init();

		$this->setup()->maybe_upgrade();

		// Add-ons declare their settings tabs and their defaults as they boot,
		// so the option cache built earlier in this request is dropped and
		// rebuilt with them.
		$this->options()->refresh_defaults();

		$this->fields();
		$this->forms();
		$this->pages()->init();

		// User::init() registers the `usercraft_user` query var, the pretty-profile
		// rewrite rule and the profile title/body-class filters.
		$this->user()->init();
		$this->shortcodes()->init();
		$this->auth()->init();
		$this->uploader()->init();
		$this->account()->init();
		$this->profile()->init();
		$this->directory()->init();
		$this->submission()->init();
		$this->access()->init();
		$this->menus()->init();
		$this->mail()->init();
		$this->assets()->init();
		$this->themes()->init();
		$this->edd()->init();
		$this->recipe()->init();
		$this->bookmarks()->init();
		$this->rating()->init();
		$this->trophies()->init();
		$this->presence()->init();
		$this->blocks()->init();
		$this->verification()->init();
		$this->captcha()->init();
		$this->social()->init();
		$this->transfer()->init();
		$this->migrator()->init();
		$this->ajax()->init();
		$this->privacy()->init();

		if ( $this->admin ) {
			$this->admin->init();
		}

		/**
		 * Fires once Usercraft has loaded all of its services.
		 *
		 * Add-ons should hook here (or on `usercraft_addons`) instead of
		 * calling plugin internals directly during `plugins_loaded`.
		 *
		 * @param Plugin $plugin Usercraft plugin instance.
		 */
		do_action( 'usercraft_init', $this );
	}

	/* ---------------------------------------------------------------------
	 * Service locator
	 * ------------------------------------------------------------------ */

	/**
	 * Get (and memoize) a service instance.
	 *
	 * @param string $name Service key.
	 * @param string $class Class name.
	 * @return object
	 */
	private function service( $name, $class ) {
		if ( ! isset( $this->services[ $name ] ) ) {
			/**
			 * Replace a core service with the one an add-on brings.
			 *
			 * The core keeps a small stand-in for every feature that now ships
			 * as an add-on: it answers nothing and draws nothing. An add-on
			 * returns its own implementation here and the whole plugin — the
			 * templates, the forms, the AJAX endpoints — starts using it, with
			 * no core file touched.
			 *
			 * @param object|null $service Implementation offered by an add-on.
			 * @param string      $class   Class the core would have built.
			 */
			$provided = apply_filters( "usercraft_service_{$name}", null, $class );

			$this->services[ $name ] = $provided ? $provided : new $class();
		}

		return $this->services[ $name ];
	}

	/** @return Config */
	public function config() {
		return $this->service( 'config', Config::class );
	}

	/** @return Options */
	public function options() {
		return $this->service( 'options', Options::class );
	}

	/** @return Roles */
	public function roles() {
		return $this->service( 'roles', Roles::class );
	}

	/** @return CPT */
	public function cpt() {
		return $this->service( 'cpt', CPT::class );
	}

	/** @return Builtin */
	public function builtin() {
		return $this->service( 'builtin', Builtin::class );
	}

	/** @return Fields */
	public function fields() {
		return $this->service( 'fields', Fields::class );
	}

	/** @return Forms */
	public function forms() {
		return $this->service( 'forms', Forms::class );
	}

	/** @return Form */
	public function form() {
		return $this->service( 'form', Form::class );
	}

	/** @return Directory */
	public function directory() {
		return $this->service( 'directory', Directory::class );
	}

	/** @return Template */
	public function template() {
		return $this->service( 'template', Template::class );
	}

	/** @return Shortcodes */
	public function shortcodes() {
		return $this->service( 'shortcodes', Shortcodes::class );
	}

	/** @return User */
	public function user() {
		return $this->service( 'user', User::class );
	}

	/** @return Auth */
	public function auth() {
		return $this->service( 'auth', Auth::class );
	}

	/** @return Account */
	public function account() {
		return $this->service( 'account', Account::class );
	}

	/** @return Profile */
	public function profile() {
		return $this->service( 'profile', Profile::class );
	}

	/** @return Submission */
	public function submission() {
		return $this->service( 'submission', Submission::class );
	}

	/** @return Requests */
	public function requests() {
		return $this->service( 'requests', Requests::class );
	}

	/** @return Uploader */
	public function uploader() {
		return $this->service( 'uploader', Uploader::class );
	}

	/** @return Mail */
	public function mail() {
		return $this->service( 'mail', Mail::class );
	}

	/** @return Access */
	public function access() {
		return $this->service( 'access', Access::class );
	}

	/** @return Menus */
	public function menus() {
		return $this->service( 'menus', Menus::class );
	}

	/** @return Ajax */
	public function ajax() {
		return $this->service( 'ajax', Ajax::class );
	}

	/** @return Setup */
	public function setup() {
		return $this->service( 'setup', Setup::class );
	}

	/** @return Pages */
	public function pages() {
		return $this->service( 'pages', Pages::class );
	}

	/** @return Assets */
	public function assets() {
		return $this->service( 'assets', Assets::class );
	}

	/** @return Themes */
	public function themes() {
		return $this->service( 'themes', Themes::class );
	}

	/** @return Edd */
	public function edd() {
		return $this->service( 'edd', Edd::class );
	}

	/** @return Recipe */
	public function recipe() {
		return $this->service( 'recipe', Recipe::class );
	}

	/** @return Bookmarks */
	public function bookmarks() {
		return $this->service( 'bookmarks', Bookmarks::class );
	}

	/** @return Rating */
	public function rating() {
		return $this->service( 'rating', Rating::class );
	}

	/** @return Trophies */
	public function trophies() {
		return $this->service( 'trophies', Trophies::class );
	}

	/** @return Presence */
	public function presence() {
		return $this->service( 'presence', Presence::class );
	}

	/** @return Blocks */
	public function blocks() {
		return $this->service( 'blocks', Blocks::class );
	}

	/** @return Verification */
	public function verification() {
		return $this->service( 'verification', Verification::class );
	}

	/** @return Captcha */
	public function captcha() {
		return $this->service( 'captcha', Captcha::class );
	}

	/** @return Social */
	public function social() {
		return $this->service( 'social', Social::class );
	}

	/** @return Social_Links */
	public function social_links() {
		return $this->service( 'social_links', Social_Links::class );
	}

	/** @return Transfer */
	public function transfer() {
		return $this->service( 'transfer', Transfer::class );
	}

	/** @return Migrator */
	public function migrator() {
		return $this->service( 'migrator', Migrator::class );
	}

	/** @return Privacy */
	public function privacy() {
		return $this->service( 'privacy', Privacy::class );
	}

	/** @return I18n */
	public function i18n() {
		return $this->service( 'i18n', I18n::class );
	}

	/** @return Addon_Manager */
	public function addons() {
		return $this->service( 'addons', Addon_Manager::class );
	}

	/* ---------------------------------------------------------------------
	 * Lifecycle
	 * ------------------------------------------------------------------ */

	/**
	 * Activation routine.
	 *
	 * @return void
	 */
	public function activate() {
		require_once USERCRAFT_DIR . 'src/functions.php';

		// Add-ons boot first: activation installs the forms, and a form that
		// belongs to an add-on (the recipe form) is only installed when that
		// add-on is there to read what it stores.
		$this->addons()->init();

		$this->setup()->install();
		$this->roles()->install();

		// Background work is scheduled once here, not on every request:
		// a plan upgrade keeps the event, a fresh install gets one.
		if ( ! wp_next_scheduled( 'usercraft_cron' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'usercraft_cron' );
		}

		// The owner lands on the dashboard that says what to do next, not on
		// the Plugins list with no idea whether anything happened. The flag is
		// read once by Admin::maybe_activation_redirect().
		set_transient( 'usercraft_activated', 1, 5 * MINUTE_IN_SECONDS );

		flush_rewrite_rules();
	}

	/**
	 * Deactivation routine. Data is preserved; only cron/rewrite state is reset.
	 *
	 * @return void
	 */
	public function deactivate() {
		wp_clear_scheduled_hook( 'usercraft_cron' );
		wp_clear_scheduled_hook( 'usercraft_verification_cleanup' );
		flush_rewrite_rules();
	}

	/**
	 * Absolute path helper.
	 *
	 * @param string $relative Relative path inside the plugin.
	 * @return string
	 */
	public function path( $relative = '' ) {
		return USERCRAFT_DIR . ltrim( $relative, '/' );
	}

	/**
	 * URL helper.
	 *
	 * @param string $relative Relative path inside the plugin.
	 * @return string
	 */
	public function url( $relative = '' ) {
		return USERCRAFT_URL . ltrim( $relative, '/' );
	}
}
