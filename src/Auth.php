<?php
declare(strict_types=1);

/**
 * Registration, login, logout, activation and password reset.
 *
 * All submissions are handled through `admin-post.php` actions so the plugin
 * never has to guess at template context and every request is nonce-checked.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Auth.
 */
class Auth {

	/**
	 * Whether a specific message was left for the visitor this request.
	 *
	 * @var bool
	 */
	private $flash_pending = false;

	/**
	 * Register handlers.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_post_nopriv_usercraft_login', array( $this, 'handle_login' ) );
		add_action( 'admin_post_usercraft_login', array( $this, 'handle_login' ) );

		add_action( 'admin_post_nopriv_usercraft_register', array( $this, 'handle_register' ) );
		add_action( 'admin_post_usercraft_register', array( $this, 'handle_register' ) );

		add_action( 'admin_post_nopriv_usercraft_password_reset', array( $this, 'handle_password_reset' ) );
		add_action( 'admin_post_usercraft_password_reset', array( $this, 'handle_password_reset' ) );

		add_action( 'admin_post_nopriv_usercraft_activate', array( $this, 'handle_activation' ) );
		add_action( 'admin_post_usercraft_activate', array( $this, 'handle_activation' ) );

		add_filter( 'authenticate', array( $this, 'block_email_login' ), 30, 3 );
		add_filter( 'authenticate', array( $this, 'block_unapproved_login' ), 40, 3 );
		add_filter( 'show_admin_bar', array( $this, 'maybe_hide_admin_bar' ), 20 );
		add_action( 'template_redirect', array( $this, 'guard_account_pages' ) );

		// Every other part of the site — the header's account element, the store's
		// checkout, comments, the admin bar — asks WordPress for these four
		// addresses. They are answered with the pages this plugin owns, so a
		// visitor is never dropped on wp-login.php for a sign-in, a sign-up, a
		// password reset or a sign-out.
		add_filter( 'login_url', array( $this, 'filter_login_url' ), 20, 3 );
		add_filter( 'register_url', array( $this, 'filter_register_url' ), 20 );
		add_filter( 'lostpassword_url', array( $this, 'filter_lostpassword_url' ), 20, 2 );
		add_filter( 'logout_url', array( $this, 'filter_logout_url' ), 20, 2 );

		// The sign-out itself: wp-login.php would show its own screen on the way
		// out. The action below clears the session on the site's login page.
		add_action( 'template_redirect', array( $this, 'handle_signout' ), 1 );
	}

	/* ---------------------------------------------------------------------
	 * Flash messages (errors + repopulated values after a redirect)
	 * ------------------------------------------------------------------ */

	/**
	 * Cookie holding the per-visitor flash token.
	 *
	 * @var string
	 */
	const VISITOR_COOKIE = 'usercraft_visitor';

	/**
	 * Stable token that scopes flash data to one browser.
	 *
	 * Flash data cannot live in the PHP session (the plugin deliberately ships
	 * without one), so it is stored in a transient. Keying that transient on the
	 * IP address and user agent alone would let two visitors behind the same NAT
	 * with the same browser see each other's errors and repopulated values, so a
	 * random per-browser token is mixed in as well.
	 *
	 * @return string
	 */
	private function visitor_token() {
		$token = isset( $_COOKIE[ self::VISITOR_COOKIE ] )
			? (string) preg_replace( '/[^a-f0-9]/', '', sanitize_text_field( wp_unslash( $_COOKIE[ self::VISITOR_COOKIE ] ) ) )
			: '';

		if ( 32 !== strlen( $token ) ) {
			$token = md5( wp_generate_password( 32, false, false ) . '|' . microtime( true ) );
			$_COOKIE[ self::VISITOR_COOKIE ] = $token;

			if ( ! headers_sent() ) {
				setcookie(
					self::VISITOR_COOKIE,
					$token,
					time() + DAY_IN_SECONDS,
					COOKIEPATH ? COOKIEPATH : '/',
					COOKIE_DOMAIN,
					is_ssl(),
					true
				);
			}
		}

		return $token;
	}

	/**
	 * Transient key for a form's flash data.
	 *
	 * @param int|string $key Flash key (usually the form id).
	 * @return string
	 */
	private function flash_key( $key ) {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		return 'usercraft_flash_' . md5( $key . '|' . $this->visitor_token() . '|' . $ip . '|' . $ua );
	}

	/**
	 * Store flash data.
	 *
	 * @param int|string $key  Key.
	 * @param array      $data Data (errors, values, message).
	 * @return void
	 */
	public function flash_set( $key, array $data ) {
		set_transient( $this->flash_key( $key ), $data, 5 * MINUTE_IN_SECONDS );
		$this->flash_pending = true;
	}

	/**
	 * Read and clear flash data.
	 *
	 * @param int|string $key Key.
	 * @return array
	 */
	public function flash_get( $key ) {
		$data = get_transient( $this->flash_key( $key ) );
		if ( ! $data ) {
			return array();
		}
		delete_transient( $this->flash_key( $key ) );
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Submitted values that may be handed back to a form.
	 *
	 * Everything the member typed comes back so the form is not refilled by
	 * hand — except a password, which is dropped here and again where a field
	 * is rendered.
	 *
	 * @param array $data   Submitted values.
	 * @param array $fields Field definitions of the form.
	 * @return array
	 */
	private function repopulate( array $data, array $fields ) {
		$values = array_intersect_key( $data, $fields );

		foreach ( array( 'password', 'password_confirm', 'current_password' ) as $key ) {
			unset( $values[ $key ] );
		}

		return $values;
	}

	/**
	 * Redirect and exit.
	 *
	 * @param string $url    Target URL.
	 * @param string $notice Optional notice slug.
	 * @return void
	 */
	public function redirect_back( $url, $notice = '' ) {
		// The generic “something went wrong” is a fallback, not an addition.
		// Every handler that redirects with it has already left the reason for
		// the form, and showing both put a second, emptier error above the real
		// one — on a failed sign-in it buried the only message that helped.
		if ( 'error' === $notice && $this->flash_pending ) {
			$notice = '';
		}

		if ( $notice ) {
			$url = add_query_arg( 'usercraft_notice', $notice, $url );
		}
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * The address a guest should be brought back to after signing in.
	 *
	 * A member's profile that asked the visitor to sign in, a page only
	 * members may read: the visitor asked for *that*, so that is where they
	 * land — never a page of their own they did not ask for. An address in
	 * `redirect_to` wins when it points at this site and is not one of the
	 * sign-in screens themselves; otherwise the address being viewed is used.
	 *
	 * @return string Empty when there is nothing sensible to return to.
	 */
	public function return_to_url() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
		if ( isset( $_REQUEST['redirect_to'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
			$requested = esc_url_raw( (string) wp_unslash( $_REQUEST['redirect_to'] ) );
			$url       = wp_validate_redirect( $requested, '' );

			if ( $url && ! $this->is_auth_screen( $url ) ) {
				return $url;
			}
		}

		if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return '';
		}

		// The address being read is only a destination while it is being read:
		// on a POST the request URI is the form's handler, not a page.
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';

		if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
			return '';
		}

		$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( (string) wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';

		if ( '' === $uri ) {
			return '';
		}

		$url = $this->url_from_uri( $uri );

		// Signing in *from* the sign-in screen has nothing to come back to.
		return $url && ! $this->is_auth_screen( $url ) ? $url : '';
	}

	/**
	 * Absolute, on-site address for a raw request URI.
	 *
	 * The URI already carries the path WordPress sits in, so the site's own
	 * path is taken off before `home_url()` puts it back on — otherwise a site
	 * in /wp would be asked to return to /wp/wp/….
	 *
	 * @param string $uri Request URI (path and query string).
	 * @return string Empty when the URI says nothing usable.
	 */
	protected function url_from_uri( $uri ) {
		$uri       = (string) $uri;
		$path      = wp_parse_url( $uri, PHP_URL_PATH );
		$query     = wp_parse_url( $uri, PHP_URL_QUERY );
		$path      = is_string( $path ) && '' !== $path ? $path : '/' . ltrim( $uri, '/' );
		$home_path = wp_parse_url( home_url( '/' ), PHP_URL_PATH );

		if ( is_string( $home_path ) && '/' !== $home_path && 0 === strpos( $path, $home_path ) ) {
			$path = substr( $path, strlen( $home_path ) );
		}

		$path = '/' . ltrim( (string) $path, '/' );

		if ( is_string( $query ) && '' !== $query ) {
			$path .= '?' . $query;
		}

		return home_url( $path );
	}

	/**
	 * Is this address one of the sign-in screens?
	 *
	 * @param string $url Address to test.
	 * @return bool
	 */
	protected function is_auth_screen( $url ) {
		$path = wp_parse_url( (string) $url, PHP_URL_PATH );

		if ( ! $path ) {
			return false;
		}

		foreach ( array( 'login', 'register' ) as $key ) {
			$page = usercraft_get_page_url( $key );
			$base = wp_parse_url( (string) $page, PHP_URL_PATH );

			if ( $base && trailingslashit( $base ) === trailingslashit( $path ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Sign-in link that brings the visitor back to where they were.
	 *
	 * @param string $return Address to come back to (empty = this one).
	 * @return string
	 */
	public function login_url( $return = '' ) {
		$url    = usercraft_get_page_url( 'login' );
		$return = $return ? (string) $return : $this->return_to_url();

		if ( '' === $return ) {
			return $url;
		}

		return add_query_arg( 'redirect_to', $return, $url );
	}

	/**
	 * Keep WordPress' own addresses inside the dashboard.
	 *
	 * A site owner editing a user in /wp-admin/ signs in and out through
	 * wp-login.php as before; so does any AJAX request the dashboard makes.
	 * Everything a visitor sees on the front end is answered with the plugin's
	 * pages instead.
	 *
	 * @return bool
	 */
	private function keep_wp_urls() {
		return is_admin() && ! wp_doing_ajax();
	}

	/**
	 * `wp_login_url()` → the site's sign-in page.
	 *
	 * @param string $url           WordPress' address.
	 * @param string $redirect      Where to come back to.
	 * @param bool   $force_reauth  Whether WordPress wanted a fresh sign-in.
	 * @return string
	 */
	public function filter_login_url( $url, $redirect = '', $force_reauth = false ) {
		if ( $this->keep_wp_urls() ) {
			return $url;
		}

		if ( (int) usercraft_get_page_id( 'login' ) <= 0 ) {
			return $url;
		}

		$page = (string) usercraft_get_page_url( 'login' );
		$args = array();
		$back  = $redirect ? (string) wp_validate_redirect( (string) $redirect, '' ) : '';

		// Sending somebody back to the sign-in screen they are on is a loop,
		// not a destination.
		if ( '' !== $back && ! $this->is_auth_screen( $back ) ) {
			$args['redirect_to'] = $back;
		}

		if ( $force_reauth ) {
			$args['reauth'] = '1';
		}

		return $args ? add_query_arg( $args, $page ) : $page;
	}

	/**
	 * `wp_registration_url()` → the site's sign-up page.
	 *
	 * @param string $url WordPress' address.
	 * @return string
	 */
	public function filter_register_url( $url ) {
		if ( $this->keep_wp_urls() ) {
			return $url;
		}

		if ( (int) usercraft_get_page_id( 'register' ) <= 0 ) {
			return $url;
		}

		return (string) usercraft_get_page_url( 'register' );
	}

	/**
	 * `wp_lostpassword_url()` → the site's password page.
	 *
	 * @param string $url      WordPress' address.
	 * @param string $redirect Where to come back to after resetting.
	 * @return string
	 */
	public function filter_lostpassword_url( $url, $redirect = '' ) {
		if ( $this->keep_wp_urls() ) {
			return $url;
		}

		if ( (int) usercraft_get_page_id( 'password' ) <= 0 ) {
			return $url;
		}

		$page = (string) usercraft_get_page_url( 'password' );

		$back = $redirect ? (string) wp_validate_redirect( (string) $redirect, '' ) : '';

		return '' !== $back && ! $this->is_auth_screen( $back )
			? add_query_arg( 'redirect_to', $back, $page )
			: $page;
	}

	/**
	 * `wp_logout_url()` → a nonce-protected sign-out on the site itself.
	 *
	 * The link carries the nonce WordPress would have carried, so a page that
	 * happens to be cached cannot sign a member out, and the request lands on
	 * `handle_signout()` below instead of wp-login.php.
	 *
	 * @param string $url      WordPress' address.
	 * @param string $redirect Where to go after signing out.
	 * @return string
	 */
	public function filter_logout_url( $url, $redirect = '' ) {
		if ( $this->keep_wp_urls() ) {
			return $url;
		}

		if ( (int) usercraft_get_page_id( 'login' ) <= 0 ) {
			return $url;
		}

		$page = (string) usercraft_get_page_url( 'login' );

		$args = array(
			'usercraft_action' => 'logout',
			'_wpnonce'  => wp_create_nonce( 'usercraft_logout' ),
		);

		$back = $redirect ? (string) wp_validate_redirect( (string) $redirect, '' ) : '';

		if ( '' !== $back ) {
			$args['redirect_to'] = $back;
		}

		return add_query_arg( $args, $page );
	}

	/**
	 * Sign a member out on the site's own page.
	 *
	 * @return void
	 */
	public function handle_signout() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the nonce is verified two lines below, before anything is done.
		if ( ! isset( $_GET['usercraft_action'] ) || 'logout' !== sanitize_key( wp_unslash( $_GET['usercraft_action'] ) ) ) {
			return;
		}

		$login = (string) usercraft_get_page_url( 'login' );
		$login = '' !== $login ? $login : home_url( '/' );

		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'usercraft_logout' ) ) {
			wp_safe_redirect( $login );
			exit;
		}

		$redirect = isset( $_GET['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( (string) wp_unslash( $_GET['redirect_to'] ) ), '' ) : '';

		// Back to the page they left, unless that page is another sign-in
		// screen: there is nothing to do there once the member is out.
		if ( '' === $redirect || $this->is_auth_screen( $redirect ) ) {
			$redirect = add_query_arg( 'usercraft_notice', 'logged_out', $login );
		}

		wp_logout();

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * The destination a submitted form asks to be sent to.
	 *
	 * @return string Empty when the form asked for nothing.
	 */
	protected function submitted_redirect() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
		if ( ! isset( $_POST['usercraft_redirect'] ) ) {
			return '';
		}

		$url = wp_validate_redirect( (string) wp_unslash( $_POST['usercraft_redirect'] ), '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.

		// Sending somebody back to the sign-in form they just left is a loop,
		// not a destination.
		return ( $url && ! $this->is_auth_screen( $url ) ) ? $url : '';
	}

	/* ---------------------------------------------------------------------
	 * Shared verification
	 * ------------------------------------------------------------------ */

	/**
	 * Verify nonce, honeypot and submission timing.
	 *
	 * @param string $action  Nonce action.
	 * @param int    $form_id Form id.
	 * @return true|\WP_Error
	 */
	public function verify_submission( $action, $form_id = 0 ) {
		if ( ! isset( $_POST['usercraft_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['usercraft_nonce'] ) ), $action ) ) {
			return new \WP_Error( 'usercraft_nonce', __( 'Your session expired. Please try again.', 'usercraft-membership' ) );
		}

		// Honeypot: real users never fill this hidden input.
		if ( Usercraft()->options()->get( 'honeypot', 1 ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each key is sanitised by the field or settings sanitiser before it is stored or printed; only the raw array is carried here.
			$hp = isset( $_POST['usercraft_hp'] ) ? sanitize_text_field( trim( (string) wp_unslash( $_POST['usercraft_hp'] ) ) ) : '';
			if ( '' !== $hp ) {
				return new \WP_Error( 'usercraft_spam', __( 'Your submission was flagged as spam.', 'usercraft-membership' ) );
			}
		}

		// Time trap: instant submissions are bots. A missing timestamp is not
		// a pass: the client must echo the time the form was rendered.
		$min = (int) Usercraft()->options()->get( 'min_submit_seconds', 2 );
		if ( $min > 0 ) {
			if ( ! isset( $_POST['usercraft_ts'] ) ) {
				return new \WP_Error( 'usercraft_spam', __( 'Your submission was flagged as spam.', 'usercraft-membership' ) );
			}
			$ts = absint( wp_unslash( $_POST['usercraft_ts'] ) );
			if ( ! $ts || ( time() - $ts ) < $min ) {
				return new \WP_Error( 'usercraft_spam', __( 'Your submission was flagged as spam.', 'usercraft-membership' ) );
			}
		}

		// The captcha the owner chose, when it covers this kind of form. The
		// mode comes from the form itself, so every handler is covered without
		// each one asking separately.
		$captcha = Usercraft()->captcha()->verify( Usercraft()->forms()->mode( $form_id ) );
		if ( is_wp_error( $captcha ) ) {
			return $captcha;
		}

		/**
		 * Filter the submission verification result.
		 *
		 * Add-ons (2FA, ...) hook here to reject a submission.
		 *
		 * @param true|\WP_Error $result  Verification result.
		 * @param int            $form_id Form id.
		 */
		return apply_filters( 'usercraft_verify_submission', true, $form_id );
	}

	/**
	 * URL used after a failed submission.
	 *
	 * @param int $form_id Form id.
	 * @return string
	 */
	protected function error_redirect( $form_id ) {
		$url = wp_get_referer();
		if ( ! $url ) {
			$mode = Usercraft()->forms()->mode( $form_id );
			$url  = in_array( $mode, array( 'login' ), true ) ? usercraft_get_page_url( 'login' ) : usercraft_get_page_url( 'register' );
		}

		// A visitor who was heading somewhere specific still is after an error:
		// the destination rides along with the form they are sent back to.
		$return = $this->return_to_url();

		if ( $return && ! $this->is_auth_screen( $url ) ) {
			$url = add_query_arg( 'redirect_to', $return, $url );
		}

		return $url;
	}

	/* ---------------------------------------------------------------------
	 * Spam / brute force
	 * ------------------------------------------------------------------ */

	/**
	 * Minimum password length configured in the settings (4-64).
	 *
	 * @return int
	 */
	public function password_min_length() {
		$min = (int) Usercraft()->options()->get( 'password_min_length', 8 );

		/**
		 * Filter the minimum password length.
		 *
		 * @param int $min Minimum length.
		 */
		$min = (int) apply_filters( 'usercraft_min_password_length', $min );

		return max( 4, min( 64, $min ) );
	}

	/**
	 * Short help shown under every password field.
	 *
	 * Built from the rules that are switched on, unless the site owner typed
	 * their own text under Settings → General → Password help text.
	 *
	 * @return string
	 */
	public function password_help() {
		$custom = trim( (string) Usercraft()->options()->get( 'password_help', '' ) );
		if ( '' !== $custom ) {
			return $custom;
		}

		$min   = $this->password_min_length();
		$parts = array(
			8 === $min
				? __( 'At least 8 characters.', 'usercraft-membership' )
				/* translators: %d: minimum number of characters. */
				: sprintf( __( 'The password must be at least %d characters long.', 'usercraft-membership' ), $min ),
		);

		if ( $this->alnum_only() ) {
			$parts[] = __( 'Include at least one English letter.', 'usercraft-membership' );
		}
		if ( $this->require_number() ) {
			$parts[] = __( 'Include at least one number.', 'usercraft-membership' );
		}
		if ( $this->require_upper() ) {
			$parts[] = __( 'Include at least one capital letter.', 'usercraft-membership' );
		}
		if ( $this->require_special() ) {
			$parts[] = __( 'Include at least one symbol such as ! ? @ #.', 'usercraft-membership' );
		}
		if ( $this->alnum_only() ) {
			$parts[] = __( 'Use English characters only.', 'usercraft-membership' );
		}

		return implode( ' ', $parts );
	}

	/**
	 * Are capital letters required?
	 *
	 * @return bool
	 */
	public function require_upper() {
		return (bool) Usercraft()->options()->get( 'password_require_upper', 1 );
	}

	/**
	 * Must a password contain a number?
	 *
	 * @return bool
	 */
	public function require_number() {
		return (bool) Usercraft()->options()->get( 'password_require_number', 1 );
	}

	/**
	 * Must a password contain a symbol?
	 *
	 * @return bool
	 */
	public function require_special() {
		return (bool) Usercraft()->options()->get( 'password_require_special', 1 );
	}

	/**
	 * Are passwords limited to English letters, numbers and symbols?
	 *
	 * On by default, so a password can be typed on any keyboard. Switching it
	 * off allows any alphabet and drops the English-letter rule with it.
	 *
	 * @return bool
	 */
	public function alnum_only() {
		return (bool) Usercraft()->options()->get( 'password_alnum_only', 1 );
	}

	/**
	 * Convert the digits a Persian or Arabic keyboard produces to Latin ones.
	 *
	 * A member typing `۱۲۳` means `123`; storing the Persian code points would
	 * make the same password impossible to type on another keyboard, so both
	 * the live form and the server normalise the value before it is checked,
	 * compared or saved.
	 *
	 * @param string $password Password as typed.
	 * @return string
	 */
	public function normalize_password( $password ) {
		$map = array(
			'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
			'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
			'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
			'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
			'０' => '0', '１' => '1', '２' => '2', '３' => '3', '４' => '4',
			'５' => '5', '６' => '6', '７' => '7', '８' => '8', '９' => '9',
		);

		return strtr( (string) $password, $map );
	}

	/**
	 * The password rules, in the order the checklist shows them.
	 *
	 * One definition drives the server-side check, the help text and the live
	 * list under the field, so what a member is asked for and what is accepted
	 * can never drift apart. Only the rules the site owner switched on under
	 * Settings → General are returned, and the minimum length always is.
	 *
	 * @return array<string,array{label:string,test:callable}>
	 */
	public function password_rules() {
		$min = $this->password_min_length();

		$rules = array(
			'length' => array(
				/* translators: %d: minimum number of characters. */
				'label' => sprintf( _n( 'At least %d character', 'At least %d characters', $min, 'usercraft-membership' ), $min ),
				'test'  => static function ( $password ) use ( $min ) {
					$length = function_exists( 'mb_strlen' ) ? mb_strlen( $password ) : strlen( $password );
					return $length >= $min;
				},
			),
		);

		// English letters are only meaningful while passwords are kept Latin.
		if ( $this->alnum_only() ) {
			$rules['letter'] = array(
				'label' => __( 'At least one English letter (a-z)', 'usercraft-membership' ),
				'test'  => static function ( $password ) {
					return (bool) preg_match( '/[A-Za-z]/', $password );
				},
			);
		}

		if ( $this->require_upper() ) {
			$rules['upper'] = array(
				'label' => __( 'At least one capital letter (A-Z)', 'usercraft-membership' ),
				'test'  => static function ( $password ) {
					return (bool) preg_match( '/[A-Z]/', $password );
				},
			);
		}

		if ( $this->require_number() ) {
			$rules['number'] = array(
				'label' => __( 'At least one number (0-9)', 'usercraft-membership' ),
				'test'  => static function ( $password ) {
					return (bool) preg_match( '/[0-9]/', $password );
				},
			);
		}

		if ( $this->require_special() ) {
			$rules['symbol'] = array(
				'label' => __( 'At least one symbol such as ! ? @ #', 'usercraft-membership' ),
				'test'  => static function ( $password ) {
					return (bool) preg_match( '/[!-\/:-@\[-`{-~]/', $password );
				},
			);
		}

		if ( $this->alnum_only() ) {
			$rules['latin'] = array(
				'label' => __( 'English letters, numbers and symbols only', 'usercraft-membership' ),
				'test'  => static function ( $password ) {
					return (bool) preg_match( '/\A[\x21-\x7E]+\z/', $password );
				},
			);
		}

		/**
		 * Filter the password rules.
		 *
		 * @param array<string,array{label:string,test:callable}> $rules Rules.
		 */
		return apply_filters( 'usercraft_password_rules', $rules );
	}

	/**
	 * Guide paragraph shown on the Change password screen.
	 *
	 * @return string
	 */
	public function password_guide() {
		return $this->password_help();
	}

	/**
	 * Password strength check.
	 *
	 * @param string $password Password.
	 * @return true|\WP_Error
	 */
	public function check_password_strength( $password ) {
		$password = $this->normalize_password( $password );
		$messages = array(
			'length' => sprintf(
				/* translators: %d: minimum number of characters. */
				__( 'The password must be at least %d characters long.', 'usercraft-membership' ),
				$this->password_min_length()
			),
			'letter' => __( 'The password must contain at least one English letter.', 'usercraft-membership' ),
			'upper'  => __( 'The password must contain at least one capital letter.', 'usercraft-membership' ),
			'number' => __( 'The password must contain at least one number.', 'usercraft-membership' ),
			'symbol' => __( 'The password must contain at least one symbol such as ! ? @ #.', 'usercraft-membership' ),
			'latin'  => __( 'The password may only contain English letters, numbers and symbols.', 'usercraft-membership' ),
		);

		foreach ( $this->password_rules() as $slug => $rule ) {
			if ( ! isset( $rule['test'] ) || ! is_callable( $rule['test'] ) ) {
				continue;
			}

			if ( call_user_func( $rule['test'], $password ) ) {
				continue;
			}

			return new \WP_Error(
				'usercraft_weak_password',
				isset( $messages[ $slug ] ) ? $messages[ $slug ] : __( 'Please choose a stronger password.', 'usercraft-membership' )
			);
		}

		/**
		 * Filter password validation. Return a WP_Error to reject the password.
		 *
		 * @param true|\WP_Error $result   Result.
		 * @param string         $password Password.
		 */
		return apply_filters( 'usercraft_check_password_strength', true, $password );
	}

	/**
	 * The live checklist shown under a new-password field.
	 *
	 * Printed once per field and updated as the member types, so the rules are
	 * read one by one instead of as a paragraph. It is deliberately not shown
	 * on the sign-in form, where an existing password is typed and no rule
	 * applies.
	 *
	 * @return string
	 */
	public function password_rules_markup() {
		$rules = $this->password_rules();
		$html  = '<ul class="uc-password-rules" data-uc-password-rules data-uc-min-length="' . esc_attr( $this->password_min_length() ) . '">';

		foreach ( $rules as $slug => $rule ) {
			$html .= sprintf(
				'<li class="uc-password-rule" data-uc-rule="%s"><span class="uc-password-rule-mark" aria-hidden="true"></span><span class="uc-password-rule-text">%s</span></li>',
				esc_attr( $slug ),
				esc_html( isset( $rule['label'] ) ? $rule['label'] : $slug )
			);
		}

		return $html . '</ul>';
	}

	/**
	 * The words a username may not contain.
	 *
	 * One per line in the settings. Empty lines are ignored, and a word is
	 * compared case-insensitively anywhere in the username, so “admin” also
	 * stops “admin2” and “superadmin”.
	 *
	 * @return string[]
	 */
	public function username_blacklist() {
		$raw = (string) Usercraft()->options()->get( 'username_blacklist', '' );

		if ( '' === trim( $raw ) ) {
			return array();
		}

		$words = preg_split( '/\r\n|\r|\n|,/', $raw );
		$words = array_filter( array_map( 'trim', (array) $words ) );

		return array_values( array_unique( array_map( 'strtolower', $words ) ) );
	}

	/**
	 * First blocked word a username contains, if any.
	 *
	 * @param string $login Submitted username.
	 * @return string
	 */
	public function blocked_word( $login ) {
		$login = strtolower( (string) $login );

		if ( '' === $login ) {
			return '';
		}

		foreach ( $this->username_blacklist() as $word ) {
			if ( '' !== $word && false !== strpos( $login, $word ) ) {
				return $word;
			}
		}

		return '';
	}

	/**
	 * Is this address refused by the site?
	 *
	 * The list holds whole addresses (someone@example.com) and whole domains,
	 * written as `*@example.com` or as a bare domain. Matching is
	 * case-insensitive, so a member cannot dodge it by typing a capital letter.
	 *
	 * @param string $email Address.
	 * @return bool
	 */
	public function email_blocked( $email ) {
		$email = strtolower( trim( (string) $email ) );

		if ( '' === $email || false === strpos( $email, '@' ) ) {
			return false;
		}

		$list = (string) Usercraft()->options()->get( 'blocked_emails', '' );

		if ( '' === trim( $list ) ) {
			return false;
		}

		$domain = substr( $email, strrpos( $email, '@' ) + 1 );
		$rules  = preg_split( '/\r\n|\r|\n|,/', $list );

		foreach ( (array) $rules as $rule ) {
			$rule = strtolower( trim( (string) $rule ) );

			if ( '' === $rule ) {
				continue;
			}

			if ( 0 === strpos( $rule, '*@' ) ) {
				$rule = substr( $rule, 2 );
			}

			if ( false === strpos( $rule, '@' ) ) {
				if ( ltrim( $rule, '.' ) === $domain ) {
					return true;
				}
				continue;
			}

			if ( $email === $rule ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Has this address asked for a new password as often as the site allows?
	 *
	 * @param string $email Address.
	 * @return bool
	 */
	public function reset_allowed( $email ) {
		$limit = (int) Usercraft()->options()->get( 'password_reset_limit', 3 );

		if ( $limit <= 0 ) {
			return true;
		}

		return (int) get_transient( $this->reset_key( $email ) ) < $limit;
	}

	/**
	 * Count one password reset request.
	 *
	 * @param string $email Address.
	 * @return void
	 */
	public function record_reset_request( $email ) {
		$window = (int) Usercraft()->options()->get( 'password_reset_window', 60 );
		$window = max( 1, min( 1440, $window ) ) * MINUTE_IN_SECONDS;
		$count  = (int) get_transient( $this->reset_key( $email ) );

		set_transient( $this->reset_key( $email ), $count + 1, $window );
	}

	/**
	 * Transient key counting reset requests for an address.
	 *
	 * @param string $email Address.
	 * @return string
	 */
	private function reset_key( $email ) {
		return 'usercraft_reset_' . md5( strtolower( trim( (string) $email ) ) );
	}

	/**
	 * Refuse sign-in for an address the site blocked.
	 *
	 * @param \WP_User|\WP_Error|null $user     User or error.
	 * @param string                  $username Submitted username.
	 * @param string                  $password Password.
	 * @return \WP_User|\WP_Error|null
	 */
	public function block_email_login( $user, $username, $password ) {
		if ( ! ( $user instanceof \WP_User ) ) {
			return $user;
		}

		if ( $this->email_blocked( $user->user_email ) ) {
			return new \WP_Error( 'usercraft_email_blocked', __( 'This account is not allowed to sign in on this site.', 'usercraft-membership' ) );
		}

		return $user;
	}

	/**
	 * The shortest username the site accepts.
	 *
	 * @return int
	 */
	public function username_min_length() {
		return 3;
	}

	/**
	 * The longest username the site accepts.
	 *
	 * WordPress would store sixty characters. Thirty is the ceiling here so a
	 * name stays readable in the account bar, in mentions and in an email.
	 *
	 * @return int
	 */
	public function username_max_length() {
		return 30;
	}

	/**
	 * Usernames only the site itself may hold.
	 *
	 * Compared whole and case-insensitively, so `Admin` is the same refusal as
	 * `admin` while `admin-ish` stays available. A site that needs more names
	 * adds them with the `username_blacklist` setting or this filter.
	 *
	 * @return string[]
	 */
	public function reserved_usernames() {
		$list = array( 'admin', 'administrator', 'root', 'superuser', 'sysadmin', 'webmaster', 'wordpress', 'usercraft' );

		/**
		 * Filter the usernames reserved for the site.
		 *
		 * @param string[] $list Lowercase usernames.
		 */
		$list = (array) apply_filters( 'usercraft_reserved_usernames', $list );

		$list = array_map( 'strval', $list );
		$list = array_map( 'strtolower', $list );
		$list = array_filter( $list, static function ( $name ) {
			return '' !== $name;
		} );

		return array_values( array_unique( $list ) );
	}

	/**
	 * Error message for a username, or an empty string when it can be used.
	 *
	 * Shared by the registration validator and the live availability check,
	 * so the message a member sees while typing is exactly the one the form
	 * would show after submitting. Every rule lives here and nowhere else: the
	 * button that says a name is free and the code that creates the account
	 * cannot disagree.
	 *
	 * @param string $login   Submitted username.
	 * @param int    $user_id Member being edited (0 while registering).
	 * @return string
	 */
	public function username_error( $login, $user_id = 0 ) {
		$login   = trim( (string) $login );
		$user_id = (int) $user_id;

		if ( '' === $login ) {
			return __( 'Choose a username.', 'usercraft-membership' );
		}

		// A member keeps the name they already have. Accounts made before these
		// rules, imported accounts and names that only get re-submitted are not
		// asked to change, and a profile save never fails on its own username.
		if ( $user_id > 0 ) {
			$current = get_userdata( $user_id );

			if ( $current && strtolower( (string) $current->user_login ) === strtolower( $login ) ) {
				return '';
			}
		}

		$length = function_exists( 'mb_strlen' ) ? mb_strlen( $login, 'UTF-8' ) : strlen( $login );

		if ( $length < $this->username_min_length() ) {
			return __( 'The username must be at least 3 characters long.', 'usercraft-membership' );
		}

		if ( $length > $this->username_max_length() ) {
			return __( 'The username must be no more than 30 characters long.', 'usercraft-membership' );
		}

		// Refused, never silently rewritten: a name typed with Persian letters,
		// a space or a dot is reported, and an account is never created under a
		// different name than the one the form was showing.
		if ( ! preg_match( '/^[A-Za-z0-9_-]+$/', $login ) ) {
			return __( 'The username may only contain English letters, numbers, underscores and dashes.', 'usercraft-membership' );
		}

		if ( preg_match( '/^[0-9]+$/', $login ) ) {
			return __( 'The username cannot be only numbers.', 'usercraft-membership' );
		}

		if ( in_array( strtolower( $login ), $this->reserved_usernames(), true ) ) {
			return __( 'This username is reserved. Choose another one.', 'usercraft-membership' );
		}

		$blocked = $this->blocked_word( $login );

		if ( '' !== $blocked ) {
			return sprintf(
				/* translators: %s: the word the site does not allow. */
				__( 'This username contains a word the site does not allow (%s). Choose another one.', 'usercraft-membership' ),
				$blocked
			);
		}

		$owner = $this->username_owner( $login );
		if ( $owner && $owner !== $user_id ) {
			return __( 'This username is already taken. Please choose another one.', 'usercraft-membership' );
		}

		/**
		 * Filter the username availability check.
		 *
		 * @param string $error   Error message ('' when the username is free).
		 * @param string $login   Submitted username.
		 * @param int    $user_id Member being edited.
		 */
		return (string) apply_filters( 'usercraft_username_error', '', $login, $user_id );
	}

	/**
	 * Id of the account holding a name, compared without regard to case.
	 *
	 * `username_exists()` asks the database, and MySQL compares `user_login`
	 * under the site's collation: case-insensitive on most installs and not on
	 * all of them. Lowercasing both sides makes “Nima” and “nima” one name
	 * everywhere, which is the rule this site promises.
	 *
	 * @param string $login Username.
	 * @return int Owner id, or 0 when the name is free.
	 */
	private function username_owner( $login ) {
		$owner = (int) username_exists( $login );

		if ( $owner ) {
			return $owner;
		}

		global $wpdb;

		if ( ! isset( $wpdb->users ) ) {
			return 0;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- no WordPress API covers this lookup; a one-off lookup whose answer must be current; caching it would return stale data.
		return (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT ID FROM {$wpdb->users} WHERE LOWER(user_login) = LOWER(%s) LIMIT 1", $login )
		);
	}

	/**
	 * Is the “I agree to the terms” field required?
	 *
	 * @return bool
	 */
	public function terms_required() {
		return (bool) Usercraft()->options()->get( 'require_terms', 1 );
	}

	/**
	 * Label of the terms checkbox, with links to the pages the site owner chose.
	 *
	 * Falls back to the plain field label when no page is configured, so the
	 * checkbox never reads as a dead link.
	 *
	 * @return string HTML.
	 */
	public function terms_label() {
		$options = Usercraft()->options();
		$terms   = absint( $options->get( 'terms_page', 0 ) );
		$privacy = absint( $options->get( 'privacy_page', 0 ) );

		$terms_link   = $terms && get_post( $terms ) ? '<a href="' . esc_url( get_permalink( $terms ) ) . '" target="_blank" rel="noopener">' . esc_html( get_the_title( $terms ) ) . '</a>' : '';
		$privacy_link = $privacy && get_post( $privacy ) ? '<a href="' . esc_url( get_permalink( $privacy ) ) . '" target="_blank" rel="noopener">' . esc_html( get_the_title( $privacy ) ) . '</a>' : '';

		if ( $terms_link && $privacy_link ) {
			/* translators: 1: terms and conditions link, 2: privacy policy link. */
			$label = sprintf( __( 'I agree to the %1$s and the %2$s', 'usercraft-membership' ), $terms_link, $privacy_link );
		} elseif ( $terms_link ) {
			/* translators: %s: terms and conditions link. */
			$label = sprintf( __( 'I agree to the %s', 'usercraft-membership' ), $terms_link );
		} elseif ( $privacy_link ) {
			/* translators: %s: privacy policy link. */
			$label = sprintf( __( 'I agree to the %s', 'usercraft-membership' ), $privacy_link );
		} else {
			$label = esc_html__( 'I agree to the terms and conditions', 'usercraft-membership' );
		}

		/**
		 * Filter the terms checkbox label.
		 *
		 * @param string $label   Label HTML.
		 * @param int    $terms   Terms page id.
		 * @param int    $privacy Privacy page id.
		 */
		return (string) apply_filters( 'usercraft_terms_label', $label, $terms, $privacy );
	}

	/**
	 * Are too many login attempts recorded for this client?
	 *
	 * @return bool
	 */
	public function is_locked_out() {
		$limit = (int) Usercraft()->options()->get( 'login_attempts', 5 );

		if ( $limit <= 0 ) {
			return false;
		}

		// Two independent counters decide: one per address, one per username
		// typed. Each lives in its own transient, so attempts from other
		// clients can no longer overwrite this client's count.
		$keys = array( $this->attempts_key() );
		$login = $this->submitted_login();

		if ( '' !== $login ) {
			$keys[] = $this->username_key( $login );
		}

		foreach ( $keys as $key ) {
			$row = $this->counter( $key );

			if ( (int) $row['count'] >= $limit ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Record a failed login attempt.
	 *
	 * The counter is kept in an option rather than only in a transient: the
	 * site owner needs to see who is locked out, and to be able to let one of
	 * them back in without waiting for the timer.
	 *
	 * @return void
	 */
	protected function record_attempt() {
		$window = max( 60, (int) Usercraft()->options()->get( 'login_lockout', 900 ) );
		$key    = $this->attempts_key();
		$login  = $this->submitted_login();
		$count  = $this->bump( $key, $window );

		if ( '' !== $login ) {
			$this->bump( $this->username_key( $login ), $window );
		}

		// The option below is only the list the settings screen shows; the
		// counters that lock a client out live in their own transients.
		$all = $this->lockout_rows();

		$all[ $key ] = array(
			'count' => $count,
			'time'  => time(),
			'ip'    => $this->client_ip(),
			'login' => $login,
		);

		// A long list would grow forever on a busy site; the oldest rows go.
		if ( count( $all ) > 100 ) {
			uasort(
				$all,
				function ( $a, $b ) {
					return (int) $b['time'] <=> (int) $a['time'];
				}
			);
			$all = array_slice( $all, 0, 100, true );
		}

		update_option( 'usercraft_login_lockouts', $all, false );
	}

	/**
	 * Clear failed attempts.
	 *
	 * @return void
	 */
	protected function clear_attempts() {
		$key = $this->attempts_key();
		$all = $this->lockout_rows();
		$row = isset( $all[ $key ] ) ? $all[ $key ] : array();

		$this->forget( $key, $row );

		unset( $all[ $key ] );

		update_option( 'usercraft_login_lockouts', $all, false );
	}

	/**
	 * Every recorded lockout, oldest first.
	 *
	 * Expired rows are dropped here, so the settings screen and the check
	 * always agree on who is locked out right now.
	 *
	 * @return array<string,array{count:int,time:int,ip:string,login:string}>
	 */
	public function lockouts() {
		$window  = max( 60, (int) Usercraft()->options()->get( 'login_lockout', 900 ) );
		$now     = time();
		$rows    = $this->lockout_rows();
		$visible = array();

		foreach ( $rows as $key => $row ) {
			if ( ! empty( $row['time'] ) && (int) $row['time'] + $window >= $now ) {
				$visible[ $key ] = $row;
			}
		}

		return $visible;
	}

	/**
	 * Remove one lockout, letting that client try again straight away.
	 *
	 * @param string $key Lockout key.
	 * @return bool
	 */
	public function unlock( $key ) {
		$key = preg_replace( '/[^a-z0-9_]/', '', (string) $key );
		$all = $this->lockout_rows();

		if ( ! $key ) {
			return false;
		}

		$row = isset( $all[ $key ] ) ? $all[ $key ] : array();

		$this->forget( $key, $row );

		if ( ! isset( $all[ $key ] ) ) {
			return false;
		}

		unset( $all[ $key ] );

		return (bool) update_option( 'usercraft_login_lockouts', $all, false );
	}

	/**
	 * Remove every lockout.
	 *
	 * @return void
	 */
	public function unlock_all() {
		foreach ( $this->lockout_rows() as $key => $row ) {
			$this->forget( $key, $row );
		}

		update_option( 'usercraft_login_lockouts', array(), false );
	}

	/**
	 * Stored lockout rows.
	 *
	 * @return array<string,array>
	 */
	private function lockout_rows() {
		$rows = get_option( 'usercraft_login_lockouts', array() );

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Drop the counters behind one listed lockout.
	 *
	 * @param string $key Lockout key.
	 * @param array  $row Display row, which carries the username tried.
	 * @return void
	 */
	private function forget( $key, $row = array() ) {
		delete_transient( $key );

		if ( ! empty( $row['login'] ) ) {
			delete_transient( $this->username_key( $row['login'] ) );
		}
	}

	/**
	 * Read one counter.
	 *
	 * @param string $key Counter key.
	 * @return array{count:int,time:int}
	 */
	private function counter( $key ) {
		$row = get_transient( $key );

		if ( ! is_array( $row ) || empty( $row['count'] ) ) {
			return array(
				'count' => 0,
				'time'  => 0,
			);
		}

		return array(
			'count' => (int) $row['count'],
			'time'  => isset( $row['time'] ) ? (int) $row['time'] : 0,
		);
	}

	/**
	 * Increment one counter inside its own window.
	 *
	 * @param string $key    Counter key.
	 * @param int    $window Seconds the counter stays alive.
	 * @return int New count.
	 */
	private function bump( $key, $window ) {
		$row = $this->counter( $key );

		$count = (int) $row['count'] + 1;

		set_transient(
			$key,
			array(
				'count' => $count,
				'time'  => time(),
			),
			$window
		);

		return $count;
	}

	/**
	 * The username typed on the sign-in form.
	 *
	 * @return string
	 */
	private function submitted_login() {
		return isset( $_POST['usercraft_fields']['username_or_email'] ) ? sanitize_text_field( wp_unslash( $_POST['usercraft_fields']['username_or_email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
	}

	/**
	 * Address the request came from.
	 *
	 * @return string
	 */
	private function client_ip() {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	}

	/**
	 * Attempt counter key.
	 *
	 * @return string
	 */
	private function attempts_key() {
		return 'usercraft_login_attempts_' . md5( $this->client_ip() );
	}

	/**
	 * Username attempt counter key.
	 *
	 * @param string $login Username or address typed.
	 * @return string
	 */
	private function username_key( $login ) {
		return 'usercraft_login_user_' . md5( strtolower( trim( (string) $login ) ) );
	}

	/* ---------------------------------------------------------------------
	 * Handlers
	 * ------------------------------------------------------------------ */

	/**
	 * Handle login submissions.
	 *
	 * @return void
	 */
	public function handle_login() {
		$form_id = isset( $_POST['form_id'] ) ? absint( wp_unslash( $_POST['form_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
		$form    = Usercraft()->forms()->settings( $form_id );
		$back    = $this->error_redirect( $form_id );

		$fields   = isset( $_POST['usercraft_fields'] ) ? (array) wp_unslash( $_POST['usercraft_fields'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
		$login    = isset( $fields['username_or_email'] ) ? trim( sanitize_text_field( $fields['username_or_email'] ) ) : '';

		// A member who types an internationalised address signs in with it: the
		// stored form is the ASCII (punycode) one, so the typed form is mapped
		// to the same shape before WordPress looks it up.
		if ( '' !== $login && false !== strpos( $login, '@' ) ) {
			$login = Email::normalize( $login );
		}
		// A password typed with a Persian or Arabic keyboard is compared with
		// the Latin digits the account was created with.
		$pass     = isset( $fields['password'] ) ? $this->normalize_password( (string) $fields['password'] ) : '';
		$remember = ! empty( $fields['remember'] );

		// The name or address is handed back to the form after a failure; the
		// password never is. Typing it again is the only way it is used, and a
		// page that no longer holds it cannot leak it.
		$keep = array( 'values' => array( 'username_or_email' => $login ) );

		$verified = $this->verify_submission( 'usercraft_login_' . $form_id, $form_id );
		if ( is_wp_error( $verified ) ) {
			$this->flash_set( $form_id, array( 'errors' => array( 'general' => $verified->get_error_message() ) ) + $keep );
			$this->redirect_back( $back, 'error' );
		}

		if ( $this->is_locked_out() ) {
			$this->flash_set( $form_id, array( 'errors' => array( 'general' => __( 'Too many failed attempts. Please try again later.', 'usercraft-membership' ) ) ) + $keep );
			$this->redirect_back( $back, 'error' );
		}

		if ( '' === $login || '' === $pass ) {
			$this->flash_set( $form_id, array( 'errors' => array( 'general' => __( 'Please enter your username and password.', 'usercraft-membership' ) ) ) + $keep );
			$this->redirect_back( $back, 'error' );
		}

		$user = wp_signon(
			array(
				'user_login'    => $login,
				'user_password' => $pass,
				'remember'      => $remember,
			),
			is_ssl()
		);

		if ( is_wp_error( $user ) ) {
			$this->record_attempt();
			$message = __( 'The username or password you entered is incorrect.', 'usercraft-membership' );
			$code    = $user->get_error_code();
			if ( in_array( $code, array( 'usercraft_email_unconfirmed', 'usercraft_account_pending', 'usercraft_account_disabled', 'usercraft_login_denied' ), true ) ) {
				$message = $user->get_error_message();
			}
			$this->flash_set( $form_id, array( 'errors' => array( 'general' => $message ) ) + $keep );
			$this->redirect_back( $back, 'error' );
		}

		$this->clear_attempts();

		/**
		 * Fires after a successful front-end login.
		 *
		 * @param int $user_id User id.
		 */
		do_action( 'usercraft_after_login', $user->ID );

		// Where the visitor was heading: the profile that asked for a sign-in,
		// the page that was out of reach, or the address the form was told to
		// use. Landing everybody on their own account page instead sent a
		// member who opened somebody else's profile to their own profile.
		$redirect = $this->submitted_redirect();

		if ( ! $redirect && ! empty( $form['redirect'] ) ) {
			$redirect = (string) $form['redirect'];
		}

		/**
		 * Filter the post-login redirect URL.
		 *
		 * @param string $redirect Redirect URL.
		 * @param int    $user_id  User id.
		 */
		$redirect = apply_filters( 'usercraft_login_redirect', $redirect, $user->ID );

		if ( ! $redirect ) {
			$redirect = usercraft_get_account_url( $user->ID );
		}

		// Never off-site, and never back to the form they just submitted.
		$redirect = wp_validate_redirect( $redirect, home_url( '/' ) );

		if ( $this->is_auth_screen( $redirect ) ) {
			$redirect = usercraft_get_account_url( $user->ID );
		}

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Whether new members may join.
	 *
	 * WordPress's own registration switch is read once, when the plugin is
	 * installed or updated, and stored as a Usercraft option. From then on that
	 * option is the switch the site is run by: it is changed in Usercraft's
	 * settings, and saving it writes WordPress's switch too, so wp-login.php
	 * and the plugin's forms never disagree about who may join.
	 *
	 * @return bool
	 */
	public function registration_open() {
		return (bool) Usercraft()->options()->get( 'registrations_open', get_option( 'users_can_register' ) );
	}

	/**
	 * Handle registration submissions.
	 *
	 * @return void
	 */
	public function handle_register() {
		$form_id = isset( $_POST['form_id'] ) ? absint( wp_unslash( $_POST['form_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
		$form    = Usercraft()->forms()->settings( $form_id );
		$back    = $this->error_redirect( $form_id );
		$fields  = Usercraft()->fields()->get_form_fields( $form_id, array( 'mode' => 'register' ) );

		$verified = $this->verify_submission( 'usercraft_register_' . $form_id, $form_id );
		if ( is_wp_error( $verified ) ) {
			$this->flash_set( $form_id, array( 'errors' => array( 'general' => $verified->get_error_message() ) ) );
			$this->redirect_back( $back, 'error' );
		}

		if ( ! $this->registration_open() && ! apply_filters( 'usercraft_force_registration', false ) ) {
			$this->flash_set( $form_id, array( 'errors' => array( 'general' => __( 'Registrations are currently closed.', 'usercraft-membership' ) ) ) );
			$this->redirect_back( $back, 'error' );
		}

		$data   = Usercraft()->fields()->sanitize_submission( $fields, isset( $_POST['usercraft_fields'] ) ? (array) wp_unslash( $_POST['usercraft_fields'] ) : array() ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the form's nonce is verified by Usercraft()->auth()->verify_submission() above; the values are then sanitized per field type by sanitize_submission().

		// Persian/Arabic digits become Latin ones before validation, so the
		// stored password is exactly what the form's checklist approved.
		foreach ( array( 'password', 'password_confirm' ) as $pass_key ) {
			if ( isset( $data[ $pass_key ] ) ) {
				$data[ $pass_key ] = $this->normalize_password( $data[ $pass_key ] );
			}
		}

		$errors = Usercraft()->fields()->validate( $fields, $data, array() );

		// Cross-field checks.
		if ( isset( $fields['password'], $fields['password_confirm'], $data['password'], $data['password_confirm'] )
			&& empty( $errors['password'] ) && empty( $errors['password_confirm'] )
			&& (string) $data['password'] !== (string) $data['password_confirm'] ) {
			$errors['password_confirm'] = __( 'The passwords do not match.', 'usercraft-membership' );
		}

		if ( $this->terms_required() && isset( $fields['terms'] ) && empty( $data['terms'] ) ) {
			$errors['terms'] = __( 'You must accept the terms and conditions.', 'usercraft-membership' );
		}

		/**
		 * Filter registration validation errors before the user is created.
		 *
		 * @param array $errors  Field id => message.
		 * @param array $data    Submitted data.
		 * @param int   $form_id Form id.
		 */
		$errors = apply_filters( 'usercraft_registration_errors', $errors, $data, $form_id );

		if ( $errors ) {
			$this->flash_set(
				$form_id,
				array(
					'errors' => $errors,
					'values' => $this->repopulate( $data, $fields ),
				)
			);
			$this->redirect_back( $back, 'error' );
		}

		// The name the member chose is stored as typed. It has already passed
		// the username rules above, so nothing is generated from the address or
		// the display name, and nothing is quietly cut down to something else.
		$login = isset( $data['user_login'] ) ? trim( (string) $data['user_login'] ) : '';
		$email = isset( $data['user_email'] ) ? Email::normalize( $data['user_email'] ) : '';

		// The name is re-checked as a hard gate, exactly like the address below:
		// a filter that emptied the field errors still cannot create an account
		// under a name the rules refuse, and WordPress is never left to invent
		// one from the email address.
		if ( isset( $fields['user_login'] ) ) {
			$login_error = $this->username_error( $login );

			if ( '' !== $login_error ) {
				$this->flash_set(
					$form_id,
					array(
						'errors' => array( 'user_login' => $login_error ),
						'values' => $this->repopulate( $data, $fields ),
					)
				);
				$this->redirect_back( $back, 'error' );
			}
		}

		// The field validation above is repeated as a hard gate: whatever
		// reached this point, no account is created for a malformed address or
		// one whose domain does not take mail, and no activation email is sent.
		if ( isset( $data['user_email'] ) ) {
			$email_error = '' === $email ? __( 'Please enter an email address.', 'usercraft-membership' ) : Email::error( $email, true, 100 );

			if ( '' !== $email_error ) {
				$this->flash_set(
					$form_id,
					array(
						'errors' => array( 'user_email' => $email_error ),
						'values' => $this->repopulate( $data, $fields ),
					)
				);
				$this->redirect_back( $back, 'error' );
			}
		}

		// A blocked address never becomes an account, whatever the form says.
		// The check runs before the error redirect so a blocked email can never
		// slip through to wp_insert_user().
		if ( $email && $this->email_blocked( $email ) ) {
			$errors['user_email'] = __( 'This email address cannot be used on this site.', 'usercraft-membership' );
		}

		if ( $errors ) {
			$this->flash_set(
				$form_id,
				array(
					'errors' => $errors,
					'values' => $this->repopulate( $data, $fields ),
				)
			);
			$this->redirect_back( $back, 'error' );
		}

		$role = ! empty( $form['role'] ) ? $form['role'] : '';
		// A submitted role is only honoured when the active form actually
		// contains an enabled role field: a tampered request cannot inject one.
		if ( ! $role && ! empty( $data['role'] ) && isset( $fields['role'] ) && ! empty( $fields['role']['editable'] )
			&& array_key_exists( $data['role'], Usercraft()->roles()->selectable_roles() ) ) {
			$role = sanitize_key( $data['role'] );
		}
		if ( ! $role ) {
			$role = Usercraft()->options()->get( 'default_role', 'usercraft_member' );
		}

		// The setting, or a form saved before the list was restricted, may
		// still name administrator: a registration never gets that role.
		$role = Usercraft()->roles()->safe_role( $role );

		/**
		 * Filter the role assigned to a new member.
		 *
		 * @param string $role Role slug.
		 * @param array  $form Form settings.
		 * @param array  $data Submitted data.
		 */
		$role = apply_filters( 'usercraft_registration_role', $role, $form, $data );

		$status = ! empty( $form['status'] ) ? $form['status'] : Usercraft()->options()->get( 'registration_status', 'auto' );

		$first = isset( $data['first_name'] ) ? sanitize_text_field( $data['first_name'] ) : '';
		$last  = isset( $data['last_name'] ) ? sanitize_text_field( $data['last_name'] ) : '';

		$user_id = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_email'   => $email,
				'user_pass'    => isset( $data['password'] ) ? $data['password'] : wp_generate_password( 24 ),
				'first_name'   => $first,
				'last_name'    => $last,
				'display_name' => trim( $first . ' ' . $last ),
				'role'         => 'auto' === $status ? $role : 'usercraft_pending',
			)
		);

		if ( is_wp_error( $user_id ) ) {
			// The reason matters more than the box it is printed in: a taken
			// name or address goes under its own field with a sentence written
			// for this form, so the member knows which value to change.
			$code    = $user_id->get_error_code();
			$field   = 'general';
			$message = '';

			if ( 'existing_user_login' === $code ) {
				$field   = 'user_login';
				$message = __( 'This username is already taken.', 'usercraft-membership' );
			} elseif ( 'existing_user_email' === $code ) {
				$field   = 'user_email';
				$message = __( 'This email address is already registered. Sign in instead, or choose another address.', 'usercraft-membership' );
			} elseif ( 'invalid_username' === $code ) {
				$field   = 'user_login';
				$message = __( 'The username may only contain English letters, numbers, underscores and dashes.', 'usercraft-membership' );
			} elseif ( 'invalid_email' === $code || 'empty_email' === $code ) {
				$field   = 'user_email';
				$message = __( 'Please enter a valid email address.', 'usercraft-membership' );
			} else {
				$message = $user_id->get_error_message();
			}

			// A field that this form does not show cannot hold the message.
			if ( 'general' !== $field && ! isset( $fields[ $field ] ) ) {
				$field = 'general';
			}

			if ( '' === $message ) {
				$message = __( 'Something went wrong. Please try again.', 'usercraft-membership' );
			}

			$this->flash_set(
				$form_id,
				array(
					'errors' => array( $field => $message ),
					'values' => $this->repopulate( $data, $fields ),
				)
			);
			$this->redirect_back( $back, 'error' );
		}

		update_user_meta( $user_id, 'usercraft_role', $role );
		update_user_meta( $user_id, 'usercraft_registered', current_time( 'mysql' ) );

		// Save the remaining profile fields (credentials are handled above).
		$skip = array( 'user_login', 'user_email', 'password', 'password_confirm', 'terms', 'role', 'remember', 'honeypot' );
		foreach ( $fields as $id => $field ) {
			if ( in_array( $id, $skip, true ) || ! isset( $data[ $id ] ) ) {
				continue;
			}
			Usercraft()->user()->set_field( $user_id, $field, Usercraft()->fields()->sanitize( $field, $data[ $id ] ) );
		}

		$status_map = array(
			'auto'  => 'approved',
			'email' => 'email',
			'admin' => 'pending',
		);
		Usercraft()->user()->set_status( $user_id, isset( $status_map[ $status ] ) ? $status_map[ $status ] : 'approved' );

		/**
		 * Fires after a member registers successfully.
		 *
		 * @param int   $user_id User id.
		 * @param array $data    Submitted data.
		 * @param int   $form_id Form id.
		 */
		do_action( 'usercraft_user_register', $user_id, $data, $form_id );

		if ( 'email' === $status ) {
			$this->send_activation_email( $user_id );
		} elseif ( 'auto' === $status ) {
			Usercraft()->mail()->send_template( 'welcome', $user_id );
		} else {
			Usercraft()->mail()->send_template( 'pending', $user_id );
		}

		Usercraft()->mail()->notify_admin_new_user( $user_id );

		if ( 'auto' === $status ) {
			wp_set_current_user( $user_id );
			wp_set_auth_cookie( $user_id, true, is_ssl() );
		}

		$redirect = $this->submitted_redirect();
		if ( ! $redirect && ! empty( $form['redirect'] ) ) {
			$redirect = (string) $form['redirect'];
		}
		if ( ! $redirect ) {
			$redirect = 'auto' === $status ? usercraft_get_account_url( $user_id ) : $back;
		}

		/**
		 * Filter the post-registration redirect URL.
		 *
		 * @param string $redirect Redirect URL.
		 * @param int    $user_id  User id.
		 * @param string $status   Registration status.
		 */
		$redirect = apply_filters( 'usercraft_registration_redirect', $redirect, $user_id, $status );

		$this->redirect_back( $redirect, 'auto' === $status ? 'registered' : 'pending' );
	}

	/**
	 * Create an activation token and email it.
	 *
	 * @param int $user_id User id.
	 * @return bool False when the account has no usable address.
	 */
	public function send_activation_email( $user_id ) {
		$user = get_userdata( $user_id );

		// No address, no link: an account whose address cannot receive mail is
		// not handed an activation email.
		if ( ! $user || '' === (string) $user->user_email || ! Email::is_valid( $user->user_email ) ) {
			return false;
		}

		$token = wp_generate_password( 32, false );
		update_user_meta( $user_id, 'usercraft_activation_token', wp_hash_password( $token ) );
		update_user_meta( $user_id, 'usercraft_activation_expires', time() + DAY_IN_SECONDS );

		$url = add_query_arg(
			array(
				'action' => 'usercraft_activate',
				'user'   => $user_id,
				'key'    => rawurlencode( $token ),
			),
			admin_url( 'admin-post.php' )
		);

		Usercraft()->mail()->send_template( 'activation', $user_id, array( '{activate_url}' => $url ) );

		return true;
	}

	/**
	 * Handle an activation link.
	 *
	 * @return void
	 */
	public function handle_activation() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
		$user_id = isset( $_GET['user'] ) ? absint( wp_unslash( $_GET['user'] ) ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
		$key     = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';

		if ( ! $this->validate_activation( $user_id, $key ) ) {
			wp_safe_redirect( add_query_arg( 'usercraft_notice', 'activation_failed', usercraft_get_page_url( 'login' ) ) );
			exit;
		}

		delete_user_meta( $user_id, 'usercraft_activation_token' );
		delete_user_meta( $user_id, 'usercraft_activation_expires' );
		Usercraft()->user()->set_status( $user_id, 'approved' );

		/**
		 * Fires after a member activates their account.
		 *
		 * @param int $user_id User id.
		 */
		do_action( 'usercraft_user_activated', $user_id );

		wp_safe_redirect( add_query_arg( 'usercraft_notice', 'activated', usercraft_get_page_url( 'login' ) ) );
		exit;
	}

	/**
	 * Validate an activation token.
	 *
	 * @param int    $user_id User id.
	 * @param string $token   Raw token.
	 * @return bool
	 */
	public function validate_activation( $user_id, $token ) {
		$user_id = absint( $user_id );
		$token   = (string) $token;

		if ( ! $user_id || '' === $token ) {
			return false;
		}

		$stored  = (string) get_user_meta( $user_id, 'usercraft_activation_token', true );
		$expires = (int) get_user_meta( $user_id, 'usercraft_activation_expires', true );

		if ( ! $stored || ! $expires || $expires < time() ) {
			return false;
		}

		return (bool) wp_check_password( $token, $stored, $user_id );
	}

	/**
	 * Handle password reset: step `request` and step `reset`.
	 *
	 * @return void
	 */
	public function handle_password_reset() {
		$step    = isset( $_POST['step'] ) ? sanitize_key( wp_unslash( $_POST['step'] ) ) : 'request'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
		$form_id = isset( $_POST['form_id'] ) ? absint( wp_unslash( $_POST['form_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
		$page    = usercraft_get_page_url( 'password' );

		$verified = $this->verify_submission( 'usercraft_password_' . $step, $form_id );
		if ( is_wp_error( $verified ) ) {
			$this->flash_set( 'usercraft_password_' . $step, array( 'errors' => array( 'general' => $verified->get_error_message() ) ) );
			$this->redirect_back( $page, 'error' );
		}

		if ( 'reset' === $step ) {
			$key   = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
			$login = isset( $_POST['login'] ) ? sanitize_text_field( wp_unslash( $_POST['login'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
			$pass  = isset( $_POST['password'] ) ? $this->normalize_password( (string) wp_unslash( $_POST['password'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
			$pass2 = isset( $_POST['password_confirm'] ) ? $this->normalize_password( (string) wp_unslash( $_POST['password_confirm'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.

			$user = check_password_reset_key( $key, $login );

			if ( is_wp_error( $user ) ) {
				$this->flash_set( 'usercraft_password_reset', array( 'errors' => array( 'general' => __( 'This password reset link is invalid or has expired.', 'usercraft-membership' ) ) ) );
				$this->redirect_back( $page, 'error' );
			}

			$errors = array();
			if ( $pass !== $pass2 ) {
				$errors['password_confirm'] = __( 'The passwords do not match.', 'usercraft-membership' );
			}
			$strength = $this->check_password_strength( $pass );
			if ( is_wp_error( $strength ) ) {
				$errors['password'] = $strength->get_error_message();
			}

			if ( $errors ) {
				$this->flash_set( 'usercraft_password_reset', array( 'errors' => $errors ) );
				$this->redirect_back( add_query_arg( array( 'key' => rawurlencode( $key ), 'login' => rawurlencode( $login ) ), $page ), 'error' );
			}

			reset_password( $user, $pass );

			/**
			 * Fires after a member resets their password.
			 *
			 * @param int      $user_id User id.
			 * @param \WP_User $user    User object.
			 */
			do_action( 'usercraft_password_reset', $user->ID, $user );

			Usercraft()->mail()->send_template( 'password_changed', $user->ID );

			$this->redirect_back( add_query_arg( 'usercraft_notice', 'password_reset', usercraft_get_page_url( 'login' ) ) );
		}

		// The form asks for one thing, so that one value is read back and
		// sanitized as it is read rather than carried around raw.
		$data  = array( 'user_email' => isset( $_POST['usercraft_fields']['user_email'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['usercraft_fields']['user_email'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() above.
		$email = Email::normalize( $data['user_email'] );

		if ( '' === $email || ! Email::is_valid( $email ) ) {
			$this->flash_set(
				'usercraft_password_request',
				array(
					'errors' => array( 'user_email' => __( 'Please enter a valid email address.', 'usercraft-membership' ) ),
					// What was typed comes back so a typo can be corrected.
					'values' => array( 'user_email' => isset( $data['user_email'] ) ? sanitize_text_field( (string) $data['user_email'] ) : '' ),
				)
			);
			$this->redirect_back( $page, 'error' );
		}

		$user = get_user_by( 'email', $email );

		// Too many requests for one address are dropped silently, so the answer
		// is the same as for an address that is not registered at all.
		if ( $user && ! $this->email_blocked( $email ) && $this->reset_allowed( $email ) ) {
			$this->record_reset_request( $email );

			$key  = get_password_reset_key( $user );
			$link = add_query_arg(
				array(
					'key'   => rawurlencode( $key ),
					'login' => rawurlencode( $user->user_login ),
				),
				$page
			);
			Usercraft()->mail()->send_template( 'password_reset', $user->ID, array( '{password_reset_url}' => $link ) );
		}

		// Always the same response to avoid account enumeration.
		$this->redirect_back( add_query_arg( 'usercraft_notice', 'password_sent', $page ) );
	}

	/* ---------------------------------------------------------------------
	 * Hooks
	 * ------------------------------------------------------------------ */

	/**
	 * Block sign-in for members whose account is not approved.
	 *
	 * @param \WP_User|\WP_Error|null $user     User or error.
	 * @param string                  $username Username.
	 * @param string                  $password Password.
	 * @return \WP_User|\WP_Error|null
	 */
	public function block_unapproved_login( $user, $username, $password ) {
		if ( ! ( $user instanceof \WP_User ) ) {
			return $user;
		}

		$error = $this->login_error( $user );

		return $error ? $error : $user;
	}

	/**
	 * Why a member may not sign in, or null when they may.
	 *
	 * WordPress only runs the `authenticate` filters for a password sign-in,
	 * so anything that signs a member in by another route — a social provider
	 * callback, an add-on — has to ask this first. The account status, the
	 * block on an address and the `usercraft_allow_login` filter are all
	 * answered here, so every route applies the same rules.
	 *
	 * @param \WP_User|int $user Member or member id.
	 * @return \WP_Error|null
	 */
	public function login_error( $user ) {
		$user = $user instanceof \WP_User ? $user : get_userdata( absint( $user ) );

		if ( ! $user instanceof \WP_User ) {
			return new \WP_Error( 'usercraft_login_denied', __( 'You are not allowed to sign in.', 'usercraft-membership' ) );
		}

		if ( $this->email_blocked( $user->user_email ) ) {
			return new \WP_Error( 'usercraft_email_blocked', __( 'This account is not allowed to sign in on this site.', 'usercraft-membership' ) );
		}

		$status = Usercraft()->user()->status( $user->ID );

		if ( 'email' === $status ) {
			return new \WP_Error( 'usercraft_email_unconfirmed', __( 'Please confirm your email address before signing in.', 'usercraft-membership' ) );
		}
		if ( 'pending' === $status ) {
			return new \WP_Error( 'usercraft_account_pending', __( 'Your account is awaiting review. We will email you as soon as it has been approved.', 'usercraft-membership' ) );
		}
		if ( in_array( $status, array( 'rejected', 'deactivated' ), true ) ) {
			return new \WP_Error( 'usercraft_account_disabled', __( 'This account is not active. Please contact the site administrator.', 'usercraft-membership' ) );
		}

		/**
		 * Filter whether a member may sign in.
		 *
		 * @param bool     $allowed Whether sign-in is allowed.
		 * @param \WP_User $user    User.
		 */
		if ( ! apply_filters( 'usercraft_allow_login', true, $user ) ) {
			return new \WP_Error( 'usercraft_login_denied', __( 'You are not allowed to sign in.', 'usercraft-membership' ) );
		}

		return null;
	}

	/**
	 * Optionally hide the admin bar on the front end.
	 *
	 * @param bool $show Current value.
	 * @return bool
	 */
	public function maybe_hide_admin_bar( $show ) {
		if ( is_admin() ) {
			return $show;
		}
		$user_id = get_current_user_id();
		if ( ! $user_id || user_can( $user_id, 'manage_options' ) ) {
			return $show;
		}
		// The option is “Show the WordPress admin bar to members”: on means
		// show. Reading it the other way round hid the bar when it was switched
		// on, which is the opposite of what the label promises.
		return (bool) Usercraft()->options()->get( 'show_admin_bar', 1 );
	}

	/**
	 * Keep disabled members out of the account pages.
	 *
	 * @return void
	 */
	public function guard_account_pages() {
		if ( ! is_user_logged_in() || is_admin() ) {
			return;
		}

		$status = Usercraft()->user()->status( get_current_user_id() );

		if ( in_array( $status, array( 'rejected', 'deactivated' ), true ) ) {
			wp_logout();
			wp_safe_redirect( add_query_arg( 'usercraft_notice', 'account_disabled', usercraft_get_page_url( 'login' ) ) );
			exit;
		}
	}
}
