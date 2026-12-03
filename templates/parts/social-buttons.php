<?php
declare(strict_types=1);

/**
 * Social sign-in buttons.
 *
 * @var array $args { providers, errors }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$providers = isset( $args['providers'] ) ? (array) $args['providers'] : array();
$errors = isset( $args['errors'] ) ? (array) $args['errors'] : array();

if ( ! $providers && ! $errors ) {
	return;
}

$icons = array(
	'google'   => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 11v2.6h5.7c-.25 1.4-1.7 4.1-5.7 4.1A5.7 5.7 0 0 1 12 6.3c1.6 0 2.7.7 3.3 1.3l1.9-1.9A9.7 9.7 0 0 0 12 3a9 9 0 1 0 0 18c5.2 0 8.6-3.6 8.6-8.7 0-.6-.1-1-.2-1.3H12z"/></svg>',
	'facebook' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13.5 21v-8h2.7l.4-3h-3.1V8.1c0-.9.3-1.5 1.6-1.5h1.7V3.9c-.3 0-1.3-.1-2.5-.1-2.5 0-4.2 1.5-4.2 4.3V10H7.4v3h2.7v8h3.4z"/></svg>',
	'github'   => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 0 0-3.2 19.5c.5.1.7-.2.7-.5v-1.7c-2.8.6-3.4-1.3-3.4-1.3-.5-1.2-1.1-1.5-1.1-1.5-.9-.6.1-.6.1-.6 1 .1 1.5 1 1.5 1 .9 1.6 2.4 1.1 3 .9.1-.7.4-1.1.6-1.4-2.2-.2-4.6-1.1-4.6-5 0-1.1.4-2 1-2.7-.1-.3-.4-1.3.1-2.7 0 0 .8-.3 2.7 1a9.4 9.4 0 0 1 5 0c1.9-1.3 2.7-1 2.7-1 .5 1.4.2 2.4.1 2.7.6.7 1 1.6 1 2.7 0 3.9-2.4 4.8-4.6 5 .4.3.7.9.7 1.9v2.8c0 .3.2.6.7.5A10 10 0 0 0 12 2z"/></svg>',
	'telegram' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21.9 4.3 18.7 19c-.2 1-.9 1.2-1.7.8l-4.7-3.5-2.3 2.2c-.3.3-.5.5-.9.5l.3-4.7 8.6-7.8c.4-.3-.1-.5-.6-.2L6.5 12.7 2.9 11.6c-1-.3-1-1 .2-1.5l17-6.6c.8-.3 1.6.2 1.3 1.4z"/></svg>',
);
?>
<div class="uc-social-login">
	<?php
	if ( $errors ) {
		usercraft_template(
			'parts/notice',
			array(
				'type'    => 'error',
				'message' => implode( ' ', array_map( 'esc_html', $errors ) ),
			)
		);
	}
	?>
	<?php if ( $providers ) : ?>
		<p class="uc-social-login-label"><?php esc_html_e( 'Or continue with', 'usercraft-membership' ); ?></p>
		<div class="uc-social-buttons">
			<?php foreach ( $providers as $slug => $provider ) : ?>
				<?php if ( 'telegram' === $provider['type'] && $provider['bot'] && $provider['callback'] ) : ?>
					<?php
					/*
					 * Telegram's widget reads its configuration — the bot, the size, the
					 * callback — out of the script tag's own data attributes, so it cannot
					 * be loaded with wp_enqueue_script(). It is only printed when the owner
					 * has added a Telegram bot, and the readme's "External services"
					 * section tells them what the widget sends and where. The tag is put
					 * outside the filtered markup: the helper prints a placeholder here
					 * and the script is swapped in after wp_kses() has run.
					 */
					echo wp_kses( usercraft_telegram_widget( $provider['bot'], $provider['callback'] ), usercraft_allowed_html() );
					?>
				<?php else : ?>
					<a class="uc-social-button uc-social-button-<?php echo esc_attr( $slug ); ?>" href="<?php echo esc_url( $provider['start_url'] ); ?>" rel="nofollow">
						<span class="uc-social-button-icon"><?php echo wp_kses( isset( $icons[ $slug ] ) ? $icons[ $slug ] : esc_html( strtoupper( substr( (string) $provider['label'], 0, 1 ) ) ), usercraft_allowed_html() ); ?></span>
						<span><?php echo esc_html( $provider['label'] ); ?></span>
					</a>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
