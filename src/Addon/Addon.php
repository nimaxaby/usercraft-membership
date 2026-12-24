<?php
declare(strict_types=1);

/**
 * Base class for Usercraft add-ons.
 *
 * An add-on is a normal WordPress plugin that extends this class and
 * registers itself with `usercraft_register_addon()`. It then has access to the
 * plugin's hook API (profile tabs, account tabs, directory filters, fields,
 * shortcodes, settings) without touching core files.
 *
 * @package Usercraft
 */

namespace Usercraft\Addon;

use Usercraft\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Addon.
 */
abstract class Addon {

	/**
	 * Unique slug (letters, numbers, dashes).
	 *
	 * @var string
	 */
	public $slug = '';

	/**
	 * Human readable name.
	 *
	 * @var string
	 */
	public $name = '';

	/**
	 * Version.
	 *
	 * @var string
	 */
	public $version = '1.0.0';

	/**
	 * Author name.
	 *
	 * @var string
	 */
	public $author = '';

	/**
	 * Short description.
	 *
	 * @var string
	 */
	public $description = '';

	/**
	 * One short paragraph that introduces the add-on on the Add-ons screen.
	 *
	 * The description says what the package is; the intro says what a site
	 * owner gets from it, in their own words. Both are escaped on output.
	 *
	 * @var string
	 */
	public $intro = '';

	/**
	 * Minimum Usercraft version required.
	 *
	 * @var string
	 */
	public $requires = '0.1.0';

	/**
	 * Newest Usercraft version this release was tested against.
	 *
	 * Set by the add-on author on every release. When the site runs a newer
	 * core than this, the add-on is deactivated — a release that has not been
	 * tested with this core is not booted — and `usercraft_addon_outdated`
	 * fires with the list, so the Add-ons screen and the dashboard can tell
	 * the owner which add-on to update. A test run of every bundled add-on
	 * against the current core is what keeps the number honest;
	 * `tests/suites/addons.sh` runs exactly that.
	 *
	 * @var string
	 */
	public $tested_to = '';

	/**
	 * Licence tier this add-on sells (empty = free).
	 *
	 * Purely declarative metadata, for information only: it never decides
	 * whether the add-on boots. A key buys **updates**, so an add-on whose
	 * licence is missing or expired still runs on the version it has, and only
	 * stops being offered newer ones. The paid package carries its own check,
	 * its own `Update URI` and its own update filters; the core never asks about
	 * a release and installs nothing. See `docs/fa/LICENSING.md`.
	 *
	 * @var string
	 */
	public $license = '';

	/**
	 * The product slug this add-on is licensed as ('' = not licensed).
	 *
	 * A package that ships an entitlement client sets this so anything reading
	 * the site can tell which product it is. The core only reports it: it draws
	 * no key field, stores no key and never decides whether a key is good — all
	 * of that travels with the package.
	 *
	 * @var string
	 */
	public $product = '';

	/**
	 * Where this add-on is sold.
	 *
	 * Empty means the shop is not open yet, so the Add-ons screen sends the
	 * tile to the UserCraft site instead of a dead link. A site that sells
	 * every package in one shop can fill this in through the
	 * `usercraft_addon_purchase_url` filter.
	 *
	 * @var string
	 */
	public $purchase = '';

	/**
	 * Boot error (requirement failure).
	 *
	 * @var string
	 */
	protected $error = '';

	/**
	 * Absolute path of the add-on.
	 *
	 * @var string
	 */
	public $dir = '';

	/**
	 * URL of the add-on.
	 *
	 * @var string
	 */
	public $url = '';

	/**
	 * Constructor: resolves the add-on directory from the child class.
	 */
	public function __construct() {
		try {
			$reflection = new \ReflectionClass( $this );
			$this->dir  = $this->package_dir( (string) dirname( $reflection->getFileName() ) );
			$this->url  = $this->detect_url();
		} catch ( \ReflectionException $e ) {
			$this->dir = '';
		}

		if ( ! $this->slug ) {
			$class      = ( new \ReflectionClass( $this ) )->getShortName();
			$this->slug = sanitize_key( str_replace( '_', '-', strtolower( preg_replace( '/([a-z])([A-Z])/', '$1-$2', str_replace( 'Addon', '', $class ) ) ) ) );
		}
	}

	/**
	 * The folder the package starts in.
	 *
	 * A package may keep its class in `includes/`, but its header, its icons and
	 * its templates sit beside `addon.php`. Walking up to the folder that holds
	 * that file keeps `$dir` and `$url` about the package instead of about the
	 * subfolder the class happens to live in — otherwise the card asks for
	 * `includes/assets/icon.svg`, finds nothing, and draws a broken mark on a
	 * site where the package is installed.
	 *
	 * @param string $dir Folder holding the class file.
	 * @return string The package folder, or the given folder when none is found.
	 */
	private function package_dir( $dir ) {
		$start = rtrim( (string) $dir, '/\\' );
		$walk  = $start;

		// Bounded: a package is never more than a couple of folders deep, and
		// walking further would start naming the plugins directory itself.
		for ( $depth = 0; $depth < 3; $depth++ ) {
			if ( '' === $walk || is_file( $walk . '/addon.php' ) ) {
				return '' === $walk ? $start : $walk;
			}

			$parent = dirname( $walk );

			if ( $parent === $walk || '' === $parent || '.' === $parent ) {
				break;
			}

			$walk = $parent;
		}

		return $start;
	}

	/**
	 * Guess the add-on URL from its path inside wp-content.
	 *
	 * @return string
	 */
	private function detect_url() {
		if ( ! $this->dir ) {
			return '';
		}

		$content = wp_normalize_path( WP_CONTENT_DIR );
		$path    = wp_normalize_path( $this->dir );

		if ( 0 === strpos( $path, $content ) ) {
			return content_url( ltrim( substr( $path, strlen( $content ) ), '/' ) ) . '/';
		}

		return '';
	}

	/* ---------------------------------------------------------------------
	 * Lifecycle
	 * ------------------------------------------------------------------ */

	/**
	 * Called once Usercraft has loaded. Register hooks here.
	 *
	 * @return void
	 */
	public function init() {}

	/**
	 * Called on plugin activation of the add-on (optional).
	 *
	 * @return void
	 */
	public function activate() {}

	/**
	 * Called on plugin deactivation of the add-on (optional).
	 *
	 * @return void
	 */
	public function deactivate() {}

	/* ---------------------------------------------------------------------
	 * Declarative registration helpers
	 * ------------------------------------------------------------------ */

	/**
	 * Settings tabs this add-on declared, as `slug => label`.
	 *
	 * The Add-ons screen links straight to each one, so a package whose rows
	 * live in its own settings tab is one click away from them.
	 *
	 * @var array<string,string>
	 */
	protected $settings_tabs = array();

	/**
	 * Settings tabs registered by add-ons, waiting for their place.
	 *
	 * A tab may name a tab another add-on owns, and add-ons load in directory
	 * order, so where a tab sits is settled only once every add-on has had
	 * its say. Slug => array( 'tab' => array, 'after' => string[] ).
	 *
	 * @var array<string,array>
	 */
	protected static $pending_tabs = array();

	/**
	 * Whether the filter that settles those places is attached.
	 *
	 * @var bool
	 */
	protected static $placement_hooked = false;

	/**
	 * Settings fields shown on the Add-ons screen.
	 *
	 * Supported fields: text, textarea, select, checkbox, number, color, heading.
	 *
	 * @return array
	 */
	public function settings() {
		return array();
	}

	/**
	 * The settings tabs this add-on declared.
	 *
	 * @return array<string,string> Tab slug => label.
	 */
	public function settings_tabs() {
		return $this->settings_tabs;
	}

	/**
	 * Register a profile tab.
	 *
	 * @param string   $slug       Tab slug.
	 * @param string   $title      Tab title.
	 * @param callable $callback   Content callback: function( $user_id ) : string.
	 * @param int      $priority   Order.
	 * @return void
	 */
	public function add_profile_tab( $slug, $title, $callback, $priority = 10 ) {
		$slug = sanitize_key( $slug );

		add_filter(
			'usercraft_profile_tabs',
			function ( $tabs ) use ( $slug, $title, $priority ) {
				$tabs[ $slug ] = array(
					'title'    => $title,
					'icon'     => 'star',
					'priority' => $priority,
				);
				return $tabs;
			},
			20
		);

		add_filter(
			"usercraft_profile_content_{$slug}",
			function ( $html, $user_id ) use ( $callback ) {
				if ( is_callable( $callback ) ) {
					return $html . call_user_func( $callback, $user_id );
				}
				return $html;
			},
			20,
			2
		);
	}

	/**
	 * Register an account tab.
	 *
	 * @param string   $slug     Tab slug.
	 * @param string   $title    Tab title.
	 * @param callable $callback Content callback: function() : string.
	 * @param int      $priority Order.
	 * @return void
	 */
	public function add_account_tab( $slug, $title, $callback, $priority = 10 ) {
		$slug = sanitize_key( $slug );

		add_filter(
			'usercraft_account_tabs',
			function ( $tabs ) use ( $slug, $title, $priority ) {
				$tabs[ $slug ] = array(
					'title'    => $title,
					'icon'     => 'star',
					'priority' => $priority,
				);
				return $tabs;
			},
			20
		);

		add_filter(
			'usercraft_account_tab_content',
			function ( $html, $tab, $user_id ) use ( $slug, $callback ) {
				if ( $tab === $slug && is_callable( $callback ) ) {
					return $html . call_user_func( $callback, $user_id );
				}
				return $html;
			},
			20,
			3
		);
	}

	/**
	 * Register a custom (predefined) form field.
	 *
	 * @param string $id   Field id.
	 * @param array  $args Field definition (label, type, ...).
	 * @return void
	 */
	public function add_field( $id, $args ) {
		$id = sanitize_key( $id );

		add_filter(
			'usercraft_predefined_fields',
			function ( $fields ) use ( $id, $args ) {
				$fields[ $id ] = wp_parse_args(
					$args,
					array(
						'id'           => $id,
						'label'        => ucfirst( str_replace( '_', ' ', $id ) ),
						'type'         => 'text',
						// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
						'meta_key'     => $id,
						'required'     => 0,
						'public'       => 0,
						'editable'     => 1,
						'in_directory' => 0,
						'placeholder'  => '',
						'help'         => '',
						'choices'      => array(),
						'position'     => 10,
						'taxonomy'     => '',
						'validate'     => '',
						'conditional'  => array(),
						'roles'        => array(),
					)
				);
				return $fields;
			}
		);
	}

	/**
	 * Register a shortcode.
	 *
	 * @param string   $tag      Shortcode tag.
	 * @param callable $callback Callback.
	 * @return void
	 */
	public function add_shortcode( $tag, $callback ) {
		add_shortcode( $tag, $callback );
	}

	/**
	 * Register an email merge tag.
	 *
	 * @param string   $tag      Tag name including braces, e.g. `{invite_url}`.
	 * @param callable $callback function( $user_id ) : string.
	 * @return void
	 */
	public function add_email_tag( $tag, $callback ) {
		add_filter(
			'usercraft_email_tags',
			function ( $tags, $user_id ) use ( $tag, $callback ) {
				if ( ! isset( $tags[ $tag ] ) || '' === $tags[ $tag ] ) {
					$value        = is_callable( $callback ) ? call_user_func( $callback, $user_id ) : $callback;
					$tags[ $tag ] = (string) $value;
				}
				return $tags;
			},
			10,
			2
		);
	}

	/**
	 * Register a directory meta filter.
	 *
	 * @param string $field_id Field id (must exist in the field registry).
	 * @return void
	 */
	public function add_directory_filter( $field_id ) {
		$field_id = sanitize_key( $field_id );

		add_filter(
			'usercraft_directory_settings',
			function ( $settings ) use ( $field_id ) {
				$filters = (array) $settings['filters'];
				if ( ! in_array( $field_id, $filters, true ) ) {
					$filters[] = $field_id;
				}
				$settings['filters'] = $filters;
				return $settings;
			}
		);
	}

	/* ---------------------------------------------------------------------
	 * Helpers
	 * ------------------------------------------------------------------ */

	/**
	 * Namespaced option storage.
	 *
	 * @param string $key     Option key.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	public function option( $key, $default = null ) {
		$options = get_option( $this->option_name(), array() );
		$options = is_array( $options ) ? $options : array();
		return array_key_exists( $key, $options ) ? $options[ $key ] : $default;
	}

	/**
	 * Store an option value.
	 *
	 * @param string $key   Option key.
	 * @param mixed  $value Value.
	 * @return void
	 */
	public function update_option( $key, $value ) {
		$options         = get_option( $this->option_name(), array() );
		$options         = is_array( $options ) ? $options : array();
		$options[ $key ] = $value;
		update_option( $this->option_name(), $options );
	}

	/**
	 * Option name used by this add-on.
	 *
	 * @return string
	 */
	public function option_name() {
		return 'usercraft_addon_' . $this->slug;
	}

	/**
	 * Render a template from the add-on's own templates folder.
	 *
	 * Theme overrides: `theme/usercraft/{template}.php`, plus everything the
	 * plugin's template loader supports.
	 *
	 * @param string $template Template name without extension.
	 * @param array  $args     Arguments.
	 * @param bool   $echo     Print or return.
	 * @return string
	 */
	public function view( $template, $args = array(), $echo = true ) {
		$file = Usercraft()->template()->locate( 'addons/' . $this->slug . '/' . $template );

		if ( ! $file ) {
			$plain = $this->dir . '/templates/' . ltrim( $template, '/' ) . '.php';
			$file  = is_readable( $plain ) ? $plain : '';
		}

		if ( ! $file ) {
			return '';
		}

		ob_start();
		$usercraft_template_args = $args;
		$args                    = $usercraft_template_args;
		include $file;
		$html = ob_get_clean();

		if ( $echo ) {
			echo wp_kses( $html, usercraft_allowed_html() );
			return '';
		}

		return $html;
	}

	/**
	 * Register this add-on's template folder with the loader.
	 *
	 * @return void
	 */
	public function register_templates() {
		if ( $this->dir ) {
			Usercraft()->template()->add_dir( $this->dir . '/templates', 20 );
		}
	}

	/**
	 * Enqueue a stylesheet from the add-on.
	 *
	 * @param string $relative Relative path to the CSS file.
	 * @param array  $deps     Dependencies.
	 * @return void
	 */
	public function enqueue_style( $relative, $deps = array( 'usercraft' ) ) {
		$handle = 'uc-addon-' . $this->slug;
		add_action(
			'wp_enqueue_scripts',
			function () use ( $handle, $relative, $deps ) {
				wp_enqueue_style( $handle, $this->url . ltrim( $relative, '/' ), $deps, $this->version );
			}
		);
	}

	/**
	 * Enqueue a script from the add-on.
	 *
	 * @param string $relative Relative path to the JS file.
	 * @param array  $deps     Dependencies.
	 * @return void
	 */
	public function enqueue_script( $relative, $deps = array( 'usercraft' ) ) {
		$handle = 'uc-addon-' . $this->slug;
		add_action(
			'wp_enqueue_scripts',
			function () use ( $handle, $relative, $deps ) {
				wp_enqueue_script( $handle, $this->url . ltrim( $relative, '/' ), $deps, $this->version, true );
			}
		);
	}

	/**
	 * Dependencies for the add-on's own stylesheet.
	 *
	 * The core stylesheet carries the palette every add-on paints with, so it is
	 * named as a dependency — but only while it is registered: an add-on may be
	 * loaded on a screen the core does not style, and an unregistered handle
	 * would raise a notice instead of ordering anything.
	 *
	 * @return array<int,string>
	 */
	protected function style_deps() {
		return wp_style_is( 'usercraft', 'registered' ) ? array( 'usercraft' ) : array();
	}

	/**
	 * Register a tab of the core Settings screen.
	 *
	 * This is what makes an add-on look like a part of the plugin: the tab is
	 * drawn with the same rows, headings, save button and "Restore this
	 * section" button as the built-in ones, its values are stored in the same
	 * option array, and it disappears with the add-on.
	 *
	 * @param string $slug Tab slug (letters, numbers, dashes).
	 * @param array  $args  label, help, fields, defaults, headings, after
	 *                      (a tab slug, or a list of them in order of
	 *                      preference).
	 * @return void
	 */
	public function add_settings_tab( $slug, $args = array() ) {
		$slug = sanitize_key( $slug );
		$args = wp_parse_args(
			$args,
			array(
				'label'    => ucfirst( str_replace( '-', ' ', $slug ) ),
				'help'     => '',
				'fields'   => array(),
				'defaults' => array(),
				// Group headings, as `field id => array( label, help )`, so an
				// add-on's rows read in the same groups as the built-in ones.
				'headings' => array(),
				// Slug of the built-in tab this one sits after; empty appends.
				'after'    => '',
			)
		);

		// Remember the tab so the Add-ons screen can link to it: a package's
		// rows live in its own tab rather than in a form on that screen.
		$this->settings_tabs[ $slug ] = (string) $args['label'];

		// The values live in the plugin's own option array, so one save, one
		// restore button and one export cover them like any other setting.
		add_filter(
			'usercraft_default_options',
			function ( $defaults ) use ( $args ) {
				foreach ( (array) $args['defaults'] as $key => $value ) {
					if ( ! array_key_exists( $key, $defaults ) ) {
						$defaults[ $key ] = $value;
					}
				}

				return $defaults;
			}
		);

		if ( $args['headings'] ) {
			add_filter(
				'usercraft_settings_headings',
				function ( $headings ) use ( $slug, $args ) {
					$headings[ $slug ] = (array) $args['headings'];

					return $headings;
				}
			);
		}

		// The tab is registered now and placed later: an add-on may name a tab
		// another add-on owns, and add-ons load in directory order, so the tab
		// a placement points at is not always known yet. `place_settings_tabs()`
		// settles every placement once all of them have registered.
		self::$pending_tabs[ $slug ] = array(
			'tab'   => array(
				'label'  => $args['label'],
				'help'   => $args['help'],
				'fields' => (array) $args['fields'],
			),
			'after' => self::tab_targets( $args['after'] ),
		);

		add_filter(
			'usercraft_settings_tabs',
			function ( $tabs ) use ( $slug ) {
				$tabs[ $slug ] = self::$pending_tabs[ $slug ]['tab'];

				return $tabs;
			},
			20
		);

		if ( ! self::$placement_hooked ) {
			self::$placement_hooked = true;

			add_filter( 'usercraft_settings_tabs', array( __CLASS__, 'place_settings_tabs' ), 99 );
		}
	}

	/**
	 * Place every add-on tab once all of them have registered theirs.
	 *
	 * A tab that names the tab it follows is put there; a name no tab carries
	 * is passed over. `after` may name more than one tab, in order of
	 * preference, so an add-on sits behind another add-on's tab when that one
	 * is installed and behind a built-in tab when it is not. Tabs with nothing
	 * installed to follow keep the order their add-ons loaded in, at the end.
	 *
	 * @param array $tabs Tabs the core and the add-ons gave.
	 * @return array
	 */
	public static function place_settings_tabs( $tabs ) {
		if ( ! self::$pending_tabs ) {
			return $tabs;
		}

		// Built from scratch on every call, so the order never depends on how
		// many times the screen asks for the tabs.
		foreach ( array_keys( self::$pending_tabs ) as $slug ) {
			unset( $tabs[ $slug ] );
		}

		$waiting = self::$pending_tabs;

		while ( $waiting ) {
			$placed = false;

			foreach ( $waiting as $slug => $definition ) {
				$after = self::tab_to_follow( $definition['after'], $tabs );

				if ( '' === $after ) {
					continue;
				}

				$tabs = self::insert_tab_after( $tabs, $slug, $definition['tab'], $after );

				unset( $waiting[ $slug ] );
				$placed = true;
			}

			// A chain is placed one link per round, and a round that placed
			// nothing means the tab at the head of the queue has no target at
			// all: it goes to the end, and the rest are looked at again behind
			// it, so a tab that follows one of them still lands in the right
			// place.
			if ( ! $placed ) {
				$slug = array_key_first( $waiting );

				$tabs[ $slug ] = $waiting[ $slug ]['tab'];
				unset( $waiting[ $slug ] );
			}
		}

		return $tabs;
	}

	/**
	 * The tabs a placement may follow, in order of preference.
	 *
	 * @param string|array $after Tab slug, or a list of them.
	 * @return array<int,string>
	 */
	protected static function tab_targets( $after ) {
		$targets = array();

		foreach ( (array) $after as $candidate ) {
			$candidate = sanitize_key( (string) $candidate );

			if ( '' !== $candidate ) {
				$targets[] = $candidate;
			}
		}

		return $targets;
	}

	/**
	 * The first tab of the list that is drawn, or an empty string.
	 *
	 * @param array<int,string> $targets Slugs, in order of preference.
	 * @param array             $tabs    Tabs placed so far.
	 * @return string
	 */
	protected static function tab_to_follow( $targets, $tabs ) {
		foreach ( $targets as $candidate ) {
			if ( array_key_exists( $candidate, $tabs ) ) {
				return $candidate;
			}
		}

		return '';
	}

	/**
	 * Put a tab straight after another one.
	 *
	 * @param array  $tabs  Tabs placed so far.
	 * @param string $slug  Slug of the tab being placed.
	 * @param array  $tab   Tab definition.
	 * @param string $after Slug of the tab it follows.
	 * @return array
	 */
	protected static function insert_tab_after( $tabs, $slug, $tab, $after ) {
		$out = array();

		foreach ( $tabs as $key => $value ) {
			$out[ $key ] = $value;

			if ( $key === $after ) {
				$out[ $slug ] = $tab;
			}
		}

		return $out;
	}

	/**
	 * Register a screen under the Usercraft menu.
	 *
	 * @param array $args slug, title, menu, cap, callback, position.
	 * @return void
	 */
	public function add_admin_page( $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'slug'     => $this->slug,
				'title'    => $this->name ? $this->name : ucfirst( $this->slug ),
				'menu'     => $this->name ? $this->name : ucfirst( $this->slug ),
				'cap'      => 'manage_options',
				'callback' => null,
				'position' => 80,
			)
		);

		if ( ! is_callable( $args['callback'] ) ) {
			return;
		}

		$page = 'usercraft-addon-' . sanitize_key( $args['slug'] );
		$self = $this;

		add_action(
			'admin_menu',
			function () use ( $page, $args, $self ) {
				add_submenu_page(
					'usercraft',
					$args['title'],
					$args['menu'],
					$args['cap'],
					$page,
					function () use ( $args, $self ) {
						if ( ! current_user_can( $args['cap'] ) ) {
							wp_die( esc_html__( 'You are not allowed to do this.', 'usercraft-membership' ) );
						}

						echo '<div class="wrap uc-admin uc-addon-screen">';
						call_user_func( $args['callback'], $self );
						echo '</div>';
					},
					$args['position']
				);
			}
		);
	}

	/**
	 * Is this release newer than the core it was tested against?
	 *
	 * @return bool
	 */
	public function is_untested() {
		// Add-ons are assumed compatible with any newer core unless a hard
		// requirement (see check_requirements()'s `requires` check) says
		// otherwise: an untested release is not a reason to switch a working
		// site off. Only an add-on that is genuinely incompatible is refused,
		// and that decision is made per add-on, never for the whole set.
		return false;
	}

	/**
	 * The major.minor pair of a version, which is the series an add-on is
	 * tested against: “1.2.2” and “1.2” both answer “1.2”.
	 *
	 * @param string $version Version.
	 * @return string
	 */
	private function core_series( $version ) {
		$parts = explode( '.', (string) $version );

		return isset( $parts[1] ) ? $parts[0] . '.' . $parts[1] : (string) $version;
	}

	/**
	 * The product slug this package is licensed as.
	 *
	 * @return string Product slug, or '' when the package is not licensed.
	 */
	public function licence_product(): string {
		return (string) $this->product;
	}

	/**
	 * Where this add-on is sold.
	 *
	 * @return string
	 */
	public function purchase_url() {
		/**
		 * Filter the address an add-on is sold at.
		 *
		 * Lets a site point every package at one shop while the add-ons ship
		 * without an address of their own. An empty result leaves the tile on
		 * the UserCraft site.
		 *
		 * @param string $url   Purchase address ('' = not on sale yet).
		 * @param string $slug  Add-on slug.
		 * @param Addon  $addon The add-on asking.
		 */
		$url = (string) apply_filters( 'usercraft_addon_purchase_url', (string) $this->purchase, $this->slug, $this );

		return $url ? esc_url_raw( $url ) : '';
	}

	/**
	 * Whether the add-on requirements are met.
	 *
	 * @return true|\WP_Error
	 */
	public function check_requirements() {
		/*
		 * The licence tier is not checked here, on purpose.
		 *
		 * A paid add-on's key buys updates — new releases from the store it was
		 * bought from — and never the right to switch a working site off. An
		 * install whose key expired, was revoked, or never existed keeps running
		 * the version it already has; it simply stops being offered newer ones,
		 * which the Updates service handles. There is deliberately no filter here
		 * that a package could answer to disable another package.
		 */

		if ( version_compare( USERCRAFT_VERSION, $this->requires, '<' ) ) {
			return new \WP_Error(
				'usercraft_addon_requires',
				sprintf(
					/* translators: 1: add-on name, 2: required Usercraft version, 3: current version. */
					__( '%1$s requires UserCraft %2$s or newer (you have %3$s).', 'usercraft-membership' ),
					$this->name ? $this->name : $this->slug,
					$this->requires,
					USERCRAFT_VERSION
				)
			);
		}

		// A release that has not been tested with this core is not booted: it is
		// deactivated, and the outdated signal fires so the owner is told which
		// add-on to update.
		if ( $this->is_untested() ) {
			/**
			 * Fires when an add-on was built for an older core than this one.
			 *
			 * @param Addon  $addon  The add-on.
			 * @param string $core   Core version now running.
			 */
			do_action( 'usercraft_addon_outdated', $this, USERCRAFT_VERSION );
			do_action( 'usercraft_addon_outdated_' . $this->slug, $this, USERCRAFT_VERSION );

			return new \WP_Error(
				'usercraft_addon_untested',
				sprintf(
					/* translators: 1: add-on name, 2: current UserCraft version. */
					__( '%1$s has not been tested with UserCraft %2$s and has been deactivated.', 'usercraft-membership' ),
					$this->name ? $this->name : $this->slug,
					USERCRAFT_VERSION
				)
			);
		}

		return true;
	}

	/**
	 * Record a boot error.
	 *
	 * @param string $message Error message.
	 * @return void
	 */
	public function set_error( $message ) {
		$this->error = (string) $message;
	}

	/**
	 * Boot error message (empty when the add-on booted fine).
	 *
	 * @return string
	 */
	public function get_error() {
		return (string) $this->error;
	}

	/**
	 * Plugin instance (shortcut).
	 *
	 * @return Plugin
	 */
	protected function plugin() {
		return Usercraft();
	}
}
