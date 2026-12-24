<?php
declare(strict_types=1);

/**
 * Notice box.
 *
 * @var array $args { type, message }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$type    = isset( $args['type'] ) ? $args['type'] : 'info';
$message = isset( $args['message'] ) ? $args['message'] : '';

if ( ! $message ) {
	return;
}

$icons = array(
	'success' => 'check-circle',
	'error'   => 'alert-circle',
	'info'    => 'info',
	'warning' => 'alert-triangle',
);
?>
<div class="uc-notice uc-notice-<?php echo esc_attr( $type ); ?>" role="<?php echo 'error' === $type ? 'alert' : 'status'; ?>">
	<span class="uc-notice-icon" aria-hidden="true"><?php echo usercraft_icon( isset( $icons[ $type ] ) ? (string) $icons[ $type ] : 'help-circle' ); ?></span>
	<span class="uc-notice-text"><?php echo wp_kses_post( $message ); ?></span>
</div>
