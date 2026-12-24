<?php
declare(strict_types=1);

/**
 * Generic form shell used by every Usercraft form.
 *
 * @var array $args Render context from Usercraft\Form::render().
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$mode    = isset( $args['mode'] ) ? $args['mode'] : '';
$notice  = isset( $args['notice'] ) ? $args['notice'] : '';
$classes = array( 'uc-form', 'uc-form-' . sanitize_html_class( $mode ) );

// The site owner chooses one, two or three columns; a phone always gets one.
$columns   = (int) Usercraft()->options()->get( 'form_columns', 1 );
$classes[] = 'uc-form-columns-' . max( 1, min( 3, $columns ) );

$blocked = array(
	'logged_in'           => __( 'You are already signed in.', 'usercraft-membership' ),
	'login_required'      => __( 'Please sign in to continue.', 'usercraft-membership' ),
	'registration_closed' => __( 'Registrations are currently closed.', 'usercraft-membership' ),
);

if ( isset( $blocked[ $notice ] ) ) {
	$message = $blocked[ $notice ];

	if ( is_user_logged_in() ) {
		$message .= ' <a href="' . esc_url( usercraft_get_account_url() ) . '">' . esc_html__( 'Go to your account', 'usercraft-membership' ) . '</a>';
	} else {
		// Both links carry the page being asked for, so signing in — or
		// registering — comes back here instead of to a page of the visitor's.
		$return       = Usercraft()->auth()->return_to_url();
		$register_url = usercraft_get_page_url( 'register' );

		if ( '' !== $return ) {
			$register_url = add_query_arg( 'redirect_to', $return, $register_url );
		}

		$message .= ' <a href="' . esc_url( Usercraft()->auth()->login_url() ) . '">' . esc_html__( 'Sign in', 'usercraft-membership' ) . '</a>';
		if ( 'login_required' === $notice ) {
			$message .= ' &middot; <a href="' . esc_url( $register_url ) . '">' . esc_html__( 'Create an account', 'usercraft-membership' ) . '</a>';
		}
	}

	// A closed registration on a site the owner is still setting up is not a
	// dead end: the switch that opens it is one link away. A signed-in
	// administrator gets the “already signed in” notice instead, so that case
	// is answered here too.
	$uc_registration_closed = 'registration_closed' === $notice
		|| ( 'logged_in' === $notice && 'register' === $mode && ! Usercraft()->auth()->registration_open() );

	if ( $uc_registration_closed && current_user_can( 'manage_options' ) ) {
		$message .= ' &middot; <a href="' . esc_url( admin_url( 'admin.php?page=usercraft-settings&tab=general' ) ) . '">' . esc_html__( 'Open registration', 'usercraft-membership' ) . '</a>';
	}

	usercraft_template(
		'parts/notice',
		array(
			'type'    => 'info',
			'message' => $message,
		)
	);

	return;
}
?>
<form class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" method="post" action="<?php echo esc_url( $args['action'] ); ?>" enctype="multipart/form-data" data-uc-form="<?php echo esc_attr( $args['form_id'] ); ?>" data-uc-mode="<?php echo esc_attr( $mode ); ?>">
	<?php echo wp_kses( Usercraft()->form()->hidden_inputs( $args ), usercraft_allowed_html() ); ?>

	<?php if ( ! empty( $args['title'] ) ) : ?>
		<h2 class="uc-form-title"><?php echo esc_html( $args['title'] ); ?></h2>
	<?php endif; ?>

	<?php
	/**
	 * Fires right after a Usercraft form opens.
	 *
	 * @param array $args Render context.
	 */
	do_action( "usercraft_before_{$mode}_form", $args );
	do_action( 'usercraft_form_start', $args );
	?>

	<?php echo wp_kses( Usercraft()->form()->fields( $args ), usercraft_allowed_html() ); ?>

	<?php
	/**
	 * Fires after the fields of a form.
	 *
	 * Add-ons append extra controls here (reCAPTCHA, consent, ...).
	 *
	 * @param array $args Render context.
	 */
	do_action( "usercraft_after_{$mode}_fields", $args );
	do_action( 'usercraft_after_form_fields', $args );
	?>

	<div class="uc-form-actions">
		<button type="submit" class="uc-button uc-button-primary uc-submit" name="usercraft_submit" value="1">
			<?php echo usercraft_icon( 'send' ); ?>
			<span class="uc-button-text"><?php echo esc_html( $args['submit_label'] ); ?></span>
		</button>

		<?php
		$links = array();

		if ( 'login' === $mode ) {
			$links['register'] = array(
				'url'  => usercraft_get_page_url( 'register' ),
				'text' => __( 'Create an account', 'usercraft-membership' ),
			);
			$links['password'] = array(
				'url'  => usercraft_get_page_url( 'password' ),
				'text' => __( 'Forgot your password?', 'usercraft-membership' ),
			);
		} elseif ( 'register' === $mode ) {
			$links['login']    = array(
				'url'  => usercraft_get_page_url( 'login' ),
				'text' => __( 'Already a member? Sign in', 'usercraft-membership' ),
			);
			$links['password'] = array(
				'url'  => usercraft_get_page_url( 'password' ),
				'text' => __( 'Forgot your password?', 'usercraft-membership' ),
			);
		} elseif ( 'password' === $mode ) {
			$links['login'] = array(
				'url'  => usercraft_get_page_url( 'login' ),
				'text' => __( 'Back to sign in', 'usercraft-membership' ),
			);
		}

		/**
		 * Filter the links printed below a form's submit button.
		 *
		 * @param array  $links Links: key => array( url, text ).
		 * @param string $mode  Form mode.
		 * @param array  $args  Render context.
		 */
		$links = apply_filters( 'usercraft_form_links', $links, $mode, $args );

		if ( $links ) :
			?>
			<div class="uc-form-links">
				<?php foreach ( $links as $link ) : ?>
					<a class="uc-form-link" href="<?php echo esc_url( $link['url'] ); ?>"><?php echo esc_html( $link['text'] ); ?></a>
				<?php endforeach; ?>
			</div>
			<?php
		endif;
		?>
	</div>

	<?php do_action( 'usercraft_form_end', $args ); ?>
</form>
