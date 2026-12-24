<?php
declare(strict_types=1);

/**
 * Member card (grid layout).
 *
 * @var array $args { user, settings }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$user     = $args['user'];
$settings = $args['settings'];
$user_id  = (int) $user->ID;
$fields   = array();

// A directory that chooses no fields of its own follows the site-wide list.
$card_fields = ! empty( $settings['card_fields'] ) ? (array) $settings['card_fields'] : (array) Usercraft()->options()->get( 'member_card_fields', array() );

foreach ( $card_fields as $field_id ) {
	// The average is not a profile field: it comes from the rating service
	// and only shows when members may be rated and somebody has voted.
	if ( 'rating' === $field_id ) {
		$rating = Usercraft()->rating()->card_line( $user_id );

		if ( $rating ) {
			$fields[] = array(
				'label' => __( 'Rating', 'usercraft-membership' ),
				'value' => $rating,
			);
		}

		continue;
	}

	$field = Usercraft()->builtin()->get( $field_id );
	if ( ! $field ) {
		continue;
	}
	if ( ! Usercraft()->access()->can_view_field( $field_id, $user_id ) ) {
		continue;
	}
	$value = Usercraft()->user()->get_field( $user_id, $field );
	if ( ! $value ) {
		continue;
	}
	if ( 'country' === $field_id ) {
		$countries = Usercraft()->builtin()->countries();
		$value     = isset( $countries[ $value ] ) ? $countries[ $value ] : $value;
	}
	if ( is_array( $value ) ) {
		$choices = Usercraft()->fields()->choices( $field );
		$labels  = array();
		foreach ( $value as $item ) {
			$labels[] = isset( $choices[ $item ] ) ? $choices[ $item ] : $item;
		}
		$value = implode( ', ', $labels );
	}
	$fields[] = array(
		'label' => $field['label'],
		'value' => $value,
	);
}

// A card only offers a profile link when the site publishes profiles.
$url = ( $settings['profile_link'] && Usercraft()->options()->get( 'profile_enabled', 1 ) ) ? usercraft_get_profile_url( $user_id ) : '';
?>
<article class="uc-member-card uc-member-card-grid" data-uc-member="<?php echo esc_attr( $user_id ); ?>">
	<div class="uc-member-avatar">
		<?php if ( $url ) : ?>
			<a href="<?php echo esc_url( $url ); ?>" aria-hidden="true" tabindex="-1"><?php echo wp_kses( usercraft_get_avatar( $user_id, 128 ), usercraft_allowed_html() ); ?></a>
		<?php else : ?>
			<?php echo wp_kses( usercraft_get_avatar( $user_id, 128 ), usercraft_allowed_html() ); ?>
		<?php endif; ?>
	</div>

	<div class="uc-member-body">
		<h3 class="uc-member-name uc-verified-name">
			<?php if ( $url ) : ?>
				<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( usercraft_get_display_name( $user_id ) ); ?><?php echo wp_kses( Usercraft()->verification()->badge( $user_id ), usercraft_allowed_html() ); ?></a>
			<?php else : ?>
				<?php echo esc_html( usercraft_get_display_name( $user_id ) ); ?>
				<?php echo wp_kses( Usercraft()->verification()->badge( $user_id ), usercraft_allowed_html() ); ?>
			<?php endif; ?>
		</h3>

		<?php echo wp_kses( Usercraft()->presence()->badge( $user_id ), usercraft_allowed_html() ); ?>

		<?php if ( $fields ) : ?>
			<ul class="uc-member-fields">
				<?php foreach ( $fields as $field ) : ?>
					<li class="uc-member-field">
						<span class="uc-member-field-label"><?php echo esc_html( $field['label'] ); ?>:</span>
						<span class="uc-member-field-value"><?php echo esc_html( $field['value'] ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>

	<footer class="uc-member-actions">
		<?php if ( $url ) : ?>
			<a class="uc-button uc-button-small uc-button-primary" href="<?php echo esc_url( $url ); ?>"><?php echo usercraft_icon( 'arrow-up-right' ); ?><?php esc_html_e( 'View profile', 'usercraft-membership' ); ?></a>
		<?php endif; ?>

		<?php
		/**
		 * Fires in a member card's action area.
		 *
		 * @param int   $user_id Member id.
		 * @param array $args    Card arguments.
		 */
		do_action( 'usercraft_directory_card_actions', $user_id, $args );
		?>
	</footer>
</article>
