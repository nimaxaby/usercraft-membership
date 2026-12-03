<?php
declare(strict_types=1);

/**
 * The core's stand-in for the Social sign-in add-on.
 *
 * Signing in with Google, Facebook, GitHub or Telegram — the buttons on the two
 * forms, the OAuth endpoints, the credentials screen and the account that is
 * resolved from a provider's answer — ships as the `usercraft-social-login`
 * add-on. This class keeps the plugin working without it: no button is drawn,
 * no endpoint answers and every provider is unknown.
 *
 * The add-on replaces this class through the `usercraft_service_social` filter,
 * so `Usercraft()->social()` keeps answering the same calls either way and no
 * core file has to know whether the add-on is installed.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Social.
 */
class Social {

	/**
	 * No hooks: the add-on draws its own buttons and handles its own endpoints.
	 *
	 * @return void
	 */
	public function init() {}

	/**
	 * Add a notice about a provider to a map of notices.
	 *
	 * @param array $map Notices.
	 * @return array
	 */
	public function notices( $map ) {
		return $map;
	}

	/**
	 * Sign-in providers available on this site.
	 *
	 * @return array<string,array>
	 */
	public function providers() {
		return array();
	}

	/**
	 * Is social login enabled at all?
	 *
	 * @return bool
	 */
	public function enabled() {
		return false;
	}

	/**
	 * Enabled provider slugs.
	 *
	 * @return array<int,string>
	 */
	public function enabled_providers() {
		return array();
	}

	/**
	 * One credential of a provider.
	 *
	 * @param string $provider Provider slug.
	 * @param string $field    Field name.
	 * @return string
	 */
	public function credential( $provider, $field ) {
		return '';
	}

	/**
	 * Is a provider ready to sign somebody in?
	 *
	 * @param string $provider Provider slug.
	 * @return bool
	 */
	public function is_configured( $provider ) {
		return false;
	}

	/**
	 * The address a provider sends the member back to.
	 *
	 * @param string $provider Provider slug.
	 * @return string
	 */
	public function redirect_uri( $provider ) {
		return '';
	}

	/**
	 * Draw the sign-in buttons under a form.
	 *
	 * @return void
	 */
	public function buttons() {}

	/**
	 * Where a provider's sign-in starts.
	 *
	 * @param string $provider Provider slug.
	 * @return string
	 */
	public function start_url( $provider ) {
		return '';
	}

	/**
	 * Start a provider's sign-in.
	 *
	 * @return void
	 */
	public function start() {}

	/**
	 * Handle a provider's answer.
	 *
	 * @return void
	 */
	public function callback() {}
}
