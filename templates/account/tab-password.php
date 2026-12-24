<?php
declare(strict_types=1);

/**
 * Change password tab.
 *
 * @var array $args { user_id }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$flash = Usercraft()->auth()->flash_get( 'usercraft_account_password' );
$errors = isset( $flash['errors'] ) ? $flash['errors'] : array();
?>
<section class="uc-panel uc-panel-password">
	<h2 class="uc-panel-title"><?php echo usercraft_icon( 'key' ); ?><?php esc_html_e( 'Change password', 'usercraft-membership' ); ?></h2>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="uc-form uc-form-account">
		<input type="hidden" name="action" value="usercraft_account" />
		<input type="hidden" name="usercraft_tab" value="password" />
		<input type="hidden" name="form_id" value="<?php echo esc_attr( Usercraft()->forms()->core_form_id( 'profile' ) ); ?>" />
		<input type="hidden" name="usercraft_ts" value="<?php echo esc_attr( time() ); ?>" />
		<?php wp_nonce_field( 'usercraft_account_password', 'usercraft_nonce' ); ?>

		<?php
		if ( ! empty( $errors ) ) {
			usercraft_template(
				'parts/notice',
				array(
					'type'    => 'error',
					'message' => implode( ' ', $errors ),
				)
			);
		}
		?>

		<div class="uc-field uc-field-current_password uc-required">
			<label class="uc-label" for="uc-current-password"><?php esc_html_e( 'Current password', 'usercraft-membership' ); ?></label>
			<div class="uc-field-control">
				<input type="password" class="uc-input" id="uc-current-password" name="current_password" autocomplete="current-password" required="required" />
			</div>
		</div>

		<div class="uc-field uc-field-password uc-required">
			<label class="uc-label" for="uc-password"><?php esc_html_e( 'New password', 'usercraft-membership' ); ?></label>
			<div class="uc-field-control">
				<input type="password" class="uc-input" id="uc-password" name="password" autocomplete="new-password" required="required" />
				<?php echo wp_kses( Usercraft()->auth()->password_rules_markup(), usercraft_allowed_html() ); ?>
			</div>
		</div>

		<div class="uc-field uc-field-password_confirm uc-required">
			<label class="uc-label" for="uc-password-confirm"><?php esc_html_e( 'Confirm new password', 'usercraft-membership' ); ?></label>
			<div class="uc-field-control">
				<input type="password" class="uc-input" id="uc-password-confirm" name="password_confirm" autocomplete="new-password" required="required" />
			</div>
		</div>

		<div class="uc-form-actions">
			<button type="submit" class="uc-button uc-button-primary"><?php echo usercraft_icon( 'key' ); ?><?php esc_html_e( 'Update password', 'usercraft-membership' ); ?></button>
		</div>
	</form>
</section>
