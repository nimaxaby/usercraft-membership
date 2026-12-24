<?php
declare(strict_types=1);

/**
 * Add-on discovery, registration and lifecycle.
 *
 * Three ways to ship an add-on:
 *  1. Drop a folder in `wp-content/usercraft-addons/{slug}/` containing
 *     `addon.php` (or any PHP file with an `Usercraft Addon:` header).
 *  2. Ship a normal WordPress plugin that calls `usercraft_register_addon()`.
 *  3. Register programmatically on the `usercraft_addons` action.
 *
 * @package Usercraft
 */

namespace Usercraft;

use Usercraft\Addon\Addon;

defined( 'ABSPATH' ) || exit;

/**
 * Class Addon_Manager.
 */
class Addon_Manager {

	/**
	 * Registered add-ons keyed by slug.
	 *
	 * @var array<string,Addon>
	 */
	private $addons = array();

	/**
	 * Slugs that have been booted.
	 *
	 * @var array<string,bool>
	 */
	private $booted = array();

	/**
	 * Whether discovery has run.
	 *
	 * @var bool
	 */
	private $discovered = false;

	/**
	 * Add-on folders that have already been read, keyed by folder name.
	 *
	 * An add-on installed in the drop-in directory wins over the copy that
	 * ships beside the core sources: the site updates an add-on by dropping
	 * its folder in, and the older copy is then never loaded.
	 *
	 * @var array<string,bool>
	 */
	private $loaded = array();

	/**
	 * Directory that holds drop-in add-ons.
	 *
	 * @return string
	 */
	public function directory() {
		/**
		 * Filter the drop-in add-on directory.
		 *
		 * @param string $dir Absolute path.
		 */
		return apply_filters( 'usercraft_addons_directory', WP_CONTENT_DIR . '/usercraft-addons' );
	}

	/**
	 * Directory that holds the add-ons shipped beside the core sources.
	 *
	 * The release package leaves `addons/` out: a site installs each add-on
	 * on its own, either as a folder in the drop-in directory or as a normal
	 * plugin. Running from the repository (and the test rig) keeps them here,
	 * so the whole set is available without a second install step.
	 *
	 * @return string
	 */
	public function bundled_directory() {
		/**
		 * Filter the directory that holds the add-ons built beside the core.
		 *
		 * Off by default: a released core carries no `addons/` folder, and a
		 * site installs each add-on on its own. A development checkout turns
		 * it on with `add_filter( 'usercraft_bundled_addons_directory', ... )`
		 * or by installing the folders the way a site does.
		 *
		 * @param string $dir Absolute path.
		 */
		return (string) apply_filters( 'usercraft_bundled_addons_directory', '' );
	}

	/**
	 * Packages this release knows about, installed here or not.
	 *
	 * A released core carries no add-on folder, so without this list the
	 * Add-ons screen would only ever show what a site already installed and
	 * would say nothing about the packages it could still install. The copy
	 * matches each package's own header; once a package is installed its
	 * metadata wins, because the site may be running a newer copy.
	 *
	 * A site sells its packages from one shop by filtering this list and
	 * filling in `purchase`.
	 *
	 * @return array<string,array<string,string>>
	 */
	public function catalog() {
		$catalog = array(
			'bookmarks'    => array(
				'name'        => 'UserCraft — Bookmarks',
				'description' => 'Let members save posts and recipes for later, with a button on the post, a list in the account area and an optional tab on the profile.',
				'intro'       => 'Gives members a “save for later” button on posts and recipes, a list of what they saved in the account area, and — if you want one — a tab on their profile.',
				'purchase'    => '',
			),
			'captcha'      => array(
				'name'        => 'UserCraft — Captcha',
				'description' => 'reCAPTCHA v2 and v3, Cloudflare Turnstile or hCaptcha on the registration, sign-in, lost-password and submission forms.',
				'intro'       => 'Stops the forms being used by bots: pick one service, paste its two keys, and each kind of form is switched on its own. A service that cannot be reached lets the form through, so an outage never locks your own members out.',
				'purchase'    => '',
			),
			'presence'     => array(
				'name'        => 'UserCraft — Online status',
				'description' => 'Shows signed-in members whether another member is online on profiles and member cards, with a per-member opt-out.',
				'intro'       => 'Tells a signed-in member whether somebody is around right now: a dot and a word on profiles and member cards, a window you set, and a switch every member finds under Account → Privacy.',
				'purchase'    => '',
			),
			'ratings'      => array(
				'name'        => 'UserCraft — Ratings and trophies',
				'description' => 'One-to-five star ratings on posts and on members, the averages they produce, and trophies a member earns or the site owner hands over.',
				'intro'       => 'Lets members give one to five stars to a post and to each other, shows the average and the number of votes wherever it belongs, and hands out trophies for the first post, the tenth, a quick answer, or by your own hand.',
				'purchase'    => '',
			),
			'recipes'      => array(
				'name'        => 'UserCraft — Recipes',
				'description' => 'Front-end recipe submissions written as real WP Recipe Maker recipes: ingredients, steps, times, courses, cuisines and keywords, without a second editor.',
				'intro'       => 'Members submit a complete recipe from the front end and it is stored as a real WP Recipe Maker recipe — ingredients, numbered steps, times, courses and cuisines — so it opens in that editor like one made there.',
				'purchase'    => '',
			),
			'social-links' => array(
				'name'        => 'UserCraft — Social links',
				'description' => 'Social network links on member profiles: choose the offered networks, and a handle typed by a member becomes a full address and a chip under their name.',
				'intro'       => 'Members add their own networks to the profile, typing a handle rather than a full address; only the networks you tick are offered, and the chips sit under the name.',
				'purchase'    => '',
			),
			'social-login' => array(
				'name'        => 'UserCraft — Social sign-in',
				'description' => 'Sign in and register with Google, Facebook, GitHub or Telegram, with your own application credentials and optional account creation.',
				'intro'       => 'One click on Google, Facebook, GitHub or Telegram instead of a password: each provider uses your own application keys, and a new account is created only if you allow it.',
				'purchase'    => '',
			),
			'submission'   => array(
				'name'        => 'UserCraft — Front-end submissions',
				'description' => 'Front-end publishing with review: members submit posts, keep them in My Posts, edit them and ask for a deletion, and the site owner approves what goes live.',
				'intro'       => 'Members write a post on the front end and it waits for your review under their own name. They can come back to edit it, ask for a change to a published post or ask for its deletion, and every one of those requests waits for your decision.',
				'purchase'    => '',
			),
			'verification' => array(
				'name'        => 'UserCraft — Verification',
				'description' => 'Blue-check verification: a member requests it, the site owner approves or rejects it, and an approved member carries the check.',
				'intro'       => 'A member asks for the blue check with a message and documents, you decide it from one queue, and an approved member carries the check. Verified profiles can be made to wait for your approval before a change goes live.',
				'purchase'    => '',
			),
			'edd'          => array(
				'name'        => 'UserCraft — Easy Digital Downloads',
				'description' => 'Full integration with Easy Digital Downloads: adds Orders, Downloads, Subscriptions and Discounts tabs to the UserCraft user account area.',
				'intro'       => 'Brings your member’s Easy Digital Downloads purchase history, digital file downloads, active recurring subscriptions and discount coupons straight into their UserCraft account portal.',
				'purchase'    => '',
			),
			'support'      => array(
				'name'        => 'UserCraft — Support & Tickets',
				'description' => 'A dedicated ticketing system for UserCraft: members open support tickets from their account, staff reply from the dashboard, with EDD purchases, licences and secure attachments.',
				'intro'       => 'Members open a ticket from the Support tab in their account, staff answer from Tickets in the dashboard with categories, priorities, internal notes and secure attachments, and email tells both sides when an answer arrives.',
				'purchase'    => '',
			),
			'woocommerce'  => array(
				'name'        => 'UserCraft — WooCommerce',
				'description' => 'Shows WooCommerce orders, downloads, addresses, payment methods and subscriptions as tabs in the Usercraft account area. Compatibility only: it does not change WooCommerce behaviour.',
				'intro'       => 'Reads WooCommerce orders, digital downloads, saved addresses, saved payment methods and subscriptions and shows them in the Usercraft account panel, each in its own tab that can be switched on or off. WooCommerce itself is left untouched.',
				'purchase'    => '',
			),
			'sms'          => array(
				'name'        => 'UserCraft — SMS',
				'description' => 'Verifies a member’s mobile number with a one-time code on registration and profile forms, and sends account notifications through an Iranian SMS panel (FarazSMS, Kavenegar or SMS.ir).',
				'intro'       => 'Adds a mobile field and a one-time code to the registration and profile forms, verifies the number with the SMS panel you choose, and texts the member when their account is created, approved, activated, deactivated or rejected, or when their password changes. Nothing is added to the forms until a panel key is saved.',
				'purchase'    => '',
			),
		);

		/**
		 * Filter the packages the Add-ons screen introduces.
		 *
		 * Lets a shop add its own packages to the list, change the copy, or fill
		 * in `purchase` so the card carries a way to buy the package before it is
		 * installed. A package's own metadata replaces this copy once installed.
		 *
		 * @param array<string,array<string,string>> $catalog Packages keyed by slug.
		 */
		return (array) apply_filters( 'usercraft_addon_catalog', $catalog );
	}

	/**
	 * Discover and boot add-ons.
	 *
	 * @return void
	 */
	public function init() {
		$this->discover();

		/**
		 * Fires so code can register add-ons.
		 *
		 * @param Addon_Manager $manager Add-on manager.
		 */
		do_action( 'usercraft_addons', $this );

		foreach ( array_keys( $this->addons ) as $slug ) {
			$this->boot( $slug );
		}
	}

	/**
	 * Load add-on files from the add-on directory and active plugins.
	 *
	 * @return void
	 */
	private function discover() {
		if ( $this->discovered ) {
			return;
		}
		$this->discovered = true;

		// The drop-in directory first, then the add-ons shipped beside the core
		// sources: a folder a site installed therefore takes the place of the
		// bundled copy of the same name, which is how an add-on is updated on
		// its own.
		$this->load_directory( (string) $this->directory() );
		$this->load_directory( $this->bundled_directory() );

		// Add-on plugins that were loaded before Usercraft bootstrapped.
		foreach ( $this->addon_plugins() as $plugin_file ) {
			if ( ! $this->has_header( $plugin_file ) ) {
				continue;
			}
			require_once $plugin_file;
		}
	}

	/**
	 * Read one directory of add-on folders (or single files).
	 *
	 * @param string $dir Absolute path.
	 * @return void
	 */
	private function load_directory( $dir ) {
		if ( ! $dir || ! is_dir( $dir ) ) {
			return;
		}

		$entries = glob( trailingslashit( $dir ) . '*', GLOB_ONLYDIR );
		$entries = $entries ? $entries : array();

		foreach ( $entries as $entry ) {
			$name = basename( $entry );

			if ( isset( $this->loaded[ $name ] ) ) {
				continue;
			}

			$candidate = $entry . '/addon.php';

			if ( ! is_readable( $candidate ) ) {
				$found     = glob( $entry . '/*.php' );
				$found     = $found ? $found : array();
				$candidate = '';

				foreach ( $found as $file ) {
					if ( $this->has_header( $file ) ) {
						$candidate = $file;
						break;
					}
				}
			}

			if ( $candidate && is_readable( $candidate ) ) {
				$this->loaded[ $name ] = true;
				require_once $candidate;
			}
		}

		$files = glob( trailingslashit( $dir ) . '*.php' );
		$files = $files ? $files : array();

		foreach ( $files as $file ) {
			$name = basename( $file );

			if ( isset( $this->loaded[ $name ] ) || ! $this->has_header( $file ) ) {
				continue;
			}

			$this->loaded[ $name ] = true;
			require_once $file;
		}
	}

	/**
	 * Active plugins declaring the `Usercraft Addon:` header.
	 *
	 * @return array
	 */
	private function addon_plugins() {
		$active = (array) get_option( 'active_plugins', array() );

		// On Multisite an add-on can be network activated, where it is not part
		// of the per-site option.
		if ( is_multisite() ) {
			$sitewide = (array) get_site_option( 'active_sitewide_plugins', array() );
			$active   = array_merge( $active, array_keys( $sitewide ) );
		}

		$out = array();

		foreach ( array_unique( $active ) as $plugin ) {
			$file = WP_PLUGIN_DIR . '/' . $plugin;
			if ( is_readable( $file ) ) {
				$out[] = $file;
			}
		}

		/**
		 * Filter the list of add-on plugin files.
		 *
		 * @param array $out Absolute plugin file paths.
		 */
		return apply_filters( 'usercraft_addon_plugin_files', $out );
	}

	/**
	 * Does a file declare the add-on header?
	 *
	 * @param string $file Absolute path.
	 * @return bool
	 */
	private function has_header( $file ) {
		$data = $this->read_header( $file );
		return ! empty( $data['Usercraft Addon'] ) && in_array( strtolower( $data['Usercraft Addon'] ), array( 'yes', 'true', '1' ), true );
	}

	/**
	 * Parse the plugin-style header of a file.
	 *
	 * @param string $file Absolute path.
	 * @return array
	 */
	public function read_header( $file ) {
		if ( ! is_readable( $file ) ) {
			return array();
		}

		// Only the header block is read: the rest of the file is not needed,
		// and a bounded read keeps the scan cheap on every request.
		$contents = (string) file_get_contents( $file, false, null, 0, 8192 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file, bounded and read once.

		if ( '' === $contents ) {
			return array();
		}

		$headers = array(
			'Name'            => 'Plugin Name',
			'Version'         => 'Version',
			'Author'          => 'Author',
			'Description'     => 'Description',
			'Usercraft Addon' => 'Usercraft Addon',
			'Requires'        => 'Requires UserCraft',
		);

		$out = array();
		foreach ( $headers as $key => $label ) {
			if ( preg_match( '/^[ \t\/*#@]*' . preg_quote( $label, '/' ) . ':(.*)$/mi', $contents, $match ) && $match[1] ) {
				$out[ $key ] = trim( preg_replace( '/\s*(?:\*\/|\?>).*/', '', $match[1] ) );
			}
		}

		return $out;
	}

	/**
	 * Register an add-on.
	 *
	 * @param Addon $addon Add-on instance.
	 * @return bool
	 */
	public function register( $addon ) {
		if ( ! $addon instanceof Addon ) {
			return false;
		}

		$slug = $addon->slug ? $addon->slug : 'addon-' . count( $this->addons );

		/**
		 * Filter an add-on before it is registered.
		 *
		 * @param Addon  $addon Add-on.
		 * @param string $slug  Slug.
		 */
		$addon = apply_filters( 'usercraft_register_addon', $addon, $slug );

		if ( ! $addon instanceof Addon ) {
			return false;
		}

		$this->addons[ $slug ] = $addon;

		// Late registration (after discovery) boots immediately.
		if ( $this->discovered ) {
			$this->boot( $slug );
		}

		return true;
	}

	/**
	 * Boot a registered add-on.
	 *
	 * @param string $slug Add-on slug.
	 * @return void
	 */
	public function boot( $slug ) {
		if ( empty( $this->addons[ $slug ] ) || ! empty( $this->booted[ $slug ] ) ) {
			return;
		}

		$addon = $this->addons[ $slug ];
		$check = $addon->check_requirements();

		if ( is_wp_error( $check ) ) {
			$addon->set_error( $check->get_error_message() );
			return;
		}

		$this->booted[ $slug ] = true;

		$addon->register_templates();
		$addon->init();

		/**
		 * Fires once an add-on has been booted.
		 *
		 * @param Addon $addon Add-on instance.
		 */
		do_action( 'usercraft_addon_booted', $addon );
	}

	/**
	 * All registered add-ons.
	 *
	 * @return array<string,Addon>
	 */
	public function all() {
		return $this->addons;
	}

	/**
	 * Get one add-on.
	 *
	 * @param string $slug Slug.
	 * @return Addon|null
	 */
	public function get( $slug ) {
		return isset( $this->addons[ $slug ] ) ? $this->addons[ $slug ] : null;
	}

	/**
	 * Is an add-on registered and booted?
	 *
	 * @param string $slug Slug.
	 * @return bool
	 */
	public function is_active( $slug ) {
		return ! empty( $this->booted[ $slug ] );
	}

	/**
	 * Count of registered add-ons.
	 *
	 * @return int
	 */
	public function count() {
		return count( $this->addons );
	}

	/**
	 * Add-ons that failed their requirements.
	 *
	 * @return array<string,string>
	 */
	public function errors() {
		$errors = array();
		foreach ( $this->addons as $slug => $addon ) {
			if ( $addon->get_error() ) {
				$errors[ $slug ] = $addon->get_error();
			}
		}
		return $errors;
	}

	/**
	 * Settings field definitions of all add-ons.
	 *
	 * @return array<string,array>
	 */
	public function settings_fields() {
		$out = array();
		foreach ( $this->addons as $slug => $addon ) {
			$fields = $addon->settings();
			if ( $fields ) {
				$out[ $slug ] = $fields;
			}
		}
		return $out;
	}
}
