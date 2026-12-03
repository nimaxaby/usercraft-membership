<?php
declare(strict_types=1);

/**
 * Navigation menu items that only part of the audience may see.
 *
 * @package Usercraft
 */

namespace Usercraft\Admin;

use Usercraft\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Menus_Admin.
 */
class Menus_Admin {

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
		add_action( 'wp_nav_menu_item_custom_fields', array( $this, 'render_fields' ), 10, 2 );
		add_action( 'wp_update_nav_menu_item', array( $this, 'save_item' ), 10, 3 );
	}

	/**
	 * The audience a menu item may be limited to.
	 *
	 * @return array<string,string>
	 */
	private function modes() {
		$modes = array(
			'' => __( 'Everyone (including visitors)', 'usercraft-membership' ),
		);

		foreach ( Usercraft()->access()->modes() as $slug => $label ) {
			if ( 'everyone' === $slug ) {
				continue;
			}
			$modes[ $slug ] = $label;
		}

		return $modes;
	}

	/**
	 * Render the visibility fields of a menu item.
	 *
	 * @param string $item_id   Menu item id.
	 * @param object $menu_item Menu item.
	 * @return void
	 */
	public function render_fields( $item_id, $menu_item ) {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}

		$item_id = (string) $item_id;
		$mode    = Usercraft()->menus()->item_mode( $item_id );
		$roles   = Usercraft()->menus()->item_roles( $item_id );
		$modes   = $this->modes();

		if ( ! isset( $modes[ $mode ] ) ) {
			$mode = '';
		}
		?>
		<div class="uc-visibility-group">
			<p class="field-uc-visibility description description-wide">
				<label for="uc-menu-visibility-<?php echo esc_attr( $item_id ); ?>">
					<?php esc_html_e( 'Visible to', 'usercraft-membership' ); ?><br />
					<select id="uc-menu-visibility-<?php echo esc_attr( $item_id ); ?>" class="widefat uc-visibility-select" name="usercraft_menu_visibility[<?php echo esc_attr( $item_id ); ?>]">
						<?php foreach ( $modes as $slug => $label ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>"<?php selected( $mode, $slug ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</p>
			<fieldset class="uc-visibility-roles">
				<legend class="screen-reader-text"><span><?php esc_html_e( 'Roles allowed', 'usercraft-membership' ); ?></span></legend>
				<?php foreach ( Usercraft()->access()->role_choices() as $slug => $label ) : ?>
					<label class="uc-option-stack">
						<input type="checkbox" name="usercraft_menu_roles[<?php echo esc_attr( $item_id ); ?>][]" value="<?php echo esc_attr( $slug ); ?>"<?php checked( in_array( $slug, $roles, true ) ); ?> />
						<?php echo esc_html( $label ); ?>
					</label>
				<?php endforeach; ?>
			</fieldset>
		</div>
		<?php
	}

	/**
	 * Store the visibility of a menu item.
	 *
	 * @param int   $menu_id         Menu id.
	 * @param int   $menu_item_db_id Menu item id.
	 * @param array $args            Update arguments (unused).
	 * @return void
	 */
	public function save_item( $menu_id, $menu_item_db_id, $args = array() ) {
		if ( ! $this->request_is_verified() ) {
			return;
		}

		$posted = isset( $_POST['usercraft_menu_visibility'] ) ? (array) wp_unslash( $_POST['usercraft_menu_visibility'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.

		if ( ! array_key_exists( $menu_item_db_id, $posted ) ) {
			return;
		}

		$mode = sanitize_key( $posted[ $menu_item_db_id ] );

		$roles = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
		if ( isset( $_POST['usercraft_menu_roles'][ $menu_item_db_id ] ) ) {
			$roles = array_values(
				array_filter(
					array_map(
						'sanitize_key',
						(array) wp_unslash( $_POST['usercraft_menu_roles'][ $menu_item_db_id ] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nonce is checked by request_is_verified() at the top of this method.
					)
				)
			);
		}

		Usercraft()->menus()->save_item( $menu_item_db_id, $mode, $roles );
	}

	/**
	 * Is the request a trusted menu screen request?
	 *
	 * The Menus screen checks its own nonce before it saves; the same nonces
	 * are checked here, so a write only happens on a screen that was allowed
	 * to make it.
	 *
	 * @return bool
	 */
	private function request_is_verified() {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return false;
		}

		if ( isset( $_POST['update-nav-menu-nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['update-nav-menu-nonce'] ) ), 'update-nav_menu' ) ) {
			return true;
		}

		if ( isset( $_POST['menu-settings-column-nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['menu-settings-column-nonce'] ) ), 'add-menu_item' ) ) {
			return true;
		}

		return false;
	}
}
