<?php
declare(strict_types=1);

/**
 * Field registry resolution, rendering and validation.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Fields.
 */
class Fields {

	/**
	 * Resolved field cache keyed by form id.
	 *
	 * @var array<int,array>
	 */
	private $cache = array();

	/**
	 * Resolve the fields of a form.
	 *
	 * @param int   $form_id Form post id.
	 * @param array $args    {
	 *     Optional arguments.
	 *
	 *     @type string $mode      Form mode.
	 *     @type int    $user_id   User whose role filters apply.
	 *     @type bool   $frontend  Strip admin-only concerns (no-op, kept for add-ons).
	 * }
	 * @return array<string,array> Field id => definition, sorted by position.
	 */
	public function get_form_fields( $form_id, $args = array() ) {
		$form_id = absint( $form_id );

		if ( ! isset( $this->cache[ $form_id ] ) ) {
			$this->cache[ $form_id ] = $this->resolve( $form_id );
		}

		$fields = $this->cache[ $form_id ];

		// Role based field visibility.
		$user_id = isset( $args['user_id'] ) ? absint( $args['user_id'] ) : get_current_user_id();
		$roles   = $user_id ? (array) get_userdata( $user_id )->roles : array( 'guest' );

		foreach ( $fields as $key => $field ) {
			if ( ! empty( $field['roles'] ) && ! array_intersect( $roles, (array) $field['roles'] ) ) {
				unset( $fields[ $key ] );
			}
		}

		// The social-network section can be switched off site-wide.
		if ( isset( $fields['social_links'] ) && ! Usercraft()->social_links()->profile_links_enabled() ) {
			unset( $fields['social_links'] );
		}

		// The photo and the cover say what they take, under the picker the
		// member is about to use: the formats and the largest file the site
		// keeps, from the same numbers the upload itself is measured with.
		foreach ( array( 'avatar', 'cover' ) as $media_id ) {
			if ( ! isset( $fields[ $media_id ] ) || 'image' !== $fields[ $media_id ]['type'] ) {
				continue;
			}

			$note = Usercraft()->uploader()->limit_note( $media_id );

			if ( '' === $note ) {
				continue;
			}

			$help = isset( $fields[ $media_id ]['help'] ) ? (string) $fields[ $media_id ]['help'] : '';

			$fields[ $media_id ]['help'] = trim( $help . ' ' . $note );
		}

		// The site-wide password rules drive the hint under a *new* password
		// field, unless the form itself carries its own help text there. A form
		// that asks for a password without asking for it twice is a sign-in
		// form — it wants an existing password, so no rule belongs under that
		// box: a rule there reads as a gate the member has to pass first.
		if ( isset( $fields['password'] ) && 'password' === $fields['password']['type'] ) {
			$builtin      = Usercraft()->builtin()->get( 'password' );
			$builtin_help = $builtin && isset( $builtin['help'] ) ? $builtin['help'] : '';
			$current_help = isset( $fields['password']['help'] ) ? $fields['password']['help'] : '';
			$auto_help    = Usercraft()->auth()->password_help();

			// The rules are listed one by one under the box (see
			// Auth::password_rules_markup()), so the paragraph that repeats them
			// is dropped: a custom sentence the owner wrote is kept as it is.
			if ( '' === $current_help || $current_help === $builtin_help || $current_help === $auto_help ) {
				$fields['password']['help'] = '';
			}
		}

		/**
		 * Filter the resolved fields of a form.
		 *
		 * @param array $fields  Field id => definition.
		 * @param int   $form_id Form id.
		 * @param array $args    Context arguments.
		 */
		return apply_filters( 'usercraft_form_fields', $fields, $form_id, $args );
	}

	/**
	 * Resolve raw form meta into full field definitions.
	 *
	 * @param int $form_id Form id.
	 * @return array
	 */
	private function resolve( $form_id ) {
		$raw = get_post_meta( $form_id, '_usercraft_fields', true );

		// Fallback: the shipped definition for a core form.
		if ( ! is_array( $raw ) || ! $raw ) {
			return $this->core_fields_for( $form_id );
		}

		$builtin = Usercraft()->builtin()->fields();
		$fields  = array();

		foreach ( $raw as $item ) {
			if ( is_string( $item ) ) {
				$item = array( 'id' => $item );
			}
			if ( ! is_array( $item ) || empty( $item['id'] ) ) {
				continue;
			}

			$id = sanitize_key( $item['id'] );

			if ( isset( $builtin[ $id ] ) ) {
				$field       = array_merge( $builtin[ $id ], array_diff_key( $item, array( 'id' => '' ) ) );
				$field['id'] = $id;
			} else {
				// Custom field declared straight from the form builder.
				$field = wp_parse_args(
					$item,
					array(
						'id'           => $id,
						'label'        => ucfirst( str_replace( '_', ' ', $id ) ),
						'type'         => 'text',
						// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
						'meta_key'     => $id,
						'required'     => 0,
						'public'       => 0,
						'editable'     => 1,
						'in_directory' => 0,
						'placeholder'  => '',
						'help'         => '',
						'choices'      => array(),
						'position'     => 10,
						'taxonomy'     => '',
						'validate'     => '',
						'conditional'  => array(),
						'roles'        => array(),
					)
				);
			}

			$fields[ $id ] = $field;
		}

		uasort(
			$fields,
			function ( $a, $b ) {
				return (int) $a['position'] <=> (int) $b['position'];
			}
		);

		// The “I agree to the terms” checkbox follows the site-wide setting, so
		// switching it off in Settings makes the box optional everywhere.
		if ( isset( $fields['terms'] ) && ! Usercraft()->auth()->terms_required() ) {
			$fields['terms']['required'] = 0;
		}

		return $fields;
	}

	/**
	 * Fields shipped with a core form before it has been saved.
	 *
	 * @param int $form_id Form id.
	 * @return array
	 */
	private function core_fields_for( $form_id ) {
		$mode = Usercraft()->forms()->mode( $form_id );
		if ( ! $mode ) {
			return array();
		}
		$defaults = Usercraft()->config()->default_forms();
		if ( ! isset( $defaults[ $mode ] ) ) {
			return array();
		}
		$defs    = $defaults[ $mode ]['fields'];
		$builtin = Usercraft()->builtin()->fields();
		$fields  = array();
		foreach ( $defs as $item ) {
			$id = $item['id'];
			if ( isset( $builtin[ $id ] ) ) {
				$fields[ $id ]       = array_merge( $builtin[ $id ], array_diff_key( $item, array( 'id' => '' ) ) );
				$fields[ $id ]['id'] = $id;
			}
		}
		return $fields;
	}

	/**
	 * Does a form contain this field and may the member fill it in?
	 *
	 * @param string $id      Field id.
	 * @param int    $form_id Form id.
	 * @return bool
	 */
	public function has_editable_field( $id, $form_id ) {
		$form_id = absint( $form_id );
		if ( ! $form_id ) {
			return false;
		}

		$fields = $this->get_form_fields( $form_id, array( 'mode' => 'profile' ) );

		return isset( $fields[ $id ] ) && ! empty( $fields[ $id ]['editable'] );
	}

	/**
	 * Field choices, resolving special sources.
	 *
	 * @param array $field Field definition.
	 * @return array
	 */
	public function choices( $field ) {
		$choices = isset( $field['choices'] ) ? $field['choices'] : array();

		if ( 'countries' === $choices ) {
			$choices = Usercraft()->builtin()->countries();
		} elseif ( 'roles' === $choices ) {
			$choices = Usercraft()->roles()->selectable_roles();
		} elseif ( 'taxonomy' === $choices && ! empty( $field['taxonomy'] ) ) {
			$choices = array();
			$terms   = get_terms(
				array(
					'taxonomy'   => $field['taxonomy'],
					'hide_empty' => false,
				)
			);
			if ( ! is_wp_error( $terms ) ) {
				foreach ( $terms as $term ) {
					$choices[ $term->term_id ] = $term->name;
				}
			}
		}

		if ( ! is_array( $choices ) ) {
			$choices = array();
		}

		/**
		 * Filter a field's choices.
		 *
		 * @param array $choices Choices.
		 * @param array $field   Field definition.
		 */
		return apply_filters( 'usercraft_field_choices', $choices, $field );
	}

	/**
	 * Current value of a field in a given context.
	 *
	 * @param array $field Field definition.
	 * @param array $args  Context: values|user_id|post_id|form_id|mode.
	 * @return mixed
	 */
	public function value( $field, $args = array() ) {
		$id = $field['id'];

		// A password never travels back into the page, whatever was left in
		// the submitted values: the field starts empty after every failure.
		if ( 'password' === $field['type'] ) {
			return '';
		}

		if ( isset( $args['values'] ) && is_array( $args['values'] ) && array_key_exists( $id, $args['values'] ) ) {
			return $args['values'][ $id ];
		}

		$mode = isset( $args['mode'] ) ? $args['mode'] : '';

		if ( 'post' === $mode || ! empty( $args['post_id'] ) ) {
			return $this->post_value( $field, isset( $args['post_id'] ) ? absint( $args['post_id'] ) : 0 );
		}

		if ( ! empty( $args['user_id'] ) ) {
			return Usercraft()->user()->get_field( absint( $args['user_id'] ), $field );
		}

		return '';
	}

	/**
	 * Value of a post-submission field.
	 *
	 * @param array $field   Field definition.
	 * @param int   $post_id Post id.
	 * @return mixed
	 */
	private function post_value( $field, $post_id ) {
		if ( ! $post_id ) {
			return '';
		}
		$post = get_post( $post_id );
		if ( ! $post ) {
			return '';
		}

		// Recipe submissions live in WP Recipe Maker posts.
		if ( Usercraft()->recipe()->post_type() === $post->post_type ) {
			return Usercraft()->recipe()->value( $field['id'], $post_id );
		}

		switch ( $field['id'] ) {
			case 'post_title':
				return $post->post_title;
			case 'post_content':
				return $post->post_content;
			case 'post_excerpt':
				return $post->post_excerpt;
			case 'post_id':
				return $post->ID;
			case 'post_thumbnail':
				return (int) get_post_thumbnail_id( $post_id );
			case 'post_categories':
				return wp_get_post_terms( $post_id, 'category', array( 'fields' => 'ids' ) );
			case 'post_tags':
				$terms = wp_get_post_terms( $post_id, 'post_tag', array( 'fields' => 'names' ) );
				return is_wp_error( $terms ) ? '' : implode( ', ', $terms );
		}

		$custom = get_post_meta( $post_id, $field['meta_key'], true );
		return $custom;
	}

	/**
	 * Render the wrapper around a set of fields.
	 *
	 * The template receives `$args['fields']`.
	 *
	 * @param array $args Context arguments.
	 * @return string
	 */
	public function render( $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'form_id'      => 0,
				'mode'         => '',
				'fields'       => array(),
				'values'       => array(),
				'errors'       => array(),
				'user_id'      => 0,
				'post_id'      => 0,
				'columns'      => 2,
				'before_field' => '',
				'after_field'  => '',
			)
		);

		return usercraft_template( 'parts/form-fields', $args, false );
	}

	/**
	 * Render a single field.
	 *
	 * @param array $field Field definition.
	 * @param array $args  Context arguments.
	 * @return string
	 */
	public function render_field( $field, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'values'  => array(),
				'errors'  => array(),
				'user_id' => 0,
				'post_id' => 0,
				'mode'    => '',
				'form_id' => 0,
			)
		);

		$id    = $field['id'];
		$value = $this->value( $field, $args );
		$error = isset( $args['errors'][ $id ] ) ? $args['errors'][ $id ] : '';
		$input = '';

		$layout_types = array( 'heading', 'divider', 'html' );
		if ( in_array( $field['type'], $layout_types, true ) ) {
			$input = $this->layout( $field );
		} else {
			$input = $this->input( $field, $value, $args );
		}

		// Conditional logic: hidden until the controller field matches.
		$conditional_attr = '';
		if ( ! empty( $field['conditional'] ) && ! empty( $field['conditional']['field'] ) ) {
			$conditional_attr = sprintf(
				' data-uc-conditional="%s" data-uc-conditional-value="%s"',
				esc_attr( $field['conditional']['field'] ),
				esc_attr( isset( $field['conditional']['value'] ) ? $field['conditional']['value'] : '' )
			);
		}

		// The live checklist belongs to a password that is being chosen — the
		// form asks for it twice — and never to the box that asks for an
		// existing one on the sign-in form.
		$new_password = 'password' === $id
			&& 'password' === $field['type']
			&& ! empty( $args['fields']['password_confirm'] );

		/**
		 * Filter the markup of a single rendered field.
		 *
		 * @param string $html  Field container HTML.
		 * @param array  $field Field definition.
		 * @param array  $args  Context.
		 */
		return apply_filters(
			'usercraft_render_field',
			usercraft_template(
				'parts/field',
				array(
					'field'          => $field,
					'value'          => $value,
					'error'          => $error,
					'input'          => $input,
					'args'           => $args,
					'extra_attrs'    => $conditional_attr,
					'password_rules' => $new_password ? Usercraft()->auth()->password_rules_markup() : '',
				),
				false
			),
			$field,
			$args
		);
	}

	/**
	 * Layout-only "fields".
	 *
	 * @param array $field Field definition.
	 * @return string
	 */
	private function layout( $field ) {
		switch ( $field['type'] ) {
			case 'heading':
				return '<h3 class="uc-heading">' . esc_html( $field['label'] ) . '</h3>';
			case 'divider':
				return '<hr class="uc-divider" />';
			case 'html':
				return wp_kses_post( $field['help'] );
		}
		return '';
	}

	/**
	 * Render the input control of a field.
	 *
	 * @param array $field Field definition.
	 * @param mixed $value Current value.
	 * @param array $args  Context.
	 * @return string
	 */
	public function input( $field, $value, $args = array() ) {
		$name  = 'usercraft_fields[' . $field['id'] . ']';
		$id    = 'uc-field-' . $field['id'];
		$req   = ! empty( $field['required'] ) ? ' required="required"' : '';
		$ph    = ! empty( $field['placeholder'] ) ? ' placeholder="' . esc_attr( $field['placeholder'] ) . '"' : '';
		$attrs = sprintf( ' name="%s" id="%s" data-uc-field="%s"%s%s', esc_attr( $name ), esc_attr( $id ), esc_attr( $field['type'] ), $req, $ph );

		switch ( $field['type'] ) {
			case 'textarea':
				return sprintf( '<textarea class="uc-input uc-textarea" rows="5"%s>%s</textarea>', $attrs, esc_textarea( (string) $value ) );

			case 'wysiwyg':
				$editor_id = 'uc-field-' . $field['id'];
				if ( ! wp_doing_ajax() && function_exists( 'wp_editor' ) && apply_filters( 'usercraft_use_wysiwyg', true, $field ) ) {
					wp_enqueue_editor();
					ob_start();
					wp_editor(
						(string) $value,
						$editor_id,
						array(
							'textarea_name' => $name,
							'media_buttons' => false,
							'teeny'         => true,
							'quicktags'     => true,
							'editor_height' => 260,
						)
					);
					return ob_get_clean();
				}
				return sprintf( '<textarea class="uc-input uc-textarea uc-wysiwyg-fallback" rows="10"%s>%s</textarea>', $attrs, esc_textarea( (string) $value ) );

			case 'email':
			case 'url':
			case 'tel':
			case 'number':
			case 'range':
			case 'date':
			case 'password':
			case 'text':
				$type = 'text' === $field['type'] ? 'text' : $field['type'];
				$min  = isset( $field['min'] ) ? ' min="' . esc_attr( $field['min'] ) . '"' : '';
				$max  = isset( $field['max'] ) ? ' max="' . esc_attr( $field['max'] ) . '"' : '';
				$step = 'range' === $type ? ' step="1"' : '';
				$val  = is_array( $value ) ? '' : (string) $value;
				return sprintf( '<input type="%s" class="uc-input" value="%s"%s%s%s%s />', esc_attr( $type ), esc_attr( $val ), $attrs, $min, $max, $step );

			case 'hidden':
				return sprintf( '<input type="hidden" value="%s"%s />', esc_attr( is_scalar( $value ) ? (string) $value : '' ), $attrs );

			case 'select':
				$html = sprintf( '<select class="uc-input uc-select"%s>', $attrs );
				if ( ! empty( $field['placeholder'] ) ) {
					// The placeholder is the "nothing chosen yet" entry: it carries the
					// selected flag while the value is empty, so the box opens on it
					// instead of on whichever option happens to be first.
					$html .= sprintf(
						'<option value=""%s>%s</option>',
						selected( '', (string) ( is_scalar( $value ) ? $value : '' ), false ),
						esc_html( $field['placeholder'] )
					);
				}
				foreach ( $this->choices( $field ) as $key => $label ) {
					$html .= sprintf( '<option value="%s"%s>%s</option>', esc_attr( $key ), selected( (string) $key, (string) $value, false ), esc_html( $label ) );
				}
				return $html . '</select>';

			case 'multiselect':
				$values = is_array( $value ) ? array_map( 'strval', $value ) : array_filter( array_map( 'trim', explode( ',', (string) $value ) ) );
				$html   = sprintf(
					'<select class="uc-input uc-select uc-multiselect" multiple="multiple" name="%s" id="%s" data-uc-field="multiselect"%s>',
					esc_attr( $name . '[]' ),
					esc_attr( $id ),
					$req
				);
				foreach ( $this->choices( $field ) as $key => $label ) {
					$html .= sprintf( '<option value="%s"%s>%s</option>', esc_attr( $key ), in_array( (string) $key, $values, true ) ? ' selected="selected"' : '', esc_html( $label ) );
				}
				return $html . '</select>';

			case 'radio':
				$html = '<div class="uc-choices">';
				foreach ( $this->choices( $field ) as $key => $label ) {
					$opt_id = $id . '-' . sanitize_key( $key );
					$html  .= sprintf(
						'<label class="uc-choice" for="%s"><input type="radio" id="%s" name="%s" value="%s"%s /><span>%s</span></label>',
						esc_attr( $opt_id ),
						esc_attr( $opt_id ),
						esc_attr( $name ),
						esc_attr( $key ),
						checked( (string) $key, (string) is_array( $value ) ? '' : $value, false ),
						esc_html( $label )
					);
				}
				return $html . '</div>';

			case 'checkbox':
				$checked = $value && ! is_array( $value ) ? checked( (string) $value, '1', false ) : checked( 1, $value ? 1 : 0, false );
				$label   = esc_html( $field['label'] );
				if ( 'terms' === $field['id'] ) {
					$label = Usercraft()->auth()->terms_label();
				}
				return sprintf( '<label class="uc-checkbox"><input type="checkbox" value="1"%s%s /><span>%s</span></label>', $attrs, $checked, $label );

			case 'ingredients':
				return $this->repeater_ingredients( $field, $value );

			case 'instructions':
				return $this->repeater_instructions( $field, $value, $args );

			case 'social':
				return $this->repeater_social( $field, $value );

			case 'image':
			case 'file':
				return $this->upload_input( $field, $value, $args );

			default:
				/**
				 * Filter the markup for a field type Usercraft does not handle itself.
				 *
				 * @param string $html  Input HTML.
				 * @param array  $field Field definition.
				 * @param mixed  $value Current value.
				 * @param array  $args  Context.
				 */
				return apply_filters( 'usercraft_render_field_type_' . $field['type'], '', $field, $value, $args );
		}
	}

	/**
	 * Normalise a repeater value into a list of rows.
	 *
	 * Accepts both shapes a repeater value can take: `<field>[amount][]` style
	 * parallel arrays, or an already structured list of rows.
	 *
	 * @param mixed $value    Stored value.
	 * @param array $keys     Row keys.
	 * @return array<int,array>
	 */
	private function rows( $value, $keys ) {
		$rows = array();

		if ( ! is_array( $value ) ) {
			return $rows;
		}

		$first = $keys[0];
		if ( isset( $value[ $first ] ) && is_array( $value[ $first ] ) ) {
			$count = count( $value[ $first ] );
			for ( $i = 0; $i < $count; $i++ ) {
				$row = array();
				foreach ( $keys as $key ) {
					$row[ $key ] = isset( $value[ $key ][ $i ] ) ? $value[ $key ][ $i ] : '';
				}
				$rows[] = $row;
			}
			return $rows;
		}

		foreach ( $value as $item ) {
			if ( is_array( $item ) ) {
				$rows[] = $item;
			}
		}

		return $rows;
	}

	/**
	 * Ingredient repeater: one row per ingredient (amount / unit / name / notes).
	 *
	 * @param array $field Field definition.
	 * @param mixed $value Current value.
	 * @return string
	 */
	private function repeater_ingredients( $field, $value ) {
		$name = 'usercraft_fields[' . $field['id'] . ']';
		$keys = array( 'amount', 'unit', 'name', 'notes' );
		$rows = $this->rows( $value, $keys );

		if ( ! $rows ) {
			$rows = array( array() );
		}

		$labels = array(
			'amount' => __( 'Amount', 'usercraft-membership' ),
			'unit'   => __( 'Unit', 'usercraft-membership' ),
			'name'   => __( 'Ingredient', 'usercraft-membership' ),
			'notes'  => __( 'Notes (optional)', 'usercraft-membership' ),
		);

		$html  = '<div class="uc-repeater uc-repeater-ingredients" data-uc-repeater="ingredients">';
		$html .= '<div class="uc-repeater-rows">';

		foreach ( $rows as $row ) {
			$html .= '<div class="uc-repeater-row">';
			foreach ( $keys as $key ) {
				$value_attr = isset( $row[ $key ] ) && is_scalar( $row[ $key ] ) ? (string) $row[ $key ] : '';
				$html      .= sprintf(
					'<input type="text" class="uc-input uc-repeater-input uc-repeater-%1$s" name="%2$s" value="%3$s" placeholder="%4$s" aria-label="%4$s" autocomplete="off" />',
					esc_attr( $key ),
					esc_attr( $name . '[' . $key . '][]' ),
					esc_attr( $value_attr ),
					esc_attr( $labels[ $key ] )
				);
			}
			$html .= '<button type="button" class="uc-repeater-remove" data-uc-repeater-remove aria-label="' . esc_attr__( 'Remove this ingredient', 'usercraft-membership' ) . '">' . usercraft_icon( 'x' ) . '</button>';
			$html .= '</div>';
		}

		$html .= '</div>';
		$html .= '<button type="button" class="uc-button uc-button-small uc-repeater-add" data-uc-repeater-add>' . esc_html__( '+ Add ingredient', 'usercraft-membership' ) . '</button>';
		$html .= '<template data-uc-repeater-template><div class="uc-repeater-row">';
		foreach ( $keys as $key ) {
			$html .= sprintf(
				'<input type="text" class="uc-input uc-repeater-input uc-repeater-%1$s" name="%2$s" value="" placeholder="%3$s" aria-label="%3$s" autocomplete="off" />',
				esc_attr( $key ),
				esc_attr( $name . '[' . $key . '][]' ),
				esc_attr( $labels[ $key ] )
			);
		}
		$html .= '<button type="button" class="uc-repeater-remove" data-uc-repeater-remove aria-label="' . esc_attr__( 'Remove this ingredient', 'usercraft-membership' ) . '">' . usercraft_icon( 'x' ) . '</button></div></template>';
		$html .= '</div>';

		return $html;
	}

	/**
	 * Social-links repeater: one row per network (pick a network, paste a URL).
	 *
	 * @param array $field Field definition.
	 * @param mixed $value Current value.
	 * @return string
	 */
	private function repeater_social( $field, $value ) {
		$name     = 'usercraft_fields[' . $field['id'] . ']';
		$keys     = array( 'network', 'url' );
		$rows     = $this->rows( $value, $keys );
		$networks = Usercraft()->social_links()->enabled_networks();

		if ( ! $networks ) {
			return '<p class="uc-field-help">' . esc_html__( 'No social network is enabled on this site.', 'usercraft-membership' ) . '</p>';
		}

		if ( ! $rows ) {
			$rows = array( array( 'network' => '', 'url' => '' ) );
		}

		// The logos a row added later needs ride along as data, written once. They
		// travel in an attribute, not in a script element: `script` is not an
		// allowed tag, so wp_kses() would strip one on the way out.
		$html = '<div class="uc-repeater uc-repeater-social" data-uc-repeater="social"'
			. ' data-uc-social-bases="' . esc_attr( wp_json_encode( Usercraft()->social_links()->network_bases() ) ) . '"'
			. ' data-uc-social-logos="' . esc_attr( wp_json_encode( Usercraft()->social_links()->network_logos() ) ) . '">';
		$html .= '<p class="uc-field-help">' . esc_html__( 'Pick the network and type your username - the profile address is filled in for you. Only “Website” asks for the full address.', 'usercraft-membership' ) . '</p>';
		$html .= '<div class="uc-repeater-rows">';
		$html .= $this->social_rows( $rows, $name, $networks, false );
		$html .= '</div>';
		$html .= '<button type="button" class="uc-button uc-button-small uc-repeater-add" data-uc-repeater-add>' . esc_html__( '+ Add a network', 'usercraft-membership' ) . '</button>';
		$html .= '<template data-uc-repeater-template>' . $this->social_rows( array( array( 'network' => '', 'url' => '' ) ), $name, $networks, true ) . '</template>';
		$html .= '</div>';

		return $html;
	}

	/**
	 * Rows of the social-links repeater.
	 *
	 * @param array $rows      Rows.
	 * @param string $name     Field name prefix.
	 * @param array  $networks Network slug => label.
	 * @param bool   $template Whether this is the JS template.
	 * @return string
	 */
	private function social_rows( $rows, $name, $networks, $template = false ) {
		$html  = '';
		$logos = Usercraft()->social_links()->network_logos();
		$bases = Usercraft()->social_links()->network_bases();

		foreach ( $rows as $row ) {
			$network = isset( $row['network'] ) && is_scalar( $row['network'] ) ? sanitize_key( (string) $row['network'] ) : '';
			$url     = isset( $row['url'] ) && is_scalar( $row['url'] ) ? (string) $row['url'] : '';
			$url     = $template ? '' : $url;

			// The box holds the username; the stored value is the full address.
			$handle = '' === $url ? '' : Usercraft()->social_links()->handle_of( $network, $url );
			$base   = isset( $bases[ $network ] ) ? (string) $bases[ $network ] : '';

			// Two groups on one line: the network picker and the username box with
			// its remove button. The logo of the chosen network sits in a chip in
			// front of the picker, because a native dropdown cannot hold an image;
			// the list itself carries the plain network names.
			$html .= '<div class="uc-repeater-row uc-social-row' . ( $network ? ' is-set' : '' ) . '" data-uc-network="' . esc_attr( $network ) . '">';
			$html .= '<div class="uc-social-pick">';
			$html .= '<span class="uc-social-logo' . ( isset( $logos[ $network ] ) ? ' is-known' : '' ) . '" data-uc-network-mark aria-hidden="true">';
			$html .= usercraft_safe_html( isset( $logos[ $network ] ) ? $logos[ $network ] : '+' );
			$html .= '</span>';
			$html .= sprintf( '<select class="uc-input uc-select uc-repeater-network" name="%s" aria-label="%s" data-uc-network-select>', esc_attr( $name . '[network][]' ), esc_attr__( 'Network', 'usercraft-membership' ) );
			$html .= '<option value="">' . esc_html__( '— Choose a network —', 'usercraft-membership' ) . '</option>';

			foreach ( $networks as $slug => $label ) {
				$slug_base = isset( $bases[ $slug ] ) ? (string) $bases[ $slug ] : '';

				$html .= sprintf(
					'<option value="%s" data-uc-base="%s" data-uc-label="%s"%s>%s</option>',
					esc_attr( $slug ),
					esc_attr( $slug_base ),
					esc_attr( $label ),
					$template ? '' : selected( $network, $slug, false ),
					esc_html( $label )
				);
			}
			$html .= '</select>';
			$html .= '</div>';
			$html .= '<div class="uc-social-value">';
			$html .= sprintf(
				'<input type="text" class="uc-input uc-repeater-url uc-social-handle" name="%s" value="%s" placeholder="%s" aria-label="%s" autocomplete="off" spellcheck="false" data-uc-handle />',
				esc_attr( $name . '[url][]' ),
				esc_attr( $handle ),
				esc_attr( '' !== $base ? '@username' : 'https://example.com/you' ),
				esc_attr__( 'Username', 'usercraft-membership' )
			);
			$html .= '<button type="button" class="uc-repeater-remove" data-uc-repeater-remove aria-label="' . esc_attr__( 'Remove this network', 'usercraft-membership' ) . '">' . usercraft_icon( 'x' ) . '</button>';
			$html .= '</div>';
			$html .= '<span class="uc-handle-preview" data-uc-handle-preview aria-live="polite"></span>';
			$html .= '</div>';
		}

		return $html;
	}

	/**
	 * Instruction repeater: one row per step, each with an optional photo.
	 *
	 * @param array $field Field definition.
	 * @param mixed $value Current value.
	 * @param array $args  Context.
	 * @return string
	 */
	private function repeater_instructions( $field, $value, $args = array() ) {
		$name = 'usercraft_fields[' . $field['id'] . ']';
		$keys = array( 'text', 'existing_image' );
		$rows = $this->rows( $value, $keys );

		if ( ! $rows ) {
			$rows = array( array( 'text' => '', 'existing_image' => 0 ) );
		}

		$can_upload = empty( $args['user_id'] ) || Usercraft()->roles()->can( 'can_upload', absint( $args['user_id'] ) );

		$html  = '<div class="uc-repeater uc-repeater-instructions" data-uc-repeater="instructions">';
		$html .= '<div class="uc-repeater-rows">';
		$html .= $this->instruction_rows( $rows, $name, $can_upload );
		$html .= '</div>';
		$html .= '<button type="button" class="uc-button uc-button-small uc-repeater-add" data-uc-repeater-add>' . esc_html__( '+ Add step', 'usercraft-membership' ) . '</button>';
		$html .= '<template data-uc-repeater-template>' . $this->instruction_rows( array( array( 'text' => '', 'existing_image' => 0 ) ), $name, $can_upload, true ) . '</template>';
		$html .= '</div>';

		return $html;
	}

	/**
	 * Rows of the instruction repeater.
	 *
	 * @param array  $rows       Rows.
	 * @param string $name       Field name prefix.
	 * @param bool   $can_upload Whether the visitor may upload.
	 * @param bool   $is_template Strip ids/values for the JS template.
	 * @return string
	 */
	private function instruction_rows( $rows, $name, $can_upload, $is_template = false ) {
		$html  = '';
		$index = 1;

		foreach ( $rows as $row ) {
			$text  = isset( $row['text'] ) ? (string) $row['text'] : '';
			$image = isset( $row['existing_image'] ) ? absint( $row['existing_image'] ) : 0;
			$url   = $image ? wp_get_attachment_image_url( $image, 'thumbnail' ) : '';

			$html .= '<div class="uc-repeater-row" data-uc-step-row>';
			$html .= '<span class="uc-repeater-index" data-uc-step-index aria-hidden="true">' . esc_html( $is_template ? '' : (string) $index ) . '</span>';
			$html .= sprintf(
				'<textarea class="uc-input uc-textarea uc-repeater-step-text" rows="3" name="%s" placeholder="%s">%s</textarea>',
				esc_attr( $name . '[text][]' ),
				esc_attr__( 'Describe this step…', 'usercraft-membership' ),
				esc_textarea( $is_template ? '' : $text )
			);

			// Per-step photo.
			$html .= '<div class="uc-step-media uc-upload" data-uc-upload="image">';
			if ( $can_upload ) {
				$html .= sprintf( '<input type="file" class="uc-file" name="usercraft_step_images[]" accept="image/*" />' );
			}
			$html .= '<button type="button" class="uc-upload-drop uc-step-photo" data-uc-upload-trigger' . ( $url ? ' hidden' : '' ) . ' aria-label="' . esc_attr__( 'Add a photo to this step', 'usercraft-membership' ) . '">' . usercraft_icon( 'camera' ) . '</button>';
			$html .= '<div class="uc-upload-media uc-upload-preview uc-step-preview" data-uc-upload-preview' . ( $url ? '' : ' hidden' ) . '>';
			if ( $url ) {
				$html .= '<img src="' . esc_url( $url ) . '" alt="" />';
			}
			$html .= '</div>';
			$html .= '<input type="hidden" name="' . esc_attr( $name . '[existing_image][]' ) . '" value="' . esc_attr( $is_template ? '0' : (string) $image ) . '" data-uc-upload-existing />';
			$html .= '</div>';

			$html .= '<button type="button" class="uc-repeater-remove" data-uc-repeater-remove aria-label="' . esc_attr__( 'Remove this step', 'usercraft-membership' ) . '">' . usercraft_icon( 'x' ) . '</button>';
			$html .= '</div>';

			++$index;
		}

		return $html;
	}

	/**
	 * Media/file upload control.
	 *
	 * The preview doubles as the control: clicking it opens the file picker and
	 * the small buttons on the image upload a replacement or remove the file.
	 *
	 * @param array $field Field definition.
	 * @param mixed $value Attachment id (image) or URL (file).
	 * @param array $args  Context.
	 * @return string
	 */
	private function upload_input( $field, $value, $args ) {
		// Uploads live in $_FILES under a flat key (see Uploader::process_field_upload),
		// so the input has to be named `usercraft_files_{id}`; a `usercraft_fields[...]` name would
		// land in $_FILES['usercraft_fields'] and never be processed.
		$name     = 'usercraft_files_' . $field['id'];
		$id       = 'uc-field-' . $field['id'];
		$is_image = 'image' === $field['type'];
		$accept   = $is_image ? 'image/*' : '';
		$has      = $value && ( ! is_numeric( $value ) || (int) $value > 0 );
		$url      = '';

		// The photo and the cover can each be closed by the site owner; the
		// field then says so instead of offering a picker that refuses the file.
		if ( $is_image && in_array( $field['id'], array( 'avatar', 'cover' ), true ) ) {
			$closed = 'cover' === $field['id']
				? ! Usercraft()->options()->get( 'cover_upload', 1 )
				: ! Usercraft()->options()->get( 'avatar_upload', 1 );

			if ( $closed ) {
				return '<p class="uc-field-help">' . esc_html(
					'cover' === $field['id']
						? __( 'Uploading a cover photo is turned off on this site.', 'usercraft-membership' )
						: __( 'Uploading a profile photo is turned off on this site.', 'usercraft-membership' )
				) . '</p>';
			}
		}

		if ( $has ) {
			if ( $is_image ) {
				$url = is_numeric( $value ) ? wp_get_attachment_image_url( (int) $value, 'medium' ) : $value;
			} else {
				$url = is_numeric( $value ) ? wp_get_attachment_url( (int) $value ) : $value;
			}
			$has = (bool) $url;
		}

		$can_upload = empty( $args['user_id'] ) || Usercraft()->roles()->can( 'can_upload', absint( $args['user_id'] ) );
		if ( ! $can_upload ) {
			return '<p class="uc-field-help">' . esc_html__( 'You are not allowed to upload files.', 'usercraft-membership' ) . '</p>';
		}

		$html  = '<div class="uc-upload" data-uc-upload="' . esc_attr( $field['type'] ) . '">';
		$html .= sprintf(
			'<input type="file" class="uc-input uc-file" name="%s" id="%s" accept="%s" />',
			esc_attr( $name ),
			esc_attr( $id ),
			esc_attr( $accept )
		);

		$html .= '<button type="button" class="uc-upload-drop" data-uc-upload-trigger' . ( $has ? ' hidden' : '' ) . '>';
		$html .= '<span class="uc-upload-cam" aria-hidden="true">' . usercraft_icon( 'image' ) . '</span>';
		$html .= '<span class="uc-upload-drop-text">';
		$html .= $is_image ? esc_html__( 'Click to choose a photo', 'usercraft-membership' ) : esc_html__( 'Click to choose a file', 'usercraft-membership' );
		$html .= '</span></button>';

		$html .= '<div class="uc-upload-media uc-upload-preview" data-uc-upload-preview' . ( $has ? '' : ' hidden' ) . '>';
		if ( $has && $is_image ) {
			$html .= '<img src="' . esc_url( $url ) . '" alt="" />';
		} elseif ( $has ) {
			$html .= '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( basename( $url ) ) . '</a>';
		}
		$html .= '<div class="uc-upload-actions">';
		$html .= '<button type="button" class="uc-upload-icon-btn uc-upload-replace" data-uc-upload-replace title="' . esc_attr__( 'Replace', 'usercraft-membership' ) . '" aria-label="' . esc_attr__( 'Replace', 'usercraft-membership' ) . '">' . usercraft_icon( 'refresh-cw' ) . '</button>';
		$html .= '<button type="button" class="uc-upload-icon-btn uc-upload-remove" data-uc-upload-remove title="' . esc_attr__( 'Remove', 'usercraft-membership' ) . '" aria-label="' . esc_attr__( 'Remove', 'usercraft-membership' ) . '">' . usercraft_icon( 'x' ) . '</button>';
		$html .= '</div></div>';

		// Server-side hooks: keep the current attachment and flag an explicit removal.
		$html .= sprintf( '<input type="hidden" name="%s_existing" value="%s" data-uc-upload-existing />', esc_attr( $name ), esc_attr( is_scalar( $value ) ? (string) $value : '' ) );
		$html .= sprintf( '<input type="hidden" name="%s_remove" value="0" data-uc-upload-remove-flag />', esc_attr( $name ) );
		$html .= '</div>';

		return $html;
	}

	/**
	 * Validate submitted data against a set of fields.
	 *
	 * @param array $fields Field definitions.
	 * @param array $data   Raw submitted values (already unslashed).
	 * @param array $args   Context: user_id (for uniqueness checks), files.
	 * @return array<string,string> Field id => error message.
	 */
	public function validate( $fields, $data, $args = array() ) {
		$errors  = array();
		$user_id = isset( $args['user_id'] ) ? absint( $args['user_id'] ) : 0;

		foreach ( $fields as $id => $field ) {
			$raw   = isset( $data[ $id ] ) ? $data[ $id ] : '';
			$value = is_string( $raw ) ? trim( $raw ) : $raw;

			$is_upload = in_array( isset( $field['type'] ) ? $field['type'] : '', array( 'image', 'file' ), true );

			if ( ! empty( $field['required'] ) && $is_upload ) {
				// An upload field is required when nothing is already stored and
				// no file was sent with this submission. The check is a read of
				// the upload table only: the value itself is sanitized when the
				// upload is processed.
				$files    = isset( $_FILES[ 'usercraft_files_' . $id ] ) ? (array) $_FILES[ 'usercraft_files_' . $id ] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- only the error code is read here.
				$has_file = isset( $files['error'] ) && UPLOAD_ERR_NO_FILE !== (int) $files['error'];
				$existing = isset( $data[ $id ] ) ? $data[ $id ] : '';
				if ( ! $has_file && ( '' === $existing || null === $existing || '0' === (string) $existing ) ) {
					/* translators: %s: field label. */
					$errors[ $id ] = sprintf( __( '%s is required.', 'usercraft-membership' ), $field['label'] );
					continue;
				}
			}

			if ( ! empty( $field['required'] ) && ! $is_upload && $this->is_empty( $value, $field ) ) {
				/* translators: %s: field label. */
				$errors[ $id ] = sprintf( __( '%s is required.', 'usercraft-membership' ), $field['label'] );
				continue;
			}

			if ( $this->is_empty( $value, $field ) ) {
				continue;
			}

			$error = $this->validate_value( $field, $value, array( 'user_id' => $user_id ) );
			if ( $error ) {
				$errors[ $id ] = $error;
			}
		}

		/**
		 * Filter front-end field validation errors.
		 *
		 * @param array $errors Field id => message.
		 * @param array $fields Field definitions.
		 * @param array $data   Submitted values.
		 * @param array $args   Context.
		 */
		return apply_filters( 'usercraft_validate_fields', $errors, $fields, $data, $args );
	}

	/**
	 * Is the submitted value considered empty for this field?
	 *
	 * @param mixed $value Value.
	 * @param array $field Field definition.
	 * @return bool
	 */
	private function is_empty( $value, $field ) {
		if ( 'ingredients' === $field['type'] ) {
			foreach ( $this->rows( $value, array( 'amount', 'unit', 'name', 'notes' ) ) as $row ) {
				$name   = isset( $row['name'] ) ? trim( (string) $row['name'] ) : '';
				$amount = isset( $row['amount'] ) ? trim( (string) $row['amount'] ) : '';
				if ( '' !== $name || '' !== $amount ) {
					return false;
				}
			}
			return true;
		}

		if ( 'instructions' === $field['type'] ) {
			foreach ( $this->rows( $value, array( 'text', 'existing_image' ) ) as $row ) {
				if ( isset( $row['text'] ) && '' !== trim( (string) $row['text'] ) ) {
					return false;
				}
			}
			return true;
		}

		if ( 'social' === $field['type'] ) {
			foreach ( $this->rows( $value, array( 'network', 'url' ) ) as $row ) {
				if ( isset( $row['url'] ) && '' !== trim( (string) $row['url'] ) ) {
					return false;
				}
			}
			return true;
		}

		if ( is_array( $value ) ) {
			return 0 === count( $value );
		}
		if ( in_array( $field['type'], array( 'checkbox', 'image', 'file' ), true ) ) {
			return '' === $value || null === $value || '0' === (string) $value;
		}
		return '' === trim( (string) $value );
	}

	/**
	 * Validate a single non-empty value.
	 *
	 * @param array $field Field definition.
	 * @param mixed $value Value.
	 * @param array $args  Context.
	 * @return string Error message or empty string.
	 */
	public function validate_value( $field, $value, $args = array() ) {
		$id = $field['id'];

		if ( 'social' === $field['type'] ) {
			foreach ( $this->rows( $value, array( 'network', 'url' ) ) as $row ) {
				$url = isset( $row['url'] ) ? trim( (string) $row['url'] ) : '';
				if ( '' === $url ) {
					continue;
				}
				// A bare username is expanded into the network's profile URL
				// before it is checked, so the member only types their handle.
				$url = Usercraft()->social_links()->expand( isset( $row['network'] ) ? $row['network'] : '', $url );
				if ( ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
					return __( 'Please enter a username or a valid URL (starting with https://) for every network.', 'usercraft-membership' );
				}
			}
		}

		switch ( $field['type'] ) {
			case 'email':
				// The grammar is checked by Email (RFC 5321/5322 and the length
				// limits) rather than by a single pattern. The account address is
				// also asked about in DNS, and is held to the width WordPress'
				// `user_email` column can store, so it is never silently cut.
				$dns   = ( 'user_email' === $id );
				$error = Email::error( $value, $dns, $dns ? 100 : 0 );
				if ( '' !== $error ) {
					return $error;
				}
				$value = Email::normalize( $value );
				$owner = email_exists( $value );
				if ( $owner && (int) ( isset( $args['user_id'] ) ? $args['user_id'] : 0 ) !== (int) $owner ) {
					return __( 'This email address is already registered.', 'usercraft-membership' );
				}
				break;

			case 'url':
				$scheme = (string) wp_parse_url( (string) $value, PHP_URL_SCHEME );
				if ( ! in_array( strtolower( $scheme ), array( 'http', 'https' ), true ) || ! wp_http_validate_url( (string) $value ) ) {
					return __( 'Please enter a valid URL.', 'usercraft-membership' );
				}
				break;

			case 'number':
				if ( ! is_numeric( $value ) ) {
					return __( 'Please enter a number.', 'usercraft-membership' );
				}
				break;

			case 'date':
				$d = \DateTime::createFromFormat( 'Y-m-d', $value );
				if ( ! $d || $d->format( 'Y-m-d' ) !== $value ) {
					return __( 'Please enter a valid date.', 'usercraft-membership' );
				}
				break;
		}

		switch ( $id ) {
			case 'user_login':
				$error = Usercraft()->auth()->username_error( $value, isset( $args['user_id'] ) ? (int) $args['user_id'] : 0 );
				if ( $error ) {
					return $error;
				}
				break;

			case 'password':
				$strength = Usercraft()->auth()->check_password_strength( $value );
				if ( is_wp_error( $strength ) ) {
					return $strength->get_error_message();
				}
				break;

			case 'terms':
				if ( Usercraft()->auth()->terms_required() && empty( $value ) ) {
					return __( 'You must accept the terms and conditions.', 'usercraft-membership' );
				}
				break;

			default:
				// Only allowlisted validators may run: a field can no longer
				// name an arbitrary callable. A dedicated filter can still supply
				// one, so add-ons keep an extension point.
				$validator = null;
				if ( ! empty( $field['validate'] ) && is_string( $field['validate'] ) ) {
					$map = apply_filters( 'usercraft_field_validators', array(), $field );
					if ( is_array( $map ) && isset( $map[ $field['validate'] ] ) && is_callable( $map[ $field['validate'] ] ) ) {
						$validator = $map[ $field['validate'] ];
					}
				}
				$validator = apply_filters( 'usercraft_field_validator', $validator, $field, $value, $args );
				if ( is_callable( $validator ) ) {
					$result = call_user_func( $validator, $value, $field, $args );
					if ( is_string( $result ) && $result ) {
						return $result;
					}
				}
				break;
		}

		/**
		 * Filter the validation result of a single field value.
		 *
		 * @param string $error Error message (empty when valid).
		 * @param array  $field Field definition.
		 * @param mixed  $value Value.
		 * @param array  $args  Context.
		 */
		return apply_filters( 'usercraft_validate_field', '', $field, $value, $args );
	}

	/**
	 * Sanitize a submitted value according to its field type.
	 *
	 * @param array $field Field definition.
	 * @param mixed $raw   Raw value.
	 * @return mixed
	 */
	public function sanitize( $field, $raw ) {
		switch ( $field['type'] ) {
			case 'textarea':
				return sanitize_textarea_field( (string) $raw );
			case 'wysiwyg':
			case 'html':
				return wp_kses_post( (string) $raw );
			case 'email':
				return Email::normalize( (string) $raw );
			case 'url':
				return esc_url_raw( (string) $raw );
			case 'number':
			case 'range':
				return '' === $raw ? '' : ( is_numeric( $raw ) ? 0 + $raw : '' );
			case 'multiselect':
				if ( is_array( $raw ) ) {
					return array_values( array_map( 'sanitize_text_field', $raw ) );
				}
				return array_values( array_filter( array_map( 'sanitize_text_field', array_map( 'trim', explode( ',', (string) $raw ) ) ) ) );
			case 'ingredients':
				$clean = array(
					'amount' => array(),
					'unit'   => array(),
					'name'   => array(),
					'notes'  => array(),
				);
				foreach ( $this->rows( $raw, array( 'amount', 'unit', 'name', 'notes' ) ) as $row ) {
					foreach ( array( 'amount', 'unit', 'name', 'notes' ) as $key ) {
						$clean[ $key ][] = isset( $row[ $key ] ) ? sanitize_text_field( (string) $row[ $key ] ) : '';
					}
				}
				return $clean;

			case 'social':
				$pairs = array();
				foreach ( $this->rows( $raw, array( 'network', 'url' ) ) as $row ) {
					$url     = isset( $row['url'] ) ? trim( (string) $row['url'] ) : '';
					$network = isset( $row['network'] ) ? sanitize_key( (string) $row['network'] ) : '';
					if ( '' === $url ) {
						continue;
					}
					$pairs[] = array(
						'network' => $network,
						'url'     => esc_url_raw( Usercraft()->social_links()->expand( $network, $url ) ),
					);
				}
				return $pairs;

			case 'instructions':
				$texts  = array();
				$images = array();
				foreach ( $this->rows( $raw, array( 'text', 'existing_image' ) ) as $row ) {
					$texts[]  = isset( $row['text'] ) ? sanitize_textarea_field( (string) $row['text'] ) : '';
					$images[] = isset( $row['existing_image'] ) ? absint( $row['existing_image'] ) : 0;
				}
				return array(
					'text'           => $texts,
					'existing_image' => $images,
				);

			case 'image':
			case 'file':
				return is_numeric( $raw ) ? absint( $raw ) : esc_url_raw( (string) $raw );
			case 'checkbox':
				return empty( $raw ) ? '' : 1;
			case 'post_content':
				return wp_kses_post( (string) $raw );
			default:
				return is_array( $raw ) ? $this->sanitize_array( $raw ) : sanitize_text_field( (string) $raw );
		}
	}

	/**
	 * Recursively sanitize a nested array of strings.
	 *
	 * @param array $raw Raw value.
	 * @return array
	 */
	public function sanitize_array( $raw ) {
		$out = array();
		foreach ( (array) $raw as $key => $value ) {
			$key = is_string( $key ) ? sanitize_key( $key ) : $key;
			$out[ $key ] = is_array( $value ) ? $this->sanitize_array( $value ) : sanitize_text_field( (string) $value );
		}
		return $out;
	}

	/**
	 * Sanitize a submitted form in one place, before anything else reads it.
	 *
	 * A request handler takes the whole `usercraft_fields` array off `$_POST`
	 * at once, so this is where each value meets the sanitizer its field type
	 * names: nothing downstream — validation, a filter, the screen that shows
	 * the errors back — is handed markup or a URL that was never checked.
	 *
	 * Two exceptions, both deliberate:
	 *
	 * - a password is not a text field; it is normalized by the sign-in and
	 *   registration code, and stripping characters here would quietly change
	 *   the password the member typed;
	 * - a value no form declares (an add-on's own field) is carried through as
	 *   plain text, so a filter never receives markup it did not ask for.
	 *
	 * @param array $fields Field definitions of the form, keyed by field id.
	 * @param array $data   Submitted values, as read from the request.
	 * @return array
	 */
	public function sanitize_submission( array $fields, array $data ) {
		$clean = array();

		foreach ( $data as $id => $value ) {
			$id = is_string( $id ) ? sanitize_key( $id ) : $id;

			if ( ! isset( $fields[ $id ] ) ) {
				$clean[ $id ] = is_array( $value ) ? $this->sanitize_array( $value ) : sanitize_text_field( (string) $value );
				continue;
			}

			$type = isset( $fields[ $id ]['type'] ) ? (string) $fields[ $id ]['type'] : '';

			if ( in_array( $type, array( 'password', 'password_confirm' ), true ) ) {
				$clean[ $id ] = is_string( $value ) ? $value : '';
				continue;
			}

			$clean[ $id ] = $this->sanitize( $fields[ $id ], $value );
		}

		return $clean;
	}

	/**
	 * Validate then save all fields of a user-facing form.
	 *
	 * @param int   $user_id User id.
	 * @param array $fields  Field definitions.
	 * @param array $data    Raw submitted values.
	 * @return array<string,string> Errors keyed by field id.
	 */
	public function save( $user_id, $fields, $data ) {
		$errors = $this->validate( $fields, $data, array( 'user_id' => $user_id ) );
		if ( $errors ) {
			return $errors;
		}

		foreach ( $fields as $id => $field ) {
			if ( ! empty( $field['editable'] ) || 'profile' === ( isset( $field['mode'] ) ? $field['mode'] : '' ) ) {
				$value = isset( $data[ $id ] ) ? $this->sanitize( $field, $data[ $id ] ) : '';
				Usercraft()->user()->set_field( $user_id, $field, $value );
			}
		}

		return array();
	}
}
