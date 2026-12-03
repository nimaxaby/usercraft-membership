<?php
declare(strict_types=1);

/**
 * The core's stand-in for the Front-end submissions add-on.
 *
 * Publishing from the front end — the `post` mode form, the “My Posts” screen,
 * the review queue for edits and deletions and the notices that go with them —
 * ships as the `usercraft-submission` add-on. This class keeps the plugin
 * working without it: no form is created, nothing is submitted, no screen is
 * drawn and no request is filed.
 *
 * The add-on replaces this class through the `usercraft_service_submission`
 * filter, so `Usercraft()->submission()` keeps answering the same calls either
 * way and no core file has to know whether the add-on is installed.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Submission.
 */
class Submission {

	/**
	 * Post meta marking a member's request to delete their submission.
	 *
	 * Kept here as well, so the screens that count pending decisions do not
	 * depend on the add-on being present.
	 *
	 * @var string
	 */
	const DELETE_META = '_usercraft_delete_request';

	/**
	 * Post meta holding a member's edit of a published submission.
	 *
	 * @var string
	 */
	const EDIT_META = '_usercraft_edit_request';

	/**
	 * Is the feature installed?
	 *
	 * @return bool
	 */
	public function enabled() {
		return false;
	}

	/**
	 * No hooks: the add-on handles its own submissions.
	 *
	 * @return void
	 */
	public function init() {}

	/**
	 * Front-end notices of this service.
	 *
	 * @param array $map Notice map.
	 * @return array
	 */
	public function notices( $map ) {
		return $map;
	}

	/**
	 * Post types members may submit to.
	 *
	 * @return array<string,string>
	 */
	public function post_types() {
		return array();
	}

	/**
	 * Statuses an editor may choose for a submission.
	 *
	 * @param bool $include_inherit Whether to offer “use the site setting”.
	 * @return array<string,string>
	 */
	public function status_options( $include_inherit = false ) {
		return array();
	}

	/**
	 * Handle a submission (create or update).
	 *
	 * @return void
	 */
	public function handle_submit() {}

	/**
	 * The held edit of a post, when there is one.
	 *
	 * @param int $post_id Post id.
	 * @return array|null
	 */
	public function edit_request( $post_id ) {
		return null;
	}

	/**
	 * Has the member asked for an edit that is waiting for a decision?
	 *
	 * @param int $post_id Post id.
	 * @return bool
	 */
	public function edit_requested( $post_id ) {
		return false;
	}

	/**
	 * Can this member edit the post?
	 *
	 * @param int      $post_id Post id.
	 * @param int|null $user_id User id.
	 * @return bool
	 */
	public function can_edit( $post_id, $user_id = null ) {
		return false;
	}

	/**
	 * Handle deletion of a member's submission.
	 *
	 * @return void
	 */
	public function handle_delete() {}

	/**
	 * Does a deletion wait for the site owner?
	 *
	 * @return bool
	 */
	public function delete_needs_approval() {
		return false;
	}

	/**
	 * Does an edit of a published post wait for the site owner?
	 *
	 * @return bool
	 */
	public function edit_needs_approval() {
		return false;
	}

	/**
	 * Has the member asked for a deletion that is waiting for a decision?
	 *
	 * @param int $post_id Post id.
	 * @return bool
	 */
	public function delete_requested( $post_id ) {
		return false;
	}

	/**
	 * Approve a member's deletion request.
	 *
	 * @return void
	 */
	public function handle_approve_delete() {}

	/**
	 * Decline a member's deletion request.
	 *
	 * @return void
	 */
	public function handle_cancel_delete() {}

	/**
	 * Approve a member's held edit.
	 *
	 * @return void
	 */
	public function handle_approve_edit() {}

	/**
	 * Decline a member's held edit.
	 *
	 * @return void
	 */
	public function handle_reject_edit() {}

	/**
	 * Publish a submission from the review queue.
	 *
	 * @return void
	 */
	public function handle_publish_post() {}

	/**
	 * Row actions for the requests waiting in the posts list.
	 *
	 * @param array    $actions Row actions.
	 * @param \WP_Post $post    Post.
	 * @return array
	 */
	public function request_actions( $actions, $post ) {
		return $actions;
	}

	/**
	 * Post states for the requests waiting in the posts list.
	 *
	 * @param array    $states Post states.
	 * @param \WP_Post $post   Post.
	 * @return array
	 */
	public function request_states( $states, $post ) {
		return $states;
	}

	/**
	 * Tell the author when a submission of theirs goes live.
	 *
	 * @param string   $new_status New status.
	 * @param string   $old_status Old status.
	 * @param \WP_Post $post       Post.
	 * @return void
	 */
	public function notify_author_on_publish( $new_status, $old_status, $post ) {}

	/**
	 * List the current member's submissions.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function my_posts( $atts = array() ) {
		if ( ! is_user_logged_in() ) {
			return usercraft_template(
				'account/login-required',
				array(
					'login_url'    => usercraft_get_page_url( 'login' ),
					'register_url' => usercraft_get_page_url( 'register' ),
				),
				false
			);
		}

		return usercraft_template(
			'parts/notice',
			array(
				'type'    => 'info',
				'message' => __( 'Front-end submissions are not installed on this site. The site owner can add them from the Add-ons screen.', 'usercraft-membership' ),
			),
			false
		);
	}

	/**
	 * Edit URL for a submission.
	 *
	 * @param int $post_id Post id.
	 * @return string
	 */
	public function edit_url( $post_id ) {
		return '';
	}

	/**
	 * Delete URL for a submission.
	 *
	 * @param int $post_id Post id.
	 * @return string
	 */
	public function delete_url( $post_id ) {
		return '';
	}
}
