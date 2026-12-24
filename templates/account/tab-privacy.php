<?php
declare(strict_types=1);

/**
 * Privacy tab: who can open the profile and whether it appears in directories.
 *
 * @var array $args { user_id }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$user_id   = (int) $args['user_id'];
$directory = '0' !== (string) get_user_meta( $user_id, 'usercraft_in_directory', true );
$lower     = (bool) get_user_meta( $user_id, 'usercraft_hide_from_lower', true );
// The switch is for a member who has a lower level to hide from. An account
// on the entry level is offered the same profile as the member beside it, so
// the row is not drawn for it at all.
$can_hide  = Usercraft()->access()->can_hide_from_lower( $user_id );
$presence  = Usercraft()->presence();
$hide_seen = $presence->hidden( $user_id );
$show_list = Usercraft()->bookmarks()->profile_tab_enabled();
$show_mine = $show_list && Usercraft()->bookmarks()->show_on_profile( $user_id );

// An option the site owner hid under Settings → Members → Account tabs is not
// drawn here, and its stored value is left untouched.
$offered = static function ( $item ) {
	return Usercraft()->account()->item_enabled( 'privacy', $item );
};

// The details under the name. Only the ones the site owner switched on get a
// row here: a detail nobody may see has nothing for the member to decide.
$switches = array(
	'website'  => __( 'Show my website on my profile', 'usercraft-membership' ),
	'location' => __( 'Show my location (city and country) on my profile', 'usercraft-membership' ),
	'phone'    => __( 'Show my phone number on my profile', 'usercraft-membership' ),
);
$details  = array();

foreach ( Usercraft()->access()->profile_details() as $key => $label ) {
	if ( Usercraft()->access()->profile_detail_enabled( $key ) ) {
		$details[ $key ] = isset( $switches[ $key ] ) ? $switches[ $key ] : sprintf(
			/* translators: %s: name of the profile detail, for example “Website”. */
			__( 'Show my %s on my profile', 'usercraft-membership' ),
			$label
		);
	}
}
?>
<section class="uc-panel uc-panel-privacy">
	<h2 class="uc-panel-title"><?php echo usercraft_icon( 'shield-check' ); ?><?php esc_html_e( 'Privacy', 'usercraft-membership' ); ?></h2>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="uc-form uc-form-account">
		<input type="hidden" name="action" value="usercraft_account" />
		<input type="hidden" name="usercraft_tab" value="privacy" />
		<input type="hidden" name="form_id" value="<?php echo esc_attr( Usercraft()->forms()->core_form_id( 'profile' ) ); ?>" />
		<input type="hidden" name="usercraft_ts" value="<?php echo esc_attr( time() ); ?>" />
		<?php wp_nonce_field( 'usercraft_account_privacy', 'usercraft_nonce' ); ?>

		<?php if ( $offered( 'hide_from_lower' ) && $can_hide ) : ?>
			<div class="uc-field uc-field-privacy">
				<label class="uc-checkbox">
					<input type="checkbox" name="usercraft_hide_from_lower" value="1"<?php checked( $lower ); ?> />
					<span><?php esc_html_e( 'Hide my profile from members of lower levels', 'usercraft-membership' ); ?></span>
				</label>
				<span class="uc-field-help">
					<?php esc_html_e( 'Members of a lower level cannot open your profile. Members at your level or above always can, and the site owner and editors always see every profile.', 'usercraft-membership' ); ?>
				</span>
			</div>
		<?php endif; ?>

		<?php if ( $offered( 'directory' ) ) : ?>
			<div class="uc-field uc-field-directory">
				<label class="uc-checkbox">
					<input type="checkbox" name="usercraft_in_directory" value="1"<?php checked( $directory ); ?> />
					<span><?php esc_html_e( 'Show my profile in member directories', 'usercraft-membership' ); ?></span>
				</label>
			</div>
		<?php endif; ?>

		<?php if ( $show_list && $offered( 'bookmarks' ) ) : ?>
			<div class="uc-field uc-field-bookmarks">
				<label class="uc-checkbox">
					<input type="checkbox" name="usercraft_show_bookmarks" value="1"<?php checked( $show_mine ); ?> />
					<span><?php esc_html_e( 'Show my bookmarks on my profile', 'usercraft-membership' ); ?></span>
				</label>
				<span class="uc-field-help">
					<?php esc_html_e( 'Other members can then open a “Bookmarks” tab on your profile. Your saved posts are never shown while this is off; you still find them under Account → Bookmarks.', 'usercraft-membership' ); ?>
				</span>
			</div>
		<?php endif; ?>

		<?php if ( $presence->enabled() && $offered( 'presence' ) ) : ?>
			<div class="uc-field uc-field-presence">
				<label class="uc-checkbox">
					<input type="checkbox" name="usercraft_hide_presence" value="1"<?php checked( ! $hide_seen ); ?> />
					<span><?php esc_html_e( 'Show other members whether I am online', 'usercraft-membership' ); ?></span>
				</label>
				<span class="uc-field-help">
					<?php esc_html_e( 'Only signed-in members can see online status. If you switch this off, nobody — including you — sees your status anywhere.', 'usercraft-membership' ); ?>
				</span>
			</div>
		<?php endif; ?>

		<?php if ( $details ) : ?>
			<div class="uc-field uc-field-details">
				<span class="uc-label"><?php esc_html_e( 'Details on my profile', 'usercraft-membership' ); ?></span>
				<?php foreach ( $details as $key => $label ) : ?>
					<label class="uc-checkbox">
						<input type="checkbox" name="usercraft_show_<?php echo esc_attr( $key ); ?>" value="1"<?php checked( Usercraft()->access()->member_shows_detail( $key, $user_id ) ); ?> />
						<span><?php echo esc_html( $label ); ?></span>
					</label>
				<?php endforeach; ?>
				<span class="uc-field-help">
					<?php esc_html_e( 'The site owner decides which of these a profile may show. Switch one off and it disappears from your profile for everyone.', 'usercraft-membership' ); ?>
				</span>
			</div>
		<?php endif; ?>

		<div class="uc-form-actions">
			<button type="submit" class="uc-button uc-button-primary"><?php echo usercraft_icon( 'shield-check' ); ?><?php esc_html_e( 'Save privacy settings', 'usercraft-membership' ); ?></button>
		</div>
	</form>
</section>
