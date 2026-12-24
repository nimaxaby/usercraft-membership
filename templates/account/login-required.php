<?php
declare(strict_types=1);

/**
 * Shown when a guest opens the account area.
 *
 * @var array $args { login_url, register_url }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="uc-login-required">
	<?php
	usercraft_template(
		'parts/notice',
		array(
			'type'    => 'info',
			'message' => __( 'Please sign in to access your account.', 'usercraft-membership' ),
		)
	);
	?>
	<div class="uc-login-required-actions">
		<a class="uc-button uc-button-primary" href="<?php echo esc_url( $args['login_url'] ); ?>"><?php echo usercraft_icon( 'log-in' ); ?><?php esc_html_e( 'Sign in', 'usercraft-membership' ); ?></a>
		<a class="uc-button uc-button-ghost" href="<?php echo esc_url( $args['register_url'] ); ?>"><?php echo usercraft_icon( 'user-plus' ); ?><?php esc_html_e( 'Create an account', 'usercraft-membership' ); ?></a>
	</div>
</div>
