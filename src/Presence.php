<?php
declare(strict_types=1);

/**
 * The core's stand-in for the Presence add-on.
 *
 * The online status — the activity stamp, the window, the badge, its stylesheet
 * and its settings tab — ships as the `usercraft-presence` add-on. This class
 * keeps the plugin working without it: the profile header, the member cards and
 * the account screen are drawn exactly as they would be, with no badge and
 * nothing recorded.
 *
 * The add-on replaces this class through the `usercraft_service_presence`
 * filter, so `Usercraft()->presence()` keeps answering the same calls either
 * way and no core file has to know whether the add-on is installed.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Presence.
 */
class Presence {

	/**
	 * User meta key holding the last activity timestamp.
	 *
	 * Kept here as well, so code that reads the meta does not depend on the
	 * add-on being present.
	 *
	 * @var string
	 */
	const META = 'usercraft_last_seen';

	/**
	 * User meta key of the per-profile opt-out.
	 *
	 * @var string
	 */
	const HIDE_META = 'usercraft_hide_presence';

	/**
	 * No hooks: the add-on records activity.
	 *
	 * @return void
	 */
	public function init() {}

	/**
	 * Is presence tracking switched on site-wide?
	 *
	 * @return bool
	 */
	public function enabled() {
		return false;
	}

	/**
	 * Minutes of inactivity after which a member counts as offline.
	 *
	 * @return int
	 */
	public function window() {
		return 5;
	}

	/**
	 * Record activity when a member signs in.
	 *
	 * @param string        $user_login Username.
	 * @param \WP_User|null $user       Member.
	 * @return void
	 */
	public function on_login( $user_login, $user = null ) {}

	/**
	 * Record activity for the current member.
	 *
	 * @return void
	 */
	public function maybe_touch() {}

	/**
	 * Store the last activity time of a member.
	 *
	 * @param int $user_id User id.
	 * @return void
	 */
	public function touch( $user_id = 0 ) {}

	/**
	 * Has the member switched their status off?
	 *
	 * @param int $user_id User id.
	 * @return bool
	 */
	public function hidden( $user_id ) {
		return (bool) get_user_meta( absint( $user_id ), self::HIDE_META, true );
	}

	/**
	 * Last recorded activity of a member.
	 *
	 * @param int $user_id User id.
	 * @return int Timestamp (0 when never seen).
	 */
	public function last_seen( $user_id ) {
		return (int) get_user_meta( absint( $user_id ), self::META, true );
	}

	/**
	 * May this member's status be shown at all right now?
	 *
	 * @param int $user_id User id.
	 * @return bool
	 */
	public function can_show( $user_id ) {
		return false;
	}

	/**
	 * Is the member online right now?
	 *
	 * @param int $user_id User id.
	 * @return bool
	 */
	public function is_online( $user_id ) {
		return false;
	}

	/**
	 * Human readable status of a member.
	 *
	 * @param int $user_id User id.
	 * @return string
	 */
	public function label( $user_id ) {
		return '';
	}

	/**
	 * Extra detail for the status badge (the browser tooltip).
	 *
	 * @param int $user_id User id.
	 * @return string
	 */
	public function detail( $user_id ) {
		return '';
	}

	/**
	 * Status badge of a member.
	 *
	 * With no add-on installed there is no status to draw, so nothing is
	 * printed — which is exactly what a site without it means.
	 *
	 * @param int  $user_id User id.
	 * @param bool $echo    Print instead of returning.
	 * @return string
	 */
	public function badge( $user_id, $echo = false ) {
		return '';
	}
}
