<?php
declare(strict_types=1);

/**
 * Account deletion tab.
 *
 * @var array $args { user_id }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$flash = Usercraft()->auth()->flash_get( 'usercraft_account_delete' );
$errors = isset( $flash['errors'] ) ? $flash['errors'] : array();
?>
<section class="uc-panel uc-panel-delete uc-panel-danger">
	<h2 class="uc-panel-title"><?php echo usercraft_icon( 'trash', array( 'tone' => 'danger' ) ); ?><?php esc_html_e( 'Delete account', 'usercraft-membership' ); ?></h2>
	<p class="uc-panel-description">
		<?php esc_html_e( 'This permanently removes your account and personal data. This action cannot be undone.', 'usercraft-membership' ); ?>
	</p>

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

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="uc-form uc-form-account" data-uc-confirm="<?php esc_attr_e( 'Delete your account permanently?', 'usercraft-membership' ); ?>">
		<input type="hidden" name="action" value="usercraft_delete_account" />
		<input type="hidden" name="form_id" value="<?php echo esc_attr( Usercraft()->forms()->core_form_id( 'profile' ) ); ?>" />
		<input type="hidden" name="usercraft_ts" value="<?php echo esc_attr( time() ); ?>" />
		<?php wp_nonce_field( 'usercraft_delete_account', 'usercraft_nonce' ); ?>

		<div class="uc-field uc-field-current_password uc-required">
			<label class="uc-label" for="uc-current-password-delete"><?php esc_html_e( 'Current password', 'usercraft-membership' ); ?></label>
			<div class="uc-field-control">
				<input type="password" class="uc-input" id="uc-current-password-delete" name="current_password" autocomplete="current-password" required="required" />
			</div>
		</div>

		<div class="uc-field uc-field-confirm_delete uc-required">
			<label class="uc-label" for="uc-confirm-delete">
				<?php
				printf(
					/* translators: %s: the word DELETE. */
					esc_html__( 'Type %s to confirm', 'usercraft-membership' ),
					'<code class="uc-code uc-confirm-word">DELETE</code>'
				);
				?>
			</label>
			<div class="uc-field-control">
				<input type="text" class="uc-input" id="uc-confirm-delete" name="confirm_delete" autocomplete="off" required="required" />
			</div>
		</div>

		<div class="uc-form-actions">
			<button type="submit" class="uc-button uc-button-danger"><?php echo usercraft_icon( 'trash' ); ?><?php esc_html_e( 'Delete my account', 'usercraft-membership' ); ?></button>
		</div>
	</form>
</section>
