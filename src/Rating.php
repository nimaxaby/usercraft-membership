<?php
declare(strict_types=1);

/**
 * The core's stand-in for the Ratings add-on.
 *
 * The stars a post and a member can be given — their totals, the averages, the
 * bar at the end of a post, the line on a member card and the endpoint that
 * records a vote — ship as the `usercraft-ratings` add-on. This class keeps the
 * plugin working without it: no stars are drawn, no vote is accepted and every
 * figure is empty.
 *
 * The add-on replaces this class through the `usercraft_service_rating` filter,
 * so `Usercraft()->rating()` keeps answering the same calls either way and no
 * core file has to know whether the add-on is installed.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Rating.
 */
class Rating {

	/**
	 * Post meta: the totals of one post (sum / count).
	 *
	 * Kept here as well, so code that migrates a member's data does not depend
	 * on the add-on being present.
	 *
	 * @var string
	 */
	const POST_META = '_usercraft_rating';

	/**
	 * Post meta: voter id => score.
	 *
	 * @var string
	 */
	const POST_VOTES = '_usercraft_rating_votes';

	/**
	 * User meta: the totals of the votes given to one member.
	 *
	 * @var string
	 */
	const USER_META = 'usercraft_rating';

	/**
	 * User meta: rater id => score.
	 *
	 * @var string
	 */
	const USER_VOTES = 'usercraft_rating_votes';

	/**
	 * User meta: the totals of every rated post a member wrote.
	 *
	 * @var string
	 */
	const AUTHOR_META = 'usercraft_posts_rating';

	/**
	 * No hooks: the add-on records votes.
	 *
	 * @return void
	 */
	public function init() {}

	/**
	 * Is the star bar on posts switched on?
	 *
	 * @return bool
	 */
	public function posts_enabled() {
		return false;
	}

	/**
	 * Is the member rating switched on?
	 *
	 * @return bool
	 */
	public function profile_enabled() {
		return false;
	}

	/**
	 * Is anything rated on this site?
	 *
	 * @return bool
	 */
	public function enabled() {
		return false;
	}

	/**
	 * Post types that carry the star bar.
	 *
	 * @return array<int,string>
	 */
	public function post_types() {
		return array();
	}

	/**
	 * Totals of one post.
	 *
	 * @param int $post_id Post id.
	 * @return array{sum:int,count:int}
	 */
	public function post_totals( $post_id ) {
		return array(
			'sum'   => 0,
			'count' => 0,
		);
	}

	/**
	 * Totals of the votes given to one member.
	 *
	 * @param int $user_id Member id.
	 * @return array{sum:int,count:int}
	 */
	public function user_totals( $user_id ) {
		return array(
			'sum'   => 0,
			'count' => 0,
		);
	}

	/**
	 * Totals of every rated post one member wrote.
	 *
	 * @param int $user_id Member id.
	 * @return array{sum:int,count:int}
	 */
	public function author_totals( $user_id ) {
		return array(
			'sum'   => 0,
			'count' => 0,
		);
	}

	/**
	 * The one number shown beside the stars.
	 *
	 * @param array{sum:int,count:int} $totals Totals.
	 * @return float
	 */
	public function average( array $totals ) {
		return 0.0;
	}

	/**
	 * The average written out the way a member reads it.
	 *
	 * @param float $average Average from 0 to 5.
	 * @return string
	 */
	public function format_average( $average ) {
		return '0.0';
	}

	/**
	 * The score one member gave one post.
	 *
	 * @param int $post_id Post id.
	 * @param int $user_id Voter id.
	 * @return int
	 */
	public function vote_for_post( $post_id, $user_id ) {
		return 0;
	}

	/**
	 * The score one member gave another member.
	 *
	 * @param int $user_id Member id.
	 * @param int $rater_id Voter id.
	 * @return int
	 */
	public function vote_for_user( $user_id, $rater_id ) {
		return 0;
	}

	/**
	 * Record a vote on a post.
	 *
	 * @param int $post_id Post id.
	 * @param int $user_id Voter id.
	 * @param int $value   Score.
	 * @return array{sum:int,count:int}
	 */
	public function rate_post( $post_id, $user_id, $value ) {
		return array(
			'sum'   => 0,
			'count' => 0,
		);
	}

	/**
	 * Record a vote on a member.
	 *
	 * @param int $user_id  Member id.
	 * @param int $rater_id Voter id.
	 * @param int $value    Score.
	 * @return array{sum:int,count:int}
	 */
	public function rate_user( $user_id, $rater_id, $value ) {
		return array(
			'sum'   => 0,
			'count' => 0,
		);
	}

	/**
	 * May this member rate this post?
	 *
	 * @param int $post_id Post id.
	 * @param int $user_id Member id.
	 * @return bool
	 */
	public function can_rate_post( $post_id, $user_id ) {
		return false;
	}

	/**
	 * May this member rate that member?
	 *
	 * @param int $user_id Member id.
	 * @param int $viewer  Viewer id.
	 * @return bool
	 */
	public function can_rate_user( $user_id, $viewer ) {
		return false;
	}

	/**
	 * The stars drawn to an average.
	 *
	 * @param float $average Average.
	 * @return string
	 */
	public function stars_html( $average ) {
		return '';
	}

	/**
	 * The line a member card carries.
	 *
	 * @param int $user_id Member id.
	 * @return string
	 */
	public function card_line( $user_id ) {
		return '';
	}

	/**
	 * The star bar at the end of a post.
	 *
	 * @param int $post_id Post id.
	 * @return string
	 */
	public function post_html( $post_id ) {
		return '';
	}

	/**
	 * The two averages on a profile.
	 *
	 * @param int  $user_id Member id.
	 * @param bool $is_own  Whether the viewer owns the profile.
	 * @return string
	 */
	public function profile_html( $user_id, $is_own = false ) {
		return '';
	}

	/**
	 * Add the star bar to bookmarkable content.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function content_rating( $content ) {
		return $content;
	}

	/**
	 * AJAX endpoint backing the stars.
	 *
	 * @return void
	 */
	public function ajax_rate() {
		wp_send_json_error( array( 'message' => __( 'Ratings are not available on this site.', 'usercraft-membership' ) ), 400 );
	}
}
