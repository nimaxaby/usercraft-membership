<?php
declare(strict_types=1);

/**
 * Inline “add an introduction” control of the About tab.
 *
 * Shown to the profile owner whenever the biography is still empty: the “+”
 * button opens a small text box and the introduction is written right there,
 * without a trip through the account form.
 *
 * @var array $args { user_id, form_id, bio, edit_url }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$user_id  = isset( $args['user_id'] ) ? absint( $args['user_id'] ) : 0;
$form_id  = isset( $args['form_id'] ) ? absint( $args['form_id'] ) : 0;
$bio      = isset( $args['bio'] ) ? (string) $args['bio'] : '';
$edit_url = isset( $args['edit_url'] ) ? (string) $args['edit_url'] : '';

if ( ! $user_id || ! $form_id ) {
	return;
}

$box_id = 'uc-about-add-' . $user_id;
?>
<div class="uc-about-empty">
	<button type="button" class="uc-button uc-button-primary uc-about-add-toggle" data-uc-about-add-toggle aria-expanded="false" aria-controls="<?php echo esc_attr( $box_id ); ?>">
		<span class="uc-about-add-sign" aria-hidden="true"><?php echo usercraft_icon( 'plus' ); ?></span>
		<span><?php esc_html_e( 'Add an introduction', 'usercraft-membership' ); ?></span>
	</button>

	<form id="<?php echo esc_attr( $box_id ); ?>" class="uc-form uc-form-about-add uc-about-add-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-uc-about-add hidden>
		<input type="hidden" name="action" value="usercraft_profile" />
		<input type="hidden" name="form_id" value="<?php echo esc_attr( $form_id ); ?>" />
		<input type="hidden" name="usercraft_nonce" value="<?php echo esc_attr( wp_create_nonce( 'usercraft_profile_' . $form_id ) ); ?>" />
		<input type="hidden" name="usercraft_ts" value="<?php echo esc_attr( time() ); ?>" />
		<input type="text" class="uc-hp" name="usercraft_hp" value="" tabindex="-1" autocomplete="off" aria-hidden="true" />

		<div class="uc-field uc-field-textarea uc-field-description">
			<label class="uc-label" for="<?php echo esc_attr( $box_id ); ?>-bio"><?php esc_html_e( 'Biography', 'usercraft-membership' ); ?></label>
			<div class="uc-field-control">
				<textarea id="<?php echo esc_attr( $box_id ); ?>-bio" class="uc-input uc-textarea" name="usercraft_fields[description]" rows="5" placeholder="<?php esc_attr_e( 'Tell other members a little about yourself…', 'usercraft-membership' ); ?>"><?php echo esc_textarea( $bio ); ?></textarea>
			</div>
		</div>

		<div class="uc-form-actions">
			<button type="submit" class="uc-button uc-button-primary" name="usercraft_submit" value="1"><?php echo usercraft_icon( 'save' ); ?><?php esc_html_e( 'Save', 'usercraft-membership' ); ?></button>
			<button type="button" class="uc-button uc-button-ghost" data-uc-about-add-cancel><?php echo usercraft_icon( 'x' ); ?><?php esc_html_e( 'Cancel', 'usercraft-membership' ); ?></button>
			<?php if ( $edit_url ) : ?>
				<a class="uc-form-link uc-about-edit" href="<?php echo esc_url( $edit_url ); ?>"><?php echo usercraft_icon( 'pencil' ); ?><?php esc_html_e( 'Edit the full profile', 'usercraft-membership' ); ?></a>
			<?php endif; ?>
		</div>
	</form>
</div>
