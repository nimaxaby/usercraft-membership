<?php
declare(strict_types=1);

/**
 * Password reset: request step and reset step.
 *
 * @var array $args Render context.
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
$key      = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
$login    = isset( $_GET['login'] ) ? sanitize_text_field( wp_unslash( $_GET['login'] ) ) : '';
$is_reset = (bool) ( $key && $login );
$flash    = Usercraft()->auth()->flash_get( $is_reset ? 'usercraft_password_reset' : 'usercraft_password_request' );
?>
<div class="uc-auth uc-auth-password">
	<?php echo wp_kses_post( Usercraft()->form()->query_notice() ); ?>

	<?php if ( $is_reset ) : ?>
		<h2 class="uc-form-title"><?php esc_html_e( 'Choose a new password', 'usercraft-membership' ); ?></h2>
		<?php
		if ( ! empty( $flash['errors'] ) ) {
			foreach ( $flash['errors'] as $message ) {
				usercraft_template(
					'parts/notice',
					array(
						'type'    => 'error',
						'message' => $message,
					)
				);
			}
		}
		?>
		<form class="uc-form uc-form-password-reset" method="post" action="<?php echo esc_url( $args['action'] ); ?>">
			<input type="hidden" name="action" value="usercraft_password_reset" />
			<input type="hidden" name="step" value="reset" />
			<input type="hidden" name="form_id" value="<?php echo esc_attr( $args['form_id'] ); ?>" />
			<input type="hidden" name="key" value="<?php echo esc_attr( $key ); ?>" />
			<input type="hidden" name="login" value="<?php echo esc_attr( $login ); ?>" />
			<input type="hidden" name="usercraft_ts" value="<?php echo esc_attr( time() ); ?>" />
			<?php wp_nonce_field( 'usercraft_password_reset', 'usercraft_nonce' ); ?>

			<div class="uc-field uc-field-password uc-required">
				<label class="uc-label" for="uc-new-password"><?php esc_html_e( 'New password', 'usercraft-membership' ); ?> <span class="uc-required-mark">*</span></label>
				<div class="uc-field-control">
					<input type="password" class="uc-input" id="uc-new-password" name="password" autocomplete="new-password" required="required" />
					<?php echo wp_kses( Usercraft()->auth()->password_rules_markup(), usercraft_allowed_html() ); ?>
					<?php if ( isset( $flash['errors']['password'] ) ) : ?>
						<span class="uc-field-error" role="alert"><?php echo esc_html( $flash['errors']['password'] ); ?></span>
					<?php endif; ?>
				</div>
			</div>

			<div class="uc-field uc-field-password_confirm uc-required">
				<label class="uc-label" for="uc-new-password-confirm"><?php esc_html_e( 'Confirm new password', 'usercraft-membership' ); ?> <span class="uc-required-mark">*</span></label>
				<div class="uc-field-control">
					<input type="password" class="uc-input" id="uc-new-password-confirm" name="password_confirm" autocomplete="new-password" required="required" />
					<?php if ( isset( $flash['errors']['password_confirm'] ) ) : ?>
						<span class="uc-field-error" role="alert"><?php echo esc_html( $flash['errors']['password_confirm'] ); ?></span>
					<?php endif; ?>
				</div>
			</div>

			<div class="uc-form-actions">
				<button type="submit" class="uc-button uc-button-primary"><?php esc_html_e( 'Save new password', 'usercraft-membership' ); ?></button>
			</div>
		</form>
	<?php else : ?>
		<?php usercraft_template( 'parts/form', $args ); ?>
	<?php endif; ?>
</div>
