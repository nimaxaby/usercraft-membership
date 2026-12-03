<?php
declare(strict_types=1);

/**
 * The core's stand-in for the Verification add-on.
 *
 * The blue check — the request form in the account area, the queue under
 * *Usercraft → Verifications*, the badge and the rule that a verified member's
 * profile changes wait for approval — ships as the `usercraft-verification`
 * add-on. This class keeps the plugin working without it: no request is
 * offered, no member is verified and nothing is drawn.
 *
 * The add-on replaces this class through the `usercraft_service_verification`
 * filter, so `Usercraft()->verification()` keeps answering the same calls either
 * way and no core file has to know whether the add-on is installed.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Verification.
 */
class Verification {

	/** Whether the member is verified (1/0). */
	const META_VERIFIED = 'usercraft_verified';

	/** Request state: none|pending|approved|rejected. */
	const META_STATUS = 'usercraft_verification_status';

	/** Applicant's message. */
	const META_NOTE = 'usercraft_verification_note';

	/** Attachment ids of the submitted documents. */
	const META_DOCS = 'usercraft_verification_docs';

	/** When the request was reviewed. */
	const META_DATE = 'usercraft_verified_at';

	/**
	 * No hooks: the add-on handles the request and the decision.
	 *
	 * @return void
	 */
	public function init() {}

	/**
	 * Is the verification feature enabled?
	 *
	 * @return bool
	 */
	public function enabled() {
		return false;
	}

	/**
	 * Request states.
	 *
	 * @return array<string,string>
	 */
	public function statuses() {
		return array(
			'none'     => __( 'Not requested', 'usercraft-membership' ),
			'pending'  => __( 'Under review', 'usercraft-membership' ),
			'approved' => __( 'Verified', 'usercraft-membership' ),
			'rejected' => __( 'Rejected', 'usercraft-membership' ),
		);
	}

	/**
	 * The criteria shown before requesting the check.
	 *
	 * @return array<int,string>
	 */
	public function requirements() {
		return array();
	}

	/**
	 * Verification state of a member.
	 *
	 * @param int $user_id User id.
	 * @return string
	 */
	public function status( $user_id ) {
		return 'none';
	}

	/**
	 * Is a member verified?
	 *
	 * @param int $user_id User id.
	 * @return bool
	 */
	public function is_verified( $user_id ) {
		return false;
	}

	/**
	 * Blue-check badge markup.
	 *
	 * @param int $user_id User id.
	 * @return string
	 */
	public function badge( $user_id ) {
		return '';
	}

	/**
	 * A member's display name, with the blue check when there is one.
	 *
	 * The check belongs to the add-on, but the name is the core's: it is
	 * printed without a badge rather than not printed at all.
	 *
	 * @param int    $user_id User id.
	 * @param string $name    Optional name to use.
	 * @return string
	 */
	public function name( $user_id, $name = '' ) {
		if ( '' === $name ) {
			$user = get_userdata( absint( $user_id ) );
			$name = $user ? $user->display_name : '';
		}

		return esc_html( $name );
	}

	/**
	 * Documents submitted with a request.
	 *
	 * Each entry is a name/url pair: the add-on keeps the files in a private
	 * folder and prints a link to a handler that checks who is asking, never a
	 * media-library URL.
	 *
	 * @param int $user_id User id.
	 * @return array<int,array<string,string>>
	 */
	public function documents( $user_id ) {
		return array();
	}

	/**
	 * Handle a member's verification request.
	 *
	 * @return void
	 */
	public function handle_request() {
		wp_die( esc_html__( 'Verification is not available on this site.', 'usercraft-membership' ) );
	}

	/**
	 * Handle a decision on a request.
	 *
	 * @return void
	 */
	public function handle_decision() {
		wp_die( esc_html__( 'Verification is not available on this site.', 'usercraft-membership' ) );
	}

	/**
	 * Set the verified state of a member.
	 *
	 * @param int $user_id User id.
	 * @param int $state   One or zero.
	 * @return void
	 */
	public function set_verified( $user_id, $state ) {}

	/**
	 * Members in one request state.
	 *
	 * @param string $status none|pending|approved|rejected.
	 * @return array<int,int>
	 */
	public function query( $status = 'pending' ) {
		return array();
	}
}
