<?php
declare(strict_types=1);

/**
 * Public profile view.
 *
 * @var array $args { user_id, user, tabs, active, content, base, is_own, edit, notice }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$user_id = (int) $args['user_id'];
$user    = $args['user'];
$cover   = Usercraft()->user()->cover( $user_id );
$meta    = array();
$socials = array();

// Owners may replace the photo and the cover by clicking them, without going
// through the account form first.
$is_owner = ! empty( $args['is_own'] );
// The photo and the cover follow different switches.
$can_avatar = $is_owner && Usercraft()->user()->can_upload_avatar( $user_id );
$can_cover  = $is_owner && Usercraft()->user()->can_upload_cover( $user_id );

/* The details under the name.
 *
 * A location, a phone number and a website are extra: each one is switched on
 * by the site owner and can be switched off by the member for their own
 * profile. The name, the photo and the social networks are not part of that
 * switch — they are what a profile is for. */

if ( Usercraft()->access()->profile_detail_visible( 'location', $user_id ) ) {
	$place = array();

	foreach ( array( 'city', 'country' ) as $key ) {
		$field = Usercraft()->builtin()->get( $key );
		if ( ! $field || ! Usercraft()->access()->can_view_field( $key, $user_id ) ) {
			continue;
		}
		$value = Usercraft()->user()->get_field( $user_id, $field );
		if ( ! $value ) {
			continue;
		}
		if ( 'country' === $key ) {
			$countries = Usercraft()->builtin()->countries();
			$value     = isset( $countries[ $value ] ) ? $countries[ $value ] : $value;
		}
		$place[] = $value;
	}

	if ( $place ) {
		$meta['location'] = array(
			'icon' => 'map-pin',
			'text' => implode( ', ', $place ),
			'url'  => '',
		);
	}
}

if ( Usercraft()->access()->profile_detail_visible( 'phone', $user_id ) ) {
	$field = Usercraft()->builtin()->get( 'phone' );
	$value = $field && Usercraft()->access()->can_view_field( 'phone', $user_id ) ? Usercraft()->user()->get_field( $user_id, $field ) : '';

	if ( $value ) {
		// A number is worth tapping on a phone, but only the dialable part of
		// it: brackets and dashes are not part of an address.
		$meta['phone'] = array(
			'icon' => 'phone',
			'text' => $value,
			'url'  => 'tel:' . preg_replace( '/[^0-9+]/', '', (string) $value ),
		);
	}
}

if ( Usercraft()->access()->profile_detail_visible( 'website', $user_id ) && Usercraft()->access()->can_view_field( 'website', $user_id ) ) {
	$url = '';

	// The website is one of the networks on the profile form, so that is where
	// the address comes from now.
	foreach ( Usercraft()->social_links()->links( $user_id ) as $link ) {
		if ( 'website' === $link['network'] && ! empty( $link['url'] ) ) {
			$url = (string) $link['url'];
			break;
		}
	}

	// A profile that still carries the address from the old website box keeps
	// showing it: the box is gone, but the value it saved belongs to the member.
	if ( '' === $url ) {
		$field = Usercraft()->builtin()->get( 'website' );
		$url   = $field ? (string) Usercraft()->user()->get_field( $user_id, $field ) : '';
	}

	if ( '' !== $url ) {
		$host = (string) wp_parse_url( $url, PHP_URL_HOST );
		$host = '' !== $host ? preg_replace( '#^www\.#i', '', $host ) : $url;

		$meta['website'] = array(
			'icon' => 'link',
			'text' => $host,
			'url'  => $url,
		);
	}
}

// The single-network fields that predate the repeater still show when a member
// filled one in; a profile that never used them simply has none.
foreach ( array( 'facebook', 'twitter', 'instagram', 'linkedin' ) as $key ) {
	$field = Usercraft()->builtin()->get( $key );
	if ( ! $field || ! $field['public'] || ! Usercraft()->access()->can_view_field( $key, $user_id ) ) {
		continue;
	}
	$url = Usercraft()->user()->get_field( $user_id, $field );
	if ( ! $url ) {
		continue;
	}
	$socials[ $key ] = array(
		'label' => $field['label'],
		'url'   => $url,
	);
}

// The website is drawn as a detail line of its own above, so it is not
// repeated as one more chip in the list.
$networks = Usercraft()->social_links()->links_html( $user_id, false, array( 'website' ) );
?>
<div class="uc-profile" data-uc-tab-scope="profile" data-uc-tab-user="<?php echo (int) $user_id; ?>">
	<div class="uc-profile-cover<?php echo esc_attr( $cover ? ' has-cover' : '' ); ?>" data-uc-media="cover">
		<?php echo wp_kses( $cover, usercraft_allowed_html() ); ?>
		<?php if ( $can_cover ) : ?>
			<button type="button" class="uc-media-edit uc-media-edit-cover" data-uc-media-edit="cover">
				<span class="uc-media-edit-icon" aria-hidden="true">+</span>
				<span class="uc-media-edit-text"><?php echo $cover ? esc_html__( 'Change cover', 'usercraft-membership' ) : esc_html__( 'Add a cover', 'usercraft-membership' ); ?></span>
			</button>
			<?php
			// The move control is offered whenever the member may upload, not
			// only when the page was rendered with a photo: a cover uploaded in
			// this visit must be movable right away. CSS keeps it out of sight
			// until the cover has one.
			?>
			<span class="uc-media-position-hint"><?php esc_html_e( 'Drag the photo to choose the part that shows.', 'usercraft-membership' ); ?></span>
			<button type="button" class="uc-media-edit uc-media-edit-position" data-uc-media-edit="cover-position" aria-pressed="false" title="<?php esc_attr_e( 'Move the photo inside the cover', 'usercraft-membership' ); ?>">
				<span class="uc-media-edit-icon" aria-hidden="true"><?php echo usercraft_icon( 'move' ); ?></span>
				<span class="uc-media-edit-text"><?php esc_html_e( 'Reposition', 'usercraft-membership' ); ?></span>
			</button>
		<?php endif; ?>
	</div>

	<header class="uc-profile-header">
		<div class="uc-profile-avatar" data-uc-media="avatar">
			<?php echo wp_kses( usercraft_get_avatar( $user_id, 144 ), usercraft_allowed_html() ); ?>
			<?php if ( $can_avatar ) : ?>
				<button type="button" class="uc-media-edit uc-media-edit-avatar" data-uc-media-edit="avatar" title="<?php esc_attr_e( 'Change photo', 'usercraft-membership' ); ?>" aria-label="<?php esc_attr_e( 'Change photo', 'usercraft-membership' ); ?>">
					<span class="uc-media-edit-text"><?php esc_html_e( 'Change photo', 'usercraft-membership' ); ?></span>
				</button>
			<?php endif; ?>
		</div>

		<div class="uc-profile-summary">
			<?php
			// Two lines, not a stack: the name with the online badge beside it,
			// then every detail and every network on the line under it. The row
			// wraps only when there is more than fits.
			$presence = Usercraft()->presence()->badge( $user_id );
			?>
			<div class="uc-profile-name-row">
				<h1 class="uc-profile-name uc-verified-name">
					<?php echo esc_html( usercraft_get_display_name( $user_id ) ); ?>
					<?php echo wp_kses( Usercraft()->verification()->badge( $user_id ), usercraft_allowed_html() ); ?>
				</h1>

				<?php if ( $presence ) : ?>
					<span class="uc-profile-presence"><?php echo wp_kses( $presence, usercraft_allowed_html() ); ?></span>
				<?php endif; ?>
			</div>

			<?php
			// The biography is shown once, inside the “About” tab, so it is not
			// repeated here under the member's name.
			?>

			<?php if ( $meta || $socials || $networks ) : ?>
				<div class="uc-profile-meta">
					<?php foreach ( $meta as $key => $detail ) : ?>
						<span class="uc-profile-detail uc-profile-detail-<?php echo esc_attr( $key ); ?>">
							<span class="uc-profile-detail-icon"><?php echo usercraft_icon( (string) $detail['icon'] ); ?></span>
							<?php if ( $detail['url'] ) : ?>
								<a href="<?php echo esc_url( $detail['url'] ); ?>"<?php echo 'website' === $key ? ' rel="nofollow noopener" target="_blank"' : ''; ?>><?php echo esc_html( $detail['text'] ); ?></a>
							<?php else : ?>
								<?php echo esc_html( $detail['text'] ); ?>
							<?php endif; ?>
						</span>
					<?php endforeach; ?>

					<?php foreach ( $socials as $key => $social ) : ?>
						<a class="uc-social uc-social-<?php echo esc_attr( $key ); ?>" href="<?php echo esc_url( $social['url'] ); ?>" rel="nofollow noopener" target="_blank"><?php echo esc_html( $social['label'] ); ?></a>
					<?php endforeach; ?>

					<?php
					// The networks the member added through the “Social networks”
					// repeater on their profile form, the website included.
					echo wp_kses( $networks, usercraft_allowed_html() );
					?>
				</div>
			<?php endif; ?>
			<?php
			// The figures the profile carries: what other members rated this
			// one, and the average of every rated post they wrote. Both are
			// built by the rating service and are empty when it is switched
			// off (or when nothing has been rated yet).
			$stats = Usercraft()->rating()->profile_html( $user_id, $is_owner );

			if ( $stats ) {
				echo wp_kses( $stats, usercraft_allowed_html() );
			}
			?>
		</div>

		<div class="uc-profile-actions">
			<?php if ( $args['is_own'] && $args['edit'] ) : ?>
				<a class="uc-button uc-button-primary" href="<?php echo esc_url( usercraft_get_account_url( $user_id, 'general' ) ); ?>">
					<?php echo usercraft_icon( 'pencil' ); ?>
					<?php esc_html_e( 'Edit profile', 'usercraft-membership' ); ?>
				</a>
			<?php endif; ?>

			<?php
			/**
			 * Fires in the profile action area.
			 *
			 * Add-ons place buttons here (follow, message, ...).
			 *
			 * @param int   $user_id Profile owner.
			 * @param array $args    Render context.
			 */
			do_action( 'usercraft_profile_actions', $user_id, $args );
			?>
		</div>
	</header>

	<?php echo wp_kses( Usercraft()->trophies()->html( $user_id ), usercraft_allowed_html() ); ?>

	<?php echo wp_kses( isset( $args['notice'] ) ? $args['notice'] : '', usercraft_allowed_html() ); ?>

	<nav class="uc-profile-tabs" data-uc-tab-nav aria-label="<?php esc_attr_e( 'Profile sections', 'usercraft-membership' ); ?>">
		<ul class="uc-profile-tab-list">
			<?php foreach ( (array) $args['tabs'] as $slug => $tab ) : ?>
				<li class="uc-profile-tab-item<?php echo esc_attr( $slug === $args['active'] ? ' is-active' : '' ); ?>">
					<a href="<?php echo esc_url( add_query_arg( 'tab', $slug, $args['base'] ) ); ?>" data-uc-tab="<?php echo esc_attr( $slug ); ?>"<?php echo $slug === $args['active'] ? ' aria-current="page"' : ''; ?>>
						<span class="uc-tab-icon" aria-hidden="true"><?php echo usercraft_icon( isset( $tab['icon'] ) ? (string) $tab['icon'] : 'user-round' ); ?></span>
						<span class="uc-tab-title"><?php echo esc_html( $tab['title'] ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>

	<div class="uc-profile-body" data-uc-tab-panel>
		<?php echo wp_kses( $args['content'], usercraft_allowed_html() ); ?>
	</div>
</div>
