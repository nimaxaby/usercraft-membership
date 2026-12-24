<?php
declare(strict_types=1);

/**
 * Account tab: request the blue verification check.
 *
 * @var array $args { user_id }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$user_id      = (int) $args['user_id'];
$verification = Usercraft()->verification();
$flash        = Usercraft()->auth()->flash_get( 'usercraft_verification' );
$errors = isset( $flash['errors'] ) ? (array) $flash['errors'] : array();
$status    = $verification->status( $user_id );
$labels    = $verification->statuses();
$note      = get_user_meta( $user_id, 'usercraft_verification_note', true );
$documents = $verification->documents( $user_id );
?>
<section class="uc-panel uc-panel-verification">
	<h2 class="uc-panel-title"><?php echo usercraft_icon( 'badge-check' ); ?><?php esc_html_e( 'Verification', 'usercraft-membership' ); ?></h2>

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

	<?php if ( isset( $_GET['usercraft_notice'] ) && 'verification_sent' === sanitize_key( wp_unslash( $_GET['usercraft_notice'] ) ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links. ?>
		<?php
		usercraft_template(
			'parts/notice',
			array(
				'type'    => 'success',
				'message' => __( 'Thanks! Your verification request is under review.', 'usercraft-membership' ),
			)
		);
		?>
	<?php endif; ?>

	<p class="uc-field-help">
		<?php esc_html_e( 'The blue check shows other members that your profile belongs to a real, confirmed person or organisation.', 'usercraft-membership' ); ?>
	</p>

	<p class="uc-verification-state is-<?php echo esc_attr( $status ); ?>">
		<?php if ( 'approved' === $status ) : ?>
			<?php echo wp_kses( $verification->badge( $user_id ), usercraft_allowed_html() ); ?>
			<?php esc_html_e( 'Your account is verified.', 'usercraft-membership' ); ?>
		<?php else : ?>
			<?php echo esc_html( isset( $labels[ $status ] ) ? $labels[ $status ] : $labels['none'] ); ?>
		<?php endif; ?>
	</p>

	<?php if ( 'approved' === $status ) : ?>
		<?php if ( $documents ) : ?>
			<p class="uc-field-help">
				<?php esc_html_e( 'Documents you submitted:', 'usercraft-membership' ); ?>
				<?php
				foreach ( $documents as $i => $doc ) {
					printf(
						' <a href="%s" target="_blank" rel="noopener">%s</a>%s',
						esc_url( $doc['url'] ),
						esc_html( $doc['name'] ),
						$i + 1 < count( $documents ) ? ',' : ''
					);
				}
				?>
			</p>
		<?php endif; ?>
	<?php elseif ( 'pending' === $status ) : ?>
		<p class="uc-field-help"><?php esc_html_e( 'An administrator will review your request shortly. You will not need to do anything else.', 'usercraft-membership' ); ?></p>
	<?php elseif ( $verification->enabled() ) : ?>
		<ul class="uc-verification-criteria">
			<?php foreach ( $verification->requirements() as $requirement ) : ?>
				<li><?php echo esc_html( $requirement ); ?></li>
			<?php endforeach; ?>
		</ul>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="uc-form uc-form-verification" enctype="multipart/form-data" data-uc-form="verification">
			<input type="hidden" name="action" value="usercraft_request_verification" />
			<?php wp_nonce_field( 'usercraft_request_verification', 'usercraft_verification_nonce' ); ?>

			<div class="uc-field">
				<label class="uc-label" for="uc-verification-note"><?php esc_html_e( 'How can we verify you?', 'usercraft-membership' ); ?></label>
				<div class="uc-field-control">
					<textarea class="uc-input uc-textarea" id="uc-verification-note" name="usercraft_verification_note" rows="4" placeholder="<?php esc_attr_e( 'A short sentence, or a link to a page that proves your identity.', 'usercraft-membership' ); ?>"><?php echo esc_textarea( is_string( $note ) ? $note : '' ); ?></textarea>
					<span class="uc-field-help"><?php esc_html_e( 'This is only shown to the site administrators.', 'usercraft-membership' ); ?></span>
				</div>
			</div>

			<div class="uc-field uc-field-file">
				<label class="uc-label" for="uc-verification-files"><?php esc_html_e( 'Supporting documents', 'usercraft-membership' ); ?></label>
				<div class="uc-field-control">
					<input type="file" class="uc-input uc-file" id="uc-verification-files" name="usercraft_verification_files[]" multiple="multiple" />
					<span class="uc-field-help"><?php esc_html_e( 'Optional. An ID, a business licence or any document that proves who you are.', 'usercraft-membership' ); ?></span>
				</div>
			</div>

			<?php if ( Usercraft()->options()->get( 'verification_terms', 1 ) ) : ?>
				<label class="uc-checkbox">
					<input type="checkbox" name="usercraft_verification_terms" value="1" />
					<span><?php esc_html_e( 'I confirm that I meet the criteria above and that the information I sent is accurate.', 'usercraft-membership' ); ?></span>
				</label>
			<?php endif; ?>

			<div class="uc-form-actions">
				<button type="submit" class="uc-button uc-button-primary"><?php echo usercraft_icon( 'send' ); ?><?php esc_html_e( 'Send verification request', 'usercraft-membership' ); ?></button>
			</div>
		</form>
	<?php endif; ?>
</section>
