<?php
declare(strict_types=1);

/**
 * Front-end profile pages.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Profile.
 */
class Profile {

	/**
	 * User meta holding a verified member's pending profile change.
	 *
	 * @var string
	 */
	const CHANGE_META = 'usercraft_profile_change';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_filter( 'usercraft_notices', array( $this, 'notices' ) );
		add_action( 'admin_post_usercraft_profile', array( $this, 'handle_update' ) );
		add_action( 'admin_post_usercraft_approve_profile_change', array( $this, 'handle_approve_change' ) );
		add_action( 'admin_post_usercraft_reject_profile_change', array( $this, 'handle_reject_change' ) );
		add_filter( 'author_link', array( $this, 'author_link' ), 10, 2 );
		add_action( 'wp_head', array( $this, 'maybe_noindex' ), 1 );
		add_action( 'template_redirect', array( $this, 'maybe_redirect_to_account' ) );
	}

	/**
	 * Send a profile address to the account page when profiles are switched off.
	 *
	 * The profile screen can be reached three ways — its own page, a pretty
	 * address and a `?usercraft_user=` link left in a bookmark — so the request is
	 * recognised from the page it resolved to as well as from the member it
	 * names. A site that never turned profiles on still has no profile page to
	 * land on, and this is what keeps an old link from showing an empty one.
	 *
	 * @return void
	 */
	public function maybe_redirect_to_account() {
		if ( Usercraft()->options()->get( 'profile_enabled', 1 ) || is_admin() ) {
			return;
		}

		$page_id    = (int) Usercraft()->pages()->page_id( 'user' );
		$is_profile = ( $page_id && is_page( $page_id ) ) || '' !== (string) get_query_var( 'usercraft_user' );

		if ( ! $is_profile ) {
			return;
		}

		wp_safe_redirect( usercraft_get_account_url(), 302 );
		exit;
	}

	/**
	 * Keep member profiles out of search results when the owner asked for it.
	 *
	 * @return void
	 */
	public function maybe_noindex() {
		if ( ! Usercraft()->options()->get( 'seo_noindex_profiles', 0 ) ) {
			return;
		}

		if ( ! Usercraft()->user()->get_viewed_user() ) {
			return;
		}

		echo '<meta name="robots" content="noindex, follow" />' . "\n";
	}

	/**
	 * Handle the standalone profile edit form.
	 *
	 * The account area posts through `usercraft_account` instead; this handler backs
	 * `[usercraft_profile mode="edit"]` and third-party embeds.
	 *
	 * @return void
	 */
	public function handle_update() {
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( usercraft_get_page_url( 'login' ) );
			exit;
		}

		$form_id = isset( $_POST['form_id'] ) ? absint( wp_unslash( $_POST['form_id'] ) ) : Usercraft()->forms()->core_form_id( 'profile' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
		$user_id = get_current_user_id();
		$back    = wp_get_referer() ? wp_get_referer() : usercraft_get_profile_url( $user_id );

		$verified = Usercraft()->auth()->verify_submission( 'usercraft_profile_' . $form_id, $form_id );
		if ( is_wp_error( $verified ) ) {
			Usercraft()->auth()->flash_set( $form_id, array( 'errors' => array( 'general' => $verified->get_error_message() ) ) );
			Usercraft()->auth()->redirect_back( $back, 'error' );
		}

		$fields = Usercraft()->fields()->get_form_fields( $form_id, array( 'mode' => 'profile', 'user_id' => $user_id ) );
		$data   = Usercraft()->fields()->sanitize_submission( $fields, isset( $_POST['usercraft_fields'] ) ? (array) wp_unslash( $_POST['usercraft_fields'] ) : array() ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the form's nonce is verified by Usercraft()->auth()->verify_submission() above; the values are then sanitized per field type by sanitize_submission().

		$errors = Usercraft()->fields()->validate( $fields, $data, array( 'user_id' => $user_id ) );

		/** This filter is documented in includes/class-account.php */
		$errors = apply_filters( 'usercraft_account_update_errors', $errors, $data, $user_id );

		$held = false;

		if ( ! $errors ) {
			$held = $this->save_fields( $user_id, $form_id, $fields, $data, $errors );
		}

		if ( $errors ) {
			Usercraft()->auth()->flash_set( $form_id, array( 'errors' => $errors ) );
			Usercraft()->auth()->redirect_back( $back, 'error' );
		}

		if ( $held ) {
			Usercraft()->auth()->redirect_back( $back, 'profile_change_requested' );
		}

		/**
		 * Fires after a member updates their profile.
		 *
		 * @param int   $user_id User id.
		 * @param array $data    Submitted data.
		 */
		do_action( 'usercraft_after_user_updated', $user_id, $data );
		do_action( 'usercraft_profile_updated', $user_id, $data );

		Usercraft()->auth()->redirect_back( $back, 'updated' );
	}

	/**
	 * Extra front-end notices.
	 *
	 * @param array $map Notice map.
	 * @return array
	 */
	public function notices( $map ) {
		$map['profile_private']          = array( 'info', __( 'This profile is private.', 'usercraft-membership' ) );
		$map['profile_change_requested'] = array( 'info', __( 'Your profile change is with the site owner. Your details stay as they are until it is approved.', 'usercraft-membership' ) );
		return $map;
	}

	/**
	 * Does a change of this member's details need the site owner's approval?
	 *
	 * A verified member's details are the ones the blue check vouches for, so
	 * changing them is a request. The owner and the staff keep editing without
	 * a queue of their own, and the owner can switch the rule off.
	 *
	 * @param int $user_id Member.
	 * @return bool
	 */
	public function approval_required( $user_id ) {
		$user_id = absint( $user_id );

		if ( ! $user_id || ! Usercraft()->verification()->enabled() || ! Usercraft()->verification()->is_verified( $user_id ) ) {
			return false;
		}

		if ( ! Usercraft()->options()->get( 'verified_profile_approval', 1 ) ) {
			return false;
		}

		if ( user_can( $user_id, 'edit_users' ) ) {
			return false;
		}

		/**
		 * Filter whether a member's profile change needs approval.
		 *
		 * @param bool $required Required?
		 * @param int  $user_id  Member.
		 */
		return (bool) apply_filters( 'usercraft_profile_change_needs_approval', true, $user_id );
	}

	/**
	 * The pending profile change of a member, when there is one.
	 *
	 * @param int $user_id Member.
	 * @return array|null
	 */
	public function change_request( $user_id ) {
		$request = get_user_meta( absint( $user_id ), self::CHANGE_META, true );

		if ( ! is_array( $request ) ) {
			return null;
		}

		// A change can be a file the member removed, with no value to add.
		if ( empty( $request['values'] ) && empty( $request['removed'] ) ) {
			return null;
		}

		return $request;
	}

	/**
	 * Has the member a profile change waiting for a decision?
	 *
	 * @param int $user_id Member.
	 * @return bool
	 */
	public function change_requested( $user_id ) {
		return null !== $this->change_request( $user_id );
	}

	/**
	 * Hold a member's profile change until the site owner decides.
	 *
	 * @param int   $user_id Member.
	 * @param int   $form_id Form the change came from.
	 * @param array $values  Field id => sanitized value.
	 * @param array $removed Field ids whose file should be removed.
	 * @return void
	 */
	public function request_change( $user_id, $form_id, array $values, array $removed = array() ) {
		$user_id = absint( $user_id );

		if ( ! $user_id || ( ! $values && ! $removed ) ) {
			return;
		}

		// A photo uploaded from the profile header and a form saved from the
		// account are one request when they came from the same form, so nothing
		// a member asked for is thrown away by asking for something else.
		$existing = $this->change_request( $user_id );
		if ( $existing && absint( $form_id ) === (int) $existing['form_id'] ) {
			$values  = array_merge( (array) $existing['values'], $values );
			$removed = array_merge( (array) $existing['removed'], $removed );
		}

		$request = array(
			'time'    => time(),
			'form_id' => absint( $form_id ),
			'values'  => $values,
			'removed' => array_values( array_map( 'sanitize_key', $removed ) ),
		);

		update_user_meta( $user_id, self::CHANGE_META, $request );

		$this->notify_admin_change( $user_id );

		/**
		 * Fires when a verified member asks to change their profile.
		 *
		 * @param int   $user_id Member.
		 * @param array $request Stored request.
		 */
		do_action( 'usercraft_profile_change_requested', $user_id, $request );
	}

	/**
	 * Write a held change onto the member's profile.
	 *
	 * @param int $user_id Member.
	 * @return bool Whether a change was applied.
	 */
	public function apply_change( $user_id ) {
		$user_id = absint( $user_id );
		$request = $this->change_request( $user_id );

		if ( ! $request ) {
			return false;
		}

		$fields = Usercraft()->fields()->get_form_fields(
			absint( $request['form_id'] ),
			array(
				'mode'    => 'profile',
				'user_id' => $user_id,
			)
		);

		foreach ( (array) $request['values'] as $id => $value ) {
			if ( isset( $fields[ $id ] ) ) {
				Usercraft()->user()->set_field( $user_id, $fields[ $id ], $value );
			}
		}

		foreach ( (array) $request['removed'] as $id ) {
			if ( isset( $fields[ $id ] ) ) {
				Usercraft()->user()->remove_field( $user_id, $fields[ $id ] );
			}
		}

		delete_user_meta( $user_id, self::CHANGE_META );

		/**
		 * Fires after the site owner approved a profile change.
		 *
		 * @param int   $user_id Member.
		 * @param array $request The applied request.
		 */
		do_action( 'usercraft_profile_change_approved', $user_id, $request );

		return true;
	}

	/**
	 * Save submitted profile fields, or hold them for approval.
	 *
	 * Both the account screen and the standalone profile form save through
	 * here, so the same rule answers for every way a profile is edited.
	 *
	 * @param int   $user_id Member.
	 * @param int   $form_id Form id.
	 * @param array $fields  Field definitions.
	 * @param array $data    Submitted data; an upload replaces its value.
	 * @param array $errors  Validation errors, filled here.
	 * @return bool Whether the change was held for approval.
	 */
	public function save_fields( $user_id, $form_id, $fields, array $data, array &$errors ) {
		$values  = array();
		$removed = array();

		foreach ( $fields as $id => $field ) {
			if ( empty( $field['editable'] ) ) {
				continue;
			}

			// The small “remove” button on an image/file control.
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
			if ( in_array( $field['type'], array( 'image', 'file' ), true ) && ! empty( $_POST[ 'usercraft_files_' . $id . '_remove' ] ) ) {
				$removed[] = $field['id'];
				continue;
			}

			$upload = Usercraft()->uploader()->process_field_upload( $user_id, $field, 'profile' );
			if ( is_wp_error( $upload ) ) {
				$errors[ $id ] = $upload->get_error_message();
				continue;
			}
			if ( $upload ) {
				$data[ $id ] = $upload;
			}
			if ( array_key_exists( $id, $data ) ) {
				$values[ $id ] = Usercraft()->fields()->sanitize( $field, $data[ $id ] );
			}
		}

		if ( $errors ) {
			return false;
		}

		if ( $this->approval_required( $user_id ) && ( $values || $removed ) ) {
			$this->request_change( $user_id, $form_id, $values, $removed );
			return true;
		}

		foreach ( $values as $id => $value ) {
			if ( isset( $fields[ $id ] ) ) {
				Usercraft()->user()->set_field( $user_id, $fields[ $id ], $value );
			}
		}

		foreach ( $removed as $id ) {
			if ( isset( $fields[ $id ] ) ) {
				Usercraft()->user()->remove_field( $user_id, $fields[ $id ] );
			}
		}

		return false;
	}

	/**
	 * Approve a member's profile change (admin-post).
	 *
	 * @return void
	 */
	public function handle_approve_change() {
		$user_id = isset( $_GET['user'] ) ? absint( wp_unslash( $_GET['user'] ) ) : 0;
		$back    = $this->changes_back_url();

		if ( ! $user_id || ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'usercraft-membership' ), 403 );
		}

		check_admin_referer( 'usercraft_approve_profile_change_' . $user_id );

		if ( ! $this->apply_change( $user_id ) ) {
			wp_safe_redirect( $back );
			exit;
		}

		$this->notify_member_change( $user_id, true );

		Admin\Settings::queue_notice( __( 'The profile change is live and the member has been told.', 'usercraft-membership' ) );
		wp_safe_redirect( $back );
		exit;
	}

	/**
	 * Decline a member's profile change (admin-post).
	 *
	 * @return void
	 */
	public function handle_reject_change() {
		$user_id = isset( $_GET['user'] ) ? absint( wp_unslash( $_GET['user'] ) ) : 0;
		$back    = $this->changes_back_url();

		if ( ! $user_id || ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'usercraft-membership' ), 403 );
		}

		check_admin_referer( 'usercraft_reject_profile_change_' . $user_id );

		delete_user_meta( $user_id, self::CHANGE_META );

		/**
		 * Fires after the site owner declined a profile change.
		 *
		 * @param int $user_id Member.
		 */
		do_action( 'usercraft_profile_change_declined', $user_id );

		$this->notify_member_change( $user_id, false );

		Admin\Settings::queue_notice( __( 'The profile change was declined and the profile was kept.', 'usercraft-membership' ) );
		wp_safe_redirect( $back );
		exit;
	}

	/**
	 * Where a decision sends the owner back to.
	 *
	 * @return string
	 */
	private function changes_back_url() {
		$back = wp_get_referer();

		return $back ? $back : add_query_arg( array( 'page' => 'usercraft-profile-changes' ), admin_url( 'admin.php' ) );
	}

	/**
	 * Tell the site owner that a verified member asked for a change.
	 *
	 * @param int $user_id Member.
	 * @return void
	 */
	private function notify_admin_change( $user_id ) {
		Usercraft()->mail()->send_admin_template(
			'admin_profile_request',
			$user_id,
			array(
				'{review_url}' => add_query_arg( array( 'page' => 'usercraft-profile-changes' ), admin_url( 'admin.php' ) ),
			)
		);
	}

	/**
	 * Tell the member how their profile request ended.
	 *
	 * @param int  $user_id  Member.
	 * @param bool $approved Whether it was approved.
	 * @return void
	 */
	private function notify_member_change( $user_id, $approved ) {
		Usercraft()->mail()->send_template( $approved ? 'profile_change_approved' : 'profile_change_rejected', $user_id );
	}

	/**
	 * Profile tabs.
	 *
	 * @param int $user_id Profile owner (0 = the profile being viewed).
	 * @return array<string,array<string,string>>
	 */
	public function tabs( $user_id = 0 ) {
		$owner = $user_id ? absint( $user_id ) : $this->viewed_id();

		$tabs = array(
			'about'     => array(
				'title' => __( 'About', 'usercraft-membership' ),
				'icon'  => 'user',
			),
			'posts'     => array(
				'title' => __( 'Posts', 'usercraft-membership' ),
				'icon'  => 'file-text',
			),
			'comments'  => array(
				'title' => __( 'Comments', 'usercraft-membership' ),
				'icon'  => 'message',
			),
			'bookmarks' => array(
				'title' => __( 'Bookmarks', 'usercraft-membership' ),
				'icon'  => 'bookmark',
			),
		);

		// The saved list belongs to the member: the tab is on the profile only
		// while they allow it, and always on their own.
		if ( ! Usercraft()->bookmarks()->enabled() || ! $this->bookmarks_visible( $owner ) ) {
			unset( $tabs['bookmarks'] );
		}

		$enabled = (array) Usercraft()->options()->get( 'profile_tabs', array() );
		foreach ( $tabs as $slug => $tab ) {
			if ( ! in_array( $slug, $enabled, true ) ) {
				unset( $tabs[ $slug ] );
			}
		}

		/**
		 * Filter the profile tabs.
		 *
		 * Add-ons add tabs here and render them through
		 * `usercraft_profile_content_{tab}`.
		 *
		 * @param array    $tabs    Tabs.
		 * @param int|null $user_id Profile owner.
		 */
		$tabs = apply_filters( 'usercraft_profile_tabs', $tabs, $owner );

		return usercraft_order_tabs( $tabs, (array) Usercraft()->options()->get( 'profile_tab_order', array() ) );
	}

	/**
	 * Whether the bookmarks tab belongs on a profile.
	 *
	 * @param int $user_id Profile owner.
	 * @return bool
	 */
	private function bookmarks_visible( $user_id ) {
		$user_id = absint( $user_id );

		if ( ! $user_id ) {
			return false;
		}

		return get_current_user_id() === $user_id || Usercraft()->bookmarks()->show_on_profile( $user_id );
	}

	/**
	 * Id of the profile being viewed.
	 *
	 * @return int
	 */
	public function viewed_id() {
		$user = Usercraft()->user()->get_viewed_user();
		if ( $user ) {
			return (int) $user->ID;
		}

		// A member was asked for by name. Showing the visitor's own profile in
		// their place is worse than saying the profile is not there: it hides
		// the mistake and lets somebody think they opened the right page.
		if ( Usercraft()->user()->requested_profile_slug() ) {
			return 0;
		}

		return get_current_user_id();
	}

	/**
	 * Render a profile.
	 *
	 * @param int $user_id Profile owner (0 = current / from URL).
	 * @return string
	 */
	public function render( $user_id = 0 ) {
		// A profile embedded with the shortcode on a page of its own is not a
		// profile request, so the redirect above never sees it.
		if ( ! Usercraft()->options()->get( 'profile_enabled', 1 ) ) {
			return usercraft_template(
				'parts/notice',
				array(
					'type'    => 'info',
					'message' => __( 'Public profiles are turned off on this site. Every member is reached through their account page.', 'usercraft-membership' ),
				),
				false
			);
		}

		$user_id = $user_id ? absint( $user_id ) : $this->viewed_id();
		$user    = get_userdata( $user_id );

		if ( ! $user ) {
			return usercraft_template(
				'parts/notice',
				array(
					'type'    => 'error',
					'message' => __( 'This member could not be found.', 'usercraft-membership' ),
				),
				false
			);
		}

		if ( ! Usercraft()->access()->can_view_profile( $user_id ) ) {
			$message = __( 'This profile is private. Please sign in to view it.', 'usercraft-membership' );

			// The sign-in link carries this profile along, so signing in lands
			// on the profile that was asked for — not on the visitor's own.
			if ( ! is_user_logged_in() ) {
				$message .= ' <a href="' . esc_url( Usercraft()->auth()->login_url( usercraft_get_profile_url( $user_id ) ) ) . '">' . esc_html__( 'Sign in', 'usercraft-membership' ) . '</a>';
			}

			return usercraft_template(
				'parts/notice',
				array(
					'type'    => 'info',
					'message' => $message,
				),
				false
			);
		}

		$tabs = $this->tabs();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		if ( ! $tab || ! isset( $tabs[ $tab ] ) ) {
			$keys = array_keys( $tabs );
			$tab  = $keys ? $keys[0] : 'about';
		}

		$base = usercraft_get_profile_url( $user_id );

		return usercraft_template(
			'profile/profile',
			array(
				'user_id' => $user_id,
				'user'    => $user,
				'tabs'    => $tabs,
				'active'  => $tab,
				'content' => $this->tab_content( $tab, $user_id ),
				'base'    => $base,
				'is_own'  => get_current_user_id() === $user_id,
				'edit'    => Usercraft()->roles()->can( 'can_edit_profile', $user_id ),
				'notice'  => Usercraft()->form()->query_notice(),
			),
			false
		);
	}

	/**
	 * Content of a profile tab.
	 *
	 * @param string $tab     Tab slug.
	 * @param int    $user_id Profile owner.
	 * @return string
	 */
	public function tab_content( $tab, $user_id ) {
		$html = '';

		switch ( $tab ) {
			case 'about':
				$html = $this->about( $user_id );
				break;

			case 'posts':
				$html = $this->posts( $user_id );
				break;

			case 'comments':
				$html = $this->comments( $user_id );
				break;

			case 'bookmarks':
				// The tab only exists while the member allows it; the content is
				// held to the same rule so an AJAX tab request cannot open a list
				// the profile does not show.
				$html = $this->bookmarks_visible( $user_id ) ? $this->bookmarks( $user_id ) : '';
				break;
		}

		/**
		 * Render a profile tab's content.
		 *
		 * @param string $html    HTML.
		 * @param string $tab     Tab slug.
		 * @param int    $user_id Profile owner.
		 */
		$html = apply_filters( 'usercraft_profile_tab_content', $html, $tab, $user_id );

		/**
		 * Render the content of a custom profile tab.
		 *
		 * @param string $html    HTML.
		 * @param int    $user_id Profile owner.
		 */
		$html = apply_filters( "usercraft_profile_content_{$tab}", $html, $user_id );

		return $html;
	}

	/**
	 * "About" tab: the member's own words.
	 *
	 * The name, the photo, the location, the phone number, the website and the
	 * networks all sit in the header above the tab. Listing the same values
	 * again here made About a second copy of that card, so the tab carries the
	 * biography and nothing else. An add-on may still add a row of its own
	 * through the `usercraft_profile_about_fields` filter.
	 *
	 * @param int $user_id Profile owner.
	 * @return string
	 */
	private function about( $user_id ) {
		$fields = array();
		$form   = Usercraft()->forms()->core_form_id( 'profile' );
		$field  = Usercraft()->builtin()->get( 'description' );

		if ( $form && $field ) {
			$value = Usercraft()->user()->get_field( $user_id, $field );

			if ( '' !== $value && null !== $value ) {
				$fields['description'] = array(
					'label' => $field['label'],
					'value' => $value,
					'type'  => $field['type'],
				);
			}
		}

		/**
		 * Filter the public fields shown on a profile.
		 *
		 * @param array $fields  Field id => array( label, value, type ).
		 * @param int   $user_id Profile owner.
		 */
		$fields = apply_filters( 'usercraft_profile_about_fields', $fields, $user_id );

		// Owners get a shortcut to edit their profile (including the
		// biography) straight from the About tab.
		$is_owner = get_current_user_id() === $user_id && Usercraft()->roles()->can( 'can_edit_profile', $user_id );
		$edit_url = $is_owner ? usercraft_get_account_url( $user_id, 'general' ) : '';

		// A member without a biography gets a “+” that opens the biography box
		// inline. The box posts to the standalone profile handler, which is what
		// backs `[usercraft_profile mode="edit"]`.
		$add_form_id = 0;
		if ( $is_owner && $form ) {
			$add_form_id = Usercraft()->fields()->has_editable_field( 'description', $form ) ? (int) $form : 0;
		}

		$bio = (string) get_user_meta( $user_id, 'description', true );

		return usercraft_template(
			'profile/tab-about',
			array(
				'user_id'     => $user_id,
				'fields'      => $fields,
				'edit_url'    => $edit_url,
				'is_owner'    => $is_owner,
				'add_form_id' => $add_form_id,
				'bio'         => $bio,
				'bio_empty'   => '' === trim( $bio ),
			),
			false
		);
	}

	/**
	 * "Posts" tab.
	 *
	 * @param int $user_id Profile owner.
	 * @return string
	 */
	private function posts( $user_id ) {
		$paged = max( 1, absint( get_query_var( 'paged' ) ) );
		$query = new \WP_Query(
			array(
				'author'         => $user_id,
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 10,
				'paged'          => $paged,
			)
		);

		$html = usercraft_template(
			'profile/tab-posts',
			array(
				'user_id' => $user_id,
				'query'   => $query,
			),
			false
		);

		$html .= usercraft_template(
			'parts/pagination',
			array(
				'paged' => $paged,
				'pages' => $query->max_num_pages,
				'base'  => add_query_arg( 'tab', 'posts', usercraft_get_profile_url( $user_id ) ),
				'type'  => 'links',
			),
			false
		);

		wp_reset_postdata();

		return $html;
	}

	/**
	 * "Comments" tab.
	 *
	 * @param int $user_id Profile owner.
	 * @return string
	 */
	private function comments( $user_id ) {
		$comments = get_comments(
			array(
				'user_id' => $user_id,
				'status'  => 'approve',
				'number'  => 20,
			)
		);

		return usercraft_template(
			'profile/tab-comments',
			array(
				'user_id'  => $user_id,
				'comments' => $comments,
			),
			false
		);
	}

	/**
	 * "Bookmarks" tab: the posts a member saved for later.
	 *
	 * @param int $user_id Profile owner.
	 * @return string
	 */
	private function bookmarks( $user_id ) {
		return usercraft_template(
			'profile/tab-bookmarks',
			array(
				'user_id'  => $user_id,
				'posts'    => Usercraft()->bookmarks()->public_posts( $user_id ),
				'is_owner' => get_current_user_id() === $user_id,
			),
			false
		);
	}

	/**
	 * Replace the author archive with the Usercraft profile when enabled.
	 *
	 * @param string $link Author link.
	 * @param int    $id   User id.
	 * @return string
	 */
	public function author_link( $link, $id ) {
		// No profile screen means no replacement: an author link that opened
		// somebody else's account page would read as the wrong member.
		if ( ! Usercraft()->options()->get( 'profile_enabled', 1 ) ) {
			return $link;
		}

		return usercraft_get_profile_url( $id );
	}
}
