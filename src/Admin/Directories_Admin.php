<?php
declare(strict_types=1);

/**
 * Member directory admin screen.
 *
 * @package Usercraft
 */

namespace Usercraft\Admin;

use Usercraft\CPT;
use Usercraft\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Directories_Admin.
 */
class Directories_Admin {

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
		add_action( 'add_meta_boxes', array( $this, 'meta_boxes' ) );
		add_action( 'save_post_' . CPT::DIRECTORY, array( $this, 'save' ), 10, 2 );
		add_filter( 'manage_' . CPT::DIRECTORY . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . CPT::DIRECTORY . '_posts_custom_column', array( $this, 'column_content' ), 10, 2 );
	}

	/**
	 * Meta boxes.
	 *
	 * @return void
	 */
	public function meta_boxes() {
		add_meta_box( 'uc-directory-settings', __( 'Directory settings', 'usercraft-membership' ), array( $this, 'settings_box' ), CPT::DIRECTORY, 'normal', 'high' );
	}

	/**
	 * Settings meta box.
	 *
	 * @param \WP_Post $post Directory.
	 * @return void
	 */
	public function settings_box( $post ) {
		wp_nonce_field( 'usercraft_save_directory', 'usercraft_directory_nonce' );

		$settings = Usercraft()->directory()->get_settings( $post->ID );
		$fields   = Usercraft()->builtin()->fields();

		$modes = array(
			'inherit' => __( 'Follow the site-wide setting', 'usercraft-membership' ),
		);
		foreach ( Usercraft()->access()->modes() as $slug => $label ) {
			$modes[ $slug ] = $label;
		}

		$visibility = isset( $settings['visibility'] ) ? (string) $settings['visibility'] : 'inherit';
		if ( ! isset( $modes[ $visibility ] ) ) {
			$visibility = 'inherit';
		}

		$visibility_roles = isset( $settings['visibility_roles'] ) ? (array) $settings['visibility_roles'] : array();

		$directory_fields = array();
		foreach ( $fields as $id => $field ) {
			if ( ! empty( $field['in_directory'] ) || ! empty( $field['choices'] ) ) {
				$directory_fields[ $id ] = $field['label'];
			}
		}

		// The average rating is a line a card can carry but never a search
		// filter, so it joins the card list alone.
		$directory_card_fields           = $directory_fields;
		$directory_card_fields['rating'] = __( 'Average rating', 'usercraft-membership' );
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="uc-per-page"><?php esc_html_e( 'Members per page', 'usercraft-membership' ); ?></label></th>
				<td><input type="number" min="1" max="200" id="uc-per-page" name="usercraft_settings[per_page]" value="<?php echo esc_attr( $settings['per_page'] ); ?>" class="small-text" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="uc-visibility"><?php esc_html_e( 'Who can see this directory', 'usercraft-membership' ); ?></label></th>
				<td>
					<div class="uc-visibility-group">
						<select id="uc-visibility" name="usercraft_settings[visibility]" class="uc-visibility-select">
							<?php foreach ( $modes as $slug => $label ) : ?>
								<option value="<?php echo esc_attr( $slug ); ?>"<?php selected( $visibility, $slug ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<fieldset class="uc-visibility-roles">
							<legend class="screen-reader-text"><span><?php esc_html_e( 'Roles allowed', 'usercraft-membership' ); ?></span></legend>
							<?php foreach ( Usercraft()->access()->role_choices() as $slug => $label ) : ?>
								<label class="uc-option-stack">
									<input type="checkbox" name="usercraft_settings[visibility_roles][]" value="<?php echo esc_attr( $slug ); ?>"<?php checked( in_array( $slug, $visibility_roles, true ) ); ?> />
									<?php echo esc_html( $label ); ?>
								</label>
							<?php endforeach; ?>
						</fieldset>
					</div>
					<p class="description"><?php esc_html_e( 'A directory can narrow the site-wide rule, never widen it.', 'usercraft-membership' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="uc-template"><?php esc_html_e( 'Layout', 'usercraft-membership' ); ?></label></th>
				<td>
					<select id="uc-template" name="usercraft_settings[template]">
						<option value="grid"<?php selected( $settings['template'], 'grid' ); ?>><?php esc_html_e( 'Grid of cards', 'usercraft-membership' ); ?></option>
						<option value="list"<?php selected( $settings['template'], 'list' ); ?>><?php esc_html_e( 'List rows', 'usercraft-membership' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Roles shown', 'usercraft-membership' ); ?></th>
				<td>
					<fieldset>
						<?php foreach ( wp_roles()->get_names() as $slug => $label ) : ?>
							<label class="uc-option-stack">
								<input type="checkbox" name="usercraft_settings[roles][]" value="<?php echo esc_attr( $slug ); ?>"<?php checked( in_array( $slug, (array) $settings['roles'], true ) ); ?> />
								<?php echo esc_html( translate_user_role( $label ) ); ?>
							</label>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'Leave everything unchecked to use the roles allowed in each role’s UserCraft settings.', 'usercraft-membership' ); ?></p>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Search filters', 'usercraft-membership' ); ?></th>
				<td>
					<fieldset class="uc-option-grid">
						<?php foreach ( $directory_fields as $id => $label ) : ?>
							<label>
								<input type="checkbox" name="usercraft_settings[filters][]" value="<?php echo esc_attr( $id ); ?>"<?php checked( in_array( $id, (array) $settings['filters'], true ) ); ?> />
								<?php echo esc_html( $label ); ?>
							</label>
						<?php endforeach; ?>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Card fields', 'usercraft-membership' ); ?></th>
				<td>
					<fieldset class="uc-option-grid">
						<?php foreach ( $directory_card_fields as $id => $label ) : ?>
							<label>
								<input type="checkbox" name="usercraft_settings[card_fields][]" value="<?php echo esc_attr( $id ); ?>"<?php checked( in_array( $id, (array) $settings['card_fields'], true ) ); ?> />
								<?php echo esc_html( $label ); ?>
							</label>
						<?php endforeach; ?>
					</fieldset>
					<p class="description">
						<?php esc_html_e( 'Leave every box empty to follow the site-wide list on Settings → Members. Ticking any box gives this directory its own list.', 'usercraft-membership' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Sorting', 'usercraft-membership' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="usercraft_settings[sort]" value="1"<?php checked( ! empty( $settings['sort'] ) ); ?> />
						<?php esc_html_e( 'Show sorting controls', 'usercraft-membership' ); ?>
					</label>
					<p>
						<label for="uc-sort-default"><?php esc_html_e( 'Default order', 'usercraft-membership' ); ?></label>
						<select id="uc-sort-default" name="usercraft_settings[sort_default]">
							<?php foreach ( Usercraft()->directory()->sort_options() as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>"<?php selected( $settings['sort_default'], $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Behaviour', 'usercraft-membership' ); ?></th>
				<td>
					<label class="uc-option-stack">
						<input type="checkbox" name="usercraft_settings[show_search]" value="1"<?php checked( ! empty( $settings['show_search'] ) ); ?> />
						<?php esc_html_e( 'Show the search form', 'usercraft-membership' ); ?>
					</label>
					<label class="uc-option-stack">
						<input type="checkbox" name="usercraft_settings[profile_link]" value="1"<?php checked( ! empty( $settings['profile_link'] ) ); ?> />
						<?php esc_html_e( 'Link member cards to their profiles', 'usercraft-membership' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Shortcode', 'usercraft-membership' ); ?></th>
				<td><code class="uc-code">[usercraft_directory id="<?php echo esc_html( $post->ID ); ?>"]</code></td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save directory settings.
	 *
	 * @param int      $post_id Post id.
	 * @param \WP_Post $post    Post.
	 * @return void
	 */
	public function save( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! isset( $_POST['usercraft_directory_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['usercraft_directory_nonce'] ) ), 'usercraft_save_directory' ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each key is sanitised by the field or settings sanitiser before it is stored or printed; only the raw array is carried here.
		$raw      = isset( $_POST['usercraft_settings'] ) ? (array) wp_unslash( $_POST['usercraft_settings'] ) : array();
		$defaults = Usercraft()->config()->directory_defaults();
		$settings = array_merge( $defaults, array() );

		$settings['per_page']     = isset( $raw['per_page'] ) ? max( 1, absint( $raw['per_page'] ) ) : $defaults['per_page'];
		$settings['template']     = isset( $raw['template'] ) && in_array( $raw['template'], array( 'grid', 'list' ), true ) ? $raw['template'] : 'grid';
		$settings['roles']        = isset( $raw['roles'] ) ? array_values( array_map( 'sanitize_key', (array) $raw['roles'] ) ) : array();
		$settings['filters']      = isset( $raw['filters'] ) ? array_values( array_map( 'sanitize_key', (array) $raw['filters'] ) ) : array();
		$settings['card_fields']  = isset( $raw['card_fields'] ) ? array_values( array_map( 'sanitize_key', (array) $raw['card_fields'] ) ) : array();
		$settings['sort']         = empty( $raw['sort'] ) ? 0 : 1;
		$settings['sort_default'] = isset( $raw['sort_default'] ) ? sanitize_key( $raw['sort_default'] ) : 'display_name';
		$settings['show_search']  = empty( $raw['show_search'] ) ? 0 : 1;
		$settings['profile_link'] = empty( $raw['profile_link'] ) ? 0 : 1;

		// Who may see this directory: the site-wide rule, or a narrower one.
		$modes = array_merge( array( 'inherit' ), array_keys( Usercraft()->access()->modes() ) );
		$mode  = isset( $raw['visibility'] ) ? sanitize_key( $raw['visibility'] ) : 'inherit';

		$settings['visibility'] = in_array( $mode, $modes, true ) ? $mode : 'inherit';

		$settings['visibility_roles'] = isset( $raw['visibility_roles'] )
			? array_values( array_map( 'sanitize_key', (array) $raw['visibility_roles'] ) )
			: array();

		/**
		 * Filter directory settings before saving.
		 *
		 * @param array $settings Settings.
		 * @param int   $post_id  Directory id.
		 */
		$settings = apply_filters( 'usercraft_save_directory_settings', $settings, $post_id );

		update_post_meta( $post_id, '_usercraft_settings', $settings );
	}

	/**
	 * List table columns.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function columns( $columns ) {
		$new = array();

		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['usercraft_shortcode'] = __( 'Shortcode', 'usercraft-membership' );
				$new['usercraft_layout']    = __( 'Layout', 'usercraft-membership' );
			}
		}

		return $new;
	}

	/**
	 * Column content.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post id.
	 * @return void
	 */
	public function column_content( $column, $post_id ) {
		$settings = Usercraft()->directory()->get_settings( $post_id );

		switch ( $column ) {
			case 'usercraft_shortcode':
				printf( '<code class="uc-code">[usercraft_directory id="%d"]</code>', (int) $post_id );
				break;
			case 'usercraft_layout':
				echo esc_html( $settings['template'] );
				break;
		}
	}
}
