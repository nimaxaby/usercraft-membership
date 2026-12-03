<?php
declare(strict_types=1);

/**
 * Form builder and form admin screens.
 *
 * @package Usercraft
 */

namespace Usercraft\Admin;

use Usercraft\CPT;
use Usercraft\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Forms_Admin.
 */
class Forms_Admin {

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
		add_action( 'save_post_' . CPT::FORM, array( $this, 'save' ), 10, 2 );
		add_filter( 'manage_' . CPT::FORM . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . CPT::FORM . '_posts_custom_column', array( $this, 'column_content' ), 10, 2 );
	}

	/**
	 * Register meta boxes.
	 *
	 * @return void
	 */
	public function meta_boxes() {
		add_meta_box( 'uc-form-settings', __( 'Form settings', 'usercraft-membership' ), array( $this, 'settings_box' ), CPT::FORM, 'side', 'high' );
		add_meta_box( 'uc-form-fields', __( 'Fields', 'usercraft-membership' ), array( $this, 'fields_box' ), CPT::FORM, 'normal', 'high' );
	}

	/**
	 * Form settings meta box.
	 *
	 * @param \WP_Post $post Form.
	 * @return void
	 */
	public function settings_box( $post ) {
		wp_nonce_field( 'usercraft_save_form', 'usercraft_form_nonce' );

		$mode        = (string) get_post_meta( $post->ID, '_usercraft_mode', true );
		$role        = (string) get_post_meta( $post->ID, '_usercraft_role', true );
		$status      = (string) get_post_meta( $post->ID, '_usercraft_status', true );
		$template    = (string) get_post_meta( $post->ID, '_usercraft_template', true );
		$redirect    = (string) get_post_meta( $post->ID, '_usercraft_redirect', true );
		$post_type   = (string) get_post_meta( $post->ID, '_usercraft_post_type', true );
		$post_status = (string) get_post_meta( $post->ID, '_usercraft_post_status', true );

		$is_core = in_array( $post->ID, array_values( Usercraft()->forms()->core_forms() ), true );
		?>
		<p>
			<label for="uc-mode"><strong><?php esc_html_e( 'Form type', 'usercraft-membership' ); ?></strong></label><br />
			<select name="usercraft_mode" id="uc-mode" class="uc-field-wide">
				<?php foreach ( Usercraft()->forms()->modes() as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>"<?php selected( $mode, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<p>
			<label for="uc-role"><strong><?php esc_html_e( 'Role after registration', 'usercraft-membership' ); ?></strong></label><br />
			<select name="usercraft_role" id="uc-role" class="uc-field-wide">
				<option value=""><?php esc_html_e( 'Site default', 'usercraft-membership' ); ?></option>
				<?php foreach ( Usercraft()->roles()->selectable_roles() as $slug => $label ) : ?>
					<option value="<?php echo esc_attr( $slug ); ?>"<?php selected( $role, $slug ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<p>
			<label for="uc-status"><strong><?php esc_html_e( 'Registration approval', 'usercraft-membership' ); ?></strong></label><br />
			<select name="usercraft_status" id="uc-status" class="uc-field-wide">
				<option value=""><?php esc_html_e( 'Site default', 'usercraft-membership' ); ?></option>
				<?php foreach ( Usercraft()->forms()->status_options( true ) as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>"<?php selected( $status, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<p>
			<label for="uc-template"><strong><?php esc_html_e( 'Template', 'usercraft-membership' ); ?></strong></label><br />
			<select name="usercraft_template" id="uc-template" class="uc-field-wide">
				<option value=""><?php esc_html_e( 'Default', 'usercraft-membership' ); ?></option>
				<?php
				/**
				 * Filter additional form templates offered in the builder.
				 *
				 * @param array $templates slug => label.
				 */
				foreach ( apply_filters( 'usercraft_form_templates', array() ) as $value => $label ) :
					?>
					<option value="<?php echo esc_attr( $value ); ?>"<?php selected( $template, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<p>
			<label for="uc-redirect"><strong><?php esc_html_e( 'Redirect after submit', 'usercraft-membership' ); ?></strong></label><br />
			<input type="url" name="usercraft_redirect" id="uc-redirect" value="<?php echo esc_attr( $redirect ); ?>" class="widefat" placeholder="<?php esc_attr_e( 'Leave empty for the default redirect', 'usercraft-membership' ); ?>" />
		</p>

		<fieldset class="uc-form-mode-post">
			<p>
				<label for="uc-post-type"><strong><?php esc_html_e( 'Post type', 'usercraft-membership' ); ?></strong></label><br />
				<select name="usercraft_post_type" id="uc-post-type" class="uc-field-wide">
					<?php foreach ( Usercraft()->submission()->post_types() as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>"<?php selected( $post_type, $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p>
				<label for="uc-post-status"><strong><?php esc_html_e( 'Status of new posts', 'usercraft-membership' ); ?></strong></label><br />
				<select name="usercraft_post_status" id="uc-post-status" class="uc-field-wide">
					<?php foreach ( Usercraft()->submission()->status_options( true ) as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>"<?php selected( $post_status, $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
		</fieldset>

		<p class="uc-form-shortcode">
			<strong><?php esc_html_e( 'Shortcode', 'usercraft-membership' ); ?></strong><br />
			<code class="uc-code">[usercraft form_id="<?php echo esc_html( $post->ID ); ?>"]</code>
		</p>

		<p>
			<em>
				<?php
				if ( $is_core ) {
					esc_html_e( 'This is a shipped form. Changing its type may break the shortcodes that rely on it (for example [usercraft_login]).', 'usercraft-membership' );
				}
				?>
			</em>
		</p>
		<?php
	}

	/**
	 * Fields builder meta box.
	 *
	 * @param \WP_Post $post Form.
	 * @return void
	 */
	public function fields_box( $post ) {
		$fields     = Usercraft()->fields()->get_form_fields( $post->ID, array( 'mode' => Usercraft()->forms()->mode( $post->ID ) ) );
		$predefined = Usercraft()->builtin()->fields();
		$types      = Usercraft()->builtin()->field_types();
		?>
		<p class="description">
			<?php esc_html_e( 'Every field is its own card. Inside a card the settings are grouped: what the visitor sees, the choices of a dropdown, then the rules and visibility. Pick a predefined field, or choose “Custom field” and type a key to create your own.', 'usercraft-membership' ); ?>
		</p>

		<div class="uc-fields-builder" data-uc-fields-body>
			<?php
			$index = 0;
			foreach ( $fields as $field ) {
				$this->field_row( $index, $field, $predefined, $types );
				++$index;
			}
			?>
		</div>

		<p>
			<button type="button" class="button" data-uc-add-field><?php esc_html_e( 'Add field', 'usercraft-membership' ); ?></button>
			<button type="button" class="button" data-uc-add-custom><?php esc_html_e( 'Add custom field', 'usercraft-membership' ); ?></button>
		</p>

		<script type="text/html" id="tmpl-uc-field-row">
			<?php $this->field_row( '__INDEX__', array( 'id' => '', 'type' => 'text' ), $predefined, $types ); ?>
		</script>
		<?php
	}

	/**
	 * One builder row.
	 *
	 * @param int|string $index      Row index.
	 * @param array      $field      Field definition.
	 * @param array      $predefined Predefined fields.
	 * @param array      $types      Field types.
	 * @return void
	 */
	private function field_row( $index, $field, $predefined, $types ) {
		$field = wp_parse_args(
			$field,
			array(
				'id'           => '',
				'label'        => '',
				'type'         => 'text',
				'required'     => 0,
				'public'       => 0,
				'in_directory' => 0,
				'choices'      => array(),
				'placeholder'  => '',
				'help'         => '',
				'taxonomy'     => '',
				'validate'     => '',
			)
		);

		$name      = 'usercraft_fields[' . $index . ']';
		$is_known  = isset( $predefined[ $field['id'] ] );
		$choices   = $field['choices'];
		$sources   = $this->choice_sources();
		$source    = is_string( $choices ) && isset( $sources[ $choices ] ) ? $choices : '';
		$manual    = is_array( $choices ) ? $this->choices_to_string( $choices ) : '';
		$number    = is_numeric( $index ) ? (string) ( (int) $index + 1 ) : '';
		$choosable = in_array( $field['type'], array( 'select', 'multiselect', 'radio', 'checkbox' ), true );
		?>
		<div class="uc-field-row" data-uc-field-row data-uc-field-type="<?php echo esc_attr( $field['type'] ); ?>" data-uc-field-source="<?php echo esc_attr( $source ); ?>">
			<div class="uc-field-row-head">
				<span class="uc-field-row-number" data-uc-field-number><?php echo esc_html( '' === $number ? '#' : $number ); ?></span>
				<span class="uc-field-row-title"><?php esc_html_e( 'Field', 'usercraft-membership' ); ?></span>
				<span class="uc-field-row-actions">
					<button type="button" class="button-link uc-field-up" title="<?php esc_attr_e( 'Move up', 'usercraft-membership' ); ?>">↑</button>
					<button type="button" class="button-link uc-field-down" title="<?php esc_attr_e( 'Move down', 'usercraft-membership' ); ?>">↓</button>
					<button type="button" class="button-link uc-field-remove" title="<?php esc_attr_e( 'Remove', 'usercraft-membership' ); ?>">✕</button>
				</span>
			</div>

			<div class="uc-field-section">
				<h4 class="uc-field-section-title"><?php esc_html_e( 'What the visitor sees', 'usercraft-membership' ); ?></h4>
				<div class="uc-field-grid">
					<label class="uc-field-cell uc-field-cell-wide">
						<span class="uc-field-cell-label"><?php esc_html_e( 'Predefined field', 'usercraft-membership' ); ?></span>
						<select name="<?php echo esc_attr( $name ); ?>[id]" class="uc-field-id">
							<?php if ( ! $is_known && $field['id'] ) : ?>
								<option value="<?php echo esc_attr( $field['id'] ); ?>" selected="selected"><?php echo esc_html( $field['id'] ); ?></option>
							<?php endif; ?>
							<option value=""><?php esc_html_e( '— Custom field —', 'usercraft-membership' ); ?></option>
							<?php foreach ( $predefined as $id => $definition ) : ?>
								<option value="<?php echo esc_attr( $id ); ?>"<?php selected( $field['id'], $id ); ?>><?php echo esc_html( $definition['label'] . ' (' . $id . ')' ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>

					<label class="uc-field-cell">
						<span class="uc-field-cell-label"><?php esc_html_e( 'Type', 'usercraft-membership' ); ?></span>
						<select name="<?php echo esc_attr( $name ); ?>[type]" class="uc-field-type">
							<?php foreach ( $types as $value => $definition ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>"<?php selected( $field['type'], $value ); ?>><?php echo esc_html( $definition['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>

					<label class="uc-field-cell">
						<span class="uc-field-cell-label"><?php esc_html_e( 'Label', 'usercraft-membership' ); ?></span>
						<input type="text" name="<?php echo esc_attr( $name ); ?>[label]" value="<?php echo esc_attr( $field['label'] ); ?>" class="uc-field-label" />
					</label>

					<label class="uc-field-cell">
						<span class="uc-field-cell-label"><?php esc_html_e( 'Placeholder', 'usercraft-membership' ); ?></span>
						<input type="text" name="<?php echo esc_attr( $name ); ?>[placeholder]" value="<?php echo esc_attr( $field['placeholder'] ); ?>" placeholder="<?php esc_attr_e( 'Shown inside the box', 'usercraft-membership' ); ?>" />
					</label>

					<label class="uc-field-cell uc-field-cell-full">
						<span class="uc-field-cell-label"><?php esc_html_e( 'Help text', 'usercraft-membership' ); ?></span>
						<input type="text" name="<?php echo esc_attr( $name ); ?>[help]" value="<?php echo esc_attr( $field['help'] ); ?>" placeholder="<?php esc_attr_e( 'Shown under the field', 'usercraft-membership' ); ?>" />
					</label>
				</div>
			</div>

			<div class="uc-field-section uc-field-section-choices"<?php echo esc_attr( $choosable ? '' : ' hidden' ); ?>>
				<h4 class="uc-field-section-title"><?php esc_html_e( 'Choices', 'usercraft-membership' ); ?></h4>
				<div class="uc-field-grid">
					<label class="uc-field-cell">
						<span class="uc-field-cell-label"><?php esc_html_e( 'Where the options come from', 'usercraft-membership' ); ?></span>
						<select name="<?php echo esc_attr( $name ); ?>[choices_source]" class="uc-field-source">
							<?php foreach ( $sources as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>"<?php selected( $source, $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>

					<label class="uc-field-cell" data-uc-field-taxonomy<?php echo 'taxonomy' === $source ? '' : ' hidden'; ?>>
						<span class="uc-field-cell-label"><?php esc_html_e( 'Taxonomy', 'usercraft-membership' ); ?></span>
						<input type="text" name="<?php echo esc_attr( $name ); ?>[taxonomy]" value="<?php echo esc_attr( $field['taxonomy'] ); ?>" placeholder="wprm_course" />
					</label>

					<label class="uc-field-cell uc-field-cell-full" data-uc-field-manual<?php echo '' === $source ? '' : ' hidden'; ?>>
						<span class="uc-field-cell-label"><?php esc_html_e( 'Option list', 'usercraft-membership' ); ?></span>
						<input type="text" name="<?php echo esc_attr( $name ); ?>[choices]" value="<?php echo esc_attr( $manual ); ?>" placeholder="key=Label,key2=Label2" />
					</label>
				</div>
				<p class="uc-field-section-help">
					<?php esc_html_e( 'Dropdown, multi-select and radio fields need options. Pick a taxonomy (for example wprm_course) to list the terms of WP Recipe Maker, or type the options yourself as key=Label pairs separated by commas.', 'usercraft-membership' ); ?>
				</p>
			</div>

			<div class="uc-field-section">
				<h4 class="uc-field-section-title"><?php esc_html_e( 'Rules and visibility', 'usercraft-membership' ); ?></h4>
				<div class="uc-field-grid">
					<label class="uc-field-cell uc-field-cell-full">
						<span class="uc-field-cell-label"><?php esc_html_e( 'Validation callback (optional)', 'usercraft-membership' ); ?></span>
						<input type="text" name="<?php echo esc_attr( $name ); ?>[validate]" value="<?php echo esc_attr( $field['validate'] ); ?>" placeholder="my_validation_function" />
					</label>
				</div>
				<div class="uc-field-flags">
					<label class="uc-field-flag"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[required]" value="1"<?php checked( $field['required'], 1 ); ?> /> <?php esc_html_e( 'Required', 'usercraft-membership' ); ?></label>
					<label class="uc-field-flag"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[public]" value="1"<?php checked( $field['public'], 1 ); ?> /> <?php esc_html_e( 'Public', 'usercraft-membership' ); ?></label>
					<label class="uc-field-flag"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[in_directory]" value="1"<?php checked( $field['in_directory'], 1 ); ?> /> <?php esc_html_e( 'Directory', 'usercraft-membership' ); ?></label>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Where a dropdown's options can come from.
	 *
	 * @return array<string,string>
	 */
	private function choice_sources() {
		return array(
			''          => __( 'Typed by hand', 'usercraft-membership' ),
			'taxonomy'  => __( 'Taxonomy terms', 'usercraft-membership' ),
			'countries' => __( 'Country list', 'usercraft-membership' ),
			'roles'     => __( 'Member roles', 'usercraft-membership' ),
		);
	}

	/**
	 * Convert a choices array into the editable "key=Label" string.
	 *
	 * @param array $choices Choices.
	 * @return string
	 */
	private function choices_to_string( $choices ) {
		if ( ! is_array( $choices ) || ! $choices ) {
			return '';
		}

		$parts = array();
		foreach ( $choices as $key => $label ) {
			$parts[] = $key . '=' . $label;
		}

		return implode( ',', $parts );
	}

	/**
	 * Save the form.
	 *
	 * @param int      $post_id Post id.
	 * @param \WP_Post $post    Post.
	 * @return void
	 */
	public function save( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! isset( $_POST['usercraft_form_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['usercraft_form_nonce'] ) ), 'usercraft_save_form' ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$map = array(
			'usercraft_mode'            => '_usercraft_mode',
			'usercraft_role'            => '_usercraft_role',
			'usercraft_status'          => '_usercraft_status',
			'usercraft_template' => '_usercraft_template',
			'usercraft_post_type'       => '_usercraft_post_type',
			'usercraft_post_status'     => '_usercraft_post_status',
		);

		foreach ( $map as $input => $meta ) {
			if ( isset( $_POST[ $input ] ) ) {
				$value = sanitize_text_field( wp_unslash( $_POST[ $input ] ) );
				if ( '' === $value ) {
					delete_post_meta( $post_id, $meta );
				} else {
					update_post_meta( $post_id, $meta, $value );
				}
			}
		}

		if ( isset( $_POST['usercraft_redirect'] ) ) {
			$redirect = esc_url_raw( wp_unslash( $_POST['usercraft_redirect'] ) );
			if ( $redirect ) {
				update_post_meta( $post_id, '_usercraft_redirect', $redirect );
			} else {
				delete_post_meta( $post_id, '_usercraft_redirect' );
			}
		}

		if ( isset( $_POST['usercraft_fields'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each key is sanitised by the field or settings sanitiser before it is stored or printed; only the raw array is carried here.
			$rows   = (array) wp_unslash( $_POST['usercraft_fields'] );
			$fields = array();
			$seen   = array();

			foreach ( $rows as $row ) {
				if ( ! is_array( $row ) || empty( $row['id'] ) ) {
					continue;
				}

				$id = sanitize_key( $row['id'] );
				if ( ! $id || isset( $seen[ $id ] ) ) {
					continue;
				}
				$seen[ $id ] = true;

				$definition = array(
					'id'           => $id,
					'type'         => isset( $row['type'] ) ? sanitize_key( $row['type'] ) : 'text',
					'required'     => empty( $row['required'] ) ? 0 : 1,
					'public'       => empty( $row['public'] ) ? 0 : 1,
					'in_directory' => empty( $row['in_directory'] ) ? 0 : 1,
					'editable'     => 1,
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
					'meta_key'     => $id,
					'position'     => count( $fields ) * 10,
				);

				if ( ! empty( $row['label'] ) ) {
					$definition['label'] = sanitize_text_field( $row['label'] );
				}

				// A field keeps the taxonomy of its predefined definition unless the
				// builder explicitly asks for one.
				$source = isset( $row['choices_source'] ) ? sanitize_key( $row['choices_source'] ) : '';
				if ( 'taxonomy' === $source ) {
					$taxonomy = isset( $row['taxonomy'] ) ? sanitize_key( $row['taxonomy'] ) : '';
					if ( $taxonomy ) {
						$definition['choices']  = 'taxonomy';
						$definition['taxonomy'] = $taxonomy;
					}
				} elseif ( 'countries' === $source || 'roles' === $source ) {
					$definition['choices'] = $source;
				} elseif ( ! empty( $row['choices'] ) ) {
					$definition['choices'] = $this->parse_choices( $row['choices'] );
				}

				if ( isset( $row['validate'] ) && '' !== trim( (string) $row['validate'] ) ) {
					$definition['validate'] = sanitize_key( $row['validate'] );
				}

				if ( isset( $row['placeholder'] ) && '' !== trim( (string) $row['placeholder'] ) ) {
					$definition['placeholder'] = sanitize_text_field( $row['placeholder'] );
				}

				if ( isset( $row['help'] ) && '' !== trim( (string) $row['help'] ) ) {
					$definition['help'] = sanitize_text_field( $row['help'] );
				}

				$fields[] = $definition;
			}

			update_post_meta( $post_id, '_usercraft_fields', $fields );
		}

		/**
		 * Fires after a form was saved in the builder.
		 *
		 * @param int      $post_id Form id.
		 * @param \WP_Post $post    Form post.
		 */
		do_action( 'usercraft_form_saved', $post_id, $post );
	}

	/**
	 * Parse a "key=Label,key2=Label2" string.
	 *
	 * @param string $raw Raw string.
	 * @return array
	 */
	private function parse_choices( $raw ) {
		$choices = array();

		foreach ( explode( ',', (string) $raw ) as $pair ) {
			$pair = trim( $pair );
			if ( '' === $pair ) {
				continue;
			}
			$parts = explode( '=', $pair, 2 );
			$key   = sanitize_text_field( trim( $parts[0] ) );
			$label = isset( $parts[1] ) ? sanitize_text_field( trim( $parts[1] ) ) : $key;
			if ( '' !== $key ) {
				$choices[ $key ] = $label;
			}
		}

		return $choices;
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
				$new['usercraft_mode']      = __( 'Type', 'usercraft-membership' );
				$new['usercraft_shortcode'] = __( 'Shortcode', 'usercraft-membership' );
				$new['usercraft_fields']    = __( 'Fields', 'usercraft-membership' );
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
		$modes = Usercraft()->forms()->modes();

		switch ( $column ) {
			case 'usercraft_mode':
				$mode = Usercraft()->forms()->mode( $post_id );
				echo esc_html( isset( $modes[ $mode ] ) ? $modes[ $mode ] : '—' );
				break;

			case 'usercraft_shortcode':
				printf( '<code class="uc-code">[usercraft form_id="%d"]</code>', (int) $post_id );
				break;

			case 'usercraft_fields':
				echo esc_html( number_format_i18n( count( Usercraft()->fields()->get_form_fields( $post_id ) ) ) );
				break;
		}
	}
}
