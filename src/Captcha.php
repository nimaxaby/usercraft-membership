<?php
declare(strict_types=1);

/**
 * The core's stand-in for the Captcha add-on.
 *
 * The captcha itself — reCAPTCHA v2 and v3, Cloudflare Turnstile, hCaptcha,
 * their settings tab and their script — ships as the `usercraft-captcha`
 * add-on. This class keeps the plugin working without it: every form is
 * drawn exactly as it would be, no widget is added, and every answer is
 * accepted.
 *
 * The add-on replaces this class through the `usercraft_service_captcha`
 * filter, so `Usercraft()->captcha()` keeps answering the same calls either
 * way and no core file has to know whether the add-on is installed.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Captcha.
 */
class Captcha {

	/**
	 * The forms a captcha could cover, and the option that switches each on.
	 *
	 * Kept here as well, so code that reads the map does not depend on the
	 * add-on being present.
	 *
	 * @var array<string,string>
	 */
	const SWITCHES = array(
		'register' => 'captcha_on_register',
		'login'    => 'captcha_on_login',
		'password' => 'captcha_on_password',
		'post'     => 'captcha_on_submission',
		'recipe'   => 'captcha_on_submission',
	);

	/**
	 * No hooks: the add-on draws its own widget into the form.
	 *
	 * @return void
	 */
	public function init() {}

	/**
	 * The services available on this site.
	 *
	 * @return array<string,array>
	 */
	public function providers() {
		return array();
	}

	/**
	 * The active service.
	 *
	 * @return string
	 */
	public function provider() {
		return '';
	}

	/**
	 * One key of the active service.
	 *
	 * @param string $which Either `site` or `secret`.
	 * @return string
	 */
	public function key( $which ) {
		return '';
	}

	/**
	 * Is a service ready to ask?
	 *
	 * @return bool
	 */
	public function ready() {
		return false;
	}

	/**
	 * Is any kind of form covered?
	 *
	 * @return bool
	 */
	public function enabled() {
		return false;
	}

	/**
	 * Does the captcha cover this kind of form?
	 *
	 * @param string $mode Form mode.
	 * @return bool
	 */
	public function applies( $mode ) {
		return false;
	}

	/**
	 * Draw the widget at the end of a form's fields.
	 *
	 * @param array $args Render context.
	 * @return void
	 */
	public function render( $args ) {}

	/**
	 * Check the answer a submitted form carries.
	 *
	 * With no captcha installed there is nothing to check, so the form is
	 * let through — which is exactly what a site without the add-on means.
	 *
	 * @param string $mode Form mode.
	 * @return true|\WP_Error
	 */
	public function verify( $mode ) {
		return true;
	}
}
