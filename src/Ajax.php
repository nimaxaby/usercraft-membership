<?php
declare(strict_types=1);

/**
 * AJAX endpoints (directory search, pagination, account helpers).
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Ajax.
 */
class Ajax {

	/**
	 * Register endpoints.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'wp_ajax_usercraft_directory', array( $this, 'directory' ) );
		add_action( 'wp_ajax_nopriv_usercraft_directory', array( $this, 'directory' ) );
		add_action( 'wp_ajax_usercraft_check_username', array( $this, 'check_username' ) );
		add_action( 'wp_ajax_nopriv_usercraft_check_username', array( $this, 'check_username' ) );
		add_action( 'wp_ajax_usercraft_avatar_upload', array( $this, 'avatar_upload' ) );
		add_action( 'wp_ajax_usercraft_cover_position', array( $this, 'cover_position' ) );
		add_action( 'wp_ajax_usercraft_tab', array( $this, 'tab' ) );
		add_action( 'wp_ajax_nopriv_usercraft_tab', array( $this, 'tab' ) );
		add_action( 'wp_ajax_usercraft_page_probe', array( $this, 'page_probe' ) );
	}

	/**
	 * Nonce value used by the front-end script.
	 *
	 * @return string
	 */
	public function nonce() {
		return wp_create_nonce( 'usercraft_ajax' );
	}

	/**
	 * Directory search / pagination endpoint.
	 *
	 * @return void
	 */
	public function directory() {
		if ( ! check_ajax_referer( 'usercraft_ajax', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Your session expired. Please reload the page.', 'usercraft-membership' ) ), 403 );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each key is sanitised by the field or settings sanitiser before it is stored or printed; only the raw array is carried here.
		$atts = isset( $_POST['args'] ) ? (array) wp_unslash( $_POST['args'] ) : array();

		// Directory arguments come from the page; whitelist them.
		$atts = array(
			'id'       => isset( $atts['id'] ) ? absint( $atts['id'] ) : 0,
			'per_page' => isset( $atts['per_page'] ) ? absint( $atts['per_page'] ) : 0,
			'template' => isset( $atts['template'] ) ? sanitize_key( $atts['template'] ) : '',
			'search'   => isset( $atts['search'] ) ? sanitize_text_field( $atts['search'] ) : '',
			'sort'     => isset( $atts['sort'] ) ? sanitize_key( $atts['sort'] ) : '',
			'order'    => isset( $atts['order'] ) ? sanitize_key( $atts['order'] ) : '',
			'paged'    => isset( $atts['paged'] ) ? absint( $atts['paged'] ) : 1,
			'role'     => isset( $atts['role'] ) ? sanitize_key( $atts['role'] ) : '',
			'filters'  => isset( $atts['filters'] ) && is_array( $atts['filters'] ) ? Usercraft()->fields()->sanitize_array( $atts['filters'] ) : array(),
		);

		// A page of the directory is a page, not a dump. Zero keeps the
		// directory's own setting; anything else is capped here and again in
		// the query, so an unauthenticated caller cannot ask for every member
		// in one request.
		if ( $atts['per_page'] > 0 ) {
			$atts['per_page'] = min(
				max( 1, (int) apply_filters( 'usercraft_directory_max_per_page', 100 ) ),
				$atts['per_page']
			);
		}

		$result = Usercraft()->directory()->render_results( $atts );

		wp_send_json_success( $result );
	}

	/**
	 * Live username availability check used by the registration form.
	 *
	 * Answers with the very message the form would show on submit, so the
	 * member is never told “available” and then rejected.
	 *
	 * @return void
	 */
	public function check_username() {
		if ( ! check_ajax_referer( 'usercraft_ajax', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Your session expired. Please reload the page.', 'usercraft-membership' ) ), 403 );
		}

		// The name is checked as it was typed, not after the tags have been
		// stripped: `<b>nima</b>` used to become `nima` here, and a name that
		// is refused on submit was reported free while the member typed. The
		// validator below is the only thing that decides, and it lets nothing
		// outside [A-Za-z0-9_-] through, so the answer carries no markup and
		// no query is built from this string.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each key is sanitised by the field or settings sanitiser before it is stored or printed; only the raw array is carried here.
		$login   = isset( $_POST['login'] ) ? trim( (string) wp_unslash( $_POST['login'] ) ) : '';
		$user_id = is_user_logged_in() ? get_current_user_id() : 0;

		// This endpoint tells anyone whether a name is taken, which is exactly
		// what a bot needs to walk a list of names. A signed-in member asking
		// about their own account is left alone; a visitor is throttled.
		if ( ! is_user_logged_in() && $this->too_many_username_checks() ) {
			wp_send_json_error(
				array( 'message' => __( 'Too many username checks. Please try again in a few minutes.', 'usercraft-membership' ) ),
				429
			);
		}

		/**
		 * Filter whether the live username check may run.
		 *
		 * @param bool $allowed Run the check.
		 */
		if ( ! apply_filters( 'usercraft_live_username_check', true ) ) {
			wp_send_json_success( array( 'available' => true, 'message' => '' ) );
		}

		$error = Usercraft()->auth()->username_error( $login, $user_id );

		// Only the answer to the question asked: whether this name can be
		// taken, and the sentence that says why not. No id, no address and no
		// link to the account that holds it.
		wp_send_json_success(
			array(
				'available' => '' === $error,
				'message'   => $error,
			)
		);
	}

	/**
	 * Has this visitor asked for too many username checks?
	 *
	 * Counted per address in a ten minute window. Returning `false` when the
	 * limit is set to 0 keeps the endpoint usable for a site that wants the
	 * live check on a form no bot is expected to reach.
	 *
	 * @return bool
	 */
	private function too_many_username_checks() {
		/**
		 * Filter how many username checks one visitor may make in ten minutes.
		 *
		 * @param int $limit Checks per window; 0 turns the throttle off.
		 */
		$limit = (int) apply_filters( 'usercraft_username_checks_per_window', 40 );

		if ( $limit <= 0 ) {
			return false;
		}

		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		if ( '' === $ip ) {
			return false;
		}

		$key   = 'usercraft_uname_' . md5( $ip );
		$count = (int) get_transient( $key );

		if ( $count >= $limit ) {
			return true;
		}

		set_transient( $key, $count + 1, 10 * MINUTE_IN_SECONDS );

		return false;
	}

	/**
	 * Avatar and cover upload endpoint (used by the account/profile forms and
	 * by clicking the photo straight on a profile).
	 *
	 * @return void
	 */
	public function avatar_upload() {
		if ( ! is_user_logged_in() || ! check_ajax_referer( 'usercraft_ajax', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'You must be signed in.', 'usercraft-membership' ) ), 403 );
		}

		$user_id = get_current_user_id();

		if ( ! Usercraft()->roles()->can( 'can_upload', $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to upload files.', 'usercraft-membership' ) ), 403 );
		}

		$type = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : 'avatar';
		if ( ! in_array( $type, array( 'avatar', 'cover' ), true ) ) {
			$type = 'avatar';
		}

		if ( 'cover' === $type && ! Usercraft()->user()->can_upload_cover( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Covers are closed on this site.', 'usercraft-membership' ) ), 403 );
		}

		if ( 'avatar' === $type && ! Usercraft()->user()->can_upload_avatar( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Profile photos are closed on this site.', 'usercraft-membership' ) ), 403 );
		}

		$input = 'cover' === $type ? 'usercraft_cover' : 'usercraft_avatar';
		$width = 'cover' === $type ? 'large' : 'medium';

		// The photo and the cover carry their own size limits; every other
		// field keeps following the profile limit.
		$attachment_id = Usercraft()->uploader()->handle( $input, $user_id, 'image', $type );

		if ( is_wp_error( $attachment_id ) ) {
			wp_send_json_error( array( 'message' => $attachment_id->get_error_message() ), 400 );
		}

		if ( $attachment_id ) {
			// The copy a profile shows is the cropped avatar or the scaled
			// cover, so the file-size target is applied to that file.
			Usercraft()->uploader()->fit_file_size( $attachment_id, 'cover' === $type ? 'uc-cover' : 'uc-avatar' );
		}

		// A verified member's photo is part of the details the blue check
		// vouches for, so it waits with the rest of their profile change.
		if ( Usercraft()->profile()->approval_required( $user_id ) ) {
			Usercraft()->profile()->request_change(
				$user_id,
				Usercraft()->forms()->core_form_id( 'profile' ),
				array( $input => (int) $attachment_id )
			);

			wp_send_json_success(
				array(
					'pending' => true,
					'message' => __( 'Your new photo is waiting for the site owner. Your profile keeps the current one until it is approved.', 'usercraft-membership' ),
				)
			);
		}

		update_user_meta( $user_id, $input, $attachment_id );

		/**
		 * Fires after a member replaced their avatar or cover from the front end.
		 *
		 * @param int    $user_id Member.
		 * @param string $type    Either “avatar” or “cover”.
		 */
		do_action( 'usercraft_media_uploaded', $user_id, $type );

		wp_send_json_success(
			array(
				'id'    => $attachment_id,
				'type'  => $type,
				'url'   => wp_get_attachment_image_url( $attachment_id, $width ),
				'thumb' => wp_get_attachment_image_url( $attachment_id, 'medium' ),
			)
		);
	}

	/**
	 * Remember where inside the cover photo the visible strip sits.
	 *
	 * Called while a member drags their own cover. Only their own cover can be
	 * moved: the member id comes from the session, never from the request.
	 *
	 * @return void
	 */
	public function cover_position() {
		if ( ! is_user_logged_in() || ! check_ajax_referer( 'usercraft_ajax', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'You must be signed in.', 'usercraft-membership' ) ), 403 );
		}

		$user_id = get_current_user_id();

		if ( ! Usercraft()->roles()->can( 'can_upload', $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to change this photo.', 'usercraft-membership' ) ), 403 );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each key is sanitised by the field or settings sanitiser before it is stored or printed; only the raw array is carried here.
		$x = isset( $_POST['x'] ) ? (int) wp_unslash( $_POST['x'] ) : 50;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each key is sanitised by the field or settings sanitiser before it is stored or printed; only the raw array is carried here.
		$y = isset( $_POST['y'] ) ? (int) wp_unslash( $_POST['y'] ) : 50;

		Usercraft()->user()->set_cover_position( $user_id, $x, $y );

		$pos = Usercraft()->user()->cover_position( $user_id );

		wp_send_json_success( $pos );
	}

	/**
	 * Tell the Pages tab what a chosen page contains.
	 *
	 * Called while the owner picks a page: the answer arrives before saving is
	 * allowed again and is written under that row, so a form from another plugin
	 * is seen at the moment of choosing — not after a save that has to be undone.
	 * The scan runs server-side on the page as it is now, which is also what
	 * makes “the status of this page” a real, checkable state.
	 *
	 * @return void
	 */
	public function page_probe() {
		if ( ! check_ajax_referer( 'usercraft_ajax', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Your session expired. Please reload the page.', 'usercraft-membership' ) ), 403 );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'usercraft-membership' ) ), 403 );
		}

		$page_id = isset( $_POST['page'] ) ? absint( wp_unslash( $_POST['page'] ) ) : 0;
		$key     = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
		$pages   = Usercraft()->pages();
		$post    = $page_id ? get_post( $page_id ) : null;

		if ( ! $post || 'page' !== $post->post_type ) {
			wp_send_json_success(
				array(
					'page'     => $page_id,
					'status'   => 'missing',
					'creator'  => '',
					'needs'    => 'missing',
					'warnings' => array( __( 'The page that was chosen here no longer exists. Pick another page or create one.', 'usercraft-membership' ) ),
				)
			);
			return;
		}

		$plan    = $pages->assignment_plan( $key, $post->ID );
		$foreign = array();

		foreach ( $plan['foreign'] as $conflict ) {
			$foreign[] = sprintf( '%1$s (%2$s)', $conflict['plugin'], $conflict['shortcode'] );
		}

		wp_send_json_success(
			array(
				'page'          => (int) $post->ID,
				'title'         => get_the_title( $post ),
				'status'        => 'ok',
				'creator'       => $pages->page_creator( $post ),
				'warnings'      => $pages->row_warnings( $key, $post ),
				// What the row has to ask the owner about: nothing (`link`),
				// adding the form (`embed`), or another plugin's form that is kept
				// or replaced (`confirm`).
				'needs'         => $pages->needs( $key, $post ),
				'has_shortcode' => (bool) $plan['has_shortcode'],
				'foreign'       => $foreign,
			)
		);
	}

	/**
	 * Serve one profile or account tab.
	 *
	 * Used by the in-page tab switching. Every tab link still points at its own
	 * URL and renders the same content on a normal request, so this only saves
	 * the page load in between. All the access rules the full page applies are
	 * applied here as well, because the markup is handed to whoever asks for it.
	 *
	 * @return void
	 */
	public function tab() {
		if ( ! check_ajax_referer( 'usercraft_ajax', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Your session expired. Please reload the page.', 'usercraft-membership' ) ), 403 );
		}

		$context = isset( $_POST['context'] ) ? sanitize_key( wp_unslash( $_POST['context'] ) ) : '';
		$tab     = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : '';

		if ( 'profile' === $context ) {
			$user_id = isset( $_POST['user'] ) ? absint( wp_unslash( $_POST['user'] ) ) : 0;

			if ( ! $user_id || ! get_userdata( $user_id ) || ! Usercraft()->access()->can_view_profile( $user_id ) ) {
				wp_send_json_error( array( 'message' => __( 'This profile is private. Please sign in to view it.', 'usercraft-membership' ) ), 403 );
			}

			// The tab list belongs to the profile that was asked for, not to the
			// visitor: a member's own switches must not decide what a visitor
			// may open on somebody else's profile.
			$tabs = Usercraft()->profile()->tabs( $user_id );

			if ( ! $tab || ! isset( $tabs[ $tab ] ) ) {
				wp_send_json_error( array( 'message' => __( 'That section does not exist.', 'usercraft-membership' ) ), 404 );
			}

			wp_send_json_success(
				array(
					'tab'   => $tab,
					'title' => $tabs[ $tab ]['title'],
					'html'  => Usercraft()->profile()->tab_content( $tab, $user_id ),
				)
			);
		}

		if ( 'account' !== $context || ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'You must be signed in.', 'usercraft-membership' ) ), 403 );
		}

		// Account tabs always belong to the member in this session.
		$tabs = Usercraft()->account()->tabs();

		if ( ! $tab || ! isset( $tabs[ $tab ] ) ) {
			wp_send_json_error( array( 'message' => __( 'That section does not exist.', 'usercraft-membership' ) ), 404 );
		}

		wp_send_json_success(
			array(
				'tab'   => $tab,
				'title' => $tabs[ $tab ]['title'],
				'html'  => Usercraft()->account()->content( $tab ),
			)
		);
	}
}
