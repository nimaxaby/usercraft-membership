<?php
declare(strict_types=1);

/**
 * The core's stand-in for the Bookmarks add-on.
 *
 * The saved list — the button, the AJAX endpoint, the shortcodes, the per-post
 * box, the account tab, the profile tab and the settings tab — ships as the
 * `usercraft-bookmarks` add-on. This class keeps the plugin working without it:
 * no button is printed, no tab is offered, nothing is stored.
 *
 * The add-on replaces this class through the `usercraft_service_bookmarks`
 * filter, so `Usercraft()->bookmarks()` keeps answering the same calls either
 * way and no core file has to know whether the add-on is installed.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Bookmarks.
 */
class Bookmarks {

	/**
	 * User meta key holding the bookmarked post ids.
	 *
	 * Kept here as well, so code that reads or migrates the meta does not
	 * depend on the add-on being present.
	 *
	 * @var string
	 */
	const META = 'usercraft_bookmarks';

	/**
	 * User meta: `0` when the member keeps the saved list off their profile.
	 *
	 * @var string
	 */
	const SHOW_META = 'usercraft_show_bookmarks';

	/**
	 * Per-post meta: default | show | hide.
	 *
	 * @var string
	 */
	const META_SHOW = '_usercraft_bookmark_show';

	/**
	 * Per-post meta: default | before | after | manual.
	 *
	 * @var string
	 */
	const META_POSITION = '_usercraft_bookmark_position';

	/**
	 * Per-post meta: default | pill | solid | outline | ghost | icon.
	 *
	 * @var string
	 */
	const META_STYLE = '_usercraft_bookmark_style';

	/**
	 * Register the two shortcodes as empty, so a post that carries one never
	 * prints the tag itself when the add-on is not installed.
	 *
	 * @return void
	 */
	public function init() {
		add_shortcode( 'usercraft_bookmark', '__return_empty_string' );
		add_shortcode( 'usercraft_bookmarks', '__return_empty_string' );
	}

	/**
	 * Post types that can be bookmarked.
	 *
	 * @return array<int,string>
	 */
	public function post_types() {
		return array();
	}

	/**
	 * Is the feature enabled?
	 *
	 * @return bool
	 */
	public function enabled() {
		return false;
	}

	/**
	 * Is the saved list shown as a tab on member profiles?
	 *
	 * @return bool
	 */
	public function profile_tab_enabled() {
		return false;
	}

	/**
	 * Button designs offered in the settings and the per-post box.
	 *
	 * @return array<string,string>
	 */
	public function styles() {
		return array();
	}

	/**
	 * Where the button can be placed.
	 *
	 * @return array<string,string>
	 */
	public function positions() {
		return array();
	}

	/**
	 * Icon sets.
	 *
	 * @return array<string,array<string,string>>
	 */
	public function icons() {
		return array();
	}

	/**
	 * Effective design of the button for a post.
	 *
	 * @param int $post_id Post id.
	 * @return array<string,mixed>
	 */
	public function design( $post_id = 0 ) {
		return array(
			'show'         => false,
			'position'     => 'manual',
			'style'        => 'pill',
			'icon'         => 'star',
			'label'        => '',
			'active_label' => '',
		);
	}

	/**
	 * Icon characters of a design.
	 *
	 * @param array $design Design.
	 * @return array{inactive:string,active:string}
	 */
	public function icon_pair( $design ) {
		return array(
			'inactive' => '',
			'active'   => '',
		);
	}

	/**
	 * Bookmarked post ids of a member.
	 *
	 * @param int $user_id User id.
	 * @return array<int,int>
	 */
	public function ids( $user_id = 0 ) {
		return array();
	}

	/**
	 * Number of bookmarks of a member.
	 *
	 * @param int $user_id User id.
	 * @return int
	 */
	public function count( $user_id = 0 ) {
		return 0;
	}

	/**
	 * Whether a member shows their saved list on their public profile.
	 *
	 * @param int $user_id Member id.
	 * @return bool
	 */
	public function show_on_profile( $user_id ) {
		return false;
	}

	/**
	 * Published posts a member saved, for the profile tab.
	 *
	 * @param int $user_id  Member id.
	 * @param int $per_page How many to show.
	 * @return array<int,\WP_Post>
	 */
	public function public_posts( $user_id, $per_page = 20 ) {
		return array();
	}

	/**
	 * Has a member bookmarked a post?
	 *
	 * @param int $post_id Post id.
	 * @param int $user_id User id.
	 * @return bool
	 */
	public function is_bookmarked( $post_id, $user_id = 0 ) {
		return false;
	}

	/**
	 * Toggle a bookmark.
	 *
	 * @param int $post_id Post id.
	 * @param int $user_id User id.
	 * @return bool|null New state, or null on bad input.
	 */
	public function toggle( $post_id, $user_id = 0 ) {
		return null;
	}

	/**
	 * AJAX endpoint backing the button.
	 *
	 * @return void
	 */
	public function ajax_toggle() {
		wp_send_json_error( array( 'message' => __( 'Bookmarks are not available on this site.', 'usercraft-membership' ) ), 400 );
	}

	/**
	 * Button markup.
	 *
	 * @param int   $post_id Post id.
	 * @param array $args    Context.
	 * @return string
	 */
	public function button( $post_id, $args = array() ) {
		return '';
	}

	/**
	 * Print the button with bookmarkable content.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function content_button( $content ) {
		return $content;
	}

	/**
	 * `[usercraft_bookmark]` shortcode.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode_button( $atts ) {
		return '';
	}

	/**
	 * `[usercraft_bookmarks]` shortcode.
	 *
	 * @return string
	 */
	public function shortcode_list() {
		return '';
	}

	/**
	 * The saved list.
	 *
	 * @param int $per_page Items per page.
	 * @return string
	 */
	public function list_html( $per_page = 20 ) {
		return '';
	}
}
