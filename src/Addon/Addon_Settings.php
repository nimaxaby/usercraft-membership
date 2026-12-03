<?php
declare(strict_types=1);

/**
 * Renders and saves the settings declared by an add-on.
 *
 * @package Usercraft
 */

namespace Usercraft\Addon;

defined( 'ABSPATH' ) || exit;

/**
 * Class Addon_Settings.
 */
class Addon_Settings {

	/**
	 * Render an add-on settings form.
	 *
	 * @param Addon $addon Add-on.
	 * @return string
	 */
	public function render( $addon ) {
		$fields = $addon->settings();

		if ( ! $fields ) {
			return '';
		}

		$html  = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="uc-addon-settings">';
		$html .= '<input type="hidden" name="action" value="usercraft_save_addon_settings" />';
		$html .= '<input type="hidden" name="addon" value="' . esc_attr( $addon->slug ) . '" />';
		$html .= wp_nonce_field( 'usercraft_addon_settings_' . $addon->slug, '_ucnonce', true, false );

		foreach ( $fields as $field ) {
			$field = wp_parse_args(
				$field,
				array(
					'id'          => '',
					'label'       => '',
					'type'        => 'text',
					'options'     => array(),
					'help'        => '',
					'placeholder' => '',
					'default'     => '',
				)
			);

			if ( ! $field['id'] ) {
				continue;
			}

			$value = $addon->option( $field['id'], $field['default'] );
			$name  = 'usercraft_addon[' . $field['id'] . ']';
			$id    = 'uc-addon-' . $addon->slug . '-' . $field['id'];

			if ( 'heading' === $field['type'] ) {
				$html .= '<h3 class="uc-addon-heading">' . esc_html( $field['label'] ) . '</h3>';
				continue;
			}

			$html .= '<p class="uc-addon-field uc-addon-field-' . esc_attr( $field['type'] ) . '">';
			$html .= '<label for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . '</label>';

			switch ( $field['type'] ) {
				case 'textarea':
					$html .= '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="5" class="large-text" placeholder="' . esc_attr( $field['placeholder'] ) . '">' . esc_textarea( (string) $value ) . '</textarea>';
					break;

				case 'checkbox':
					$html .= '<input type="hidden" name="' . esc_attr( $name ) . '" value="0" />';
					$html .= '<input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( $value, 1, false ) . ' />';
					break;

				case 'select':
					$html .= '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
					foreach ( (array) $field['options'] as $key => $label ) {
						$html .= '<option value="' . esc_attr( $key ) . '"' . selected( (string) $key, (string) $value, false ) . '>' . esc_html( $label ) . '</option>';
					}
					$html .= '</select>';
					break;

				case 'number':
					$html .= '<input type="number" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" class="small-text" />';
					break;

				case 'color':
					$html .= '<input type="color" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" />';
					break;

				default:
					$html .= '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" class="regular-text" placeholder="' . esc_attr( $field['placeholder'] ) . '" />';
					break;
			}

			if ( $field['help'] ) {
				$html .= '<span class="description">' . esc_html( $field['help'] ) . '</span>';
			}

			$html .= '</p>';
		}

		$html .= '<p><button type="submit" class="button button-primary">' . esc_html__( 'Save settings', 'usercraft-membership' ) . '</button></p>';
		$html .= '</form>';

		return $html;
	}

	/**
	 * Save posted values.
	 *
	 * @param Addon $addon Add-on.
	 * @param array $values Raw values (unslashed).
	 * @return void
	 */
	public function save( $addon, $values ) {
		$fields = $addon->settings();

		foreach ( $fields as $field ) {
			$field = wp_parse_args(
				$field,
				array(
					'id'   => '',
					'type' => 'text',
				)
			);

			if ( ! $field['id'] || 'heading' === $field['type'] ) {
				continue;
			}

			$raw = isset( $values[ $field['id'] ] ) ? $values[ $field['id'] ] : '';

			switch ( $field['type'] ) {
				case 'checkbox':
					$value = $raw ? 1 : 0;
					break;
				case 'textarea':
					$value = wp_kses_post( $raw );
					break;
				case 'number':
					$value = '' === $raw ? '' : ( 0 + $raw );
					break;
				case 'color':
					$value = sanitize_hex_color( $raw );
					break;
				default:
					$value = sanitize_text_field( $raw );
					break;
			}

			/**
			 * Filter an add-on setting before it is stored.
			 *
			 * @param mixed  $value Sanitized value.
			 * @param array  $field Field definition.
			 * @param Addon  $addon Add-on.
			 * @param mixed  $raw   Raw value.
			 */
			$value = apply_filters( 'usercraft_save_addon_setting', $value, $field, $addon, $raw );

			$addon->update_option( $field['id'], $value );
		}
	}
}
