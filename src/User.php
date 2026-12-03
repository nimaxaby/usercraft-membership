<?php
declare(strict_types=1);

/**
 * User data access, statuses and profile URLs.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class User.
 */
class User {

	/**
	 * User statuses.
	 *
	 * @return array<string,string>
	 */
	public function statuses() {
		return array(
			'approved'    => __( 'Approved', 'usercraft-membership' ),
			'pending'     => __( 'Pending review', 'usercraft-membership' ),
			'email'       => __( 'Awaiting email confirmation', 'usercraft-membership' ),
			'rejected'    => __( 'Rejected', 'usercraft-membership' ),
			'deactivated' => __( 'Deactivated', 'usercraft-membership' ),
		);
	}

	/**
	 * Register front-end profile URLs.
	 *
	 * @return void
	 */
	public function init() {
		add_filter( 'query_vars', array( $this, 'query_vars' ) );
		add_action( 'init', array( $this, 'add_rewrite_rules' ), 20 );
		// Resolved from the request itself, so a profile address keeps working
		// even when the stored rewrite rules are older than this release.
		add_filter( 'request', array( $this, 'resolve_profile_request' ), 20 );
		add_filter( 'redirect_canonical', array( $this, 'skip_canonical' ), 10, 2 );
		add_filter( 'document_title_parts', array( $this, 'profile_title' ) );
		add_filter( 'body_class', array( $this, 'body_class' ) );
	}

	/**
	 * Register the `usercraft_user` query var.
	 *
	 * @param array $vars Query vars.
	 * @return array
	 */
	public function query_vars( $vars ) {
		$vars[] = 'usercraft_user';
		return $vars;
	}

	/**
	 * Profile URL base slug.
	 *
	 * @return string
	 */
	public function profile_base() {
		$base = Usercraft()->options()->get_filtered( 'profile_base', 'member' );
		$base = sanitize_title( $base );
		return $base ? $base : 'member';
	}

	/**
	 * Pretty profile URLs enabled?
	 *
	 * @return bool
	 */
	public function pretty_profiles() {
		return (bool) Usercraft()->options()->get( 'pretty_profiles', 1 ) && get_option( 'permalink_structure' );
	}

	/**
	 * Every address a profile can be reached at.
	 *
	 * The current base comes first. A base the site used before is kept too, so
	 * a link that was shared or indexed before the owner renamed the profile
	 * address still opens the same profile. A base a real page already uses is
	 * left to that page.
	 *
	 * @return string[]
	 */
	public function profile_bases() {
		$bases = array( $this->profile_base() );

		foreach ( (array) Usercraft()->options()->get( 'profile_base_history', array() ) as $base ) {
			$base = sanitize_title( (string) $base );

			if ( '' !== $base ) {
				$bases[] = $base;
			}
		}

		$current = $this->profile_base();

		return array_values(
			array_filter(
				array_unique( $bases ),
				static function ( $base ) use ( $current ) {
					return $base === $current || ! get_page_by_path( $base );
				}
			)
		);
	}

	/**
	 * Remember a base that is being replaced.
	 *
	 * Called when the owner changes the profile address, so the previous one
	 * keeps working instead of turning every existing link into a 404.
	 *
	 * @param string $base Base that was in use.
	 * @return void
	 */
	public function remember_profile_base( $base ) {
		$base = sanitize_title( (string) $base );

		if ( '' === $base ) {
			return;
		}

		$history = array_map( 'sanitize_title', (array) Usercraft()->options()->get( 'profile_base_history', array() ) );
		$history = array_values( array_filter( $history ) );

		if ( in_array( $base, $history, true ) ) {
			return;
		}

		$history[] = $base;

		Usercraft()->options()->update( 'profile_base_history', array_slice( array_unique( $history ), -5 ) );
	}

	/**
	 * Add the profile rewrite rule.
	 *
	 * @return void
	 */
	public function add_rewrite_rules() {
		if ( ! $this->pretty_profiles() ) {
			return;
		}
		$page_id = Usercraft()->options()->page_id( 'user' );
		if ( ! $page_id ) {
			return;
		}
		add_rewrite_rule(
			'^' . $this->profile_base() . '/([^/]+)/?$',
			'index.php?page_id=' . absint( $page_id ) . '&usercraft_user=$matches[1]',
			'top'
		);
	}

	/**
	 * Recognise a profile address without relying on the stored rewrite rules.
	 *
	 * WordPress keeps its rewrite rules in the database and only rebuilds them
	 * when something asks it to. An update does not, so a release that changes
	 * how a profile address looks finds the old rules still in place and every
	 * existing profile link ends at a 404. Reading the address here closes that
	 * window: `/member/name` (or the profile page's own `/profile/name`) is
	 * matched against the request path, and a real page, post or archive at the
	 * same address always keeps it.
	 *
	 * @param array $vars Query vars WordPress matched for this request.
	 * @return array
	 */
	public function resolve_profile_request( $vars ) {
		$vars = is_array( $vars ) ? $vars : array();

		if ( ! empty( $vars['usercraft_user'] ) || is_admin() ) {
			return $vars;
		}

		if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return $vars;
		}

		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';

		if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
			return $vars;
		}

		// Anything that resolves to real content keeps its address. The catch-all
		// page rule is the one exception: it matches `/member/name` first when
		// the profile rule is missing, and that page does not exist.
		if ( $vars && $this->request_is_real( $vars ) ) {
			return $vars;
		}

		$slug = $this->profile_slug_from_path( $this->request_path() );

		if ( '' === $slug ) {
			return $vars;
		}

		$user    = $this->find_user( $slug );
		$page_id = Usercraft()->options()->page_id( 'user' );

		// An unknown name is left to WordPress: the site's own 404 says
		// “not found” far better than a wrong profile would.
		if ( ! $user || ! $page_id ) {
			return $vars;
		}

		return array(
			'page_id' => absint( $page_id ),
			'usercraft_user' => $user->user_nicename,
		);
	}

	/**
	 * Does a matched request point at something that exists?
	 *
	 * @param array $vars Query vars.
	 * @return bool
	 */
	private function request_is_real( array $vars ) {
		if ( isset( $vars['error'] ) ) {
			return false;
		}

		if ( isset( $vars['pagename'] ) ) {
			$page = get_page_by_path( (string) $vars['pagename'] );

			return $page && 'publish' === $page->post_status;
		}

		if ( isset( $vars['attachment'] ) ) {
			return (bool) get_page_by_path( (string) $vars['attachment'], OBJECT, 'attachment' );
		}

		if ( isset( $vars['name'] ) ) {
			$posts = get_posts(
				array(
					'name'             => (string) $vars['name'],
					'post_type'        => 'any',
					'post_status'      => 'publish',
					'numberposts'      => 1,
					'suppress_filters' => false,
				)
			);

			return (bool) $posts;
		}

		return true;
	}

	/**
	 * The path this request asked for, without the site's own prefix.
	 *
	 * @return string
	 */
	private function request_path() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( (string) wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$path = wp_parse_url( $uri, PHP_URL_PATH );

		if ( ! is_string( $path ) || '' === $path ) {
			return '';
		}

		$path = rawurldecode( $path );
		$home = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$home = is_string( $home ) ? untrailingslashit( $home ) : '';

		if ( '' !== $home && 0 === strpos( $path, $home ) ) {
			$path = substr( $path, strlen( $home ) );
		}

		return trim( (string) $path, '/' );
	}

	/**
	 * The member name in a profile path.
	 *
	 * Both the profile base (`/member/name`) and the profile page's own
	 * address (`/profile/name`) are accepted, because a link saved before the
	 * base was changed still has to open the same profile.
	 *
	 * @param string $path Request path.
	 * @return string Sanitised member name, or an empty string.
	 */
	private function profile_slug_from_path( $path ) {
		$path = trim( (string) $path, '/' );

		if ( '' === $path ) {
			return '';
		}

		$bases = $this->profile_bases();
		$page  = get_post( Usercraft()->options()->page_id( 'user' ) );

		if ( $page && 'page' === $page->post_type ) {
			$bases[] = (string) $page->post_name;
		}

		foreach ( array_unique( array_filter( $bases ) ) as $base ) {
			if ( 0 !== strpos( $path, $base . '/' ) ) {
				continue;
			}

			$rest = substr( $path, strlen( $base ) + 1 );

			// One segment only: a profile address is never a sub-page.
			if ( '' === $rest || false !== strpos( $rest, '/' ) ) {
				continue;
			}

			$slug = sanitize_title( $rest );

			if ( '' !== $slug ) {
				return $slug;
			}
		}

		return '';
	}

	/**
	 * Find a member by name or id.
	 *
	 * @param string $slug Member name (user_nicename) or a numeric id.
	 * @return \WP_User|null
	 */
	private function find_user( $slug ) {
		$slug = (string) $slug;

		if ( '' === $slug ) {
			return null;
		}

		$user = ctype_digit( $slug ) ? get_userdata( absint( $slug ) ) : get_user_by( 'slug', $slug );

		return $user instanceof \WP_User ? $user : null;
	}

	/**
	 * The member name this request asked for, if it asked for one.
	 *
	 * Lets a screen tell “nobody asked for a profile, so show mine” apart from
	 * “a profile was asked for and it is not there”.
	 *
	 * @return string
	 */
	public function requested_profile_slug() {
		$slug = get_query_var( 'usercraft_user' );

		return '' === (string) $slug ? '' : sanitize_title( (string) $slug );
	}

	/**
	 * Do not redirect pretty profiles to the bare page URL.
	 *
	 * @param string|false $redirect Redirect URL.
	 * @param string       $request  Requested URL.
	 * @return string|false
	 */
	public function skip_canonical( $redirect, $request ) {
		if ( get_query_var( 'usercraft_user' ) ) {
			return false;
		}
		return $redirect;
	}

	/**
	 * Profile page titles.
	 *
	 * @param array $parts Title parts.
	 * @return array
	 */
	public function profile_title( $parts ) {
		$user = $this->get_viewed_user();
		if ( $user ) {
			// A profile the visitor may not open does not announce whose it is
			// in the page title either: the name was the one piece of it that
			// still reached every visitor.
			$parts['title'] = Usercraft()->access()->can_view_profile( $user->ID )
				? usercraft_get_display_name( $user->ID )
				: __( 'Member profile', 'usercraft-membership' );
		}
		return $parts;
	}

	/**
	 * Add a helpful body class on Usercraft screens.
	 *
	 * @param array $classes Body classes.
	 * @return array
	 */
	public function body_class( $classes ) {
		if ( $this->get_viewed_user() ) {
			$classes[] = 'uc-profile-page';
		}
		$classes[] = 'uc-' . ( is_rtl() ? 'rtl' : 'ltr' );
		return $classes;
	}

	/**
	 * The user being viewed on the current request.
	 *
	 * @return \WP_User|null
	 */
	public function get_viewed_user() {
		$slug = get_query_var( 'usercraft_user' );
		if ( $slug ) {
			return $this->find_user( sanitize_title( (string) $slug ) );
		}

		if ( is_page() && Usercraft()->options()->page_id( 'user' ) === get_the_ID() ) {
			$user = get_userdata( get_current_user_id() );
			return $user ? $user : null;
		}

		return null;
	}

	/**
	 * Current user id: profile owner on profile pages, otherwise the visitor.
	 *
	 * @return int
	 */
	public function current_id() {
		$viewed = $this->get_viewed_user();
		if ( $viewed ) {
			return (int) $viewed->ID;
		}
		return get_current_user_id();
	}

	/**
	 * Read a user's field value.
	 *
	 * @param int   $user_id User id.
	 * @param array $field   Field definition.
	 * @return mixed
	 */
	public function get_field( $user_id, $field ) {
		$user = get_userdata( absint( $user_id ) );
		if ( ! $user ) {
			return '';
		}

		switch ( $field['id'] ) {
			case 'user_login':
			case 'username_or_email':
				return $user->user_login;
			case 'user_email':
				return $user->user_email;
			case 'display_name':
				return $user->display_name;
			case 'nickname':
				return $user->nickname;
			case 'website':
				return $user->user_url;
			case 'description':
				return get_user_meta( $user->ID, 'description', true );
			case 'role':
				return isset( $user->roles[0] ) ? $user->roles[0] : '';
			case 'password':
			case 'password_confirm':
			case 'terms':
			case 'remember':
				return '';
			case 'avatar':
			case 'cover':
				return get_user_meta( $user->ID, $field['meta_key'], true );
			case 'privacy':
				return get_user_meta( $user->ID, 'usercraft_hide_from_lower', true );
			case 'social_links':
				return Usercraft()->social_links()->links( $user->ID );
		}

		$key = ! empty( $field['meta_key'] ) ? $field['meta_key'] : $field['id'];
		return get_user_meta( $user->ID, $key, true );
	}

	/**
	 * Save a field value onto a user record.
	 *
	 * @param int   $user_id User id.
	 * @param array $field   Field definition.
	 * @param mixed $value   Sanitized value.
	 * @return void
	 */
	public function set_field( $user_id, $field, $value ) {
		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return;
		}

		if ( in_array( $field['id'], array( 'password', 'password_confirm', 'terms', 'remember' ), true ) ) {
			return;
		}

		// Front-end profile fields must never overwrite role or internal /
		// security-sensitive meta keys, even if a form declares such a field.
		$forbidden = array(
			'role', 'wp_capabilities', 'wp_user_level', 'usercraft_status',
			'usercraft_verified', 'usercraft_email_code', 'session_tokens', 'usercraft_role',
		);
		$meta_key = isset( $field['meta_key'] ) ? (string) $field['meta_key'] : (string) $field['id'];
		if ( in_array( (string) $field['id'], $forbidden, true )
			|| in_array( $meta_key, $forbidden, true ) ) {
			return;
		}

		switch ( $field['id'] ) {
			case 'user_email':
			case 'display_name':
			case 'website':
			case 'nickname':
				$data = array( 'ID' => $user_id );
				if ( 'user_email' === $field['id'] ) {
					/**
					 * Whether a profile form may change the address on the account.
					 *
					 * An address is what a password reset is sent to, so a member
					 * cannot quietly move it to a mailbox they do not own. The
					 * default is no: the change is skipped, and a site that verifies
					 * the new address first can switch this on.
					 *
					 * @param bool  $allow Whether to write the new address.
					 * @param int   $user_id Account being saved.
					 * @param array $field   Field definition.
					 */
					$allow = (bool) apply_filters( 'usercraft_allow_unverified_email_change', false, $user_id, $field );

					// Someone who may edit this account (an administrator on the
					// member screen) is not the member changing their own.
					if ( ! $allow && current_user_can( 'edit_user', $user_id ) ) {
						$allow = true;
					}

					if ( ! $allow ) {
						break;
					}

					$data['user_email'] = $value;
				} elseif ( 'display_name' === $field['id'] ) {
					$data['display_name'] = $value;
				} elseif ( 'website' === $field['id'] ) {
					$data['user_url'] = $value;
				} else {
					$data['nickname'] = $value;
				}
				$result = wp_update_user( $data );
				if ( is_wp_error( $result ) ) {
					return;
				}
				break;

			case 'description':
				wp_update_user(
					array(
						'ID'          => $user_id,
						'description' => $value,
					)
				);
				break;

			case 'privacy':
				update_user_meta( $user_id, 'usercraft_hide_from_lower', empty( $value ) ? 0 : 1 );
				break;

			case 'social_links':
				// Stores a clean list of network/url pairs, whatever shape the
				// submitted (or legacy) value had.
				update_user_meta( $user_id, 'usercraft_social_links', Usercraft()->social_links()->normalize( $value ) );
				break;

			default:
				$key = ! empty( $field['meta_key'] ) ? $field['meta_key'] : $field['id'];
				if ( in_array( $key, $forbidden, true ) ) {
					return;
				}
				update_user_meta( $user_id, $key, $value );
				break;
		}

		// first_name / last_name also refresh the display name when untouched.
		if ( in_array( $field['id'], array( 'first_name', 'last_name' ), true ) ) {
			$user = get_userdata( $user_id );
			$auto = trim( $user->first_name . ' ' . $user->last_name );
			if ( $auto && $auto !== $user->display_name && ! get_user_meta( $user_id, 'usercraft_display_name_custom', true ) ) {
				wp_update_user(
					array(
						'ID'           => $user_id,
						'display_name' => $auto,
					)
				);
			}
		}

		if ( 'display_name' === $field['id'] ) {
			update_user_meta( $user_id, 'usercraft_display_name_custom', 1 );
		}

		/**
		 * Fires after a single user field is saved.
		 *
		 * @param int   $user_id User id.
		 * @param array $field   Field definition.
		 * @param mixed $value   Saved value.
		 */
		do_action( 'usercraft_after_user_field_saved', $user_id, $field, $value );
	}

	/**
	 * Remove a stored field value (used by the image/file “remove” control).
	 *
	 * @param int   $user_id User id.
	 * @param array $field   Field definition.
	 * @return void
	 */
	public function remove_field( $user_id, $field ) {
		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return;
		}

		$key = ! empty( $field['meta_key'] ) ? $field['meta_key'] : $field['id'];
		delete_user_meta( $user_id, $key );

		/**
		 * Fires after a single user field is removed.
		 *
		 * @param int   $user_id User id.
		 * @param array $field   Field definition.
		 */
		do_action( 'usercraft_removed_user_field', $user_id, $field );
	}

	/**
	 * Convenience meta accessor.
	 *
	 * @param string   $key     Meta key.
	 * @param int|null $user_id User id.
	 * @return mixed
	 */
	public function get_meta( $key, $user_id = null ) {
		$user_id = $user_id ? absint( $user_id ) : $this->current_id();
		return $user_id ? get_user_meta( $user_id, $key, true ) : '';
	}

	/**
	 * Convenience meta setter.
	 *
	 * @param string   $key     Meta key.
	 * @param mixed    $value   Value.
	 * @param int|null $user_id User id.
	 * @return void
	 */
	public function update_meta( $key, $value, $user_id = null ) {
		$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
		if ( $user_id ) {
			update_user_meta( $user_id, $key, $value );
		}
	}

	/**
	 * Display name with a safe fallback.
	 *
	 * @param int|null $user_id User id.
	 * @return string
	 */
	public function display_name( $user_id = null ) {
		$user = get_userdata( $user_id ? absint( $user_id ) : $this->current_id() );
		return $user ? $user->display_name : '';
	}

	/**
	 * Account status.
	 *
	 * @param int|null $user_id User id.
	 * @return string
	 */
	public function status( $user_id = null ) {
		$user_id = $user_id ? absint( $user_id ) : $this->current_id();
		if ( ! $user_id ) {
			return '';
		}
		$status = get_user_meta( $user_id, 'usercraft_status', true );
		if ( ! $status ) {
			$status = 'approved';
		}

		/**
		 * Filter a member's account status.
		 *
		 * @param string $status  Status slug.
		 * @param int    $user_id User id.
		 */
		return apply_filters( 'usercraft_user_status', $status, $user_id );
	}

	/**
	 * Has a member kept a notification preference enabled?
	 *
	 * An unset preference counts as enabled so existing members keep receiving
	 * the emails they used to get.
	 *
	 * @param int    $user_id User id.
	 * @param string $type    Preference slug: account, messages or comments.
	 * @return bool
	 */
	public function notifications_enabled( $user_id, $type ) {
		$type   = sanitize_key( $type );
		$stored = get_user_meta( absint( $user_id ), 'usercraft_notify_' . $type, true );

		/**
		 * Filter whether a member receives a notification type.
		 *
		 * @param bool   $enabled Whether the email should be sent.
		 * @param int    $user_id User id.
		 * @param string $type    Preference slug.
		 */
		return (bool) apply_filters( 'usercraft_notification_enabled', '0' !== (string) $stored, $user_id, $type );
	}

	/**
	 * Update the account status and keep roles in sync.
	 *
	 * @param int    $user_id User id.
	 * @param string $status  Status slug.
	 * @return void
	 */
	public function set_status( $user_id, $status ) {
		$user_id = absint( $user_id );
		if ( ! $user_id || ! array_key_exists( $status, $this->statuses() ) ) {
			return;
		}

		$previous = $this->status( $user_id );
		update_user_meta( $user_id, 'usercraft_status', $status );

		$user = new \WP_User( $user_id );

		if ( 'approved' === $status ) {
			$role = get_user_meta( $user_id, 'usercraft_role', true );
			// The stored role wins, whatever it is: an administrator whose account
			// is approved keeps the role she has. Only the fallback is restricted,
			// because it is the value every registration would receive.
			$role = $role && get_role( $role ) ? $role : Usercraft()->roles()->safe_role( Usercraft()->options()->get( 'default_role', 'usercraft_member' ) );
			if ( $role && isset( $user->roles[0] ) && $user->roles[0] !== $role ) {
				$user->set_role( $role );
			}
		} else {
			$this->store_intended_role( $user_id );
			$user->set_role( 'usercraft_pending' );
		}

		/**
		 * Fires when a member's status changes.
		 *
		 * @param int    $user_id  User id.
		 * @param string $status   New status.
		 * @param string $previous Previous status.
		 */
		do_action( 'usercraft_user_status_changed', $user_id, $status, $previous );

		if ( 'approved' === $status && 'pending' === $previous ) {
			Usercraft()->mail()->send_template( 'account_approved', $user_id );
		} elseif ( 'rejected' === $status ) {
			Usercraft()->mail()->send_template( 'account_rejected', $user_id );
		}
	}

	/**
	 * Remember the role the member should get once approved.
	 *
	 * @param int    $user_id User id.
	 * @param string $role    Role slug.
	 * @return void
	 */
	public function store_intended_role( $user_id, $role = '' ) {
		if ( $role && get_role( $role ) ) {
			update_user_meta( $user_id, 'usercraft_role', $role );
			return;
		}
		$stored = get_user_meta( $user_id, 'usercraft_role', true );
		if ( ! $stored ) {
			$user  = new \WP_User( $user_id );
			$roles = (array) $user->roles;
			$role  = $roles ? reset( $roles ) : Usercraft()->roles()->safe_role( Usercraft()->options()->get( 'default_role', 'usercraft_member' ) );
			update_user_meta( $user_id, 'usercraft_role', $role );
		}
	}

	/**
	 * Profile URL for a user.
	 *
	 * With public profiles switched off there is no profile screen to link to.
	 * A member's own links then open their account page, which is theirs, and
	 * a link to somebody else opens that member's posts instead: handing out
	 * the account page for another member would open the visitor's own account
	 * under a name that belongs to a different person. Callers that print a
	 * "View profile" label check the setting themselves and leave the button
	 * out, so this is only the destination for the links that remain.
	 *
	 * @param int|null $user_id User id.
	 * @return string
	 */
	public function profile_url( $user_id = null ) {
		$wanted = $user_id ? absint( $user_id ) : $this->current_id();

		if ( ! Usercraft()->options()->get( 'profile_enabled', 1 ) ) {
			if ( ! $wanted || get_current_user_id() === (int) $wanted ) {
				return usercraft_get_account_url();
			}

			return get_author_posts_url( (int) $wanted );
		}

		$user = get_userdata( $wanted );
		if ( ! $user ) {
			return usercraft_get_page_url( 'user' );
		}

		if ( $this->pretty_profiles() ) {
			return home_url( user_trailingslashit( $this->profile_base() . '/' . $user->user_nicename ) );
		}

		return add_query_arg( 'usercraft_user', $user->user_nicename, usercraft_get_page_url( 'user' ) );
	}

	/**
	 * Avatar markup.
	 *
	 * @param int|null $user_id User id.
	 * @param int      $size    Pixel size.
	 * @param array    $args    Extra attributes: class, alt.
	 * @return string
	 */
	public function avatar( $user_id = null, $size = 96, $args = array() ) {
		$user_id = $user_id ? absint( $user_id ) : $this->current_id();
		$size    = absint( $size ) ? absint( $size ) : 96;
		$args    = wp_parse_args(
			$args,
			array(
				'class' => 'uc-avatar',
				'alt'   => $this->display_name( $user_id ),
			)
		);

		$attachment_id = (int) get_user_meta( $user_id, 'usercraft_avatar', true );

		if ( $attachment_id ) {
			// A real square crop, made when the photo was uploaded. The photo is
			// never squeezed into the round frame: the edges are cut off instead,
			// and the file the browser grabs is a small candidate from the srcset
			// rather than the original upload.
			$image_size = Usercraft()->uploader()->ensure_size( $attachment_id, 'uc-avatar' );

			$img = wp_get_attachment_image(
				$attachment_id,
				$image_size ? $image_size : array( $size, $size ),
				false,
				array(
					'class'    => $args['class'] . ' uc-avatar-custom',
					'alt'      => $args['alt'],
					'loading'  => 'lazy',
					'decoding' => 'async',
					'sizes'    => $size . 'px',
				)
			);
		} else {
			$img = get_avatar(
				$user_id,
				$size,
				'',
				$args['alt'],
				array(
					'class'   => $args['class'],
					'loading' => 'lazy',
				)
			);
		}

		/**
		 * Filter a member avatar.
		 *
		 * @param string $img     Avatar HTML.
		 * @param int    $user_id User id.
		 * @param int    $size    Size.
		 */
		return apply_filters( 'usercraft_avatar', $img, $user_id, $size );
	}

	/**
	 * Cover photo markup (empty when not set).
	 *
	 * @param int|null $user_id User id.
	 * @return string
	 */
	public function cover( $user_id = null ) {
		$user_id = $user_id ? absint( $user_id ) : $this->current_id();

		// Hiding covers is one switch: nothing is deleted, and turning it back
		// on brings every cover back.
		if ( ! Usercraft()->options()->get( 'cover_visible', 1 ) ) {
			return '';
		}

		$id = (int) get_user_meta( $user_id, 'usercraft_cover', true );

		if ( ! $id ) {
			return $this->default_cover();
		}

		// The stored file keeps its own aspect ratio and is only scaled down.
		// Which part of it shows is decided in CSS by `object-fit: cover` plus
		// `object-position`, so the photo is never squeezed and a member can
		// move it inside the cover box.
		$size = Usercraft()->uploader()->ensure_size( $id, 'uc-cover', 'large' );
		$pos  = $this->cover_position( $user_id );

		return wp_get_attachment_image(
			$id,
			$size,
			false,
			array(
				'class'           => 'uc-cover-image',
				'loading'         => 'lazy',
				'decoding'        => 'async',
				'style'           => sprintf( 'object-position:%1$d%% %2$d%%;', $pos['x'], $pos['y'] ),
				'data-uc-cover-x' => (string) $pos['x'],
				'data-uc-cover-y' => (string) $pos['y'],
			)
		);
	}

	/**
	 * The cover a member without one is shown.
	 *
	 * The site owner may give an image address or an attachment id. A missing
	 * file answers with nothing rather than a broken image.
	 *
	 * @return string
	 */
	public function default_cover() {
		$value = trim( (string) Usercraft()->options()->get( 'default_cover', '' ) );

		if ( '' === $value ) {
			return '';
		}

		$url  = '';
		$args = array(
			'class'    => 'uc-cover-image uc-cover-default',
			'loading'  => 'lazy',
			'decoding' => 'async',
		);

		if ( ctype_digit( $value ) ) {
			$id = absint( $value );

			if ( ! $id || ! wp_attachment_is_image( $id ) ) {
				return '';
			}

			$size = $this->uploader_size( $id );
			$img  = wp_get_attachment_image( $id, $size, false, $args );

			/**
			 * Filter the default cover markup.
			 *
			 * @param string $img   Image markup, or an empty string.
			 * @param string $value Stored setting.
			 */
			return (string) apply_filters( 'usercraft_default_cover', $img, $value );
		}

		$url = esc_url( $value );

		if ( ! $url ) {
			return '';
		}

		$img = sprintf(
			'<img src="%s" class="%s" loading="lazy" decoding="async" alt="" />',
			esc_url( $url ),
			esc_attr( $args['class'] )
		);

		/** This filter is documented above. */
		return (string) apply_filters( 'usercraft_default_cover', $img, $value );
	}

	/**
	 * Registered cover size to render from, when the attachment has one.
	 *
	 * @param int $attachment_id Attachment id.
	 * @return string
	 */
	private function uploader_size( $attachment_id ) {
		return Usercraft()->uploader()->ensure_size( $attachment_id, 'uc-cover', 'large' );
	}

	/**
	 * May this member upload a profile photo right now?
	 *
	 * The site owner can close photo uploads on their own, and a role that is
	 * not allowed to upload files never gets one either. The two switches are
	 * separate: a site can take the cover away and keep the photo.
	 *
	 * @param int|null $user_id Member.
	 * @return bool
	 */
	public function can_upload_avatar( $user_id = null ) {
		$user_id = $user_id ? absint( $user_id ) : get_current_user_id();

		if ( ! $user_id || ! Usercraft()->options()->get( 'avatar_upload', 1 ) ) {
			return false;
		}

		return (bool) Usercraft()->roles()->can( 'can_upload', $user_id );
	}

	/**
	 * May this member upload a cover right now?
	 *
	 * @param int|null $user_id Member.
	 * @return bool
	 */
	public function can_upload_cover( $user_id = null ) {
		$user_id = $user_id ? absint( $user_id ) : get_current_user_id();

		if ( ! $user_id || ! Usercraft()->options()->get( 'cover_upload', 1 ) ) {
			return false;
		}

		return (bool) Usercraft()->roles()->can( 'can_upload', $user_id );
	}

	/**
	 * Which point of the cover photo stays visible.
	 *
	 * Stored as the pair of percentages CSS `object-position` takes, and kept
	 * out of the attachment itself so the same upload can be re-framed later
	 * without touching the file.
	 *
	 * @param int|null $user_id User id.
	 * @return array<string,int>
	 */
	public function cover_position( $user_id = null ) {
		$user_id = $user_id ? absint( $user_id ) : $this->current_id();
		$stored  = get_user_meta( $user_id, 'usercraft_cover_position', true );
		$pos     = array(
			'x' => 50,
			'y' => 50,
		);

		if ( is_string( $stored ) && preg_match( '/^\s*(\d{1,3})\s*,\s*(\d{1,3})\s*$/', $stored, $matches ) ) {
			$pos = array(
				'x' => max( 0, min( 100, (int) $matches[1] ) ),
				'y' => max( 0, min( 100, (int) $matches[2] ) ),
			);
		}

		/**
		 * Filter the point of the cover photo that stays visible.
		 *
		 * @param array    $pos     x / y percentages.
		 * @param int|null $user_id Member.
		 */
		return apply_filters( 'usercraft_cover_position', $pos, $user_id );
	}

	/**
	 * Remember which part of the cover photo shows.
	 *
	 * @param int $user_id Member.
	 * @param int $x       Horizontal percentage.
	 * @param int $y       Vertical percentage.
	 * @return bool
	 */
	public function set_cover_position( $user_id, $x, $y ) {
		$user_id = absint( $user_id );

		if ( ! $user_id ) {
			return false;
		}

		$x = max( 0, min( 100, (int) $x ) );
		$y = max( 0, min( 100, (int) $y ) );

		return update_user_meta( $user_id, 'usercraft_cover_position', $x . ',' . $y );
	}

	/**
	 * Delete a member account and fire the related hooks/emails.
	 *
	 * @param int $user_id  User id.
	 * @param int $reassign Reassign posts to this user id.
	 * @return bool
	 */
	public function delete( $user_id, $reassign = 0 ) {
		$user_id = absint( $user_id );
		if ( ! $user_id || user_can( $user_id, 'manage_options' ) ) {
			return false;
		}

		Usercraft()->mail()->send_template( 'account_deleted', $user_id );

		/**
		 * Fires right before a member account is deleted.
		 *
		 * @param int $user_id User id.
		 */
		do_action( 'usercraft_before_user_delete', $user_id );

		require_once ABSPATH . 'wp-admin/includes/user.php';
		$deleted = wp_delete_user( $user_id, $reassign ? $reassign : null );

		/**
		 * Fires after a member account is deleted.
		 *
		 * @param int $user_id User id.
		 */
		do_action( 'usercraft_after_user_delete', $user_id );

		return (bool) $deleted;
	}

	/**
	 * Query members (used by the directory).
	 *
	 * @param array $args WP_User_Query arguments.
	 * @return \WP_User_Query
	 */
	public function query( $args = array() ) {
		/**
		 * Filter member query arguments before running the query.
		 *
		 * @param array $args WP_User_Query arguments.
		 */
		$args = apply_filters( 'usercraft_prepare_user_query_args', $args );

		$query = new \WP_User_Query( $args );

		/**
		 * Fires after a member query ran.
		 *
		 * @param \WP_User_Query $query The query.
		 * @param array          $args  Arguments.
		 */
		do_action( 'usercraft_user_after_query', $query, $args );

		return $query;
	}
}
