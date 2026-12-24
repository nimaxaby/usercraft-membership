<?php
declare(strict_types=1);

/**
 * Registration form.
 *
 * @var array $args Render context.
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

$uc_site_name = get_bloginfo( 'name' );
$uc_site_note = get_bloginfo( 'description' );
?>
<div class="uc-auth uc-auth-register">
	<div class="uc-auth-shell">
		<aside class="uc-auth-aside" aria-hidden="true">
			<div>
				<p class="uc-auth-aside-title"><?php echo esc_html( $uc_site_name ); ?></p>
				<?php if ( '' !== $uc_site_note ) : ?>
					<p class="uc-auth-aside-text"><?php echo esc_html( $uc_site_note ); ?></p>
				<?php endif; ?>
			</div>
			<span class="uc-auth-orb uc-auth-orb-1"></span>
			<span class="uc-auth-orb uc-auth-orb-2"></span>
			<span class="uc-auth-orb uc-auth-orb-3"></span>
		</aside>

		<div class="uc-auth-card">
			<a class="uc-auth-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<span class="uc-auth-mark" aria-hidden="true"><?php echo usercraft_icon( 'shield-check' ); ?></span>
				<span>
					<span class="uc-auth-brand-name"><?php echo esc_html( $uc_site_name ); ?></span>
					<?php if ( '' !== $uc_site_note ) : ?>
						<span class="uc-auth-brand-note"><?php echo esc_html( $uc_site_note ); ?></span>
					<?php endif; ?>
				</span>
			</a>

			<?php echo wp_kses_post( Usercraft()->form()->query_notice() ); ?>
			<?php usercraft_template( 'parts/form', $args ); ?>
		</div>
	</div>
</div>
