<?php
declare(strict_types=1);

/**
 * Per-post (and per-page) bookmark button settings.
 *
 * A post can show or hide the bookmark button, move it above/below the content
 * (or leave it to the shortcode) and pick its own button design. Anything left
 * on “Site default” follows Settings → Bookmarks.
 *
 * @package Usercraft
 */

namespace Usercraft\Admin;

use Usercraft\Bookmarks;
use Usercraft\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Bookmarks_Admin.
 */
class Bookmarks_Admin {

	/**
	 * Plugin instance.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin instance.
	 */
	public function __construct( $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init() {
		// The box configures a feature the Bookmarks add-on brings: with the
		// add-on absent (or the feature switched off) there is nothing to set.
		if ( ! Usercraft()->bookmarks()->enabled() ) {
			return;
		}

		add_action( 'add_meta_boxes', array( $this, 'meta_boxes' ) );
		add_action( 'save_post', array( $this, 'save' ), 10, 2 );
	}

	/**
	 * Post types the settings apply to.
	 *
	 * @return array<int,string>
	 */
	private function post_types() {
		return Usercraft()->bookmarks()->post_types();
	}

	/**
	 * Add the meta box to every bookmarkable post type.
	 *
	 * @return void
	 */
	public function meta_boxes() {
		foreach ( $this->post_types() as $post_type ) {
			add_meta_box(
				'uc-bookmark-box',
				__( 'UserCraft bookmark button', 'usercraft-membership' ),
				array( $this, 'render' ),
				$post_type,
				'side',
				'default'
			);
		}
	}

	/**
	 * Render the meta box.
	 *
	 * @param \WP_Post $post Post.
	 * @return void
	 */
	public function render( $post ) {
		$bookmarks = Usercraft()->bookmarks();

		wp_nonce_field( 'usercraft_save_bookmark_box', 'usercraft_bookmark_nonce' );

		$show     = (string) get_post_meta( $post->ID, Bookmarks::META_SHOW, true );
		$position = (string) get_post_meta( $post->ID, Bookmarks::META_POSITION, true );
		$style    = (string) get_post_meta( $post->ID, Bookmarks::META_STYLE, true );
		$design   = $bookmarks->design( 0 );

		if ( ! $bookmarks->enabled() ) {
			echo '<p>' . esc_html__( 'Bookmarks are switched off on the settings screen, so no button is printed.', 'usercraft-membership' ) . '</p>';
			return;
		}
		?>
		<p>
			<label for="uc-bookmark-show"><strong><?php esc_html_e( 'Show the button', 'usercraft-membership' ); ?></strong></label><br />
			<select name="usercraft_bookmark_show" id="uc-bookmark-show" class="uc-field-wide">
				<option value="default"<?php selected( $show, '' ); ?><?php selected( $show, 'default' ); ?>><?php esc_html_e( 'Site default', 'usercraft-membership' ); ?></option>
				<option value="show"<?php selected( $show, 'show' ); ?>><?php esc_html_e( 'Always show', 'usercraft-membership' ); ?></option>
				<option value="hide"<?php selected( $show, 'hide' ); ?>><?php esc_html_e( 'Hide on this one', 'usercraft-membership' ); ?></option>
			</select>
		</p>

		<p>
			<label for="uc-bookmark-position"><strong><?php esc_html_e( 'Where it sits', 'usercraft-membership' ); ?></strong></label><br />
			<select name="usercraft_bookmark_position" id="uc-bookmark-position" class="uc-field-wide">
				<option value="default"<?php selected( $position, '' ); ?>>
					<?php
					/* translators: %s: the placement chosen on the settings screen. */
					printf( esc_html__( 'Site default (%s)', 'usercraft-membership' ), esc_html( isset( $bookmarks->positions()[ $design['position'] ] ) ? $bookmarks->positions()[ $design['position'] ] : '' ) );
					?>
				</option>
				<?php foreach ( $bookmarks->positions() as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>"<?php selected( $position, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<p>
			<label for="uc-bookmark-style"><strong><?php esc_html_e( 'Button design', 'usercraft-membership' ); ?></strong></label><br />
			<select name="usercraft_bookmark_style" id="uc-bookmark-style" class="uc-field-wide">
				<option value="default"<?php selected( $style, '' ); ?>>
					<?php
					/* translators: %s: the design chosen on the settings screen. */
					printf( esc_html__( 'Site default (%s)', 'usercraft-membership' ), esc_html( isset( $bookmarks->styles()[ $design['style'] ] ) ? $bookmarks->styles()[ $design['style'] ] : '' ) );
					?>
				</option>
				<?php foreach ( $bookmarks->styles() as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>"<?php selected( $style, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<p class="description">
			<?php
			printf(
				/* translators: %s: shortcode. */
				esc_html__( 'The button text, icon and colours live in Settings → Bookmarks. Use %s to place the button exactly where you want it.', 'usercraft-membership' ),
				'<code>[usercraft_bookmark]</code>'
			);
			?>
		</p>
		<?php
	}

	/**
	 * Save the per-post settings.
	 *
	 * @param int      $post_id Post id.
	 * @param \WP_Post $post    Post.
	 * @return void
	 */
	public function save( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST['usercraft_bookmark_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['usercraft_bookmark_nonce'] ) ), 'usercraft_save_bookmark_box' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! $post || ! in_array( $post->post_type, $this->post_types(), true ) ) {
			return;
		}

		$map = array(
			'usercraft_bookmark_show'     => Bookmarks::META_SHOW,
			'usercraft_bookmark_position' => Bookmarks::META_POSITION,
			'usercraft_bookmark_style'    => Bookmarks::META_STYLE,
		);

		foreach ( $map as $input => $meta ) {
			$value = isset( $_POST[ $input ] ) ? sanitize_key( wp_unslash( $_POST[ $input ] ) ) : '';
			if ( '' === $value || 'default' === $value ) {
				delete_post_meta( $post_id, $meta );
			} else {
				update_post_meta( $post_id, $meta, $value );
			}
		}
	}
}
