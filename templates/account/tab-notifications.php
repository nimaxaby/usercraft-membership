<?php
declare(strict_types=1);

/**
 * Notification preferences.
 *
 * The list comes from Account::tab_items(), so an option the site owner hid
 * under Settings → Members → Account tabs is never drawn here.
 *
 * @var array $args { user_id }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$user_id = (int) $args['user_id'];
$types   = Usercraft()->account()->tab_items( 'notifications' );
?>
<section class="uc-panel uc-panel-notifications">
	<h2 class="uc-panel-title"><?php echo usercraft_icon( 'bell' ); ?><?php esc_html_e( 'Notifications', 'usercraft-membership' ); ?></h2>
	<p class="uc-panel-description"><?php esc_html_e( 'Choose which emails you would like to receive.', 'usercraft-membership' ); ?></p>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="uc-form uc-form-account">
		<input type="hidden" name="action" value="usercraft_account" />
		<input type="hidden" name="usercraft_tab" value="notifications" />
		<input type="hidden" name="form_id" value="<?php echo esc_attr( Usercraft()->forms()->core_form_id( 'profile' ) ); ?>" />
		<input type="hidden" name="usercraft_ts" value="<?php echo esc_attr( time() ); ?>" />
		<?php wp_nonce_field( 'usercraft_account_notifications', 'usercraft_nonce' ); ?>

		<?php foreach ( $types as $type => $label ) : ?>
			<?php if ( Usercraft()->account()->item_enabled( 'notifications', (string) $type ) ) : ?>
				<div class="uc-field uc-field-notification">
					<label class="uc-checkbox">
						<input type="checkbox" name="usercraft_notify_<?php echo esc_attr( $type ); ?>" value="1"<?php checked( '0' !== (string) get_user_meta( $user_id, 'usercraft_notify_' . $type, true ) ); ?> />
						<span><?php echo esc_html( $label ); ?></span>
					</label>
				</div>
			<?php endif; ?>
		<?php endforeach; ?>

		<div class="uc-form-actions">
			<button type="submit" class="uc-button uc-button-primary"><?php echo usercraft_icon( 'bell' ); ?><?php esc_html_e( 'Save preferences', 'usercraft-membership' ); ?></button>
		</div>
	</form>
</section>
