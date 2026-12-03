<?php
declare(strict_types=1);

/**
 * The core's stand-in for the Trophies half of the ratings add-on.
 *
 * The trophies — the conditions that award one, the list the owner hands over,
 * the row on the member's profile and the box on the member's edit screen —
 * ship as the `usercraft-ratings` add-on. This class keeps the plugin working
 * without it: no trophy is awarded, none is drawn, and the edit screen carries
 * no box.
 *
 * The add-on replaces this class through the `usercraft_service_trophies`
 * filter, so `Usercraft()->trophies()` keeps answering the same calls either
 * way and no core file has to know whether the add-on is installed.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Trophies.
 */
class Trophies {

	/**
	 * User meta: title => timestamp, for what the plugin awarded.
	 *
	 * Kept here as well, so code that migrates a member's data does not depend
	 * on the add-on being present.
	 *
	 * @var string
	 */
	const META = 'usercraft_trophies';

	/**
	 * User meta: title => timestamp, for what the owner granted.
	 *
	 * @var string
	 */
	const GRANTED_META = 'usercraft_trophies_granted';

	/**
	 * No hooks: the add-on awards trophies.
	 *
	 * @return void
	 */
	public function init() {}

	/**
	 * Is the trophy feature switched on?
	 *
	 * @return bool
	 */
	public function enabled() {
		return false;
	}

	/**
	 * Every trophy this site can award.
	 *
	 * @return array<string,array>
	 */
	public function definitions() {
		return array();
	}

	/**
	 * One trophy by its title.
	 *
	 * @param string $title Trophy title.
	 * @return array|null
	 */
	public function definition( $title ) {
		return null;
	}

	/**
	 * Hand a trophy to a member.
	 *
	 * @param int    $user_id Member id.
	 * @param string $title   Trophy title.
	 * @param bool   $granted Whether the owner granted it.
	 * @return void
	 */
	public function award( $user_id, $title, $granted = false ) {}

	/**
	 * Take a trophy back.
	 *
	 * @param int    $user_id Member id.
	 * @param string $title   Trophy title.
	 * @return void
	 */
	public function revoke( $user_id, $title ) {}

	/**
	 * Check every condition for a member.
	 *
	 * @param int $user_id Member id.
	 * @return void
	 */
	public function check( $user_id ) {}

	/**
	 * Published posts of a member.
	 *
	 * @param int $user_id Member id.
	 * @return int
	 */
	public function post_count( $user_id ) {
		return 0;
	}

	/**
	 * Approved comments of a member.
	 *
	 * @param int $user_id Member id.
	 * @return int
	 */
	public function comment_count( $user_id ) {
		return 0;
	}

	/**
	 * Award what a newly published post earns.
	 *
	 * @param string   $new  New status.
	 * @param string   $old  Old status.
	 * @param \WP_Post $post Post.
	 * @return void
	 */
	public function on_publish( $new, $old, $post ) {}

	/**
	 * Award what a new comment earns.
	 *
	 * @param int            $comment_id Comment id.
	 * @param int|string     $approved   Approval state.
	 * @param \WP_Comment    $comment    Comment.
	 * @return void
	 */
	public function on_comment( $comment_id, $approved, $comment ) {}

	/**
	 * Award what an approved comment earns.
	 *
	 * @param \WP_Comment $comment Comment.
	 * @return void
	 */
	public function on_approved( $comment ) {}

	/**
	 * The trophies of a member.
	 *
	 * @param int $user_id Member id.
	 * @return array<string,array>
	 */
	public function trophies_of( $user_id ) {
		return array();
	}

	/**
	 * The trophy row on a profile.
	 *
	 * @param int $user_id Member id.
	 * @return string
	 */
	public function html( $user_id ) {
		return '';
	}

	/**
	 * The trophy box on a member's edit screen.
	 *
	 * @param \WP_User $user Member.
	 * @return void
	 */
	public function admin_box( $user ) {}

	/**
	 * Save the box on a member's edit screen.
	 *
	 * @param int $user_id Member id.
	 * @return void
	 */
	public function admin_save( $user_id ) {}
}
