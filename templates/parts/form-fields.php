<?php
declare(strict_types=1);

/**
 * Field collection of a form.
 *
 * @var array $args { form_id, mode, fields, values, errors, user_id, post_id }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$fields = isset( $args['fields'] ) ? (array) $args['fields'] : array();

if ( ! $fields ) {
	return;
}

$errors = isset( $args['errors'] ) ? (array) $args['errors'] : array();
$mode = isset( $args['mode'] ) ? $args['mode'] : '';
?>
<div class="uc-fields uc-fields-<?php echo esc_attr( $mode ); ?>">
	<?php
	if ( isset( $errors['general'] ) ) {
		usercraft_template(
			'parts/notice',
			array(
				'type'    => 'error',
				'message' => $errors['general'],
			)
		);
	}

	foreach ( $fields as $field ) {
		echo wp_kses( Usercraft()->fields()->render_field( $field, $args ), usercraft_allowed_html() );
	}
	?>
</div>
