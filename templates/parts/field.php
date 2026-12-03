<?php
declare(strict_types=1);

/**
 * A single form field.
 *
 * @var array $args { field, input, error, value, extra_attrs }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$field = $args['field'];
$input = $args['input'];
$error  = isset( $args['error'] ) ? $args['error'] : '';
$layout = in_array( $field['type'], array( 'heading', 'divider', 'html' ), true );

if ( $layout ) {
	echo wp_kses( $input, usercraft_allowed_html() );
	return;
}

$classes     = array( 'uc-field' );
$classes[]   = 'uc-field-' . sanitize_html_class( $field['type'] );
$classes[]   = 'uc-field-' . sanitize_html_class( $field['id'] );
$classes[]   = ! empty( $field['required'] ) ? 'uc-required' : '';
$classes[]   = 'checkbox' === $field['type'] ? 'uc-field-checkbox' : '';
$classes     = array_filter( $classes );
$description = ! empty( $field['help'] ) && 'html' !== $field['type'] ? $field['help'] : '';
$extra_attrs = isset( $args['extra_attrs'] ) ? $args['extra_attrs'] : '';
$type = in_array( $field['type'], array( 'checkbox', 'radio' ), true ) ? $field['type'] : 'input';
$wrapper = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-uc-field-wrapper="' . esc_attr( $field['id'] ) . '"' . $extra_attrs . '>';
?>
<?php echo wp_kses( $wrapper, usercraft_allowed_html() ); ?>
	<?php if ( 'checkbox' !== $field['type'] ) : ?>
		<label class="uc-label" for="uc-field-<?php echo esc_attr( $field['id'] ); ?>">
			<?php echo esc_html( $field['label'] ); ?>
			<?php if ( ! empty( $field['required'] ) ) : ?>
				<span class="uc-required-mark" aria-hidden="true">*</span>
			<?php endif; ?>
		</label>
	<?php endif; ?>

	<div class="uc-field-control">
		<?php echo wp_kses( $input, usercraft_allowed_html() ); ?>
		<?php if ( $description ) : ?>
			<span class="uc-field-help"><?php echo wp_kses_post( $description ); ?></span>
		<?php endif; ?>
		<?php echo wp_kses( isset( $args['password_rules'] ) ? $args['password_rules'] : '', usercraft_allowed_html() ); ?>
		<?php if ( $error ) : ?>
			<span class="uc-field-error" role="alert"><?php echo esc_html( $error ); ?></span>
		<?php endif; ?>
	</div>
</div>
