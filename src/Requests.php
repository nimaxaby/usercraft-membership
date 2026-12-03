<?php
declare(strict_types=1);

/**
 * Everything waiting for the site owner's decision.
 *
 * A member's deletion request, an edit held for review, a submission in the
 * review queue, a verified member's profile change and a verification request
 * are all the same thing to the owner: work that stops until they decide. The
 * count is kept in one place so the menu and every dashboard agree.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Requests.
 */
class Requests {

	/**
	 * Cached result for the current request.
	 *
	 * @var array<int,array<string,mixed>>|null
	 */
	private $items = null;

	/**
	 * The pending decisions, with the label, the count and where to act.
	 *
	 * @return array<int,array{key:string,label:string,count:int,url:string}>
	 */
	public function items() {
		if ( null !== $this->items ) {
			return $this->items;
		}

		$items = array();

		// The submission queue belongs to the Front-end submissions add-on: a
		// site without it has nothing waiting under these three headings.
		if ( Usercraft()->submission()->enabled() ) {
			$items[] = array(
				'key'   => 'delete',
				'label' => __( 'Post deletion requests', 'usercraft-membership' ),
				'count' => $this->post_meta_count( Submission::DELETE_META ),
				'url'   => add_query_arg( 'post_type', 'post', admin_url( 'edit.php' ) ),
			);
			$items[] = array(
				'key'   => 'edit',
				'label' => __( 'Post edit requests', 'usercraft-membership' ),
				'count' => $this->post_meta_count( Submission::EDIT_META ),
				'url'   => add_query_arg( 'post_type', 'post', admin_url( 'edit.php' ) ),
			);
			$items[] = array(
				'key'   => 'pending',
				'label' => __( 'Submissions awaiting review', 'usercraft-membership' ),
				'count' => $this->pending_posts_count(),
				'url'   => add_query_arg(
					array(
						'post_type'   => 'post',
						'post_status' => 'pending',
					),
					admin_url( 'edit.php' )
				),
			);
		}

		$items[] = array(
			'key'   => 'profile',
			'label' => __( 'Profile changes', 'usercraft-membership' ),
			'count' => $this->user_meta_count( Profile::CHANGE_META ),
			'url'   => add_query_arg( array( 'page' => 'usercraft-profile-changes' ), admin_url( 'admin.php' ) ),
		);
		$items[] = array(
			'key'   => 'verification',
			'label' => __( 'Verification requests', 'usercraft-membership' ),
			'count' => $this->verification_count(),
			'url'   => add_query_arg( array( 'page' => 'usercraft-verifications' ), admin_url( 'admin.php' ) ),
		);

		/**
		 * Filter the pending decisions shown to the site owner.
		 *
		 * An add-on that adds a request of its own adds a row here:
		 * key, label, count and url.
		 *
		 * @param array $items Request rows.
		 */
		$this->items = (array) apply_filters( 'usercraft_pending_request_items', $items );

		return $this->items;
	}

	/**
	 * How many decisions are waiting in total.
	 *
	 * @return int
	 */
	public function total() {
		$total = 0;

		foreach ( $this->items() as $item ) {
			$total += isset( $item['count'] ) ? (int) $item['count'] : 0;
		}

		return $total;
	}

	/**
	 * Posts carrying a request marker.
	 *
	 * The count is read from `found_posts`, so one row is fetched and the
	 * database still counts the rest.
	 *
	 * @param string $key Post meta key.
	 * @return int
	 */
	private function post_meta_count( $key ) {
		$query = new \WP_Query(
			array(
				'post_type'              => 'any',
				'post_status'            => array( 'publish', 'pending', 'draft', 'future', 'private' ),
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'meta_key'               => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'ignore_sticky_posts'    => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		return (int) $query->found_posts;
	}

	/**
	 * Submissions waiting for review.
	 *
	 * @return int
	 */
	private function pending_posts_count() {
		$query = new \WP_Query(
			array(
				'post_type'              => 'any',
				'post_status'            => 'pending',
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'meta_key'               => '_usercraft_submission', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'ignore_sticky_posts'    => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		return (int) $query->found_posts;
	}

	/**
	 * Members carrying a request marker.
	 *
	 * @param string $key User meta key.
	 * @return int
	 */
	private function user_meta_count( $key ) {
		global $wpdb;

		// Counted in SQL: FOUND_ROWS() — which WP_User_Query uses for its total —
		// is not available on every database (the SQLite integration, for one).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- no WordPress API covers this lookup; a one-off lookup whose answer must be current; caching it would return stale data.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT user_id) FROM {$wpdb->usermeta} WHERE meta_key = %s", // phpcs:ignore WordPress.DB
				$key
			)
		);
	}

	/**
	 * Verification requests waiting for a decision.
	 *
	 * @return int
	 */
	private function verification_count() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- no WordPress API covers this lookup; a one-off lookup whose answer must be current; caching it would return stale data.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT user_id) FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value = %s", // phpcs:ignore WordPress.DB
				Verification::META_STATUS,
				'pending'
			)
		);
	}
}
