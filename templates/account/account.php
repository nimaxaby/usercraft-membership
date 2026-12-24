<?php
declare(strict_types=1);

/**
 * Account page shell with its tab navigation.
 *
 * @var array $args { user_id, user, tabs, active, content, notice }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$tabs   = isset( $args['tabs'] ) ? (array) $args['tabs'] : array();
$active = isset( $args['active'] ) ? $args['active'] : 'general';
$user   = $args['user'];

// The photo and the cover are editable by clicking them, here as well as on
// the public profile.
// Each one has its own switch, so a site can close the cover and keep the photo.
$can_avatar = Usercraft()->user()->can_upload_avatar( $user->ID );
$can_cover  = Usercraft()->user()->can_upload_cover( $user->ID );
$cover      = Usercraft()->user()->cover( $user->ID );
?>
<div class="uc-account" data-uc-tab-scope="account" data-uc-tab-user="<?php echo (int) $user->ID; ?>">
	<?php if ( $can_cover || $cover ) : ?>
		<div class="uc-account-cover<?php echo esc_attr( $cover ? ' has-cover' : '' ); ?>" data-uc-media="cover">
			<?php echo wp_kses( $cover, usercraft_allowed_html() ); ?>
			<?php if ( $can_cover ) : ?>
				<button type="button" class="uc-media-edit uc-media-edit-cover" data-uc-media-edit="cover">
					<span class="uc-media-edit-icon" aria-hidden="true">+</span>
					<span class="uc-media-edit-text"><?php echo $cover ? esc_html__( 'Change cover', 'usercraft-membership' ) : esc_html__( 'Add a cover', 'usercraft-membership' ); ?></span>
				</button>
				<?php
				// Offered with every upload right, so a cover uploaded in this
				// visit can be moved at once; CSS hides it without a photo.
				?>
				<span class="uc-media-position-hint"><?php esc_html_e( 'Drag the photo to choose the part that shows.', 'usercraft-membership' ); ?></span>
				<button type="button" class="uc-media-edit uc-media-edit-position" data-uc-media-edit="cover-position" aria-pressed="false" title="<?php esc_attr_e( 'Move the photo inside the cover', 'usercraft-membership' ); ?>">
					<span class="uc-media-edit-icon" aria-hidden="true"><?php echo usercraft_icon( 'move' ); ?></span>
					<span class="uc-media-edit-text"><?php esc_html_e( 'Reposition', 'usercraft-membership' ); ?></span>
				</button>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<header class="uc-account-header<?php echo esc_attr( ( $can_cover || $cover ) ? ' has-media' : '' ); ?>">
		<div class="uc-account-avatar" data-uc-media="avatar">
			<?php echo wp_kses( usercraft_get_avatar( $user->ID, 96 ), usercraft_allowed_html() ); ?>
			<?php if ( $can_avatar ) : ?>
			<button type="button" class="uc-media-edit uc-media-edit-avatar" data-uc-media-edit="avatar" title="<?php esc_attr_e( 'Change photo', 'usercraft-membership' ); ?>" aria-label="<?php esc_attr_e( 'Change photo', 'usercraft-membership' ); ?>">
				<span class="uc-media-edit-text"><?php esc_html_e( 'Change photo', 'usercraft-membership' ); ?></span>
			</button>
		<?php endif; ?>
		</div>
		<div class="uc-account-identity">
			<h1 class="uc-account-name"><?php echo esc_html( usercraft_get_display_name( $user->ID ) ); ?></h1>
			<p class="uc-account-meta">
				<span class="uc-account-username">@<?php echo esc_html( $user->user_login ); ?></span>
				<?php
				$statuses = Usercraft()->user()->statuses();
				$status = Usercraft()->user()->status( $user->ID );
				?>
				<?php if ( 'approved' !== $status ) : ?>
					<span class="uc-account-status uc-status-<?php echo esc_attr( $status ); ?>">
						<?php echo esc_html( isset( $statuses[ $status ] ) ? $statuses[ $status ] : $status ); ?>
					</span>
				<?php endif; ?>
				<?php if ( Usercraft()->verification()->enabled() ) : ?>
					<?php $verification_status = Usercraft()->verification()->status( $user->ID ); ?>
					<a class="uc-verification-state is-<?php echo esc_attr( $verification_status ); ?>" href="<?php echo esc_url( usercraft_get_account_url( $user->ID, 'verification' ) ); ?>">
						<?php if ( 'approved' === $verification_status ) : ?>
							<?php echo wp_kses( Usercraft()->verification()->badge( $user->ID ), usercraft_allowed_html() ); ?>
							<?php esc_html_e( 'Verified', 'usercraft-membership' ); ?>
						<?php elseif ( 'pending' === $verification_status ) : ?>
							<?php esc_html_e( 'Verification under review', 'usercraft-membership' ); ?>
						<?php else : ?>
							<?php esc_html_e( 'Get verified', 'usercraft-membership' ); ?>
						<?php endif; ?>
					</a>
				<?php endif; ?>
			</p>
			<?php if ( Usercraft()->options()->get( 'profile_enabled', 1 ) ) : ?>
				<a class="uc-button uc-button-ghost uc-button-small" href="<?php echo esc_url( usercraft_get_profile_url( $user->ID ) ); ?>">
					<?php echo usercraft_icon( 'user' ); ?>
					<?php esc_html_e( 'View profile', 'usercraft-membership' ); ?>
				</a>
			<?php endif; ?>
			<a class="uc-button uc-button-ghost uc-button-small uc-signout" href="<?php echo esc_url( wp_logout_url( usercraft_get_page_url( 'login' ) ) ); ?>">
				<?php echo usercraft_icon( 'log-out', array( 'flip' => true ) ); ?>
				<?php esc_html_e( 'Sign out', 'usercraft-membership' ); ?>
			</a>
		</div>
	</header>

	<?php echo wp_kses( isset( $args['notice'] ) ? $args['notice'] : '', usercraft_allowed_html() ); ?>

	<div class="uc-account-body">
		<nav class="uc-account-nav" data-uc-tab-nav aria-label="<?php esc_attr_e( 'Account sections', 'usercraft-membership' ); ?>">
			<ul class="uc-account-nav-list">
				<?php foreach ( $tabs as $slug => $tab ) : ?>
					<li class="uc-account-nav-item<?php echo esc_attr( $slug === $active ? ' is-active' : '' ); ?>">
						<a href="<?php echo esc_url( usercraft_get_account_url( $user->ID, $slug ) ); ?>" data-uc-tab="<?php echo esc_attr( $slug ); ?>"<?php echo $slug === $active ? ' aria-current="page"' : ''; ?>>
							<span class="uc-tab-icon" aria-hidden="true"><?php echo usercraft_icon( isset( $tab['icon'] ) ? (string) $tab['icon'] : 'user-round' ); ?></span>
							<span class="uc-tab-title"><?php echo esc_html( $tab['title'] ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>

		<div class="uc-account-content" data-uc-tab-panel>
			<?php
			// Tab HTML is rendered by plugin templates and escaped at its source;
			// wp_kses_post() would strip the form elements it contains.
			echo wp_kses( isset( $args['content'] ) ? $args['content'] : '', usercraft_allowed_html() );

			/**
			 * Fires after the account tab content.
			 *
			 * @param array $args Render context.
			 */
			do_action( 'usercraft_account_after_content', $args );
			?>
		</div>
	</div>
</div>
